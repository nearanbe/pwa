<?php
/**
 * CRM Pro (1.28, Premium paketi ve kurucu üyeler): Panelim → "CRM Pro".
 *
 * - Satış panosu: aşamalar arasında sürükle-bırak, müşteri başına tahmini işlem tutarı + komisyon, sütun toplamları.
 * - Müşteri geçmişi (crm_events): arama, WhatsApp, e-posta, gezi, teklif, not, görev; "X gündür aranmadı" uyarısı.
 * - Görevler: zamanı gelince anlık bildirim / Telegram (✅ Yapıldı düğmesiyle); her sabah günlük özet.
 * - Akıllı eşleştirme: müşterinin aradığı (criteria, arama filtreleriyle aynı biçim) → yeni yayına giren uygun ilanlar
 *   saatlik bulunur (crm_matches), emlakçıya bildirilir, müşterinin dilinde hazır WhatsApp mesajıyla tek dokunuşla gönderilir.
 *   İlan sayfasından gelen talepte kriter, sorulan ilandan otomatik çıkarılır (benzer ilanlar).
 * - Ofis: ekibin tüm müşterileri tek panoda, danışmana atama, yeni talepleri sırayla dağıtma, danışman karşılaştırması.
 * - Raporlar (huni, kaynak, kazanılan tutar, ilk dönüş süresi) ve CSV (Excel) dışa aktarma.
 * - Yapay zekâ: Telegram'dan yazı/ses ile müşteri kaydı (telefon ve e-posta yapay zekâya gönderilmez, yerelde ayrılır),
 *   müşteriye mesaj taslağı (yalnız ad, dil, aşama, kriter ve ilan başlıkları gönderilir).
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_CRM_STALE_DAYS = 7;

/* ================= Yetki ve kapsam ================= */

/** Üye CRM Pro kullanabilir mi? Premium (sosyal medya özelliği olan paket), kurucu üye, muaf hesap ya da Premium ofisin ekibi. */
function ec_crm_pro(?array $agent): bool
{
    if (!$agent || !in_array($agent['status'], ['active', 'pending'], true)) {
        return false;
    }
    if (function_exists('ec_paid_listing_on') && !ec_paid_listing_on()) {
        return (bool) apply_filters('ec_crm_pro', true, $agent);
    }
    $muaf = array_map('intval', (array) get_option('ec_paket_muaf', []));
    $ok = in_array((int) $agent['id'], $muaf, true) || (bool) ec_subscription_for((int) $agent['id'], 'social');
    if (!$ok && ($p = ec_team_parent($agent))) {
        $ok = in_array((int) $p['id'], $muaf, true) || (bool) ec_subscription_for((int) $p['id'], 'social');
    }
    return (bool) apply_filters('ec_crm_pro', $ok, $agent);
}

/** Üyenin görebildiği müşterilerin sahipleri: kendisi + (ofisse) ekibi */
function ec_crm_scope(array $agent): array
{
    $ids = [(int) $agent['id']];
    if (function_exists('ec_team_can_lead') && ec_team_can_lead($agent)) {
        foreach (ec_team_members((int) $agent['id']) as $m) {
            if (in_array($m['status'], ['active', 'pending'], true)) {
                $ids[] = (int) $m['id'];
            }
        }
    }
    return $ids;
}

function ec_crm_lead_row(int $id, array $agent): ?array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('leads') . " WHERE id = %d AND agent_id IN ($in) AND status <> 'spam'", $id), ARRAY_A);
    return $r ?: null;
}

/* ================= Yardımcılar ================= */

function ec_crm_sources(): array
{
    return [
        'message' => ['İlan / proje mesajı', 'Listing message', 'Сообщение по объекту'],
        'video' => ['Görüntülü gezi talebi', 'Video tour request', 'Запрос видеотура'],
        'request' => ['Emlak talebi (AdaCasa)', 'Property request (AdaCasa)', 'Запрос (AdaCasa)'],
        'manual' => ['Elle eklendi', 'Added manually', 'Добавлен вручную'],
        'telegram' => ['Telegram', 'Telegram', 'Telegram'],
    ];
}

function ec_crm_source_key(array $r): string
{
    if (($r['source'] ?? '') === 'telegram') {
        return 'telegram';
    }
    $k = (string) ($r['kind'] ?? 'message');
    return isset(ec_crm_sources()[$k]) ? $k : 'message';
}

/** Aşamaların (kazanma) olasılığı — ağırlıklı tahmin için */
function ec_crm_stage_prob(): array
{
    return ['new' => 10, 'contacted' => 20, 'viewing' => 40, 'offer' => 70, 'won' => 100, 'lost' => 0];
}

function ec_crm_event_types(): array
{
    return [
        'call' => ['📞', 'Arama', 'Call', 'Звонок'],
        'wa' => ['💬', 'WhatsApp', 'WhatsApp', 'WhatsApp'],
        'email' => ['✉️', 'E-posta', 'Email', 'Письмо'],
        'viewing' => ['🏠', 'Gezi / görüşme', 'Viewing / meeting', 'Показ / встреча'],
        'offer' => ['🤝', 'Teklif', 'Offer', 'Предложение'],
        'note' => ['📝', 'Not', 'Note', 'Заметка'],
        'task' => ['⏰', 'Görev', 'Task', 'Задача'],
        'stage' => ['➡️', 'Aşama', 'Stage', 'Этап'],
        'match' => ['🔔', 'İlan gönderildi', 'Listing sent', 'Объект отправлен'],
        'system' => ['ℹ️', 'Sistem', 'System', 'Система'],
    ];
}

function ec_crm_money(?float $v, ?string $cur): string
{
    if ($v === null) {
        return '';
    }
    $sym = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'][$cur ?: 'GBP'] ?? '';
    return $sym . number_format($v, 0, ',', '.') . ($sym ? '' : ' ' . $cur);
}

function ec_crm_local(?string $utc, string $fmt = 'd.m.Y H:i'): string
{
    return $utc ? get_date_from_gmt($utc, $fmt) : '';
}

/** Sayı: 150000, "150.000", "1.250,50", "85,5", "£150k" yok → null */
function ec_crm_num($v): ?float
{
    if ($v === null || $v === '' || is_bool($v)) {
        return null;
    }
    if (is_int($v) || is_float($v)) {
        return (float) $v;
    }
    $s = preg_replace('/[^\d.,]/', '', (string) $v);
    if ($s === '') {
        return null;
    }
    if (str_contains($s, ',') && str_contains($s, '.')) {
        $s = strrpos($s, ',') > strrpos($s, '.') ? str_replace(['.', ','], ['', '.'], $s) : str_replace(',', '', $s);
    } elseif (str_contains($s, ',')) {
        $s = preg_match('/^\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
        $s = str_replace('.', '', $s);
    }
    return is_numeric($s) ? (float) $s : null;
}

/** Telefonun son 9 hanesi (eşleştirme için) */
function ec_crm_phone_key(?string $p): string
{
    $d = preg_replace('/\D/', '', (string) $p);
    return strlen($d) >= 7 ? substr($d, -9) : '';
}

/** Kriter: arama filtreleriyle aynı biçim (ec_listing_search). Yalnız "mode" varsa boş sayılır. */
function ec_crm_criteria_clean($c): array
{
    if (is_string($c)) {
        $c = json_decode($c, true);
    }
    if (!is_array($c) || !$c) {
        return [];
    }
    $auto = !empty($c['auto']);
    $own = !empty($c['own']);
    $out = ec_ai_search_clean($c);
    unset($out['q']);
    if (count($out) <= 1) {
        return [];
    }
    if ($auto) {
        $out['auto'] = 1;
    }
    if ($own) {
        $out['own'] = 1; // yalnız kendi (ofis) portföyümden eşleştir
    }
    return $out;
}

function ec_crm_criteria_text(array $c, string $lang = 'tr'): string
{
    if (!$c) {
        return '';
    }
    if ($lang === 'tr' && function_exists('ec_request_filters_text')) {
        return ec_request_filters_text($c);
    }
    $out = [];
    $modes = ['sale' => ['Satılık', 'For sale', 'Продажа'], 'rent' => ['Kiralık', 'For rent', 'Аренда'], 'daily' => ['Günlük', 'Holiday rental', 'Посуточно']];
    if (!empty($c['mode'])) {
        $out[] = ec_i18n_pick($modes[$c['mode']] ?? $modes['sale'], $lang);
    }
    if (!empty($c['city'])) {
        $out[] = ec_city_name($c['city'], $lang) . (!empty($c['district']) ? ' / ' . $c['district'] : '');
    }
    if (!empty($c['subtype']) && !empty($c['ptype'])) {
        $out[] = ec_subtype_name($c['ptype'], $c['subtype'], $lang);
    } elseif (!empty($c['ptype'])) {
        $out[] = ec_type_name($c['ptype'], $lang);
    }
    if (!empty($c['rooms'])) {
        $out[] = implode(', ', (array) $c['rooms']);
    }
    if (!empty($c['min']) || !empty($c['max'])) {
        $cur = $c['currency'] ?? 'GBP';
        $mn = !empty($c['min']) ? ec_crm_money((float) $c['min'], $cur) : '';
        $mx = !empty($c['max']) ? ec_crm_money((float) $c['max'], $cur) : '';
        $out[] = $mn && $mx ? $mn . ' – ' . $mx : ($mx ? '≤ ' . $mx : '≥ ' . $mn);
    }
    return implode(' · ', $out);
}

/** Bildirim: önce anlık bildirim, yoksa (ya da $both) Telegram; ikisi de yoksa e-posta */
function ec_crm_notify(int $agent_id, string $title, string $body, string $url, array $buttons = [], bool $both = false, string $tag = ''): void
{
    $pushed = function_exists('ec_push_agent') ? ec_push_agent($agent_id, ['title' => $title, 'body' => mb_substr($body, 0, 180), 'url' => $url, 'tag' => $tag ?: 'ec-crm-' . md5($title)]) : 0;
    if ($pushed && !$both) {
        return;
    }
    $a = ec_agent($agent_id);
    if (!$a) {
        return;
    }
    $tg = ec_notify_tg($a, '<b>' . ec_tg_esc($title) . "</b>\n" . ec_tg_esc($body) . ($url ? "\n" . $url : ''), $buttons);
    ec_notify_backup($a, $pushed > 0 || $tg, $title, $body, $url);
}

function ec_crm_panel_url(int $lead_id = 0, string $view = ''): string
{
    $q = ['bolum' => 'crm'];
    $u = add_query_arg($q, ec_url_section('panel', 'tr'));
    if ($lead_id) {
        $u .= '#m' . $lead_id;
    } elseif ($view) {
        $u .= '#' . $view;
    }
    return $u;
}

/* ================= Olaylar (geçmiş + görevler) ================= */

function ec_crm_event_add(array $lead, int $by, string $type, string $body = '', ?string $due_utc = null): int
{
    global $wpdb;
    if (!isset(ec_crm_event_types()[$type])) {
        $type = 'note';
    }
    $wpdb->insert(ec_table('crm_events'), [
        'lead_id' => (int) $lead['id'], 'agent_id' => $by, 'type' => $type,
        'body' => mb_substr(ec_clean_textarea($body), 0, 2000), 'due_at' => $due_utc,
        'created_at' => ec_now(),
    ]);
    $id = (int) $wpdb->insert_id;
    if (in_array($type, ['call', 'wa', 'email', 'viewing', 'offer', 'match'], true)) {
        $d = ['last_contact' => ec_now()];
        if (empty($lead['first_contact'])) {
            $d['first_contact'] = ec_now();
        }
        if ($lead['status'] === 'new') {
            $d['status'] = 'read';
        }
        $wpdb->update(ec_table('leads'), $d, ['id' => $lead['id']]);
        // İlk temas: "Yeni" aşamasındaki müşteri kendiliğinden "Arandı"ya geçer
        $to = ['viewing' => 'viewing', 'offer' => 'offer'][$type] ?? 'contacted';
        $order = array_keys(ec_crm_stages());
        if (array_search($to, $order, true) > array_search($lead['stage'], $order, true) && !in_array($lead['stage'], ['won', 'lost'], true)) {
            ec_crm_set_stage(array_merge($lead, $d), $to, $by);
        }
    }
    return $id;
}

function ec_crm_set_stage(array $lead, string $stage, int $by): void
{
    global $wpdb;
    if (!isset(ec_crm_stages()[$stage]) || $lead['stage'] === $stage) {
        return;
    }
    $d = ['stage' => $stage, 'stage_at' => ec_now()];
    if ($lead['status'] === 'new') {
        $d['status'] = 'read';
    }
    if (in_array($stage, ['won', 'lost'], true)) {
        $d['status'] = 'done';
    } elseif ($lead['status'] === 'done') {
        $d['status'] = 'read';
    }
    if ($stage !== 'new' && empty($lead['first_contact'])) {
        $d['first_contact'] = ec_now();
    }
    $wpdb->update(ec_table('leads'), $d, ['id' => $lead['id']]);
    $s = ec_crm_stages();
    $wpdb->insert(ec_table('crm_events'), [
        'lead_id' => (int) $lead['id'], 'agent_id' => $by, 'type' => 'stage',
        'body' => ($s[$lead['stage']][0] ?? $lead['stage']) . ' → ' . $s[$stage][0], 'created_at' => ec_now(),
    ]);
}

function ec_crm_event_present(array $e, array $names = []): array
{
    $t = ec_crm_event_types()[$e['type']] ?? ec_crm_event_types()['note'];
    return [
        'id' => (int) $e['id'], 'type' => $e['type'], 'icon' => $t[0], 'body' => (string) $e['body'],
        'at' => ec_crm_local($e['created_at']), 'due' => ec_crm_local($e['due_at']), 'due_in' => $e['due_at'] ? ec_crm_local($e['due_at'], 'Y-m-d\TH:i') : '',
        'done' => !empty($e['done_at']), 'overdue' => $e['due_at'] && empty($e['done_at']) && strtotime($e['due_at'] . ' UTC') < time(),
        'by' => $names[(int) $e['agent_id']] ?? '',
    ];
}

/* ================= Pano verisi ================= */

function ec_crm_names(array $ids): array
{
    global $wpdb;
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids) {
        return [];
    }
    $out = [];
    foreach ($wpdb->get_results('SELECT id, name FROM ' . ec_table('agents') . ' WHERE id IN (' . implode(',', array_unique($ids)) . ')', ARRAY_A) as $a) {
        $out[(int) $a['id']] = $a['name'];
    }
    return $out;
}

/** Müşteri satırlarını panoya hazırlar (ilan/proje bilgisi, sıradaki görev, yeni eşleşme sayısı toplu çekilir) */
function ec_crm_present_many(array $rows, string $lang, array $agent): array
{
    global $wpdb;
    if (!$rows) {
        return [];
    }
    $ids = array_map(fn($r) => (int) $r['id'], $rows);
    $in = implode(',', $ids);
    $tasks = [];
    foreach ($wpdb->get_results('SELECT lead_id, MIN(due_at) d, COUNT(*) n FROM ' . ec_table('crm_events') . " WHERE type = 'task' AND done_at IS NULL AND lead_id IN ($in) GROUP BY lead_id", ARRAY_A) as $t) {
        $tasks[(int) $t['lead_id']] = $t;
    }
    $taskText = [];
    if ($tasks) {
        foreach ($wpdb->get_results('SELECT lead_id, body, due_at FROM ' . ec_table('crm_events') . " WHERE type = 'task' AND done_at IS NULL AND lead_id IN ($in) ORDER BY due_at IS NULL, due_at ASC", ARRAY_A) as $t) {
            $taskText[(int) $t['lead_id']] ??= $t['body'];
        }
    }
    $matches = [];
    foreach ($wpdb->get_results('SELECT lead_id, COUNT(*) n FROM ' . ec_table('crm_matches') . " WHERE hidden = 0 AND sent_at IS NULL AND lead_id IN ($in) GROUP BY lead_id", ARRAY_A) as $m) {
        $matches[(int) $m['lead_id']] = (int) $m['n'];
    }
    $lids = array_unique(array_filter(array_map(fn($r) => (int) $r['listing_id'], $rows)));
    $lmap = [];
    if ($lids) {
        $lrows = $wpdb->get_results('SELECT * FROM ' . ec_table('listings') . ' WHERE id IN (' . implode(',', $lids) . ')', ARRAY_A);
        foreach (ec_listings_present($lrows, $lang) as $it) {
            $lmap[$it['id']] = ['type' => 'listing', 'id' => $it['id'], 'title' => $it['title'], 'url' => $it['url'], 'price' => ec_crm_money($it['price'], $it['currency'])];
        }
    }
    $names = ec_crm_names(array_map(fn($r) => (int) $r['agent_id'], $rows));
    $team = count(ec_crm_scope($agent)) > 1;
    $out = [];
    foreach ($rows as $r) {
        $id = (int) $r['id'];
        $about = $lmap[(int) $r['listing_id']] ?? null;
        if (!$about && $r['project_id'] && ($p = ec_project_row((int) $r['project_id']))) {
            $about = ['type' => 'project', 'id' => (int) $p['id'], 'title' => $p['name'], 'url' => ec_project_present($p, $lang)['url'], 'price' => ''];
        }
        $last = $r['last_contact'] ?: null;
        $ref = $last ?: $r['created_at'];
        $idle = (int) floor((time() - strtotime($ref . ' UTC')) / DAY_IN_SECONDS);
        $open = !in_array($r['stage'], ['won', 'lost'], true);
        $crit = ec_crm_criteria_clean((string) $r['criteria']);
        $val = $r['value'] !== null ? (float) $r['value'] : null;
        $pct = $r['commission_pct'] !== null ? (float) $r['commission_pct'] : null;
        $out[] = [
            'id' => $id, 'name' => $r['name'], 'phone' => $r['phone'], 'email' => $r['email'], 'lang' => $r['lang'],
            'stage' => $r['stage'], 'status' => $r['status'], 'source' => ec_crm_source_key($r), 'message' => (string) $r['message'],
            'notes' => (string) $r['notes'], 'follow_in' => $r['follow_at'] ? ec_crm_local($r['follow_at'], 'Y-m-d\TH:i') : '',
            'value' => $val, 'currency' => $r['currency'] ?: 'GBP', 'commission_pct' => $pct,
            'commission' => $val !== null && $pct !== null ? round($val * $pct / 100, 2) : null,
            'value_gbp' => $val !== null ? round(ec_to_gbp($val, $r['currency'] ?: 'GBP'), 2) : 0,
            'tags' => array_values(array_filter(array_map('trim', explode(',', (string) $r['tags'])))),
            'criteria' => $crit, 'criteria_text' => ec_crm_criteria_text($crit, $lang === 'tr' ? 'tr' : $lang),
            'created' => ec_crm_local($r['created_at'], 'd.m.Y'), 'created_ts' => strtotime($r['created_at'] . ' UTC'),
            'last_contact' => ec_crm_local($last, 'd.m.Y'), 'idle_days' => $idle,
            'stale' => $open && $r['stage'] !== 'won' && $idle >= (int) apply_filters('ec_crm_stale_days', EC_CRM_STALE_DAYS, (int) $r['agent_id']),
            'uncontacted' => $open && empty($r['first_contact']) && $r['stage'] === 'new',
            'next_task' => isset($tasks[$id]) ? ['due' => ec_crm_local($tasks[$id]['d']), 'overdue' => $tasks[$id]['d'] && strtotime($tasks[$id]['d'] . ' UTC') < time(), 'n' => (int) $tasks[$id]['n'], 'text' => (string) ($taskText[$id] ?? '')] : null,
            'new_matches' => $matches[$id] ?? 0,
            'about' => $about,
            'agent_id' => (int) $r['agent_id'], 'agent_name' => $team ? ($names[(int) $r['agent_id']] ?? '') : '',
        ];
    }
    return $out;
}

function ec_crm_board(array $agent, string $lang): array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('leads') . " WHERE agent_id IN ($in) AND status <> 'spam' ORDER BY id DESC LIMIT 1500", ARRAY_A);
    $team = [];
    if (count(ec_crm_scope($agent)) > 1) {
        foreach (ec_crm_names(ec_crm_scope($agent)) as $id => $n) {
            $team[] = ['id' => $id, 'name' => $n . ($id === (int) $agent['id'] ? ' (ofis)' : '')];
        }
    }
    $st = [];
    foreach (ec_crm_stages() as $k => $s) {
        $st[] = ['key' => $k, 'name' => ec_i18n_pick($s, $lang), 'prob' => ec_crm_stage_prob()[$k]];
    }
    $src = [];
    foreach (ec_crm_sources() as $k => $s) {
        $src[$k] = ec_i18n_pick($s, $lang);
    }
    return [
        'leads' => ec_crm_present_many($rows, $lang, $agent),
        'stages' => $st, 'sources' => $src, 'team' => $team, 'me' => (int) $agent['id'],
        'is_office' => count(ec_crm_scope($agent)) > 1 || (function_exists('ec_team_can_lead') && ec_team_can_lead($agent)),
        'route_rr' => !empty(((array) get_option('ec_crm_route', []))[(int) $agent['id']]),
        'stale_days' => (int) apply_filters('ec_crm_stale_days', EC_CRM_STALE_DAYS, (int) $agent['id']),
        'export' => add_query_arg(['_wpnonce' => wp_create_nonce('wp_rest')], home_url('/api/v1/me/crm/export')),
    ];
}

/** Tek müşteri: geçmiş + eşleşen ilanlar (müşterinin dilinde hazır WhatsApp mesajıyla) */
function ec_crm_detail(array $lead, string $lang, array $agent): array
{
    global $wpdb;
    $p = ec_crm_present_many([$lead], $lang, $agent)[0];
    $ev = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('crm_events') . ' WHERE lead_id = %d ORDER BY created_at DESC, id DESC LIMIT 300', $lead['id']), ARRAY_A);
    $names = ec_crm_names(array_map(fn($e) => (int) $e['agent_id'], $ev));
    $p['events'] = array_map(fn($e) => ec_crm_event_present($e, $names), $ev);
    $p['matches'] = ec_crm_matches_present((int) $lead['id'], $lead, $agent);
    $p['about_lang'] = $lead['lang'];
    return $p;
}

/* ================= Eşleştirme ================= */

/** İlan sayfasından gelen talep: kriteri sorulan ilandan çıkar (aynı tür, şehir, oda; fiyat ±%25) */
function ec_crm_criteria_from_listing(array $l): array
{
    $c = ['mode' => $l['mode'], 'city' => $l['city'], 'ptype' => $l['ptype'], 'auto' => 1];
    if (!empty($l['subtype'])) {
        $c['subtype'] = $l['subtype'];
    }
    if (!empty($l['rooms']) && $l['ptype'] === 'konut') {
        $c['rooms'] = [$l['rooms']];
    }
    if ((float) $l['price'] > 0) {
        $c['min'] = (int) round((float) $l['price'] * 0.75);
        $c['max'] = (int) round((float) $l['price'] * 1.25);
        $c['currency'] = $l['currency'];
    }
    return ec_crm_criteria_clean($c);
}

/**
 * Yeni eşleşmeleri bulur ve kaydeder. İlk çalışmada (match_at boş) şu an yayında olan en yeni 20 uygun ilan,
 * sonrakilerde son kontrolden sonra yayına girenler.
 * @return int[] yeni eşleşen ilan numaraları
 */
function ec_crm_match_run(array $lead): array
{
    global $wpdb;
    $c = ec_crm_criteria_clean((string) $lead['criteria']);
    $now = ec_now();
    if (!$c) {
        $wpdb->update(ec_table('leads'), ['match_at' => $now], ['id' => $lead['id']]);
        return [];
    }
    $f = $c;
    unset($f['auto'], $f['own']);
    if (!empty($lead['match_at'])) {
        $f['since'] = $lead['match_at'];
    }
    $res = ec_listing_search($f, 'tr', 1, 20);
    $owner = ec_agent((int) $lead['agent_id']);
    $mine = $owner ? ec_crm_scope(($p = ec_team_parent($owner)) ? $p : $owner) : [];
    $new = [];
    foreach ($res['items'] as $it) {
        if ((int) $it['id'] === (int) $lead['listing_id']) {
            continue;
        }
        if (!empty($c['own']) && !in_array((int) $it['agent_id'], $mine, true)) {
            continue;
        }
        $n = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . ec_table('crm_matches') . ' (lead_id, listing_id, created_at) VALUES (%d, %d, %s)', $lead['id'], $it['id'], $now));
        if ($n) {
            $new[] = (int) $it['id'];
        }
    }
    $wpdb->update(ec_table('leads'), ['match_at' => $now], ['id' => $lead['id']]);
    return $new;
}

function ec_crm_share_text(string $lang, string $name, string $title, string $price, string $url): string
{
    $first = trim(explode(' ', trim($name))[0] ?? '');
    $t = [
        'tr' => 'Merhaba %1$s, aradığınız kriterlere uygun bir ilan buldum: %2$s%3$s. Ayrıntılar ve fotoğraflar: %4$s',
        'en' => 'Hello %1$s, I found a property that matches what you are looking for: %2$s%3$s. Details and photos: %4$s',
        'ru' => 'Здравствуйте, %1$s! Нашёл объект по вашим критериям: %2$s%3$s. Подробности и фото: %4$s',
        'de' => 'Hallo %1$s, ich habe eine Immobilie gefunden, die zu Ihrer Suche passt: %2$s%3$s. Details und Fotos: %4$s',
        'ar' => 'مرحباً %1$s، وجدت عقاراً يناسب ما تبحث عنه: %2$s%3$s. التفاصيل والصور: %4$s',
    ];
    return sprintf($t[$lang] ?? $t['en'], $first, $title, $price ? ' – ' . $price : '', $url);
}

function ec_crm_matches_present(int $lead_id, array $lead, array $agent): array
{
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare('SELECT m.*, l.id AS lid FROM ' . ec_table('crm_matches') . ' m JOIN ' . ec_table('listings') . " l ON l.id = m.listing_id AND l.status = 'published' WHERE m.lead_id = %d AND m.hidden = 0 ORDER BY m.sent_at IS NOT NULL, m.created_at DESC LIMIT 40", $lead_id), ARRAY_A);
    if (!$rows) {
        return [];
    }
    $byId = [];
    foreach ($rows as $m) {
        $byId[(int) $m['listing_id']] = $m;
    }
    $lang = in_array($lead['lang'], EC_LANGS, true) ? $lead['lang'] : 'tr';
    $lrows = $wpdb->get_results('SELECT * FROM ' . ec_table('listings') . ' WHERE id IN (' . implode(',', array_keys($byId)) . ')', ARRAY_A);
    $items = [];
    foreach (ec_listings_present($lrows, $lang) as $it) {
        $items[$it['id']] = $it;
    }
    $mine = ec_crm_scope(($p = ec_team_parent($agent)) ? $p : $agent);
    $wa = preg_replace('/\D/', '', (string) $lead['phone']);
    $out = [];
    foreach ($byId as $lid => $m) {
        if (!isset($items[$lid])) {
            continue;
        }
        $it = $items[$lid];
        $price = ec_crm_money($it['price'], $it['currency']) . ($it['mode'] === 'rent' ? ' / ' . ['tr' => 'ay', 'en' => 'month', 'ru' => 'мес.', 'de' => 'Monat', 'ar' => 'شهرياً'][$lang] : '');
        $title = '#' . $lid . ' ' . $it['title'];
        $text = ec_crm_share_text($lang, (string) $lead['name'], $title, $price, $it['url']);
        $out[] = [
            'id' => $lid, 'title' => $it['title'], 'url' => $it['url'], 'price' => $price,
            'place' => $it['city_name'] . ($it['district'] ? ' / ' . $it['district'] : ''), 'rooms' => $it['rooms'],
            'photo' => $it['cover']['small'] ?? ($it['photos'][0]['small'] ?? ''),
            'own' => in_array((int) $it['agent_id'], $mine, true),
            'new' => empty($m['sent_at']), 'sent' => ec_crm_local($m['sent_at'], 'd.m.Y'),
            'wa' => $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode($text) : '', 'text' => $text,
        ];
    }
    return $out;
}

/* ================= Güncelleme ================= */

function ec_crm_pro_update(array $lead, array $agent, array $in)
{
    global $wpdb;
    $by = (int) $agent['id'];
    if (isset($in['stage']) && isset(ec_crm_stages()[$in['stage']])) {
        ec_crm_set_stage($lead, (string) $in['stage'], $by);
        $lead = ec_crm_lead_row((int) $lead['id'], $agent) ?: $lead;
    }
    $basic = array_intersect_key($in, ['notes' => 1, 'follow_at' => 1]);
    if ($basic) {
        ec_crm_update((int) $lead['id'], (int) $lead['agent_id'], $basic);
    }
    $d = [];
    if (array_key_exists('name', $in) && ($n = mb_substr(sanitize_text_field((string) $in['name']), 0, 120)) !== '') {
        $d['name'] = $n;
    }
    if (array_key_exists('phone', $in)) {
        $d['phone'] = mb_substr(preg_replace('/[^0-9+ ()-]/', '', (string) $in['phone']), 0, 40) ?: null;
    }
    if (array_key_exists('email', $in)) {
        $d['email'] = sanitize_email((string) $in['email']) ?: null;
    }
    if (isset($in['lang']) && in_array($in['lang'], EC_LANGS, true)) {
        $d['lang'] = $in['lang'];
    }
    if (array_key_exists('value', $in)) {
        $v = (float) ec_crm_num($in['value']);
        $d['value'] = $v > 0 ? min($v, 999999999999) : null;
    }
    if (isset($in['currency']) && in_array($in['currency'], EC_CURRENCIES, true)) {
        $d['currency'] = $in['currency'];
    }
    if (array_key_exists('commission_pct', $in)) {
        $p = (float) ec_crm_num($in['commission_pct']);
        $d['commission_pct'] = $p > 0 ? min($p, 100) : null;
    }
    if (array_key_exists('tags', $in)) {
        $tags = is_array($in['tags']) ? $in['tags'] : explode(',', (string) $in['tags']);
        $tags = array_slice(array_unique(array_filter(array_map(fn($t) => mb_substr(trim(sanitize_text_field((string) $t)), 0, 30), $tags))), 0, 8);
        $d['tags'] = $tags ? implode(',', $tags) : null;
    }
    $recheck = false;
    if (array_key_exists('criteria', $in)) {
        $c = ec_crm_criteria_clean($in['criteria']);
        $d['criteria'] = $c ? wp_json_encode($c, JSON_UNESCAPED_UNICODE) : '';
        $d['match_at'] = null;
        $recheck = true;
    }
    if ($d) {
        $wpdb->update(ec_table('leads'), $d, ['id' => $lead['id']]);
    }
    if ($recheck) {
        // Kriter değişti: eski ve henüz gönderilmemiş eşleşmeler temizlenir, yeniden aranır
        $wpdb->query($wpdb->prepare('DELETE FROM ' . ec_table('crm_matches') . ' WHERE lead_id = %d AND sent_at IS NULL', $lead['id']));
        ec_crm_match_run(ec_crm_lead_row((int) $lead['id'], $agent));
    }
    return true;
}

function ec_crm_pro_create(array $agent, array $in, string $source = 'manual')
{
    global $wpdb;
    $id = ec_crm_add((int) $agent['id'], $in);
    if (is_wp_error($id)) {
        return $id;
    }
    if ($source !== 'manual') {
        $wpdb->update(ec_table('leads'), ['source' => $source], ['id' => $id]);
    }
    $lead = ec_crm_lead_row($id, $agent);
    $rest = array_intersect_key($in, ['lang' => 1, 'value' => 1, 'currency' => 1, 'commission_pct' => 1, 'tags' => 1, 'criteria' => 1, 'stage' => 1]);
    if ($rest) {
        ec_crm_pro_update($lead, $agent, $rest);
    }
    ec_crm_event_add($lead, (int) $agent['id'], 'system', $source === 'telegram' ? 'Telegram’dan eklendi' : 'Elle eklendi');
    return $id;
}

/** Ofis: müşteriyi danışmana (ya da ofisin kendisine) ata */
function ec_crm_assign(array $lead, array $office, int $to, bool $auto = false)
{
    global $wpdb;
    if (!in_array($to, ec_crm_scope($office), true)) {
        return new WP_Error('ec_forbidden', 'Bu kişi ekibinizde değil', ['status' => 403]);
    }
    if ((int) $lead['agent_id'] === $to) {
        return true;
    }
    $wpdb->update(ec_table('leads'), ['agent_id' => $to, 'assigned_at' => ec_now()], ['id' => $lead['id']]);
    $names = ec_crm_names([$to]);
    ec_crm_event_add($lead, (int) $office['id'], 'system', ($auto ? 'Sırayla dağıtım: ' : 'Atandı: ') . ($names[$to] ?? '#' . $to));
    if ($to !== (int) $office['id']) {
        ec_crm_notify($to, '👤 Size yeni müşteri atandı: ' . $lead['name'], ($lead['phone'] ? '📞 ' . $lead['phone'] . "\n" : '') . mb_substr((string) $lead['message'], 0, 300), ec_crm_panel_url((int) $lead['id']), [], true, 'ec-asg-' . $lead['id']);
    }
    return true;
}

/* ================= Raporlar ================= */

function ec_crm_report(array $agent, int $days, string $lang): array
{
    global $wpdb;
    $scope = ec_crm_scope($agent);
    $in = implode(',', $scope);
    $where = "agent_id IN ($in) AND status <> 'spam'";
    if ($days > 0) {
        $where .= $wpdb->prepare(' AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)', $days);
    }
    $rows = $wpdb->get_results('SELECT id, agent_id, kind, source, stage, value, currency, commission_pct, first_contact, last_contact, created_at FROM ' . ec_table('leads') . " WHERE $where", ARRAY_A);
    $stageKeys = array_keys(ec_crm_stages());
    $prob = ec_crm_stage_prob();
    $blank = fn() => ['leads' => 0, 'contacted' => 0, 'won' => 0, 'lost' => 0, 'won_gbp' => 0.0, 'comm_gbp' => 0.0, 'open_gbp' => 0.0, 'weighted_gbp' => 0.0, 'resp' => [], 'stale' => 0];
    $tot = $blank();
    $per = [];
    $byStage = array_fill_keys($stageKeys, 0);
    $bySrc = array_fill_keys(array_keys(ec_crm_sources()), ['leads' => 0, 'won' => 0]);
    $stale = (int) apply_filters('ec_crm_stale_days', EC_CRM_STALE_DAYS, (int) $agent['id']);
    foreach ($rows as $r) {
        $a = (int) $r['agent_id'];
        $per[$a] ??= $blank();
        $gbp = $r['value'] !== null ? ec_to_gbp((float) $r['value'], $r['currency'] ?: 'GBP') : 0.0;
        $comm = $r['commission_pct'] !== null ? $gbp * (float) $r['commission_pct'] / 100 : 0.0;
        $src = ec_crm_source_key($r);
        $byStage[$r['stage']] = ($byStage[$r['stage']] ?? 0) + 1;
        $bySrc[$src]['leads']++;
        foreach ([&$tot, &$per[$a]] as &$b) {
            $b['leads']++;
            if (!empty($r['first_contact']) || $r['stage'] !== 'new') {
                $b['contacted']++;
            }
            if ($r['stage'] === 'won') {
                $b['won']++;
                $b['won_gbp'] += $gbp;
                $b['comm_gbp'] += $comm;
            } elseif ($r['stage'] === 'lost') {
                $b['lost']++;
            } else {
                $b['open_gbp'] += $gbp;
                $b['weighted_gbp'] += $gbp * ($prob[$r['stage']] ?? 0) / 100;
                $ref = $r['last_contact'] ?: $r['created_at'];
                if (time() - strtotime($ref . ' UTC') >= $stale * DAY_IN_SECONDS) {
                    $b['stale']++;
                }
            }
            if (!empty($r['first_contact']) && $src !== 'manual' && $src !== 'telegram') {
                $b['resp'][] = max(0, strtotime($r['first_contact'] . ' UTC') - strtotime($r['created_at'] . ' UTC')) / 3600;
            }
        }
        unset($b);
        if ($r['stage'] === 'won') {
            $bySrc[$src]['won']++;
        }
    }
    $fin = function (array $b): array {
        $resp = $b['resp'];
        sort($resp);
        $b['resp_avg_h'] = $resp ? round(array_sum($resp) / count($resp), 1) : null;
        $b['resp_median_h'] = $resp ? round($resp[(int) floor((count($resp) - 1) / 2)], 1) : null;
        $b['win_rate'] = ($b['won'] + $b['lost']) ? round(100 * $b['won'] / ($b['won'] + $b['lost'])) : null;
        foreach (['won_gbp', 'comm_gbp', 'open_gbp', 'weighted_gbp'] as $k) {
            $b[$k] = round($b[$k]);
        }
        unset($b['resp']);
        return $b;
    };
    $names = ec_crm_names(array_keys($per));
    $agents = [];
    foreach ($per as $aid => $b) {
        $agents[] = ['id' => $aid, 'name' => $names[$aid] ?? '#' . $aid] + $fin($b);
    }
    usort($agents, fn($x, $y) => $y['won_gbp'] <=> $x['won_gbp'] ?: $y['leads'] <=> $x['leads']);
    $funnel = [];
    $order = ['new', 'contacted', 'viewing', 'offer', 'won'];
    foreach ($order as $i => $k) {
        // Huni: bu aşamaya ulaşmış ya da geçmiş müşteriler (olumsuz bitenler ulaştıkları en son aşamaya göre sayılamaz → yalnız açık + kazanılan)
        $funnel[] = ['key' => $k, 'name' => ec_i18n_pick(ec_crm_stages()[$k], $lang), 'n' => array_sum(array_map(fn($kk) => $byStage[$kk] ?? 0, array_slice($order, $i))) + ($i === 0 ? ($byStage['lost'] ?? 0) : 0)];
    }
    $src = [];
    foreach ($bySrc as $k => $v) {
        if ($v['leads']) {
            $src[] = ['key' => $k, 'name' => ec_i18n_pick(ec_crm_sources()[$k], $lang)] + $v;
        }
    }
    // Görevler
    $tasks = $wpdb->get_row('SELECT SUM(done_at IS NULL AND due_at < UTC_TIMESTAMP()) overdue, SUM(done_at IS NOT NULL) done, COUNT(*) total FROM ' . ec_table('crm_events') . " e JOIN " . ec_table('leads') . " l ON l.id = e.lead_id WHERE e.type = 'task' AND l.agent_id IN ($in)" . ($days > 0 ? $wpdb->prepare(' AND e.created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)', $days) : ''), ARRAY_A);
    return [
        'days' => $days, 'total' => $fin($tot), 'stages' => $byStage, 'funnel' => $funnel, 'sources' => $src,
        'agents' => count($scope) > 1 ? $agents : [], 'tasks' => array_map('intval', (array) $tasks),
    ];
}

function ec_crm_export_csv(array $agent): void
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('leads') . " WHERE agent_id IN ($in) AND status <> 'spam' ORDER BY id DESC", ARRAY_A);
    $names = ec_crm_names(array_map(fn($r) => (int) $r['agent_id'], $rows));
    $st = ec_crm_stages();
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="adacasa-musteriler-' . wp_date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF"); // Excel Türkçe karakterleri doğru açsın
    fputcsv($o, ['No', 'Ad', 'Telefon', 'E-posta', 'Dil', 'Aşama', 'Kaynak', 'Danışman', 'İlan', 'Tutar', 'Para birimi', 'Komisyon %', 'Kriter', 'Etiketler', 'Not', 'Mesaj', 'Geliş', 'İlk temas', 'Son temas'], ';');
    foreach ($rows as $r) {
        $crit = ec_crm_criteria_clean((string) $r['criteria']);
        fputcsv($o, [
            $r['id'], $r['name'], $r['phone'], $r['email'], strtoupper($r['lang']), $st[$r['stage']][0] ?? $r['stage'],
            ec_crm_sources()[ec_crm_source_key($r)][0], $names[(int) $r['agent_id']] ?? '', $r['listing_id'] ? '#' . $r['listing_id'] : '',
            $r['value'] !== null ? number_format((float) $r['value'], 0, ',', '') : '', $r['currency'], $r['commission_pct'] !== null ? str_replace('.', ',', (string) (float) $r['commission_pct']) : '',
            ec_crm_criteria_text($crit), $r['tags'], $r['notes'], $r['message'],
            ec_crm_local($r['created_at']), ec_crm_local($r['first_contact']), ec_crm_local($r['last_contact']),
        ], ';');
    }
    fclose($o);
    exit;
}

/* ================= Yapay zekâ: mesaj taslağı ================= */

/** Telefon numaralarını ve e-posta adreslerini metinden ayıklar (yapay zekâya gönderilmez) */
function ec_crm_redact(string $t, ?array &$found = null): string
{
    $found = ['phone' => '', 'email' => ''];
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $t, $m)) {
        $found['email'] = $m[0];
    }
    $t = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[E-POSTA]', $t);
    // Telefon: + ya da 0 ile başlar, 9–15 rakam (fiyatlar ve "2+1" gibi oda sayıları etkilenmez)
    $re = '/(?<![\d+])(?:\+|0)\d[\d\s().-]{7,}\d/';
    $ok = fn(string $s) => ($n = strlen(preg_replace('/\D/', '', $s))) >= 9 && $n <= 15;
    if (preg_match_all($re, $t, $m)) {
        foreach ($m[0] as $c) {
            if ($ok($c)) {
                $found['phone'] = trim($c);
                break;
            }
        }
    }
    return preg_replace_callback($re, fn($m) => $ok($m[0]) ? '[TELEFON]' : $m[0], $t);
}

function ec_crm_ai_call(string $system, string $user, ?array $schema = null, int $max = 1200)
{
    $s = ec_ai_settings();
    if (!$s['key']) {
        return new WP_Error('ec_ai_key', 'Yapay zekâ şu an kullanılamıyor', ['status' => 503]);
    }
    $body = [
        'model' => function_exists('ec_ai_search_model') ? ec_ai_search_model() : 'claude-haiku-5-5',
        'max_tokens' => $max,
        'system' => [['type' => 'text', 'text' => $system, 'cache_control' => ['type' => 'ephemeral']]],
        'messages' => [['role' => 'user', 'content' => $user]],
    ];
    if ($schema) {
        $body['output_config'] = ['format' => ['type' => 'json_schema', 'schema' => $schema]];
    }
    $res = wp_remote_post('https://api.anthropic.com/v1/messages', [
        'timeout' => 40,
        'headers' => ['content-type' => 'application/json', 'x-api-key' => $s['key'], 'anthropic-version' => '2026-10-21'],
        'body' => wp_json_encode($body),
    ]);
    if (is_wp_error($res)) {
        return new WP_Error('ec_ai_http', 'Yapay zekâ şu an yanıt vermiyor', ['status' => 503]);
    }
    $j = json_decode((string) wp_remote_retrieve_body($res), true);
    if ((int) wp_remote_retrieve_response_code($res) !== 200 || !is_array($j)) {
        update_option('ec_crm_ai_last_error', gmdate('Y-m-d H:i') . ' ' . substr((string) wp_remote_retrieve_body($res), 0, 300), false);
        return new WP_Error('ec_ai_api', 'Yapay zekâ şu an yanıt vermiyor', ['status' => 503]);
    }
    if (($j['stop_reason'] ?? '') === 'refusal') {
        return new WP_Error('ec_ai_refusal', 'Yapay zekâ bu isteği işlemedi', ['status' => 422]);
    }
    $out = '';
    foreach (($j['content'] ?? []) as $b) {
        if (($b['type'] ?? '') === 'text') {
            $out .= $b['text'];
        }
    }
    if ($schema) {
        $d = json_decode($out, true);
        return is_array($d) ? $d : new WP_Error('ec_ai_json', 'Yapay zekâ cevabı okunamadı', ['status' => 422]);
    }
    return trim($out);
}

function ec_crm_ai_quota(int $agent_id, int $max = 60): bool
{
    $k = 'ec_crm_ai_' . $agent_id . '_' . gmdate('Ymd');
    $n = (int) get_transient($k);
    if ($n >= $max) {
        return false;
    }
    set_transient($k, $n + 1, DAY_IN_SECONDS);
    return true;
}

function ec_crm_draft(array $lead, array $agent, string $purpose, string $extra = '')
{
    if (!ec_crm_ai_quota((int) $agent['id'])) {
        return new WP_Error('ec_too_many', 'Bugünkü yapay zekâ hakkınız doldu (60). Yarın yeniden deneyin.', ['status' => 429]);
    }
    $langs = ['tr' => 'Turkish', 'en' => 'English', 'ru' => 'Russian', 'de' => 'German', 'ar' => 'Arabic'];
    $purposes = [
        'follow' => 'A friendly follow-up: ask whether they are still looking and if anything changed; offer help.',
        'matches' => 'Share the new matching listings below (with their links) and invite them to a viewing.',
        'viewing' => 'Propose a viewing appointment; offer two or three time options this week and ask which suits them.',
        'offer' => 'Follow up on the offer/negotiation politely; summarise next steps and ask for their decision.',
        'thanks' => 'Thank them after the deal / meeting, ask for a short review or referral.',
        'reengage' => 'Re-engage a client who went quiet weeks ago; short, warm, no pressure, mention market news vaguely.',
    ];
    $first = trim(explode(' ', trim((string) $lead['name']))[0] ?? '');
    $crit = ec_crm_criteria_text(ec_crm_criteria_clean((string) $lead['criteria']), 'en');
    $ms = array_slice(array_filter(ec_crm_matches_present((int) $lead['id'], $lead, $agent), fn($m) => $m['new']), 0, 3);
    $ctx = "Client first name: $first\nClient language: " . ($langs[$lead['lang']] ?? 'Turkish') . "\nStage: " . (ec_crm_stages()[$lead['stage']][1] ?? $lead['stage'])
        . ($crit ? "\nWhat they look for: $crit" : '')
        . ($lead['listing_id'] && ($l = ec_listing_row((int) $lead['listing_id'])) ? "\nThey asked about listing #" . $l['id'] . ' (' . ec_type_name($l['ptype'], 'en') . ', ' . ec_city_name($l['city'], 'en') . ')' : '')
        . ($ms ? "\nNew matching listings:\n" . implode("\n", array_map(fn($m) => '- ' . $m['title'] . ' – ' . $m['price'] . ' – ' . $m['url'], $ms)) : '')
        . "\nAgent name: " . $agent['name']
        . "\nPurpose: " . ($purposes[$purpose] ?? $purposes['follow'])
        . ($extra !== '' ? "\nAgent's extra instruction: " . ec_crm_redact(mb_substr($extra, 0, 400)) : '');
    $sys = "You write short WhatsApp messages for a real-estate agent in Northern Cyprus to send to a client. Write ONLY the message text in the client's language, ready to send: warm, professional, natural, 2-5 short sentences, at most one emoji, no subject line, no placeholders like [name] (use the given first name), no invented facts, prices or promises. Keep listing links exactly as given. Sign with the agent's first name.";
    $t = ec_crm_ai_call($sys, $ctx, null, 700);
    if (is_wp_error($t)) {
        return $t;
    }
    $wa = preg_replace('/\D/', '', (string) $lead['phone']);
    return ['text' => $t, 'wa' => $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode($t) : ''];
}

/* ================= Yapay zekâ: serbest metinden müşteri (Telegram ve panel) ================= */

function ec_crm_ai_client_schema(): array
{
    $n = fn(array $s) => ['anyOf' => [$s, ['type' => 'null']]];
    $crit = ec_ai_search_schema();
    $p = [
        'name' => $n(['type' => 'string']),
        'lang' => $n(['type' => 'string', 'enum' => EC_LANGS]),
        'notes' => $n(['type' => 'string']),
        'value' => $n(['type' => 'number']),
        'currency' => $n(['type' => 'string', 'enum' => EC_CURRENCIES]),
        'stage' => $n(['type' => 'string', 'enum' => array_keys(ec_crm_stages())]),
        'has_criteria' => ['type' => 'boolean'],
        'criteria' => $crit,
        'task_text' => $n(['type' => 'string']),
        'task_due' => $n(['type' => 'string']),
    ];
    return ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($p), 'properties' => $p];
}

/** @return array|WP_Error ['name','phone','email','lang','notes','value','currency','stage','criteria'=>[],'task'=>['text','due_utc']] */
function ec_crm_ai_client(string $text, array $agent)
{
    if (!ec_crm_ai_quota((int) $agent['id'])) {
        return new WP_Error('ec_too_many', 'Bugünkü yapay zekâ hakkınız doldu (60). Yarın yeniden deneyin.');
    }
    $found = [];
    $clean = ec_crm_redact(mb_substr($text, 0, 2000), $found);
    $now = wp_date('l Y-m-d H:i');
    $sys = "A real-estate agent in Northern Cyprus dictates a note about a client (Turkish, English or Russian; may be a voice transcript). Extract:\n"
        . "- name: the client's name as said (null if none). Phone/e-mail were removed and replaced with [TELEFON]/[E-POSTA]; ignore them.\n"
        . "- lang: the client's language if stated or obvious (e.g. 'Rus müşteri' → ru, 'İngiliz' → en), else null.\n"
        . "- notes: a short clean Turkish summary of everything else useful (budget, family, timing, preferences), without the criteria already captured.\n"
        . "- value/currency: the expected deal value (budget) if a single figure is given, else null.\n"
        . "- stage: only if clearly stated (e.g. 'gezdirdim' → viewing, 'teklif verdi' → offer), else null.\n"
        . "- has_criteria + criteria: what property they want, using the search filter rules below. has_criteria=false if nothing about the property.\n"
        . "- task_text/task_due: a follow-up the agent must do (e.g. 'yarın 10'da ara') → short Turkish task text and due local time 'YYYY-MM-DD HH:MM'. Now is $now (local). Morning=10:00, afternoon=14:00, evening=18:00 if no hour. Null if none.\n\n"
        . "SEARCH FILTER RULES:\n" . ec_ai_search_prompt();
    $d = ec_crm_ai_call($sys, $clean, ec_crm_ai_client_schema(), 1500);
    if (is_wp_error($d)) {
        return $d;
    }
    $due = null;
    if (!empty($d['task_due']) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}$/', $d['task_due'])) {
        $due = ec_crm_local_to_utc(str_replace(' ', 'T', $d['task_due']));
    }
    return [
        'name' => mb_substr(sanitize_text_field((string) ($d['name'] ?? '')), 0, 120),
        'phone' => $found['phone'], 'email' => $found['email'],
        'lang' => in_array($d['lang'] ?? '', EC_LANGS, true) ? $d['lang'] : 'tr',
        'notes' => mb_substr(sanitize_textarea_field((string) ($d['notes'] ?? '')), 0, 1500),
        'value' => isset($d['value']) && is_numeric($d['value']) && $d['value'] > 0 ? (float) $d['value'] : null,
        'currency' => in_array($d['currency'] ?? '', EC_CURRENCIES, true) ? $d['currency'] : 'GBP',
        'stage' => isset(ec_crm_stages()[$d['stage'] ?? '']) ? $d['stage'] : null,
        'criteria' => !empty($d['has_criteria']) ? ec_crm_criteria_clean((array) $d['criteria']) : [],
        'task' => !empty($d['task_text']) ? ['text' => mb_substr(sanitize_text_field($d['task_text']), 0, 200), 'due_utc' => $due] : null,
    ];
}

/** Aynı müşteri zaten var mı? (telefon ya da tam ad) */
function ec_crm_find_existing(array $agent, string $name, string $phone): ?array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    if ($k = ec_crm_phone_key($phone)) {
        foreach ($wpdb->get_results("SELECT * FROM " . ec_table('leads') . " WHERE agent_id IN ($in) AND status <> 'spam' AND phone IS NOT NULL ORDER BY id DESC LIMIT 2000", ARRAY_A) as $r) {
            if (ec_crm_phone_key($r['phone']) === $k) {
                return $r;
            }
        }
    }
    if ($name !== '' && mb_strlen($name) >= 5 && str_contains($name, ' ')) {
        $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('leads') . " WHERE agent_id IN ($in) AND status <> 'spam' AND name = %s ORDER BY id DESC LIMIT 1", $name), ARRAY_A);
        return $r ?: null;
    }
    return null;
}

/** Yapay zekâ önerisini kaydeder (yeni müşteri ya da mevcut müşteriye ekleme). @return int müşteri no */
function ec_crm_apply_proposal(array $agent, array $p, ?int $existing = null)
{
    $lead = $existing ? ec_crm_lead_row($existing, $agent) : null;
    if (!$lead) {
        $id = ec_crm_pro_create($agent, [
            'name' => $p['name'] ?: 'İsimsiz müşteri', 'phone' => $p['phone'], 'email' => $p['email'], 'notes' => $p['notes'],
            'lang' => $p['lang'], 'value' => $p['value'], 'currency' => $p['currency'], 'criteria' => $p['criteria'],
        ] + ($p['stage'] ? ['stage' => $p['stage']] : []), 'telegram');
        if (is_wp_error($id)) {
            return $id;
        }
        $lead = ec_crm_lead_row($id, $agent);
    } else {
        $upd = [];
        if ($p['criteria']) {
            $upd['criteria'] = $p['criteria'];
        }
        if ($p['value'] !== null) {
            $upd += ['value' => $p['value'], 'currency' => $p['currency']];
        }
        if ($p['stage']) {
            $upd['stage'] = $p['stage'];
        }
        if ($p['phone'] && !$lead['phone']) {
            $upd['phone'] = $p['phone'];
        }
        if ($p['email'] && !$lead['email']) {
            $upd['email'] = $p['email'];
        }
        if ($upd) {
            ec_crm_pro_update($lead, $agent, $upd);
        }
        if ($p['notes'] !== '') {
            ec_crm_event_add($lead, (int) $agent['id'], 'note', $p['notes']);
        }
        $lead = ec_crm_lead_row((int) $lead['id'], $agent);
    }
    if (!empty($p['task'])) {
        ec_crm_event_add($lead, (int) $agent['id'], 'task', $p['task']['text'], $p['task']['due_utc']);
    }
    return (int) $lead['id'];
}

/* ================= Telegram ================= */

function ec_crm_tg_summary(array $p, ?array $existing): string
{
    $s = ($existing ? '👤 <b>Mevcut müşteriye eklenecek:</b> ' . ec_tg_esc($existing['name']) . ' (#' . $existing['id'] . ')' : '👤 <b>Yeni müşteri:</b> ' . ec_tg_esc($p['name'] ?: 'İsimsiz')) . "\n";
    if ($p['phone']) {
        $s .= '📞 ' . ec_tg_esc($p['phone']) . "\n";
    }
    if ($p['email']) {
        $s .= '✉️ ' . ec_tg_esc($p['email']) . "\n";
    }
    if ($p['lang'] !== 'tr') {
        $s .= '🌐 Dil: ' . strtoupper($p['lang']) . "\n";
    }
    if ($p['criteria']) {
        $s .= '🔎 Aradığı: ' . ec_tg_esc(ec_crm_criteria_text($p['criteria'])) . "\n";
    }
    if ($p['value'] !== null) {
        $s .= '💰 Tutar: ' . ec_crm_money($p['value'], $p['currency']) . "\n";
    }
    if ($p['stage']) {
        $s .= '➡️ Aşama: ' . ec_crm_stages()[$p['stage']][0] . "\n";
    }
    if ($p['notes'] !== '') {
        $s .= '📝 ' . ec_tg_esc($p['notes']) . "\n";
    }
    if ($p['task']) {
        $s .= '⏰ Görev: ' . ec_tg_esc($p['task']['text']) . ($p['task']['due_utc'] ? ' — ' . ec_crm_local($p['task']['due_utc']) : '') . "\n";
    }
    return $s;
}

/** Telegram komutları. true dönerse mesaj işlendi. */
function ec_crm_tg_command(string $chat, array $agent, string $text): bool
{
    $low = mb_strtolower(trim($text));
    $cmd = strtok($low, " @\n") ?: '';
    // Müşteri ekleme anahtar sözcükleri (TR, EN, RU, DE, AR): "Müşteri: …", "Yeni müşteri …", "New client …", "Новый клиент …", "Neuer Kunde …", "عميل جديد …"
    $kw = '(?:yeni\s+)?m[üu]şteri|(?:new\s+)?(?:client|customer|lead)|(?:нов(?:ый|ая)\s+)?клиент(?:ка)?|(?:neue[rn]?\s+)?kund(?:e|in)|عميل(?:\s+جديد)?';
    $isClient = in_array($cmd, ['/musteri', '/müşteri', '/client', '/klient', '/kunde'], true) || preg_match('/^(?:' . $kw . ')\s*[:,-]/u', $low) || preg_match('/^(?:yeni\s+m[üu]şteri|new\s+(?:client|customer|lead)|нов(?:ый|ая)\s+клиент(?:ка)?|neue[rn]?\s+kund(?:e|in)|عميل\s+جديد)[\s.,]/u', $low);
    $isList = in_array($cmd, ['/musteriler', '/müşteriler', '/gorevler', '/görevler', '/bugun', '/bugün', '/crm', '/tasks', '/today'], true);
    if (!$isClient && !$isList) {
        return false;
    }
    if (!ec_crm_pro($agent)) {
        ec_tg_send($chat, "🔒 Müşteri takibi (CRM Pro) Premium pakette.\nSesle ya da yazıyla müşteri kaydetmek, görev ve ilan eşleştirme için Premium’a geçin:\n" . add_query_arg('bolum', 'paket', ec_url_section('panel', 'tr')));
        return true;
    }
    if ($isList) {
        ec_tg_send($chat, ec_crm_digest_text($agent, true) ?: '✅ Bugün için görev ya da bekleyen müşteri yok.', [[['text' => '📋 CRM panosunu aç', 'url' => ec_crm_panel_url()]]]);
        return true;
    }
    $body = trim(preg_replace('~^(/m[üu]şteri|/musteri|/client|/klient|/kunde)(@\S+)?|^(?:' . $kw . ')\s*[:,.-]?~iu', '', trim($text)));
    if (mb_strlen($body) < 3) {
        ec_tg_send($chat, "👤 Müşteriyi yazın ya da sesli anlatın. Örnek:\n<i>Müşteri: Ahmet Yılmaz 0533 123 45 67, Girne’de denize yakın 2+1 satılık daire arıyor, bütçe 150 bin sterlin. Yarın 11’de arayacağım.</i>\n\nAdı, telefonu, ne aradığını ve ne zaman arayacağınızı anlarım; panoya ekler, uygun ilanları bulurum.");
        return true;
    }
    ec_tg_send($chat, '🤖 Müşteri bilgilerini çıkarıyorum…');
    ec_tg_defer(function () use ($chat, $agent, $body) {
        $p = ec_crm_ai_client($body, $agent);
        if (is_wp_error($p)) {
            ec_tg_send($chat, '⚠️ ' . ec_tg_esc($p->get_error_message()) . "\nMüşteriyi panelden de ekleyebilirsiniz: " . ec_crm_panel_url());
            return;
        }
        $ex = ec_crm_find_existing($agent, $p['name'], $p['phone']);
        $key = substr(md5($chat . microtime()), 0, 10);
        set_transient('ec_crm_tgp_' . $key, ['agent' => (int) $agent['id'], 'chat' => $chat, 'p' => $p, 'ex' => $ex ? (int) $ex['id'] : 0], 6 * HOUR_IN_SECONDS);
        $btn = $ex
            ? [[['text' => '✅ ' . mb_substr($ex['name'], 0, 20) . '’e ekle', 'callback_data' => 'cm:e:' . $key]], [['text' => '➕ Ayrı yeni müşteri', 'callback_data' => 'cm:n:' . $key], ['text' => '❌ Vazgeç', 'callback_data' => 'cm:x:' . $key]]]
            : [[['text' => '✅ Kaydet', 'callback_data' => 'cm:n:' . $key], ['text' => '❌ Vazgeç', 'callback_data' => 'cm:x:' . $key]]];
        ec_tg_send($chat, ec_crm_tg_summary($p, $ex) . "\nDoğruysa kaydedin. Yanlışsa düzeltip yeniden gönderin.", $btn);
    });
    return true;
}

/** Telegram düğmeleri: cm:n|e|x:<anahtar> (öneri), ct:<olay> (görev yapıldı) */
function ec_crm_tg_callback(string $chat, string $act, string $arg, callable $ack): void
{
    $agent = ec_tg_agent_by_chat($chat);
    if (!$agent) {
        $ack('Hesap bağlı değil');
        return;
    }
    if ($act === 'ct') {
        global $wpdb;
        $e = $wpdb->get_row($wpdb->prepare('SELECT e.*, l.agent_id AS owner FROM ' . ec_table('crm_events') . ' e JOIN ' . ec_table('leads') . " l ON l.id = e.lead_id WHERE e.id = %d AND e.type = 'task'", (int) $arg), ARRAY_A);
        if (!$e || !in_array((int) $e['owner'], ec_crm_scope($agent), true)) {
            $ack('Görev bulunamadı');
            return;
        }
        if (!$e['done_at']) {
            $wpdb->update(ec_table('crm_events'), ['done_at' => ec_now()], ['id' => $e['id']]);
        }
        $ack('✅ Tamamlandı');
        ec_tg_send($chat, '✅ Görev tamamlandı: ' . ec_tg_esc((string) $e['body']));
        return;
    }
    [$op, $key] = array_pad(explode(':', $arg, 2), 2, '');
    $data = get_transient('ec_crm_tgp_' . $key);
    if (!$data || (int) $data['agent'] !== (int) $agent['id']) {
        $ack('Bu öneri artık geçerli değil');
        return;
    }
    delete_transient('ec_crm_tgp_' . $key);
    if ($op === 'x') {
        $ack('Vazgeçildi');
        ec_tg_send($chat, '🗑 Kaydedilmedi.');
        return;
    }
    $id = ec_crm_apply_proposal($agent, $data['p'], $op === 'e' ? (int) $data['ex'] : null);
    if (is_wp_error($id)) {
        $ack('Hata');
        ec_tg_send($chat, '⚠️ ' . ec_tg_esc($id->get_error_message()));
        return;
    }
    $ack('✅ Kaydedildi');
    $lead = ec_crm_lead_row($id, $agent);
    $ms = $lead ? ec_crm_matches_present($id, $lead, $agent) : [];
    $msg = '✅ <b>' . ec_tg_esc($lead['name'] ?? '') . '</b> CRM panosuna kaydedildi.';
    if ($ms) {
        $msg .= "\n\n🔔 Kriterlerine uyan " . count($ms) . " ilan var:\n" . implode("\n", array_map(fn($m) => '• <a href="' . esc_url($m['url']) . '">#' . $m['id'] . ' ' . ec_tg_esc(mb_substr($m['title'], 0, 50)) . '</a> – ' . ec_tg_esc($m['price']) . ($m['own'] ? ' ⭐' : ''), array_slice($ms, 0, 5)));
    }
    ec_tg_send($chat, $msg, [[['text' => '📋 Müşteriyi aç', 'url' => ec_crm_panel_url($id)]]]);
}

/* ================= Zamanlanmış işler ================= */

add_action('ec_crm_tick', 'ec_crm_task_reminders', 20);
add_action('ec_crm_tick', 'ec_crm_route_sweep', 30);

/** Görev zamanı (15 dk önce) bildirimi, ✅ Yapıldı düğmesiyle */
function ec_crm_task_reminders(): int
{
    global $wpdb;
    $rows = $wpdb->get_results('SELECT e.*, l.agent_id AS owner, l.name, l.phone FROM ' . ec_table('crm_events') . ' e JOIN ' . ec_table('leads') . " l ON l.id = e.lead_id
        WHERE e.type = 'task' AND e.done_at IS NULL AND e.rem_sent = 0 AND e.due_at IS NOT NULL
        AND e.due_at <= DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE) AND e.due_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR) LIMIT 200", ARRAY_A);
    foreach ($rows as $e) {
        $wpdb->update(ec_table('crm_events'), ['rem_sent' => 1], ['id' => $e['id']]);
        $body = ec_crm_local($e['due_at'], 'H:i') . ' · ' . $e['body'] . ($e['phone'] ? "\n📞 " . $e['phone'] : '');
        ec_crm_notify((int) $e['owner'], '⏰ ' . $e['name'], $body, ec_crm_panel_url((int) $e['lead_id']), [[['text' => '✅ Yapıldı', 'callback_data' => 'ct:' . $e['id']]]], false, 'ec-task-' . $e['id']);
    }
    return count($rows);
}

/** Ofis "sırayla dağıt" açtıysa ofise gelen yeni talepler danışmanlara sırayla atanır */
function ec_crm_route_sweep(): int
{
    global $wpdb;
    $route = array_filter((array) get_option('ec_crm_route', []));
    $n = 0;
    foreach (array_keys($route) as $oid) {
        $office = ec_agent((int) $oid);
        if (!$office || !ec_crm_pro($office)) {
            continue;
        }
        $members = array_values(array_filter(ec_team_members((int) $oid), fn($m) => $m['status'] === 'active'));
        if (!$members) {
            continue;
        }
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('leads') . " WHERE agent_id = %d AND assigned_at IS NULL AND kind IN ('message','video','request') AND status = 'new' AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY) ORDER BY id LIMIT 50", $oid), ARRAY_A);
        $ptr = (array) get_option('ec_crm_rr', []);
        foreach ($rows as $r) {
            $last = (int) ($ptr[$oid] ?? 0);
            $ids = array_map(fn($m) => (int) $m['id'], $members);
            $pos = array_search($last, $ids, true);
            $to = $ids[$pos === false ? 0 : ($pos + 1) % count($ids)];
            ec_crm_assign($r, $office, $to, true);
            $ptr[$oid] = $to;
            $n++;
        }
        update_option('ec_crm_rr', $ptr, false);
    }
    return $n;
}

add_action('init', function () {
    if (!wp_next_scheduled('ec_crm_hourly')) {
        wp_schedule_event(time() + 300, 'hourly', 'ec_crm_hourly');
    }
    if (!wp_next_scheduled('ec_crm_daily')) {
        $t = new DateTime('tomorrow 08:30', wp_timezone());
        wp_schedule_event($t->getTimestamp(), 'daily', 'ec_crm_daily');
    }
});
add_action('ec_crm_hourly', 'ec_crm_match_sweep');
add_action('ec_crm_daily', 'ec_crm_daily_digest');

/** Saatlik: ilandan kriter çıkar + yeni eşleşmeleri bul + emlakçıya tek bildirim */
function ec_crm_match_sweep(): array
{
    global $wpdb;
    $L = ec_table('leads');
    $pro = [];
    $isPro = function (int $aid) use (&$pro) {
        return $pro[$aid] ??= ec_crm_pro(ec_agent($aid));
    };
    // 1) İlan sayfasından gelenlere otomatik kriter (benzer ilanlar)
    foreach ($wpdb->get_results("SELECT id, agent_id, listing_id FROM $L WHERE criteria IS NULL AND listing_id IS NOT NULL AND status <> 'spam' AND stage NOT IN ('won','lost') AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 180 DAY) LIMIT 300", ARRAY_A) as $r) {
        if (!$isPro((int) $r['agent_id']) || !($l = ec_listing_row((int) $r['listing_id']))) {
            continue;
        }
        $c = ec_crm_criteria_from_listing($l);
        $wpdb->update($L, ['criteria' => $c ? wp_json_encode($c, JSON_UNESCAPED_UNICODE) : ''], ['id' => $r['id']]);
    }
    // 2) Eşleştirme
    $rows = $wpdb->get_results("SELECT * FROM $L WHERE criteria IS NOT NULL AND criteria <> '' AND status <> 'spam' AND stage NOT IN ('won','lost') ORDER BY match_at IS NOT NULL, match_at ASC LIMIT 400", ARRAY_A);
    $per = [];
    foreach ($rows as $r) {
        if (!$isPro((int) $r['agent_id'])) {
            continue;
        }
        $first = empty($r['match_at']);
        $new = ec_crm_match_run($r);
        if ($new && !$first) {
            $per[(int) $r['agent_id']][] = ['lead' => $r, 'n' => count($new)];
        }
    }
    foreach ($per as $aid => $items) {
        $total = array_sum(array_column($items, 'n'));
        $lines = array_map(fn($x) => '• ' . $x['lead']['name'] . ': ' . $x['n'] . ' yeni ilan', array_slice($items, 0, 8));
        $one = count($items) === 1 ? (int) $items[0]['lead']['id'] : 0;
        ec_crm_notify($aid, '🔔 ' . count($items) . ' müşterinize uygun ' . $total . ' yeni ilan', implode("\n", $lines) . "\nTek dokunuşla WhatsApp’tan gönderin.", ec_crm_panel_url($one, 'eslesmeler'), [], true, 'ec-match-' . $aid);
    }
    return $per;
}

/** Günlük özet metni (Telegram). $full: komutla istendiğinde boş olsa da başlık verir. */
function ec_crm_digest_text(array $agent, bool $full = false): string
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $tz = wp_timezone();
    $endToday = (new DateTime('today 23:59:59', $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $tasks = $wpdb->get_results('SELECT e.*, l.name, l.phone FROM ' . ec_table('crm_events') . ' e JOIN ' . ec_table('leads') . " l ON l.id = e.lead_id WHERE e.type = 'task' AND e.done_at IS NULL AND e.due_at IS NOT NULL AND e.due_at <= '$endToday' AND l.agent_id IN ($in) ORDER BY e.due_at LIMIT 30", ARRAY_A);
    $stale = (int) apply_filters('ec_crm_stale_days', EC_CRM_STALE_DAYS, (int) $agent['id']);
    $idle = $wpdb->get_results($wpdb->prepare('SELECT id, name, phone, COALESCE(last_contact, created_at) ref FROM ' . ec_table('leads') . " WHERE agent_id IN ($in) AND status <> 'spam' AND stage NOT IN ('won','lost') AND COALESCE(last_contact, created_at) < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY) ORDER BY ref ASC LIMIT 50", $stale), ARRAY_A);
    $uncont = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('leads') . " WHERE agent_id IN ($in) AND status <> 'spam' AND stage = 'new' AND first_contact IS NULL AND created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR)");
    $matches = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('crm_matches') . ' m JOIN ' . ec_table('leads') . " l ON l.id = m.lead_id WHERE l.agent_id IN ($in) AND m.sent_at IS NULL AND m.hidden = 0 AND m.created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)");
    $extra = function_exists('ec_rentals_digest_lines') ? ec_rentals_digest_lines($agent) : [];
    if (!$tasks && !$idle && !$uncont && !$matches && !$extra && !$full) {
        return '';
    }
    $s = '☀️ <b>Günaydın! Bugünkü CRM özetiniz</b>' . "\n";
    if ($tasks) {
        $s .= "\n⏰ <b>Görevler (" . count($tasks) . ')</b>' . "\n";
        foreach (array_slice($tasks, 0, 10) as $t) {
            $late = strtotime($t['due_at'] . ' UTC') < time() - HOUR_IN_SECONDS && ec_crm_local($t['due_at'], 'Y-m-d') < wp_date('Y-m-d');
            $s .= ($late ? '🔴 ' : '• ') . ec_crm_local($t['due_at'], $late ? 'd.m H:i' : 'H:i') . ' ' . ec_tg_esc($t['name']) . ' — ' . ec_tg_esc(mb_substr((string) $t['body'], 0, 60)) . "\n";
        }
    }
    if ($uncont) {
        $s .= "\n🆕 Henüz dönüş yapılmamış yeni müşteri: <b>$uncont</b> (hızlı dönen kazanır)\n";
    }
    if ($idle) {
        $s .= "\n😴 <b>$stale+ gündür aranmayan " . count($idle) . ' müşteri</b>' . "\n";
        foreach (array_slice($idle, 0, 5) as $r) {
            $s .= '• ' . ec_tg_esc($r['name']) . ' (' . (int) floor((time() - strtotime($r['ref'] . ' UTC')) / DAY_IN_SECONDS) . ' gün)' . "\n";
        }
    }
    if ($matches) {
        $s .= "\n🔔 Son 24 saatte müşterilerinize uygun <b>$matches</b> yeni ilan çıktı.\n";
    }
    if ($extra) {
        $s .= "\n" . implode("\n", $extra) . "\n";
    }
    return $s;
}

function ec_crm_daily_digest(): int
{
    global $wpdb;
    $n = 0;
    $ids = $wpdb->get_col('SELECT DISTINCT agent_id FROM ' . ec_table('leads') . " WHERE status <> 'spam' AND agent_id IS NOT NULL
        UNION SELECT DISTINCT agent_id FROM " . ec_table('rentals') . " WHERE status = 'active'");
    foreach (array_unique(array_map('intval', $ids)) as $aid) {
        $a = ec_agent($aid);
        if (!$a || $a['status'] !== 'active' || !ec_crm_pro($a)) {
            continue;
        }
        if (!empty(((array) get_option('ec_crm_digest_off', []))[$aid])) {
            continue;
        }
        $txt = ec_crm_digest_text($a);
        if ($txt === '') {
            continue;
        }
        $plain = trim(wp_strip_all_tags($txt));
        $pushed = function_exists('ec_push_agent') ? ec_push_agent($aid, ['title' => '☀️ Bugünkü CRM özetiniz', 'body' => mb_substr(preg_replace('/\s+/', ' ', preg_replace('/^.*?\n/', '', $plain)), 0, 170), 'url' => ec_crm_panel_url(0, 'gorevler'), 'tag' => 'ec-digest']) : 0;
        if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($a['telegram_chat_id'], $txt, [[['text' => '📋 CRM panosunu aç', 'url' => ec_crm_panel_url(0, 'gorevler')]]]);
        } elseif (!$pushed && ec_notify_mail_ok($a)) {
            wp_mail($a['email'], 'AdaCasa: bugünkü müşteri takibi özetiniz', $plain . "\n\n" . ec_crm_panel_url(0, 'gorevler'));
        }
        $n++;
    }
    return $n;
}

/** Görev listesi (geciken, bugün, yaklaşan 14 gün) */
function ec_crm_tasks(array $agent): array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $rows = $wpdb->get_results('SELECT e.*, l.name, l.phone, l.agent_id AS owner FROM ' . ec_table('crm_events') . ' e JOIN ' . ec_table('leads') . " l ON l.id = e.lead_id
        WHERE e.type = 'task' AND l.agent_id IN ($in) AND l.status <> 'spam' AND (e.done_at IS NULL OR e.done_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY))
        AND (e.due_at IS NULL OR e.due_at < DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY)) ORDER BY e.done_at IS NOT NULL, e.due_at IS NULL, e.due_at ASC LIMIT 300", ARRAY_A);
    $names = ec_crm_names(array_merge(array_column($rows, 'owner'), array_column($rows, 'agent_id')));
    $team = count(ec_crm_scope($agent)) > 1;
    $today = wp_date('Y-m-d');
    return array_map(function ($e) use ($names, $team, $today) {
        $p = ec_crm_event_present($e, $names);
        $d = $e['due_at'] ? ec_crm_local($e['due_at'], 'Y-m-d') : '';
        $p['bucket'] = $p['done'] ? 'done' : (!$d ? 'nodate' : ($p['overdue'] ? 'overdue' : ($d === $today ? 'today' : 'later')));
        $p['lead_id'] = (int) $e['lead_id'];
        $p['lead_name'] = $e['name'];
        $p['phone'] = $e['phone'];
        $p['owner'] = $team ? ($names[(int) $e['owner']] ?? '') : '';
        return $p;
    }, $rows);
}

/* ================= REST ================= */

/** Ortak: üye + CRM Pro kontrolü */
function ec_crm_rest_agent(WP_REST_Request $r)
{
    $a = ec_rest_agent($r);
    if (!$a) {
        return new WP_Error('ec_forbidden', 'Yetkisiz', ['status' => 403]);
    }
    if (!ec_crm_pro($a)) {
        return new WP_Error('ec_no_package', 'Müşteri Takip Pro (CRM) Premium pakette. Paketinizi yükseltin.', ['status' => 402, 'package' => true, 'panel' => add_query_arg('bolum', 'paket', ec_url_section('panel'))]);
    }
    return $a;
}

add_action('rest_api_init', function () {
    $route = function (string $path, string $methods, callable $cb) {
        register_rest_route(EC_NS, $path, [
            'methods' => $methods,
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) use ($cb) {
                $a = ec_crm_rest_agent($r);
                if (is_wp_error($a)) {
                    return $a;
                }
                $lang = in_array($r['lang'], EC_LANGS, true) ? $r['lang'] : 'tr';
                return $cb($r, $a, $lang, (array) ($r->get_json_params() ?: []));
            },
        ]);
    };
    $lead = function (WP_REST_Request $r, array $a) {
        return ec_crm_lead_row((int) $r->get_url_params()['id'], $a) ?: new WP_Error('ec_not_found', 'Müşteri bulunamadı', ['status' => 404]);
    };

    $route('/me/crm/board', 'GET', fn($r, $a, $lang) => ec_crm_board($a, $lang));
    $route('/me/crm/leads', 'POST', function ($r, $a, $lang, $in) {
        $id = ec_crm_pro_create($a, $in);
        return is_wp_error($id) ? $id : ['ok' => true, 'lead' => ec_crm_detail(ec_crm_lead_row($id, $a), $lang, $a)];
    });
    $route('/me/crm/leads/(?P<id>\d+)', 'GET', function ($r, $a, $lang) use ($lead) {
        $l = $lead($r, $a);
        return is_wp_error($l) ? $l : ec_crm_detail($l, $lang, $a);
    });
    $route('/me/crm/leads/(?P<id>\d+)', 'POST', function ($r, $a, $lang, $in) use ($lead) {
        $l = $lead($r, $a);
        if (is_wp_error($l)) {
            return $l;
        }
        if (!empty($in['spam'])) {
            global $wpdb;
            // Kalıcı silme (KVKK: emlakçı müşteri kaydını silebilir) — notlar, görevler ve eşleşmeler de gider
            $wpdb->delete(ec_table('crm_events'), ['lead_id' => $l['id']]);
            $wpdb->delete(ec_table('crm_matches'), ['lead_id' => $l['id']]);
            $wpdb->delete(ec_table('leads'), ['id' => $l['id']]);
            return ['ok' => true, 'removed' => true];
        }
        $res = ec_crm_pro_update($l, $a, $in);
        return is_wp_error($res) ? $res : ['ok' => true, 'lead' => ec_crm_detail(ec_crm_lead_row((int) $l['id'], $a), $lang, $a)];
    });
    $route('/me/crm/leads/(?P<id>\d+)/events', 'POST', function ($r, $a, $lang, $in) use ($lead) {
        $l = $lead($r, $a);
        if (is_wp_error($l)) {
            return $l;
        }
        $type = (string) ($in['type'] ?? 'note');
        $body = trim((string) ($in['body'] ?? ''));
        if ($body === '' && in_array($type, ['note', 'task'], true)) {
            return new WP_Error('ec_invalid', 'Metin boş', ['status' => 400]);
        }
        ec_crm_event_add($l, (int) $a['id'], $type, $body, !empty($in['due']) ? ec_crm_local_to_utc((string) $in['due']) : null);
        return ['ok' => true, 'lead' => ec_crm_detail(ec_crm_lead_row((int) $l['id'], $a), $lang, $a)];
    });
    $route('/me/crm/events/(?P<id>\d+)', 'POST', function ($r, $a, $lang, $in) {
        global $wpdb;
        $in2 = implode(',', ec_crm_scope($a));
        $e = $wpdb->get_row($wpdb->prepare('SELECT e.* FROM ' . ec_table('crm_events') . ' e JOIN ' . ec_table('leads') . " l ON l.id = e.lead_id WHERE e.id = %d AND l.agent_id IN ($in2)", (int) $r->get_url_params()['id']), ARRAY_A);
        if (!$e) {
            return new WP_Error('ec_not_found', 'Kayıt bulunamadı', ['status' => 404]);
        }
        if (!empty($in['delete']) && !in_array($e['type'], ['stage', 'system', 'match'], true)) {
            $wpdb->delete(ec_table('crm_events'), ['id' => $e['id']]);
        } elseif (isset($in['done'])) {
            $wpdb->update(ec_table('crm_events'), ['done_at' => $in['done'] ? ec_now() : null], ['id' => $e['id']]);
        } elseif (isset($in['due'])) {
            $wpdb->update(ec_table('crm_events'), ['due_at' => ec_crm_local_to_utc((string) $in['due']), 'rem_sent' => 0], ['id' => $e['id']]);
        }
        return ['ok' => true];
    });
    $route('/me/crm/leads/(?P<id>\d+)/assign', 'POST', function ($r, $a, $lang, $in) use ($lead) {
        $l = $lead($r, $a);
        if (is_wp_error($l)) {
            return $l;
        }
        if (!ec_team_can_lead($a)) {
            return new WP_Error('ec_forbidden', 'Yalnız ofis hesabı atama yapabilir', ['status' => 403]);
        }
        $res = ec_crm_assign($l, $a, (int) ($in['to'] ?? 0));
        return is_wp_error($res) ? $res : ['ok' => true];
    });
    $route('/me/crm/leads/(?P<id>\d+)/matches/(?P<lid>\d+)', 'POST', function ($r, $a, $lang, $in) use ($lead) {
        global $wpdb;
        $l = $lead($r, $a);
        if (is_wp_error($l)) {
            return $l;
        }
        $w = ['lead_id' => $l['id'], 'listing_id' => (int) $r->get_url_params()['lid']];
        if (!empty($in['hide'])) {
            $wpdb->update(ec_table('crm_matches'), ['hidden' => 1], $w);
        } else {
            $wpdb->update(ec_table('crm_matches'), ['sent_at' => ec_now()], $w);
            ec_crm_event_add($l, (int) $a['id'], 'match', 'İlan #' . (int) $r->get_url_params()['lid'] . ' WhatsApp’tan gönderildi');
        }
        return ['ok' => true];
    });
    $route('/me/crm/leads/(?P<id>\d+)/rematch', 'POST', function ($r, $a, $lang) use ($lead) {
        $l = $lead($r, $a);
        if (is_wp_error($l)) {
            return $l;
        }
        global $wpdb;
        $wpdb->update(ec_table('leads'), ['match_at' => null], ['id' => $l['id']]);
        ec_crm_match_run(ec_crm_lead_row((int) $l['id'], $a));
        return ec_crm_detail(ec_crm_lead_row((int) $l['id'], $a), $lang, $a);
    });
    $route('/me/crm/ai-criteria', 'POST', function ($r, $a, $lang, $in) {
        if (!ec_crm_ai_quota((int) $a['id'])) {
            return new WP_Error('ec_too_many', 'Bugünkü yapay zekâ hakkınız doldu', ['status' => 429]);
        }
        $f = ec_ai_search(ec_crm_redact((string) ($in['text'] ?? '')), $lang);
        if (is_wp_error($f)) {
            return $f;
        }
        $c = ec_crm_criteria_clean($f);
        return ['criteria' => $c, 'text' => ec_crm_criteria_text($c, $lang)];
    });
    $route('/me/crm/leads/(?P<id>\d+)/draft', 'POST', function ($r, $a, $lang, $in) use ($lead) {
        $l = $lead($r, $a);
        return is_wp_error($l) ? $l : ec_crm_draft($l, $a, (string) ($in['purpose'] ?? 'follow'), (string) ($in['extra'] ?? ''));
    });
    $route('/me/crm/ai-client', 'POST', function ($r, $a, $lang, $in) {
        $p = ec_crm_ai_client((string) ($in['text'] ?? ''), $a);
        if (is_wp_error($p)) {
            return $p;
        }
        $ex = ec_crm_find_existing($a, $p['name'], $p['phone']);
        return ['proposal' => $p, 'criteria_text' => ec_crm_criteria_text($p['criteria'], $lang), 'due' => !empty($p['task']['due_utc']) ? ec_crm_local($p['task']['due_utc']) : '', 'existing' => $ex ? ['id' => (int) $ex['id'], 'name' => $ex['name']] : null];
    });
    $route('/me/crm/ai-client/save', 'POST', function ($r, $a, $lang, $in) {
        $p = (array) ($in['proposal'] ?? []);
        $p = [
            'name' => mb_substr(sanitize_text_field((string) ($p['name'] ?? '')), 0, 120), 'phone' => (string) ($p['phone'] ?? ''), 'email' => (string) ($p['email'] ?? ''),
            'lang' => in_array($p['lang'] ?? '', EC_LANGS, true) ? $p['lang'] : 'tr', 'notes' => (string) ($p['notes'] ?? ''),
            'value' => isset($p['value']) && is_numeric($p['value']) ? (float) $p['value'] : null, 'currency' => in_array($p['currency'] ?? '', EC_CURRENCIES, true) ? $p['currency'] : 'GBP',
            'stage' => isset(ec_crm_stages()[$p['stage'] ?? '']) ? $p['stage'] : null, 'criteria' => ec_crm_criteria_clean((array) ($p['criteria'] ?? [])),
            'task' => !empty($p['task']['text']) ? ['text' => mb_substr(sanitize_text_field((string) $p['task']['text']), 0, 200), 'due_utc' => !empty($p['task']['due_utc']) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $p['task']['due_utc']) ? $p['task']['due_utc'] : null] : null,
        ];
        $id = ec_crm_apply_proposal($a, $p, !empty($in['existing']) ? (int) $in['existing'] : null);
        return is_wp_error($id) ? $id : ['ok' => true, 'id' => $id];
    });
    $route('/me/crm/tasks', 'GET', fn($r, $a) => ['tasks' => ec_crm_tasks($a)]);
    $route('/me/crm/report', 'GET', fn($r, $a, $lang) => ec_crm_report($a, max(0, min(3650, (int) ($r['days'] ?? 90))), $lang));
    $route('/me/crm/export', 'GET', function ($r, $a) {
        ec_crm_export_csv($a);
    });
    $route('/me/crm/settings', 'POST', function ($r, $a, $lang, $in) {
        if (isset($in['route_rr']) && ec_team_can_lead($a)) {
            $o = (array) get_option('ec_crm_route', []);
            $o[(int) $a['id']] = $in['route_rr'] ? 1 : 0;
            update_option('ec_crm_route', array_filter($o), false);
        }
        if (isset($in['digest'])) {
            $o = (array) get_option('ec_crm_digest_off', []);
            $o[(int) $a['id']] = $in['digest'] ? 0 : 1;
            update_option('ec_crm_digest_off', array_filter($o), false);
        }
        return ['ok' => true];
    });
});
