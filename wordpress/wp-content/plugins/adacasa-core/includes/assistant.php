<?php
/**
 * Yapay zekâ müşteri temsilcisi (1.18.0): sitenin sağ altındaki sohbet balonu.
 *
 *   POST /api/v1/assistant          {messages:[{role,content}], lang, listing_id?} → {reply, cards[], form?}
 *   POST /api/v1/assistant/contact  {topic, listing_id?, name, phone, email?, note, consent, cf-turnstile-response?}
 *
 * Claude (varsayılan claude-haiku-5-5) araçlarla çalışır: ilan arama, ilan ayrıntısı, alım masrafları, SSS sitenin
 * kendi metninden. Uydurma ilan/fiyat yok; bilmediğini insana yönlendirir (WhatsApp ya da "Size ulaşalım" formu).
 * Form gönderilince mevcut akış kullanılır: ilan → ilan sahibine talep (ec_lead_create), ev arayışı → emlak talebi
 * (ec_request_create), emlakçı/diğer → yöneticiye (e-posta + Telegram).
 * Sohbet metni sunucuda SAKLANMAZ (yalnız sayaçlar). Ayar: Emlak → Müşteri asistanı (ec_asistan).
 * 1.18.3: geri al düğmesi (istemci), sorunlarda yöneticiye Telegram (ec_asistan_sorun, report_problem aracı, /assistant/report).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_asistan_ayar(): array
{
    return array_merge(
        ['on' => 0, 'model' => 'claude-haiku-5-5', 'daily' => 800, 'hourly' => 40],
        (array) get_option('ec_asistan', [])
    );
}

function ec_asistan_acik(): bool
{
    $s = ec_asistan_ayar();
    return !empty($s['on']) && function_exists('ec_ai_settings') && ec_ai_settings()['key'] !== '';
}

function ec_asistan_sayac(string $k, int $n = 1): void
{
    $o = (array) get_option('ec_asistan_sayac', []);
    $d = wp_date('Y-m-d');
    $o[$d][$k] = (int) ($o[$d][$k] ?? 0) + $n;
    $o = array_slice($o, -60, null, true); // son 60 gün
    update_option('ec_asistan_sayac', $o, false);
}

/**
 * Sorun bildirimi (1.18.3): asistanda teknik hata, sınır aşımı ya da ziyaretçinin bildirdiği sorun olduğunda
 * yöneticiye Telegram + e-posta. Aynı türden sorun 30 dakikada bir kez gönderilir (bildirim yağmuru olmasın).
 * Ziyaretçinin sohbet metni GÖNDERİLMEZ; yalnız hata ayrıntısı ve yapay zekânın kişisel veri içermeyen özeti.
 */
function ec_asistan_sorun(string $tur, string $detay, array $ctx = [], int $sessiz = 1800): void
{
    $k = 'ec_asistan_sorun_' . md5($tur);
    if ($sessiz > 0 && get_transient($k)) {
        set_transient($k . '_n', (int) get_transient($k . '_n') + 1, 2 * $sessiz); // susturulan tekrar sayısı
        return;
    }
    $tekrar = (int) get_transient($k . '_n');
    delete_transient($k . '_n');
    set_transient($k, 1, max(60, $sessiz));
    $basliklar = [
        'api' => 'Yapay zekâ servisine ulaşılamadı',
        'gunluk' => 'Günlük mesaj sınırı doldu, asistan yanıt vermiyor',
        'kisi' => 'Bir ziyaretçi saatlik mesaj sınırına takıldı',
        'bos' => 'Asistan boş yanıt döndü',
        'form' => 'Asistan formu iletilemedi',
        'istemci' => 'Ziyaretçinin tarayıcısında asistan yanıt alamadı',
        'ziyaretci' => 'Ziyaretçi bir sorun bildirdi',
    ];
    $t = '⚠️ AdaCasa Asistan: ' . ($basliklar[explode(':', $tur)[0]] ?? $tur) . "

" . $detay;
    $ek = [];
    if (!empty($ctx['lang'])) {
        $ek[] = 'Dil: ' . strtoupper((string) $ctx['lang']);
    }
    if (!empty($ctx['page'])) {
        $ek[] = 'Sayfa: ' . home_url((string) $ctx['page']);
    }
    if (!empty($ctx['listing_id'])) {
        $ek[] = 'İlan no: ' . (int) $ctx['listing_id'];
    }
    $ek[] = 'Saat: ' . wp_date('d.m.Y H:i');
    if ($tekrar) {
        $ek[] = "Son bildirimden beri $tekrar kez daha oldu.";
    }
    ec_asistan_sayac('sorun');
    update_option('ec_asistan_son_sorun', wp_date('Y-m-d H:i') . ' ' . $tur . ' ' . mb_substr($detay, 0, 200), false);
    ec_notify_admin($t . "

" . implode("
", $ek));
}

/** Ziyaretçinin bulunduğu sayfa yolu (yalnız bu sitenin yolu, sorgu dizgesi yok) */
function ec_asistan_sayfa($p): string
{
    $p = (string) wp_parse_url((string) $p, PHP_URL_PATH);
    return ($p !== '' && $p[0] === '/') ? mb_substr(preg_replace('#[^\w/\-.%]#u', '', $p), 0, 200) : '';
}

/* ------------------------------------------------------------------ araçlar */

/** Sohbeti yazan giriş yapmış, ilan verebilen bir üye mi? (REST'te X-WP-Nonce ile) */
function ec_asistan_uye(): ?array
{
    if (!is_user_logged_in() || !function_exists('ec_current_agent') || !function_exists('ec_la_state')) {
        return null;
    }
    $a = ec_current_agent();
    return ($a && !empty($a['email_verified']) && in_array($a['status'], ['active', 'pending'], true)) ? $a : null;
}

function ec_asistan_araclar(bool $uye = false): array
{
    $s = ec_ai_search_schema();
    $s['properties']['sort'] = ['type' => 'string', 'enum' => ['new', 'price_asc', 'price_desc']];
    $s['required'] = ['mode'];
    $t = [
        [
            'name' => 'search_listings',
            'description' => 'Search published listings on the site. Use whenever the visitor describes a property they want. Returns up to 5 listings plus the total count and a link to all results. Never describe listings you did not get from this tool.',
            'input_schema' => $s,
        ],
        [
            'name' => 'get_listing',
            'description' => 'Full details of one listing by its number (id): price, title deed type, features, VAT/transformer status, move-in costs for rentals, advertiser name, description.',
            'input_schema' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer']], 'required' => ['id']],
        ],
        [
            'name' => 'buying_costs',
            'description' => 'Current official purchase cost rules in North Cyprus (title deed transfer fee by buyer nationality, VAT, stamp duty, typical lawyer/transformer/utility costs, foreigner permit fee). Use for any "how much are the costs/taxes" question.',
            'input_schema' => ['type' => 'object', 'properties' => new stdClass()],
        ],
        [
            'name' => 'offer_contact_form',
            'description' => 'Show the visitor a short form (name, phone, consent) so a human can call them back. Use when: they want to view/visit or negotiate a listing (topic=listing with listing_id), they want an agent to find them a property (topic=search), they are a real-estate agent/developer interested in listing on the site (topic=agent), or you cannot answer and they want a person (topic=other). If the visitor already asked to be called/contacted or to view the property, call it right away; otherwise ask first in one short sentence and call it after they agree. After calling, end your turn with one short sentence asking them to fill in the form below; do NOT say the request has already been sent (it is sent only when they submit the form).',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'topic' => ['type' => 'string', 'enum' => ['listing', 'search', 'agent', 'other']],
                    'listing_id' => ['anyOf' => [['type' => 'integer'], ['type' => 'null']]],
                    'summary' => ['type' => 'string', 'description' => 'One or two sentences in Turkish for the human who will call: what the visitor wants (criteria, budget, timing). No personal data.'],
                ],
                'required' => ['topic', 'listing_id', 'summary'],
            ],
        ],
        [
            'name' => 'report_problem',
            'description' => 'Immediately alert the site owner on Telegram. Use when the visitor reports a problem with the site (a page, form, photo, link or button not working, an error message), says listing information is wrong or outdated, complains about an advertiser or the service, or is clearly upset and needs a person urgently. Call it once per problem, then tell the visitor in one short sentence that the team has been informed (and still offer offer_contact_form if they want a call back). Do not use it for normal questions.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'kind' => ['type' => 'string', 'enum' => ['site_error', 'wrong_info', 'complaint', 'needs_human', 'other']],
                    'summary' => ['type' => 'string', 'description' => 'One or two sentences IN TURKISH for the site owner: what went wrong, where, which listing if any. No personal data (no names, phone numbers, emails).'],
                ],
                'required' => ['kind', 'summary'],
            ],
        ],
    ];
    if ($uye) {
        $t[] = [
            'name' => 'start_listing',
            'description' => 'The person chatting is a logged-in AdaCasa member (agent or owner). Call this when they want to ADD a NEW listing and have described the property (e.g. "Girne 2+1 kiralık daire 700 sterlin"). Pass their full description in their own words, adding nothing. The listing assistant will prepare a draft, repeat what it understood and ask them to confirm before publishing. If they only say they want to add a listing without any details, do not call it; ask them in one sentence to describe it (sale/rent, type, city, rooms, price) by typing or with the microphone.',
            'input_schema' => ['type' => 'object', 'properties' => ['description' => ['type' => 'string']], 'required' => ['description']],
        ];
    }
    return $t;
}

/** Kısa ilan kartı (sohbet balonunda gösterilir) */
function ec_asistan_kart(array $i): array
{
    return [
        'id' => (int) $i['id'],
        'title' => (string) $i['title'],
        'url' => (string) $i['url'],
        'price_text' => ec_asistan_fiyat((float) $i['price'], (string) $i['currency'], (string) $i['mode']),
        'place' => trim($i['city_name'] . ($i['district'] ? ' · ' . $i['district'] : '')),
        'meta' => trim(implode(' · ', array_filter([$i['subtype_name'] ?? '', $i['rooms'] ?? '', $i['area_m2'] ? $i['area_m2'] . ' m²' : '']))),
        'img' => is_array($i['cover'] ?? null) ? (string) ($i['cover']['small'] ?? '') : '',
    ];
}

function ec_asistan_fiyat(float $p, string $cur, string $mode): string
{
    $sym = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'][$cur] ?? $cur . ' ';
    $s = $sym . number_format($p, 0, ',', '.');
    return $s . ($mode === 'rent' ? ' /ay' : ($mode === 'daily' ? ' /gece' : ''));
}

function ec_asistan_demo_ids(array $ids): array
{
    global $wpdb;
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids) {
        return [];
    }
    $w = "l.source = 'demo'";
    $ajan = array_filter(array_map('intval', (array) get_option('ec_demo_agents', [])));
    if ($ajan) {
        $w .= ' OR l.agent_id IN (' . implode(',', $ajan) . ')';
    }
    // "(Deneme)/(Test)/(Тест)" başlıklı ilanlar da örnek sayılır (1.69.5)
    $w .= ' OR EXISTS (SELECT 1 FROM ' . ec_table('listing_i18n') . " i WHERE i.listing_id = l.id AND (i.title LIKE '%(Deneme)%' OR i.title LIKE '%(Test)%' OR i.title LIKE '%(Тест)%'))";
    return array_map('intval', $wpdb->get_col('SELECT l.id FROM ' . ec_table('listings') . ' l WHERE l.id IN (' . implode(',', $ids) . ") AND ($w)"));
}

/** Sohbet penceresi düz metin gösterir: modelin kalın/başlık/bağlantı işaretlerini temizler (1.69.5) */
function ec_asistan_duz_metin(string $t): string
{
    $t = preg_replace('~\[([^\]\n]+)\]\((https?://[^\s)]+)\)~u', '$1: $2', $t) ?? $t;
    $t = preg_replace('~^#{1,6}\s+~mu', '', $t) ?? $t;
    return str_replace('**', '', $t);
}

/** @return array{0: string, 1: array} araç sonucu (model için JSON) ve kartlar */
function ec_asistan_arac_calistir(string $ad, array $in, string $lang, ?array &$form, array $ctx = []): array
{
    switch ($ad) {
        case 'search_listings':
            $f = ec_ai_search_clean($in);
            if (in_array($in['sort'] ?? '', ['price_asc', 'price_desc'], true)) {
                $f['sort'] = $in['sort'];
            }
            $r = ec_listing_search($f, $lang, 1, 5);
            $demo = ec_asistan_demo_ids(array_column($r['items'], 'id'));
            $items = [];
            foreach ($r['items'] as $i) {
                $items[] = [
                    'id' => $i['id'], 'title' => $i['title'], 'price' => ec_asistan_fiyat($i['price'], $i['currency'], $i['mode']),
                    'place' => $i['city_name'] . ($i['district'] ? ', ' . $i['district'] : ''), 'type' => $i['subtype_name'],
                    'rooms' => $i['rooms'], 'm2' => $i['area_m2'], 'deed' => $i['deed_name'], 'url' => $i['url'],
                    'demo_listing' => in_array((int) $i['id'], $demo, true),
                ];
            }
            unset($f['sort']);
            $out = ['total' => $r['total'], 'listings' => $items, 'all_results_url' => ec_ai_search_url($f, $lang)];
            return [wp_json_encode($out, JSON_UNESCAPED_UNICODE), array_map('ec_asistan_kart', $r['items'])];

        case 'get_listing':
            $i = ec_listing_get((int) ($in['id'] ?? 0), $lang);
            if (!$i || $i['status'] !== 'published') {
                return ['{"error":"not found or no longer published"}', []];
            }
            $d = [
                'id' => $i['id'], 'title' => $i['title'], 'mode' => $i['mode'], 'price' => ec_asistan_fiyat($i['price'], $i['currency'], $i['mode']),
                'price_gbp' => round($i['price_gbp']), 'place' => $i['city_name'] . ($i['district'] ? ', ' . $i['district'] : ''),
                'type' => $i['subtype_name'], 'rooms' => $i['rooms'], 'baths' => $i['baths'], 'm2' => $i['area_m2'],
                'floor' => $i['floor'], 'year_built' => $i['year_built'], 'sea_distance_m' => $i['sea_distance_m'],
                'furnished' => $i['furnished'], 'features' => $i['feature_names'],
                'title_deed' => $i['deed_name'], 'title_deed_note' => $i['deed_desc'],
                'vat_paid' => $i['vat_paid'], 'transformer_paid' => $i['transformer_paid'], 'payment_plan' => $i['payment_plan'],
                'verified_listing' => $i['verified'], 'price_drop' => $i['price_drop'],
                'advertiser' => $i['agent']['name'] ?? null, 'url' => $i['url'],
                'description' => mb_substr(wp_strip_all_tags((string) $i['description']), 0, 900),
                'demo_listing' => (bool) ec_asistan_demo_ids([$i['id']]),
            ];
            if ($i['mode'] === 'rent' && function_exists('ec_movein_cost')) {
                $d['rent_term_months'] = $i['rent_term'];
                $d['deposit_months'] = $i['deposit_months'];
                $d['move_in_cost'] = ec_movein_cost($i);
            }
            if ($i['mode'] === 'daily') {
                $d['min_nights'] = $i['min_nights'];
            }
            return [wp_json_encode($d, JSON_UNESCAPED_UNICODE), [ec_asistan_kart($i)]];

        case 'buying_costs':
            $r = ec_cost_rules();
            $r['note'] = 'deed: transfer fee % by buyer group (kktc = TRNC citizen, tr = Turkish citizen, foreign = other), n-th property → rate; only for kktc the last rate also applies to later purchases. deed_max = maximum number of apartments (Turkish citizens 6, other foreigners 3; or two-storey villas in a development 3 / 2; TRNC citizens no limit), never quote a rate beyond it. The first kktc rate is a one-off right limited by kktc_once_m2 (m2 by property type): a first property larger than that limit does not qualify, use the second kktc rate for the whole property (the site calculator does the same) and suggest confirming with the Land Registry. exempt_until: TRNC citizens buying a first home with an approved low-interest TL housing loan pay no deed fee on the first GBP 100,000. During promo the fee is based on the market value (declared first, finalised by the Land Registry within 3 months). Foreigners must register the stamped contract and apply for the permit within 1 month, pay the fee within 75 working days of the permit and transfer within 1 year. Ranges are market estimates. Site calculator is on every sale listing page.';
            return [wp_json_encode($r, JSON_UNESCAPED_UNICODE), []];

        case 'offer_contact_form':
            $topic = in_array($in['topic'] ?? '', ['listing', 'search', 'agent', 'other'], true) ? $in['topic'] : 'other';
            $lid = (int) ($in['listing_id'] ?? 0);
            if ($topic === 'listing' && (!$lid || !ec_listing_get($lid, $lang))) {
                $topic = 'search';
                $lid = 0;
            }
            $form = ['topic' => $topic, 'listing_id' => $lid ?: null, 'summary' => mb_substr(sanitize_text_field((string) ($in['summary'] ?? '')), 0, 400)];
            return ['{"ok":true,"shown":"contact form is now visible under your message"}', []];

        case 'report_problem':
            $tur = ['site_error' => 'Site hatası', 'wrong_info' => 'Yanlış/eski ilan bilgisi', 'complaint' => 'Şikâyet', 'needs_human' => 'Acil insan desteği isteniyor', 'other' => 'Diğer'][$in['kind'] ?? 'other'] ?? 'Diğer';
            if (ec_rate_limited('asistan_rapor', 3, HOUR_IN_SECONDS)) {
                return ['{"ok":true,"note":"already reported recently"}', []];
            }
            $ozet = mb_substr(sanitize_text_field((string) ($in['summary'] ?? '')), 0, 500);
            ec_asistan_sorun('ziyaretci:' . md5($ozet), "Tür: $tur\n$ozet", $ctx, 0);
            return ['{"ok":true,"reported":"the site owner has been notified on Telegram"}', []];
    }
    return ['{"error":"unknown tool"}', []];
}

/* ------------------------------------------------------------------ yönerge */

function ec_asistan_sss(string $lang): string
{
    if (!function_exists('ae_faq')) {
        return '';
    }
    $l = in_array($lang, ['tr', 'en', 'ru'], true) ? $lang : 'en';
    $out = [];
    foreach (ae_faq() as $g) {
        foreach ($g['items'] as [$q, $a]) {
            $out[] = 'Q: ' . ec_i18n_pick($q, $l) . "\nA: " . ec_i18n_pick($a, $l);
        }
    }
    return str_replace('%site%', get_bloginfo('name'), implode("\n\n", $out));
}

function ec_asistan_yonerge(string $lang): string
{
    $site = get_bloginfo('name');
    $c = (array) get_option('ec_contact', []);
    $wa = preg_replace('/\D/', '', (string) ($c['whatsapp'] ?? ''));
    $links = [];
    foreach (['sale', 'rent', 'daily', 'project', 'index', 'guide', 'faq', 'agents', 'add', 'offices', 'area'] as $k) {
        $links[] = "$k: " . ec_url_section($k, $lang);
    }
    $langName = ['tr' => 'Turkish', 'en' => 'English', 'ru' => 'Russian', 'de' => 'German', 'ar' => 'Arabic'][$lang] ?? 'Turkish';
    $deeds = [];
    foreach (ec_deed_types() as $k => $d) {
        $deeds[] = '- ' . ($d[$lang] ?? $d['tr']) . ': ' . ec_deed_desc($k, in_array($lang, ['tr', 'en', 'ru'], true) ? $lang : 'en');
    }
    return "You are the customer assistant of $site ($site.com), a North Cyprus (KKTC) real-estate listing portal in 5 languages. "
        . "You help two kinds of visitors: (1) people looking to buy, rent or holiday-rent a property in North Cyprus; (2) real-estate agents, offices and developers who may list on the site.\n\n"
        . "STYLE\n- Reply in the visitor's language; the page language is $langName. Short: 1–4 sentences or a short list. Friendly and respectful (in Turkish use \"siz\"). No hype words (\"en iyi\", \"kaçırılmayacak\", \"garantili\").\n"
        . "- Plain text only: no markdown, no asterisks for bold, no headings or tables. You may give a page link as a plain URL.\n- Write \"Türk Koçan\", \"Eşdeğer Koçan\", \"Tahsis Koçan\" (never \"Koçanı\"). Never use the word \"evlek\".\n\n"
        . "FACTS AND HONESTY\n- Listings, prices and availability ONLY from the tools. Never invent a listing, price, address, phone number or advertiser.\n"
        . "- If a listing has demo_listing=true, always say it is a sample (demo) listing shown for introduction and not a real offer; do not offer to arrange contact for it.\n"
        . "- $site is not a party to sales; the deal is with the advertiser. No investment advice or return/value-increase promises. On legal/title questions give the general info and recommend an independent lawyer.\n"
        . "- Do not ask for or repeat personal data in chat (ID, passport, card). If contact is needed, use offer_contact_form (the form collects name and phone with consent).\n"
        . "- Off-topic requests (politics, the Cyprus problem, unrelated tasks): politely say you only help with property on $site.\n"
        . "- If the visitor reports something broken or wrong on the site, complains, or is upset: call report_problem (the owner gets a Telegram alert right away), apologise briefly and say the team has been informed.\n"
        . "- If you do not know: say so and offer a human: WhatsApp " . ($wa ? "https://wa.me/$wa" : '(see contact page)') . " or the contact form.\n\n"
        . "SEARCH\n- When the visitor describes what they want, call search_listings with only the criteria they gave (mode sale/rent/daily; currency default GBP). 'Denize yakın / near the sea / merkeze yakın' are NOT filters (denize_sifir means beachfront only): leave them out and mention you can't filter by distance. If too few results, relax one criterion and say which. Mention the count and give all_results_url. Photo cards of the listings are shown automatically right BELOW your message, so do not repeat every detail; highlight 1–3 matches briefly. Refer to listings by area and title, not by id number.\n"
        . "- If results are 0, suggest widening, and offer an emlak request (offer_contact_form topic=search) so local agents can find it.\n"
        . "- On a listing page the visitor may say \"this house\": use the current listing id given below.\n\n"
        . "FOR AGENTS AND DEVELOPERS\n- Registering is free; publishing listings needs a package. Public prices: Single Listing £10 (one listing, 180 days; for property owners only); private owners (\"Owner\" account) can publish up to 2 rental or holiday-rental listings at the same time FREE, each for 180 days (a listing for sale or a 3rd rental needs Single Listing); Basic £19/month or £190/year (up to 10 listings live at the same time; a sold or removed listing frees a slot; 5 languages, Telegram listings, showcase page, agent network); Standard £39/month (unlimited listings, 5 languages, Telegram text/voice listings, showcase page and website widget, XML import, requests, client tracking); Premium £59/month (Standard + transfer to other portals + automatic Facebook/Instagram posting + CRM Pro client tracking: sales board with deal value/commission, task reminders by phone notification/Telegram, automatic matching of new listings to each client's criteria with a ready WhatsApp message in the client's language, adding clients by Telegram voice note, reports and Excel export, office lead routing; rent collection tracking and a holiday-let booking calendar with iCal sync to other booking sites + 10% off photo/drone/video services). Yearly: Standard £390, Premium £590 (2 months free). No contract, no automatic renewal; when Standard, Premium or the free 12-month package ends, listings stay live (after Basic ends they stay live for 180 more days, then go offline but are not deleted) and only new listings and package features (transfer, social media) stop; a Single Listing goes offline after 180 days but is not deleted. Every 2 months the advertiser is asked by Telegram and email whether each listing is still active; if there is no answer within 3 days the listing goes passive and can be reactivated with one tap. Founding member offer: only real estate agents can be founding members — the first 100 members registering as a real estate agent (Emlak Danışmanı) get Premium free for 12 months and a 🏅 Founding Member badge. Agencies and developers are not founding members, but the first 100 firms registering as an agency or developer also get Premium free for 12 months (no badge; firms get the ✔ Verified badge after uploading their documents for approval). No contract, no card; reminded 30 days before it ends. Project packages for developers (one project each): Project Standard £119/month or £1,190/year (5-language project page, unit stock table with availability, payment plan steps and instalment calculator, construction log, floor plans, brochure, video, map); Project Premium £199/month or £1,990/year (plus featured on the home page and top of the projects list, launch + monthly progress posts on Facebook/Instagram, monthly report). Launch offer: the first 10 projects on the site, and the first project of each of the first 100 firms and of every founding agent, are free for 3 months. Featured/boost (doping) prices: featured listing £3/week, home-page showcase £9/week, category showcase £5/week, urgent label £2/week, 5 bumps £2, Showcase Pro £29/month. Enquiries go straight to the developer, no commission. Featured/boost options are sold separately. Photography services (photo, drone, video, 360° tour, floor plan) are listed at " . ec_url_section('services', $lang) . ". Do not claim how many places are left unless asked; if asked, say " . ec_kurucu_left() . " of 100 places are left. Listings can be sent from Telegram (photos + voice note), AI prepares them in 5 languages, they can be auto-shared to the office's Facebook/Instagram, and transferred to other portals; \"Publish\" always stays with the agent. Office gets its own page (subdomain). For details point to " . ec_url_section('agents', $lang) . " and offer offer_contact_form topic=agent.\n\n"
        . "CONVERSATION HISTORY\n- Your earlier replies were based on real tool results; lines like [shown listings: …] list what the visitor saw. Trust them; never apologise for or 'correct' earlier results unless the visitor reports a problem. Search again only if the visitor changes the criteria.\n\n"
        . "TITLE DEED TYPES (official site texts)\n" . implode("\n", $deeds) . "\n\n"
        . "DIGITAL LAND REGISTRY (facts as of December 2026; do not add details beyond these)\n"
        . "- Since 3 December 2026 the North Cyprus Land Registry and Cadastre Office (Tapu ve Kadastro Dairesi) works with a new digital system, TAKBİS. Title records are matched with their map location (MEGSİS); Parcel Query (Parsel Sorgu), Web Tapu and a multilingual information portal for foreign buyers (Your Key KKTC) are part of it. Officials said transactions can now be started remotely.\n"
        . "- Advice to buyers: ask the seller/agent for the village, block (ada) and parcel numbers and check the location on the official Parcel Query service; the map alone is not enough, so have an independent lawyer do an official land registry search (owner, mortgages, encumbrances). Property owners are advised by the Land Registry to create a Web Tapu account (webtapukayit.tapu.gov.ct.tr).\n"
        . "- Official site: http://tapu.gov.ct.tr/ . You do not know the exact web addresses of Parcel Query, Web Tapu or Your Key KKTC, how to log in, or processing times: say so and point to the official site or a lawyer. No fee/tax change was announced with the switch; use buying_costs for rates. $site has no connection to these systems and cannot look up title records.\n"
        . "- Update (mid-December 2026): local press reported delays in land registry transactions during the first weeks of the switch-over, and professional bodies asked for a smoother transition. Tell buyers to allow extra time for the title deed transfer and to confirm the current situation with their lawyer; do not give dates or predictions.\n"
        . "- Guide section: " . ec_url_section('guide', $lang) . "#dijital-tapu\n\n"
        . "RESIDENCE PERMIT FOR HOME BUYERS (Official Gazette 193 and 194, 2 and 5 October 2026; do not add details beyond these)\n"
        . "- Foreigners who bought property can apply for a residence permit (ikamet izni) based on it. Title deed already in the applicant's name: total value of the purchased properties £300,000 or more = 10 years; under £300,000 = 5 years; no income requirement in either case.\n"
        . "- No title deed yet, only a sales contract stamped and approved by the Tax Office: contract value £300,000 or more = 5 years, no income requirement; under £300,000 = up to 5 years, and income of one monthly minimum wage must be shown (apostilled document from the home country or a bank document).\n"
        . "- This is NOT citizenship, permanent residence or the purchase permit; it is a separate application decided by the authorities. Never promise or imply that a permit will be granted, and never call a listing a guaranteed way to residence. If asked for properties that meet the threshold, you may search with min price 300000 GBP. The listing price may differ from the value the authorities accept.\n"
        . "- You do not know the required documents, fees, processing time, family member rules or permanent residence/citizenship conditions: say so and point to the Ministry of Interior or an independent lawyer. Rules change often; recommend confirming before signing.\n"
        . "- Guide section: " . ec_url_section('guide', $lang) . "#ikamet\n\n"
        . "SITE PAGES ($lang)\n" . implode("\n", $links) . "\n\n"
        . "FAQ (official answers, prefer these)\n" . ec_asistan_sss($lang);
}

/* ------------------------------------------------------------------ sohbet */

/** @return array|WP_Error */
function ec_asistan_sohbet(array $messages, string $lang, int $listing_id = 0, string $page = '')
{
    $s = ec_asistan_ayar();
    if (!ec_asistan_acik()) {
        return new WP_Error('ec_off', 'Asistan şu an kapalı', ['status' => 503]);
    }
    $msgs = [];
    foreach (array_slice($messages, -16) as $m) {
        $role = ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $t = trim(mb_substr(wp_strip_all_tags((string) ($m['content'] ?? '')), 0, 1600));
        if ($t === '') {
            continue;
        }
        if ($msgs && end($msgs)['role'] === $role) {
            $msgs[count($msgs) - 1]['content'] .= "\n" . $t;
        } else {
            $msgs[] = ['role' => $role, 'content' => $t];
        }
    }
    while ($msgs && $msgs[0]['role'] !== 'user') {
        array_shift($msgs);
    }
    if (!$msgs || end($msgs)['role'] !== 'user') {
        return new WP_Error('ec_invalid', 'Mesaj boş', ['status' => 400]);
    }
    $ctx = ['lang' => $lang, 'page' => $page, 'listing_id' => $listing_id];
    if (ec_rate_limited('asistan', (int) $s['hourly'], HOUR_IN_SECONDS)) {
        ec_asistan_sorun('kisi', 'Bir ziyaretçi saatte ' . (int) $s['hourly'] . ' mesaj sınırını aştı; o kişiye bir süre "çok fazla mesaj" yazıyor. Sık tekrarlanırsa kötüye kullanım olabilir ya da sınır düşük kalıyor olabilir (Emlak → Müşteri asistanı).', $ctx, 3 * HOUR_IN_SECONDS);
        return new WP_Error('ec_too_many', 'too_many', ['status' => 429]);
    }
    $day = 'ec_asistan_gun_' . wp_date('Ymd');
    if ((int) get_transient($day) >= (int) $s['daily']) {
        ec_asistan_sorun('gunluk', 'Bugünkü ' . (int) $s['daily'] . ' mesajlık sınır doldu; asistan gece yarısına kadar ziyaretçilere "şu an yanıt veremiyorum" diyor. Sınırı Emlak → Müşteri asistanı ekranından yükseltebilirsiniz.', $ctx, DAY_IN_SECONDS);
        return new WP_Error('ec_too_many', 'busy', ['status' => 429]);
    }
    set_transient($day, (int) get_transient($day) + 1, DAY_IN_SECONDS);

    $sayfa = '';
    if ($listing_id && ($li = ec_listing_get($listing_id, $lang))) {
        $sayfa = "\n\nCURRENT PAGE: the visitor is viewing listing #{$li['id']} \"{$li['title']}\" ({$li['url']}).";
    }
    $system = [
        ['type' => 'text', 'text' => ec_asistan_yonerge($lang), 'cache_control' => ['type' => 'ephemeral']],
        ['type' => 'text', 'text' => 'Today: ' . wp_date('Y-m-d') . '.' . $sayfa],
    ];
    $uye = ec_asistan_uye();
    $tools = ec_asistan_araclar((bool) $uye);
    if ($uye) {
        $system[1]['text'] .= "\nThe person chatting is a logged-in AdaCasa member who can add listings. If they want to add a new listing, do not offer the agent contact form: use start_listing once they have described the property.";
    }
    $ilan = null;
    $cards = [];
    $form = null;
    $reply = '';
    for ($tur = 0; $tur < 5; $tur++) {
        $res = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 40,
            'headers' => ['content-type' => 'application/json', 'x-api-key' => ec_ai_settings()['key'], 'anthropic-version' => '2026-10-21'],
            'body' => wp_json_encode([
                'model' => (string) apply_filters('ec_asistan_model', $s['model']),
                'max_tokens' => 2500,
                'system' => $system,
                'tools' => $tools,
                'messages' => $msgs,
            ]),
        ]);
        if (is_wp_error($res)) {
            ec_asistan_sorun('api', 'Bağlantı hatası: ' . $res->get_error_message() . "\nZiyaretçiye \"şu an yanıt veremiyorum\" gösterildi.", $ctx);
            return new WP_Error('ec_ai_http', 'busy', ['status' => 503]);
        }
        $j = json_decode((string) wp_remote_retrieve_body($res), true);
        if ((int) wp_remote_retrieve_response_code($res) !== 200 || !is_array($j)) {
            $kod = (int) wp_remote_retrieve_response_code($res);
            update_option('ec_asistan_son_hata', wp_date('Y-m-d H:i') . ' ' . substr((string) wp_remote_retrieve_body($res), 0, 300), false);
            $neden = ['401' => 'API anahtarı geçersiz', '403' => 'API anahtarının yetkisi yok', '429' => 'Yapay zekâ servisinde kota/hız sınırı', '529' => 'Yapay zekâ servisi aşırı yoğun'][(string) $kod] ?? ($kod >= 500 ? 'Yapay zekâ servisinde geçici arıza' : 'Beklenmeyen yanıt');
            $msg = is_array($j) ? (string) ($j['error']['message'] ?? '') : '';
            ec_asistan_sorun('api', "$neden (HTTP $kod)" . ($msg ? "\n" . mb_substr($msg, 0, 200) : '') . "\nZiyaretçiye \"şu an yanıt veremiyorum\" gösterildi.", $ctx);
            return new WP_Error('ec_ai_api', 'busy', ['status' => 503]);
        }
        $content = (array) ($j['content'] ?? []);
        $results = [];
        $text = '';
        foreach ($content as $b) {
            if (($b['type'] ?? '') === 'text') {
                $text .= $b['text'];
            } elseif (($b['type'] ?? '') === 'tool_use' && $b['name'] === 'start_listing' && $uye) {
                $ilan = trim((string) ($b['input']['description'] ?? ''));
            } elseif (($b['type'] ?? '') === 'tool_use') {
                [$out, $k] = ec_asistan_arac_calistir((string) $b['name'], (array) ($b['input'] ?? []), $lang, $form, $ctx);
                if ($k) {
                    $cards = $k; // son aramanın kartları
                }
                $results[] = ['type' => 'tool_result', 'tool_use_id' => $b['id'], 'content' => $out];
            }
        }
        if ($ilan !== null && $ilan !== '') { // ilan hazırlama İlan Asistanı'na devredilir (tarayıcı gönderir)
            $reply = ec_la_t('preparing', $lang);
            break;
        }
        if (($j['stop_reason'] ?? '') !== 'tool_use' || !$results) {
            $reply = trim($text);
            break;
        }
        foreach ($content as &$cb) {
            if (($cb['type'] ?? '') === 'tool_use') {
                $cb['input'] = (object) ($cb['input'] ?? []); // boş {} dizi olarak geri gitmesin
            }
        }
        unset($cb);
        $msgs[] = ['role' => 'assistant', 'content' => $content];
        $msgs[] = ['role' => 'user', 'content' => $results];
        $reply = trim($text);
    }
    ec_asistan_sayac('mesaj');
    if ($reply === '' && !$form) {
        ec_asistan_sorun('bos', 'Yapay zekâ ' . ($tur >= 5 ? 'araç döngüsünü bitiremedi' : 'boş yanıt verdi') . '; ziyaretçi yalnız "…" gördü.', $ctx);
        $reply = '…';
    }
    $reply = ec_asistan_duz_metin(str_ireplace(['Koçanı', 'koçanı'], ['Koçan', 'koçan'], $reply));
    return ['reply' => $reply, 'cards' => array_slice($cards, 0, 5), 'form' => $form, 'listing' => $ilan ?: null];
}

/* ------------------------------------------------------------------ iletişim formu */

/** @return true|WP_Error */
function ec_asistan_iletisim(array $in)
{
    $topic = in_array($in['topic'] ?? '', ['listing', 'search', 'agent', 'other'], true) ? $in['topic'] : 'other';
    $lang = in_array($in['lang'] ?? '', EC_LANGS, true) ? $in['lang'] : 'tr';
    $note = mb_substr(ec_clean_textarea((string) ($in['note'] ?? '')), 0, 800);
    $etiket = '🤖 Site asistanı üzerinden';
    if ($topic === 'listing' && !empty($in['listing_id'])) {
        $in['message'] = $etiket . ($note ? ":\n" . $note : '');
        $r = ec_lead_create($in, ['listing_id' => (int) $in['listing_id']]);
    } elseif ($topic === 'search') {
        $in['message'] = $etiket . ($note ? ":\n" . $note : '');
        $in['ai_q'] = mb_substr($note, 0, 300);
        $in['contact'] = $in['contact'] ?? 'whatsapp';
        $r = ec_request_create($in);
    } else {
        if (!empty($in['website'])) {
            return new WP_Error('ec_spam', 'Gönderilemedi', ['status' => 400]);
        }
        $name = mb_substr(sanitize_text_field((string) ($in['name'] ?? '')), 0, 120);
        $phone = mb_substr(preg_replace('/[^0-9+ ()-]/', '', (string) ($in['phone'] ?? '')), 0, 40);
        $email = sanitize_email((string) ($in['email'] ?? ''));
        $err = [];
        if ($name === '') {
            $err['name'] = 'zorunlu';
        }
        if (strlen(preg_replace('/\D/', '', $phone)) < 7) {
            $err['phone'] = 'zorunlu';
        }
        if (empty($in['consent'])) {
            $err['consent'] = 'zorunlu';
        }
        if ($err) {
            return new WP_Error('ec_invalid', 'Eksik bilgi', ['status' => 400, 'fields' => $err]);
        }
        if (function_exists('ec_turnstile_keys') && ec_turnstile_keys()['site'] && !ec_turnstile_verify($in['cf-turnstile-response'] ?? null)) {
            return new WP_Error('ec_captcha', 'Doğrulama başarısız', ['status' => 400, 'fields' => ['captcha' => 'captcha']]);
        }
        if (ec_rate_limited('asistan_form', 4, DAY_IN_SECONDS)) {
            return new WP_Error('ec_too_many', 'too_many', ['status' => 429]);
        }
        $baslik = $topic === 'agent' ? '🏢 Emlakçı / firma ilgisi' : '💬 Asistan: insan desteği istendi';
        ec_notify_admin("$baslik ($etiket)\n\nAd: $name\nTelefon: $phone\n" . ($email ? "E-posta: $email\n" : '') . 'Dil: ' . strtoupper($lang) . ($note ? "\n\n$note" : ''));
        $r = true;
    }
    if (is_wp_error($r)) {
        $d = $r->get_error_data();
        $durum = is_array($d) ? (int) ($d['status'] ?? 0) : 0;
        if (!in_array($r->get_error_code(), ['ec_invalid', 'ec_captcha', 'ec_spam', 'ec_too_many'], true) && $durum !== 400 && $durum !== 429) {
            ec_asistan_sorun('form', "Ziyaretçi \"Size ulaşalım\" formunu gönderdi ama talep kaydedilemedi.\nKonu: $topic\nHata: " . $r->get_error_code() . ' ' . $r->get_error_message() . "\nZiyaretçi geri dönüş bekliyor olabilir; panelde talep görünmüyorsa WhatsApp hattını kontrol edin.", ['lang' => $lang, 'page' => ec_asistan_sayfa($in['page'] ?? ''), 'listing_id' => (int) ($in['listing_id'] ?? 0)], 600);
        }
        return $r;
    }
    ec_asistan_sayac('form_' . $topic);
    return true;
}

/* ------------------------------------------------------------------ REST */

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/assistant', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $in = $r->get_json_params() ?: [];
            $lang = in_array($in['lang'] ?? '', EC_LANGS, true) ? $in['lang'] : 'tr';
            $out = ec_asistan_sohbet(is_array($in['messages'] ?? null) ? $in['messages'] : [], $lang, (int) ($in['listing_id'] ?? 0), ec_asistan_sayfa($in['page'] ?? ''));
            return is_wp_error($out) ? $out : rest_ensure_response($out);
        },
    ]);
    // 1.51.0 sesli mesaj: tarayıcı kısa ses kaydını gönderir → Cloudflare Whisper ile yazıya çevrilir (ses saklanmaz)
    register_rest_route(EC_NS, '/assistant/voice', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $lang = in_array($r->get_param('lang'), EC_LANGS, true) ? $r->get_param('lang') : 'tr';
            if (!ec_asistan_acik() || !function_exists('ec_voice_transcribe')) {
                return new WP_Error('ec_voice_off', ec_voice_msg('off', $lang), ['status' => 503]);
            }
            $audio = (string) $r->get_body();
            if (strlen($audio) > EC_VOICE_MAX_BYTES) {
                return new WP_Error('ec_voice_size', ec_voice_msg('size', $lang), ['status' => 413]);
            }
            if (strlen($audio) < 1500) {
                return new WP_Error('ec_voice_empty', ec_voice_msg('empty', $lang), ['status' => 422]);
            }
            if (ec_rate_limited('asistan_ses', 20, HOUR_IN_SECONDS)) {
                return new WP_Error('ec_too_many', ec_voice_msg('many', $lang), ['status' => 429]);
            }
            $text = ec_voice_transcribe($audio, $lang, 600, false);
            unset($audio);
            if (is_wp_error($text)) {
                return $text;
            }
            ec_asistan_sayac('ses');
            return rest_ensure_response(['text' => $text]);
        },
    ]);
    // Tarayıcı yanıt alamadığında (ağ hatası, sunucu hatası, bozuk yanıt) haber verir; sunucuda PHP hatası olsa da çalışır
    register_rest_route(EC_NS, '/assistant/report', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $in = $r->get_json_params() ?: [];
            if (!ec_asistan_acik() || ec_rate_limited('asistan_istemci', 6, HOUR_IN_SECONDS)) {
                return ['ok' => true];
            }
            $st = max(0, min(999, (int) ($in['status'] ?? 0)));
            $ne = in_array($in['where'] ?? '', ['chat', 'form'], true) ? $in['where'] : 'chat';
            $acik = $st === 0 ? 'Sunucuya ulaşılamadı ya da yanıt okunamadı (ziyaretçinin interneti kopmuş olabilir)' : "Sunucu HTTP $st döndü";
            if ($st >= 500 || $st === 0) {
                $lang = in_array($in['lang'] ?? '', EC_LANGS, true) ? $in['lang'] : 'tr';
                ec_asistan_sorun('istemci:' . $ne . $st, $acik . ($ne === 'form' ? ' — "Size ulaşalım" formu gönderilirken.' : ' — sohbet mesajı gönderilirken.') . "\nTek seferlik ağ kopması olabilir; tekrar ederse siteyi kontrol edin.", ['lang' => $lang, 'page' => ec_asistan_sayfa($in['page'] ?? ''), 'listing_id' => (int) ($in['listing_id'] ?? 0)], $st === 0 ? 3 * HOUR_IN_SECONDS : 1800);
            }
            return ['ok' => true];
        },
    ]);
    register_rest_route(EC_NS, '/assistant/contact', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $out = ec_asistan_iletisim($r->get_json_params() ?: $r->get_body_params());
            return is_wp_error($out) ? $out : ['ok' => true];
        },
    ]);
});

/* ------------------------------------------------------------------ ön yüz */

add_action('wp_enqueue_scripts', function () {
    if (!ec_asistan_acik() || is_admin() || !function_exists('ec_lang')) {
        return;
    }
    $page = function_exists('ec_page') ? ec_page() : '';
    if (in_array($page, ['panel', 'review', 'login', 'register', 'verify', 'add'], true) || ec_request_office_slug()) {
        return; // üye ekranlarında ve ofis alt alan adlarında gösterme
    }
    $lang = ec_lang();
    $c = (array) get_option('ec_contact', []);
    $ts = function_exists('ec_turnstile_keys') ? ec_turnstile_keys()['site'] : '';
    $v = EC_VERSION;
    wp_enqueue_style('ec-asistan', plugins_url('assets/asistan.css', EC_FILE), [], $v);
    // 21.12 hız: sohbet stili ayrı dosya olarak ilk görüntüyü bekletmesin; küçük olduğu için sayfaya gömülür
    // (geç yüklenince ilan sayfasındaki asistan düğmesi yer değiştirip sayfayı kaydırıyordu)
    $css = (string) @file_get_contents(EC_DIR . '/assets/asistan.css');
    if ($css !== '') {
        wp_dequeue_style('ec-asistan');
        wp_register_style('ec-asistan-i', false, [], $v);
        wp_enqueue_style('ec-asistan-i');
        wp_add_inline_style('ec-asistan-i', preg_replace(['~/\*.*?\*/~s', '~\s*\n\s*~'], ['', ''], $css));
    }
    wp_enqueue_script('ec-asistan', plugins_url('assets/asistan.js', EC_FILE), [], $v, ['strategy' => 'defer', 'in_footer' => true]);
    wp_localize_script('ec-asistan', 'EC_ASISTAN', [
        'api' => rest_url(EC_NS . '/assistant'),
        'lang' => $lang,
        'site' => get_bloginfo('name'),
        'wa' => preg_replace('/\D/', '', (string) ($c['whatsapp'] ?? '')),
        'privacy' => function_exists('ec_url_legal') ? ec_url_legal('privacy', in_array($lang, ['tr', 'en', 'ru', 'de', 'ar'], true) ? $lang : 'en') : '',
        'turnstile' => $ts,
        'listing' => $page === 'listing' ? (int) get_query_var('ec_id') : 0,
        'audio' => is_file(EC_DIR . '/assets/ses/asistan-tanitim-' . $lang . '.mp3') ? plugins_url('assets/ses/asistan-tanitim-' . $lang . '.mp3', EC_FILE) . '?v=3' : '',
        'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '',
        'uye' => ec_asistan_uye() ? 1 : 0,
        'la' => rest_url(EC_NS . '/me/assistant'),
        'laPanel' => function_exists('ec_url_section') ? add_query_arg('bolum', 'asistan', ec_url_section('panel', $lang)) : '',
        'add' => function_exists('ec_url_section') ? (ec_current_agent() ? add_query_arg('bolum', 'ilan', ec_url_section('panel', $lang)) : ec_url_section('add', $lang)) : '',
    ]);
});

/* ------------------------------------------------------------------ yönetim */

add_action('admin_menu', function () {
    add_submenu_page('ec-listings', 'Müşteri asistanı', 'Müşteri asistanı', 'manage_options', 'ec-asistan', 'ec_admin_asistan');
}, 30);

function ec_admin_asistan(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['ec_asistan_kaydet']) && check_admin_referer('ec_asistan')) {
        update_option('ec_asistan', [
            'on' => empty($_POST['on']) ? 0 : 1,
            'model' => in_array($_POST['model'] ?? '', ['claude-haiku-5-5', 'claude-sonnet-5-5'], true) ? $_POST['model'] : 'claude-haiku-5-5',
            'daily' => max(50, min(5000, (int) ($_POST['daily'] ?? 800))),
            'hourly' => max(5, min(200, (int) ($_POST['hourly'] ?? 40))),
        ]);
        echo '<div class="notice notice-success"><p>Kaydedildi.</p></div>';
    }
    $s = ec_asistan_ayar();
    $sayac = array_reverse((array) get_option('ec_asistan_sayac', []), true);
    $keyOk = ec_ai_settings()['key'] !== '';
    ?>
    <div class="wrap">
      <h1>Müşteri asistanı (yapay zekâ)</h1>
      <p>Sitenin sağ altında sohbet balonu. Ziyaretçinin sorusunu yanıtlar, ilan arar, masrafları anlatır; gerekirse "Size ulaşalım" formuyla talebi ilan sahibine, emlakçılara ya da size iletir. Sohbet metinleri saklanmaz.</p>
      <?php if (!$keyOk) : ?><div class="notice notice-warning inline"><p>Yapay zekâ anahtarı girilmemiş (Emlak → Ayarlar → Yapay zekâ). Anahtar olmadan balon görünmez.</p></div><?php endif; ?>
      <form method="post"><?php wp_nonce_field('ec_asistan'); ?>
        <table class="form-table">
          <tr><th>Durum</th><td><label><input type="checkbox" name="on" value="1" <?php checked($s['on']); ?>> Asistan açık</label></td></tr>
          <tr><th>Model</th><td><select name="model">
            <option value="claude-haiku-5-5" <?php selected($s['model'], 'claude-haiku-5-5'); ?>>Claude Haiku (hızlı, ekonomik — önerilen)</option>
            <option value="claude-sonnet-5-5" <?php selected($s['model'], 'claude-sonnet-5-5'); ?>>Claude Sonnet (daha ayrıntılı, daha pahalı)</option>
          </select></td></tr>
          <tr><th>Günlük üst sınır</th><td><input type="number" name="daily" value="<?php echo (int) $s['daily']; ?>" min="50" max="5000"> mesaj (sitenin tamamı; maliyet kontrolü)</td></tr>
          <tr><th>Kişi başı saatlik</th><td><input type="number" name="hourly" value="<?php echo (int) $s['hourly']; ?>" min="5" max="200"> mesaj</td></tr>
        </table>
        <p><button class="button button-primary" name="ec_asistan_kaydet" value="1">Kaydet</button></p>
      </form>
      <h2>Son günler</h2>
      <table class="widefat striped" style="max-width:640px"><thead><tr><th>Gün</th><th>Mesaj</th><th>İlan talebi</th><th>Emlak talebi</th><th>Emlakçı</th><th>Diğer</th></tr></thead><tbody>
      <?php foreach (array_slice($sayac, 0, 14, true) as $d => $n) : ?>
        <tr><td><?php echo esc_html($d); ?></td><td><?php echo (int) ($n['mesaj'] ?? 0); ?></td><td><?php echo (int) ($n['form_listing'] ?? 0); ?></td><td><?php echo (int) ($n['form_search'] ?? 0); ?></td><td><?php echo (int) ($n['form_agent'] ?? 0); ?></td><td><?php echo (int) ($n['form_other'] ?? 0); ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$sayac) : ?><tr><td colspan="6">Henüz kullanım yok.</td></tr><?php endif; ?>
      </tbody></table>
      <?php if ($e = get_option('ec_asistan_son_sorun')) : ?><p><small>Son Telegram sorun bildirimi: <?php echo esc_html($e); ?></small></p><?php endif; ?>
      <?php if ($e = get_option('ec_asistan_son_hata')) : ?><p><small>Son hata: <?php echo esc_html($e); ?></small></p><?php endif; ?>
    </div>
    <?php
}
