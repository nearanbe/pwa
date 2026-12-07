<?php
/**
 * 1.37: Mülk Yönetimi — Telegram'dan yazıyla ya da sesle ödeme / gider kaydı (yapay zekâ ayıklar, emlakçı ✅ ile onaylar).
 * Örnek: "A-5'in aralık kirası geldi 650 sterlin", "Kordon A-6 aidatı yatırıldı 40", "A-5'e tesisatçı 120 sterlin aldı".
 * Hiçbir şey onaysız kaydedilmez; öneri 6 saat geçerli (ec_pm_aip_<anahtar>). Telefon/e-posta yapay zekâya gönderilmez (ec_crm_redact).
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Mesaj bir ödeme/gider bildirimi gibi mi görünüyor? (TR, EN, RU, DE, AR) */
function ec_pm_ai_looks(string $text): bool
{
    $low = mb_strtolower($text);
    if (preg_match('~^/(odeme|ödeme|gider|payment|expense)\b~u', $low)) {
        return true;
    }
    // CRM müşteri notları ayrı akışta
    if (preg_match('/^(?:yeni\s+)?m[üu]şteri\s*[:,-]|^(?:new\s+)?(?:client|customer|lead)\s*[:,-]/u', $low)) {
        return false;
    }
    $money = preg_match('/\d/u', $low);
    $kw = '/kira|aidat|ödedi|ödendi|ödeme|yatırdı|yatırıldı|yatti|tahsil|geldi|aldı|masraf|gider|fatura|elektrik|tamir|tesisat|rent|paid|received|deposit(?:ed)?|service charge|expense|bill|аренд|оплат|заплат|получил|расход|miete|bezahlt|überwiesen|erhalten|ausgabe|rechnung|إيجار|دفع|استلم|مصروف|فاتورة/u';
    return $money && preg_match($kw, $low);
}

function ec_pm_ai_schema(): array
{
    $n = fn(array $s) => ['anyOf' => [$s, ['type' => 'null']]];
    $item = [
        'action' => ['type' => 'string', 'enum' => ['pay', 'expense']],
        'prop_id' => $n(['type' => 'integer']),
        'charge_id' => $n(['type' => 'integer']),
        'kind' => $n(['type' => 'string', 'enum' => EC_PM_CHARGE_KINDS]),
        'period' => $n(['type' => 'string']),
        'amount' => ['type' => 'number'],
        'currency' => $n(['type' => 'string', 'enum' => EC_CURRENCIES]),
        'date' => $n(['type' => 'string']),
        'method' => $n(['type' => 'string', 'enum' => ['bank', 'cash', 'card', 'other']]),
        'category' => $n(['type' => 'string', 'enum' => EC_PM_EXP_CATS]),
        'note' => $n(['type' => 'string']),
    ];
    $p = [
        'items' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($item), 'properties' => $item]],
        'question' => $n(['type' => 'string']),
    ];
    return ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($p), 'properties' => $p];
}

/** Yapay zekâya verilecek kısa bağlam: mülkler, kiracı adları, açık (ödenmemiş) tahakkuklar */
function ec_pm_ai_context(array $agent): string
{
    global $wpdb;
    $aid = (int) $agent['id'];
    ec_pm_sync($aid);
    $props = $wpdb->get_results($wpdb->prepare('SELECT id, code, name, group_name, kind FROM ' . ec_table('pm_props') . ' WHERE account_id = %d AND archived = 0 ORDER BY id LIMIT 300', $aid), ARRAY_A);
    $ten = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT prop_id, tenant_name, rent, currency FROM ' . ec_table('pm_leases') . " WHERE account_id = %d AND status = 'active'", $aid), ARRAY_A) as $l) {
        $ten[(int) $l['prop_id']] = $l;
    }
    $L = ["PROPERTIES (id | code | name | site | type | tenant | rent):"];
    foreach ($props as $p) {
        $t = $ten[(int) $p['id']] ?? null;
        $L[] = implode(' | ', [$p['id'], $p['code'] ?: '-', $p['name'], $p['group_name'] ?: '-', $p['kind'], $t ? ($t['tenant_name'] ?: '-') : '-', $t ? ((float) $t['rent'] . ' ' . $t['currency']) : '-']);
    }
    $from = wp_date('Y-m', strtotime('-6 months'));
    $L[] = "\nOPEN CHARGES (charge_id | prop_id | kind | period | amount | already paid | currency):";
    foreach ($wpdb->get_results($wpdb->prepare('SELECT id, prop_id, kind, period, amount, paid, currency FROM ' . ec_table('pm_charges') . ' WHERE account_id = %d AND paid < amount AND period >= %s ORDER BY period, id LIMIT 400', $aid, $from), ARRAY_A) as $c) {
        $L[] = implode(' | ', [$c['id'], $c['prop_id'], $c['kind'], $c['period'], (float) $c['amount'], (float) $c['paid'], $c['currency']]);
    }
    return implode("\n", $L);
}

/** @return array|WP_Error ['items'=>[...doğrulanmış], 'question'=>?string] */
function ec_pm_ai_parse(array $agent, string $text)
{
    if (!function_exists('ec_crm_ai_call')) {
        return new WP_Error('ec_ai_key', 'Yapay zekâ şu an kullanılamıyor');
    }
    if (!ec_crm_ai_quota((int) $agent['id'])) {
        return new WP_Error('ec_too_many', 'Bugünkü yapay zekâ hakkınız doldu. Yarın yeniden deneyin ya da panelden kaydedin.');
    }
    $clean = function_exists('ec_crm_redact') ? ec_crm_redact(mb_substr($text, 0, 1500)) : mb_substr($text, 0, 1500);
    $today = wp_date('Y-m-d');
    $sys = "You help a property manager in Northern Cyprus record money movements from a short Turkish/English/Russian/German/Arabic message (may be a voice transcript). Today is $today.\n"
        . "Return items:\n"
        . "- action 'pay': money RECEIVED from a tenant / owner for a charge (rent=kira/аренда/Miete, aidat=service charge, elec, water, net, gas, tax). Pick prop_id from PROPERTIES (match by code, name, site or tenant name; Turkish suffixes like A-5'in, Ahmet'ten). If an OPEN CHARGE of that property and kind matches (prefer the month mentioned, else the oldest open one), set charge_id. amount = what was received (may be partial).\n"
        . "- action 'expense': money SPENT on a property (repair/tamir/tesisatçı, clean, furniture, paint, bills, aidat paid by the manager, tax, insurance, commission, other) → category.\n"
        . "- currency: sterlin/pound/£=GBP, euro=EUR, dolar=USD, TL/lira=TRY; if not said use the charge/rent currency, else GBP.\n"
        . "- date: YYYY-MM-DD of payment ('dün' = yesterday), else null. period: YYYY-MM if a month is named, else null. method: nakit=cash, havale/EFT=bank, kart=card, else null.\n"
        . "- note: short Turkish note only if something extra was said.\n"
        . "If a property cannot be identified with confidence, set prop_id null and ask ONE short Turkish question in 'question'. If the message is not about money for these properties, return no items and question null.\n\n"
        . ec_pm_ai_context($agent);
    $d = ec_crm_ai_call($sys, $clean, ec_pm_ai_schema(), 1200);
    if (is_wp_error($d)) {
        return $d;
    }
    $aid = (int) $agent['id'];
    $out = [];
    foreach (array_slice((array) ($d['items'] ?? []), 0, 10) as $it) {
        $amt = round((float) ($it['amount'] ?? 0), 2);
        $prop = !empty($it['prop_id']) ? ec_pm_row('pm_props', (int) $it['prop_id'], $aid) : null;
        if ($amt <= 0 || $amt > 10000000 || !$prop) {
            continue;
        }
        $c = !empty($it['charge_id']) ? ec_pm_row('pm_charges', (int) $it['charge_id'], $aid) : null;
        if ($c && (int) $c['prop_id'] !== (int) $prop['id']) {
            $c = null;
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($it['date'] ?? '')) && $it['date'] <= $today ? $it['date'] : $today;
        $out[] = [
            'action' => $it['action'] === 'expense' ? 'expense' : 'pay',
            'prop_id' => (int) $prop['id'],
            'charge_id' => $c ? (int) $c['id'] : null,
            'kind' => $c ? $c['kind'] : (in_array($it['kind'] ?? '', EC_PM_CHARGE_KINDS, true) ? $it['kind'] : 'rent'),
            'period' => $c ? $c['period'] : (preg_match('/^\d{4}-\d{2}$/', (string) ($it['period'] ?? '')) ? $it['period'] : substr($date, 0, 7)),
            'amount' => $amt,
            'currency' => $c ? $c['currency'] : (in_array($it['currency'] ?? '', EC_CURRENCIES, true) ? $it['currency'] : 'GBP'),
            'date' => $date,
            'method' => in_array($it['method'] ?? '', ['bank', 'cash', 'card', 'other'], true) ? $it['method'] : 'bank',
            'category' => in_array($it['category'] ?? '', EC_PM_EXP_CATS, true) ? $it['category'] : 'other',
            'note' => mb_substr(sanitize_text_field((string) ($it['note'] ?? '')), 0, 200),
        ];
    }
    return ['items' => $out, 'question' => !empty($d['question']) ? mb_substr(sanitize_text_field((string) $d['question']), 0, 300) : null];
}

function ec_pm_ai_kind_name(string $k): string
{
    return ['rent' => 'kira', 'aidat' => 'aidat', 'elec' => 'elektrik', 'water' => 'su', 'net' => 'internet', 'gas' => 'tüp/gaz', 'tax' => 'vergi', 'other' => 'diğer'][$k] ?? $k;
}

function ec_pm_ai_cat_name(string $k): string
{
    return ['repair' => 'tamir', 'clean' => 'temizlik', 'furniture' => 'eşya', 'paint' => 'boya', 'bills' => 'fatura', 'aidat' => 'aidat', 'tax' => 'vergi', 'insurance' => 'sigorta', 'commission' => 'komisyon', 'other' => 'diğer'][$k] ?? $k;
}

/** Öneri özeti (Telegram HTML) */
function ec_pm_ai_summary(array $agent, array $items): string
{
    $aid = (int) $agent['id'];
    $L = ['🧾 <b>Kaydedilecekler</b>'];
    foreach ($items as $i => $it) {
        $p = ec_pm_row('pm_props', $it['prop_id'], $aid);
        $label = $p ? ec_pm_prop_label($p) : '#' . $it['prop_id'];
        $money = ec_pm_money($it['amount'], $it['currency']);
        if ($it['action'] === 'pay') {
            $c = $it['charge_id'] ? ec_pm_row('pm_charges', $it['charge_id'], $aid) : null;
            $rest = $c ? (float) $c['amount'] - (float) $c['paid'] - $it['amount'] : null;
            $L[] = ($i + 1) . ') 💰 <b>' . ec_tg_esc($label) . '</b> · ' . ec_pm_period_name($it['period']) . ' ' . ec_pm_ai_kind_name($it['kind']) . ': <b>' . $money . '</b> alındı'
                . ($c ? ($rest > 0.009 ? ' (kalan ' . ec_pm_money($rest, $c['currency']) . ')' : ($rest < -0.009 ? ' (⚠️ borçtan ' . ec_pm_money(-$rest, $c['currency']) . ' fazla)' : ' (tamamı)')) : ' (yeni kayıt)')
                . ' · ' . ec_pm_date($it['date']);
        } else {
            $L[] = ($i + 1) . ') 🧰 <b>' . ec_tg_esc($label) . '</b> · gider (' . ec_pm_ai_cat_name($it['category']) . '): <b>' . $money . '</b> · ' . ec_pm_date($it['date']);
        }
        if ($it['note']) {
            $L[] = '   <i>' . ec_tg_esc($it['note']) . '</i>';
        }
    }
    return implode("\n", $L);
}

/** Onaylanan öneriyi kaydeder. @return int kaydedilen sayısı */
function ec_pm_ai_apply(array $agent, array $items): int
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $n = 0;
    foreach ($items as $it) {
        if (!ec_pm_row('pm_props', (int) $it['prop_id'], $aid)) {
            continue;
        }
        if ($it['action'] === 'expense') {
            $ok = $wpdb->insert(ec_table('pm_expenses'), ['account_id' => $aid, 'prop_id' => $it['prop_id'], 'date' => $it['date'], 'category' => $it['category'],
                'amount' => $it['amount'], 'currency' => $it['currency'], 'note' => mb_substr('Telegram: ' . $it['note'], 0, 255), 'created_at' => ec_now()]);
            $n += $ok ? 1 : 0;
            continue;
        }
        $c = $it['charge_id'] ? ec_pm_row('pm_charges', (int) $it['charge_id'], $aid) : null;
        if ($c) {
            $r = ec_pm_charge_save($agent, ['paid' => round((float) $c['paid'] + $it['amount'], 2), 'paid_on' => $it['date'], 'method' => $it['method']], $c);
        } else {
            $r = ec_pm_charge_save($agent, ['prop_id' => $it['prop_id'], 'kind' => $it['kind'], 'period' => $it['period'], 'due' => $it['date'], 'amount' => $it['amount'],
                'paid' => $it['amount'], 'paid_on' => $it['date'], 'cur' => $it['currency'], 'note' => mb_substr('Telegram' . ($it['note'] ? ': ' . $it['note'] : ''), 0, 255)]);
            if (is_array($r) && $it['method']) {
                $wpdb->update(ec_table('pm_charges'), ['method' => $it['method']], ['id' => $r['id']]);
            }
        }
        $n += is_wp_error($r) || !$r ? 0 : 1;
    }
    return $n;
}

/** Telegram metni: ödeme/gider gibiyse yapay zekâyla öneri hazırlar. @return bool işlendi mi */
function ec_pm_ai_tg(string $chat, array $agent, string $text): bool
{
    if (!ec_pm_ai_looks($text) || !ec_pm_count((int) $agent['id'])) {
        return false;
    }
    $body = trim(preg_replace('~^/(odeme|ödeme|gider|payment|expense)(@\S+)?~iu', '', trim($text)));
    if (mb_strlen($body) < 4) {
        ec_tg_send($chat, "🧾 Ödemeyi ya da gideri yazın veya sesli söyleyin. Örnek:\n<i>A-5'in aralık kirası geldi 650 sterlin, havale</i>\n<i>Kordon A-6 tesisatçıya 120 sterlin verdim</i>\n\nAnlayıp size gösteririm, ✅ ile onaylayınca kaydederim.");
        return true;
    }
    ec_tg_send($chat, '🤖 Kayıt hazırlanıyor…');
    ec_tg_defer(function () use ($chat, $agent, $body) {
        $r = ec_pm_ai_parse($agent, $body);
        if (is_wp_error($r)) {
            ec_tg_send($chat, '⚠️ ' . ec_tg_esc($r->get_error_message()) . "\nPanelden de kaydedebilirsiniz: " . ec_pm_panel_url('', ec_pm_lang($agent)));
            return;
        }
        if (!$r['items']) {
            ec_tg_send($chat, '❓ ' . ec_tg_esc($r['question'] ?: 'Hangi mülk ve ne kadar olduğunu anlayamadım. Mülk kodu ya da adıyla tekrar yazar mısınız? Örnek: "A-5 aralık kirası 650 sterlin geldi"'));
            return;
        }
        $key = substr(md5($chat . microtime()), 0, 10);
        set_transient('ec_pm_aip_' . $key, ['agent' => (int) $agent['id'], 'items' => $r['items']], 6 * HOUR_IN_SECONDS);
        ec_tg_send($chat, ec_pm_ai_summary($agent, $r['items']) . ($r['question'] ? "\n\n❓ " . ec_tg_esc($r['question']) : '') . "\n\nDoğruysa kaydedin. Yanlışsa düzeltip yeniden yazın.",
            [[['text' => '✅ Kaydet', 'callback_data' => 'pm:ak:' . $key], ['text' => '❌ Vazgeç', 'callback_data' => 'pm:ax:' . $key]]]);
    });
    return true;
}

/** pm:ak|ax:<anahtar> düğmeleri */
function ec_pm_ai_callback(string $chat, string $act, string $key, callable $ack, callable $strip): void
{
    $agent = ec_tg_agent_by_chat($chat);
    $data = get_transient('ec_pm_aip_' . $key);
    if (!$agent || !$data || (int) $data['agent'] !== (int) $agent['id']) {
        $ack('Bu öneri artık geçerli değil');
        return;
    }
    delete_transient('ec_pm_aip_' . $key);
    $strip();
    if ($act === 'ax') {
        $ack('Vazgeçildi');
        ec_tg_send($chat, '🗑 Kaydedilmedi.');
        return;
    }
    $ok = ec_pm_can_write($agent);
    if (is_wp_error($ok)) {
        $ack('Kaydedilemedi');
        ec_tg_send($chat, '⚠️ ' . ec_tg_esc($ok->get_error_message()));
        return;
    }
    $n = ec_pm_ai_apply($agent, $data['items']);
    $ack($n ? '✅ Kaydedildi' : 'Kaydedilemedi');
    ec_tg_send($chat, $n ? '✅ ' . $n . ' kayıt işlendi.' : '⚠️ Kaydedilemedi; mülk silinmiş ya da değişmiş olabilir.', [[['text' => '🏢 Mülk Yönetimi', 'url' => ec_pm_panel_url('', ec_pm_lang($agent))]]]);
}
