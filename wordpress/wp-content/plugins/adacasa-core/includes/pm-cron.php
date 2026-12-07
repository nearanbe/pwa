<?php
/**
 * Mülk Yönetimi zamanlanmış işleri ve Telegram (1.36).
 * Saatlik: Airbnb/Booking takvimlerini içe al, çıkışlara temizlik işi aç, çıkış günü evi "temizlenecek" yap.
 * Günde bir (08:00 KKTC sonrası ilk çalışma): tahsilat satırlarını üret, sabah özeti, 3 gün geciken kira uyarısı
 * ([✅ Ödendi] [💬 Hatırlat]), sözleşme bitişi (60/30/7 gün), yarın gelecek misafire hazır mesaj, temizlikçiye günün listesi,
 * ayın 1–3'ünde ev sahiplerine geçen ayın rapor bağlantısı.
 * Telegram: kişi bağlama /start PMxxxxxxxx, düğmeler "pm:..." , komut /mulk.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    if (!wp_next_scheduled('ec_pm_hourly')) {
        wp_schedule_event(time() + 120, 'hourly', 'ec_pm_hourly');
    }
});

add_action('ec_pm_hourly', 'ec_pm_hourly_run');

function ec_pm_hourly_run(): void
{
    global $wpdb;
    $P = ec_table('pm_props');
    $U = ec_table('units');
    // 1) Takvimler
    foreach ($wpdb->get_results("SELECT u.* FROM $U u JOIN $P p ON p.unit_id = u.id AND p.archived = 0 WHERE u.ical_in IS NOT NULL AND u.ical_in <> '' AND (u.ical_at IS NULL OR u.ical_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 50 MINUTE)) ORDER BY u.ical_at LIMIT 60", ARRAY_A) as $u) {
        ec_unit_ical_import($u);
    }
    // 2) Çıkışlara temizlik işi (bugün ve önümüzdeki 2 gün)
    $today = wp_date('Y-m-d');
    $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id bid, b.check_out, b.guest_name, p.* FROM " . ec_table('bookings') . " b JOIN $P p ON p.unit_id = b.unit_id AND p.archived = 0 AND p.kind = 'daily'
        LEFT JOIN " . ec_table('pm_tasks') . " t ON t.booking_id = b.id WHERE t.id IS NULL AND b.check_out BETWEEN %s AND %s LIMIT 500", $today, wp_date('Y-m-d', strtotime('+2 days'))), ARRAY_A);
    foreach ($rows as $r) {
        $wpdb->insert(ec_table('pm_tasks'), ['account_id' => $r['account_id'], 'prop_id' => $r['id'], 'kind' => 'clean', 'title' => null, 'due_date' => $r['check_out'],
            'person_id' => $r['cleaner_id'] ?: null, 'status' => 'open', 'source' => 'checkout', 'booking_id' => $r['bid'], 'created_at' => ec_now(), 'updated_at' => ec_now()]);
        $t = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . ' WHERE id = %d', $wpdb->insert_id), ARRAY_A);
        if ($t) {
            ec_pm_task_after($t, null);
        }
    }
    // 3) Çıkış günü gelen açık temizlik → ev "temizlenecek"
    $wpdb->query($wpdb->prepare("UPDATE $P p JOIN " . ec_table('pm_tasks') . " t ON t.prop_id = p.id AND t.kind = 'clean' AND t.status IN ('new','open') AND t.due_date <= %s SET p.clean_status = 'dirty' WHERE p.clean_status = 'ready'", $today));
    // 4) Günlük işler (08:00 KKTC'den sonra, günde bir)
    if ((int) wp_date('G') >= 8 && get_option('ec_pm_daily_last') !== $today) {
        update_option('ec_pm_daily_last', $today, false);
        ec_pm_daily_run();
    }
}

/** Bildirim: anlık bildirim (varsa) + Telegram */
function ec_pm_notify(array $agent, string $title, string $body, array $buttons = [], string $tag = ''): void
{
    $url = ec_pm_panel_url('', ec_pm_lang($agent));
    if (function_exists('ec_push_agent')) {
        ec_push_agent((int) $agent['id'], ['title' => $title, 'body' => mb_substr($body, 0, 180), 'url' => $url, 'tag' => $tag ?: 'ec-pm-' . md5($title)]);
    }
    if (!empty($agent['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($agent['telegram_chat_id'], '<b>' . ec_tg_esc($title) . "</b>\n" . ec_tg_esc($body), $buttons ?: [[['text' => '🏢 Mülk Yönetimi', 'url' => $url]]]);
    }
}

function ec_pm_prop_label(array $p): string
{
    return ($p['code'] ? $p['code'] . ' · ' : '') . $p['name'];
}

/** Sabah özeti metni (boş = gönderilecek bir şey yok) */
function ec_pm_digest(array $agent): string
{
    $d = ec_pm_dataset($agent, 'tr');
    $s = $d['summary'];
    if (!$s['props']) {
        return '';
    }
    $L = [];
    $late = array_filter($d['props'], fn($p) => !$p['archived'] && $p['status'] === 'late');
    usort($late, fn($a, $b) => $b['late_days'] <=> $a['late_days']);
    if ($late) {
        $L[] = '🔴 <b>Geciken kira: ' . count($late) . '</b> (toplam ≈ ' . ec_pm_money($s['arrears'], 'GBP') . ')';
        foreach (array_slice($late, 0, 10) as $p) {
            $L[] = '   • ' . ec_tg_esc(ec_pm_prop_label($p)) . ' — ' . ec_tg_esc((string) ($p['lease']['name'] ?? '')) . ' · ' . $p['late_days'] . ' gün' . (!empty($p['lease']['phone']) ? ' · ' . ec_tg_esc($p['lease']['phone']) : '');
        }
        if (count($late) > 10) {
            $L[] = '   … +' . (count($late) - 10);
        }
    }
    $todayDue = array_filter($d['props'], fn($p) => !$p['archived'] && $p['rent_now'] && $p['rent_now']['state'] === 'today');
    if ($todayDue) {
        $L[] = '🟡 Bugün kira günü: ' . implode(', ', array_map(fn($p) => ec_tg_esc(ec_pm_prop_label($p)), array_slice($todayDue, 0, 8))) . (count($todayDue) > 8 ? ' …' : '');
    }
    if ($s['expected'] > 0) {
        $L[] = '💷 Bu ay: beklenen ≈ ' . ec_pm_money($s['expected'], 'GBP') . ' · tahsil edilen ≈ ' . ec_pm_money($s['collected'], 'GBP');
    }
    if ($s['aidat_unpaid']) {
        $L[] = '🧾 Aidatı ödenmemiş mülk: ' . $s['aidat_unpaid'];
    }
    if ($s['bills_unpaid']) {
        $L[] = '💡 Ödenmemiş faturası olan mülk: ' . $s['bills_unpaid'];
    }
    foreach ($d['props'] as $p) {
        if (!$p['archived'] && $p['lease'] && $p['lease']['ends_in'] !== null && in_array($p['lease']['ends_in'], [60, 30, 7, 1], true)) {
            $L[] = '📅 Sözleşme ' . $p['lease']['ends_in'] . ' gün sonra bitiyor: ' . ec_tg_esc(ec_pm_prop_label($p)) . ' — ' . ec_tg_esc((string) $p['lease']['name']);
        }
    }
    $today = $d['today'];
    $ins = array_filter($d['bookings'], fn($b) => $b['in'] === $today);
    $outs = array_filter($d['bookings'], fn($b) => $b['out'] === $today);
    $byId = array_column($d['props'], null, 'id');
    if ($ins) {
        $L[] = '🛬 Bugün giriş: ' . implode(', ', array_map(fn($b) => ec_tg_esc(ec_pm_prop_label($byId[$b['prop_id']] ?? ['code' => '', 'name' => '?'])) . ($b['guest'] ? ' (' . ec_tg_esc($b['guest']) . ')' : ''), $ins));
    }
    if ($outs) {
        $L[] = '🛫 Bugün çıkış: ' . implode(', ', array_map(fn($b) => ec_tg_esc(ec_pm_prop_label($byId[$b['prop_id']] ?? ['code' => '', 'name' => '?'])), $outs));
    }
    $dirty = array_filter($d['props'], fn($p) => !$p['archived'] && $p['kind'] === 'daily' && in_array($p['clean_status'], ['dirty', 'cleaning', 'issue'], true));
    if ($dirty) {
        $L[] = '🧹 Hazır olmayan ev: ' . implode(', ', array_map(fn($p) => ec_tg_esc(ec_pm_prop_label($p)) . ' (' . ['dirty' => 'temizlenecek', 'cleaning' => 'temizleniyor', 'issue' => 'arıza'][$p['clean_status']] . ')', $dirty));
    }
    $newTickets = array_filter($d['tasks'], fn($t) => $t['status'] === 'new');
    if ($newTickets) {
        $L[] = '🛠 Yeni arıza bildirimi: ' . count($newTickets);
    }
    if (!$L) {
        return '';
    }
    $occ = $s['daily'] ? ' · günlük ' . $s['occupied'] . '/' . $s['daily'] . ' dolu' : '';
    return '🏢 <b>Mülk Yönetimi — ' . wp_date('j F') . "</b>\n" . $s['props'] . ' mülk · 🟢 ' . $s['paid'] . ' ödendi · 🟡 ' . $s['wait'] . ' bekliyor · 🔴 ' . $s['late'] . ' gecikti · ⚪ ' . $s['empty'] . ' boş' . $occ . "\n\n" . implode("\n", $L);
}

function ec_pm_daily_run(): void
{
    global $wpdb;
    $P = ec_table('pm_props');
    $accounts = $wpdb->get_col("SELECT DISTINCT account_id FROM $P WHERE archived = 0");
    $off = (array) get_option('ec_pm_digest_off', []);
    $today = wp_date('Y-m-d');
    foreach ($accounts as $aid) {
        $a = ec_agent((int) $aid);
        if (!$a || !in_array($a['status'], ['active', 'pending'], true)) {
            continue;
        }
        ec_pm_sync((int) $aid);
        if (is_wp_error(ec_pm_can_write($a))) {
            continue; // sınır aşıldı: bildirim yok (veriler duruyor)
        }
        $url = ec_pm_panel_url('', ec_pm_lang($a));
        // Sabah özeti
        if (empty($off[(int) $aid]) && !empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready() && ($txt = ec_pm_digest($a))) {
            ec_tg_send($a['telegram_chat_id'], $txt, [[['text' => '🏢 Mülk Yönetimi', 'url' => $url]]]);
        }
        // 3+ gün geciken kira: bir kez, düğmeli (günde en çok 10)
        $n = 0;
        foreach ($wpdb->get_results($wpdb->prepare('SELECT c.*, l.tenant_name, l.tenant_phone, l.tenant_lang FROM ' . ec_table('pm_charges') . ' c JOIN ' . ec_table('pm_leases') . " l ON l.id = c.lease_id
            WHERE c.account_id = %d AND c.kind = 'rent' AND c.paid < c.amount AND c.due_date <= %s AND c.notified NOT LIKE %s ORDER BY c.due_date LIMIT 30", $aid, wp_date('Y-m-d', strtotime('-3 days')), '%l3%'), ARRAY_A) as $c) {
            $wpdb->update(ec_table('pm_charges'), ['notified' => trim($c['notified'] . ',l3', ',')], ['id' => $c['id']]);
            if ($n++ >= 10) {
                continue;
            }
            $p = ec_pm_row('pm_props', (int) $c['prop_id'], (int) $aid);
            if (!$p || $p['archived']) {
                continue;
            }
            $days = (int) floor((strtotime($today) - strtotime($c['due_date'])) / DAY_IN_SECONDS);
            $wa = ec_pm_rent_wa(['tenant_phone' => $c['tenant_phone'], 'tenant_lang' => $c['tenant_lang'], 'tenant_name' => $c['tenant_name']], $p, $c);
            $btn = [[['text' => '✅ Ödendi', 'callback_data' => 'pm:pd:' . $c['id']]]];
            if ($wa) {
                $btn[0][] = ['text' => '💬 Hatırlat', 'url' => $wa];
            }
            ec_pm_notify($a, '🔴 Kira ' . $days . ' gün gecikti: ' . ec_pm_prop_label($p),
                ($c['tenant_name'] ?: 'Kiracı') . ' · ' . ec_pm_period_name($c['period']) . ' · ' . ec_pm_money((float) $c['amount'] - (float) $c['paid'], $c['currency']) . ($c['tenant_phone'] ? ' · 📞 ' . $c['tenant_phone'] : ''), $btn, 'ec-pm-late-' . $c['id']);
        }
        // Yarın gelecek misafir: hazır karşılama mesajı (bir kez)
        foreach ($wpdb->get_results($wpdb->prepare('SELECT b.*, p.id pid FROM ' . ec_table('bookings') . " b JOIN $P p ON p.unit_id = b.unit_id AND p.account_id = %d AND p.archived = 0 WHERE b.check_in = %s", $aid, wp_date('Y-m-d', strtotime('+1 day'))), ARRAY_A) as $b) {
            if (get_transient('ec_pm_gm_' . $b['id'])) {
                continue;
            }
            set_transient('ec_pm_gm_' . $b['id'], 1, 3 * DAY_IN_SECONDS);
            $p = ec_pm_row('pm_props', (int) $b['pid'], (int) $aid);
            $wa = ec_pm_guest_wa($b, $p);
            ec_pm_notify($a, '🛬 Yarın giriş: ' . ec_pm_prop_label($p), ($b['guest_name'] ?: ucfirst((string) $b['source'])) . ($b['guests'] ? ' · ' . (int) $b['guests'] . ' kişi' : '') . ' · ' . ec_pm_date($b['check_in']) . ' – ' . ec_pm_date($b['check_out'])
                . ($p['clean_status'] !== 'ready' ? "\n⚠️ Ev henüz hazır değil." : ''), $wa ? [[['text' => '💬 Misafire karşılama mesajı', 'url' => $wa]]] : [], 'ec-pm-in-' . $b['id']);
        }
        // Ayın 1–3'ü: ev sahiplerine geçen ayın raporu
        if ((int) wp_date('j') <= 3) {
            ec_pm_owner_reports($a);
        }
    }
    // Temizlikçi / tamirci: bugünün işleri
    foreach ($wpdb->get_results("SELECT * FROM " . ec_table('pm_people') . " WHERE active = 1 AND role IN ('cleaner','repair') AND tg_chat IS NOT NULL", ARRAY_A) as $pp) {
        $ts = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE person_id = %d AND status IN ('new','open') AND (due_date IS NULL OR due_date <= %s) ORDER BY due_date LIMIT 20", $pp['id'], $today), ARRAY_A);
        if (!$ts) {
            continue;
        }
        $L = [];
        foreach ($ts as $t) {
            $p = ec_pm_row('pm_props', (int) $t['prop_id'], (int) $t['account_id']);
            $L[] = '• ' . ec_tg_esc($p ? ec_pm_prop_label($p) : '?') . ' — ' . ec_tg_esc(ec_pm_task_title($t)) . ($t['due_date'] && $t['due_date'] < $today ? ' (gecikti)' : '');
        }
        ec_tg_send($pp['tg_chat'], "☀️ <b>Bugünkü işleriniz</b>\n" . implode("\n", $L), [[['text' => '📋 İş listem', 'url' => add_query_arg('ec_pm', $pp['token'], home_url('/'))]]]);
    }
}

function ec_pm_task_title(array $t): string
{
    if (!empty($t['title'])) {
        return (string) $t['title'];
    }
    return ['clean' => '🧹 Temizlik', 'repair' => '🛠 Tamir', 'check' => '🔎 Kontrol', 'other' => '📌 İş'][$t['kind']] ?? 'İş';
}

/** Ev sahiplerine geçen ayın rapor bağlantısı (Telegram'a bağlıysa Telegram, e-postası varsa e-posta), ayda bir kez */
function ec_pm_owner_reports(array $agent): void
{
    global $wpdb;
    $prev = wp_date('Y-m', strtotime(wp_date('Y-m-01') . ' 12:00:00 -1 month'));
    $sent = (array) get_option('ec_pm_owner_rep', []);
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . " WHERE account_id = %d AND role = 'owner' AND active = 1", $agent['id']), ARRAY_A) as $o) {
        if (($sent[(int) $o['id']] ?? '') === $prev || (!$o['tg_chat'] && !$o['email'])) {
            continue;
        }
        $rep = ec_pm_report((int) $agent['id'], $prev, (int) $o['id']);
        if (!$rep['rows']) {
            continue;
        }
        $sent[(int) $o['id']] = $prev;
        $lg = ec_pm_lng($o['lang']);
        $link = add_query_arg(['ec_pm' => $o['token'], 'ay' => $prev], home_url('/'));
        $t = ec_pm_page_t($lg);
        $line = sprintf($t['rep_msg'], ec_pm_period_name($prev, $lg), ec_pm_money($rep['total']['income'], 'GBP'), ec_pm_money($rep['total']['expense'] + $rep['total']['fee'], 'GBP'), ec_pm_money($rep['total']['net'], 'GBP'));
        if ($o['tg_chat'] && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($o['tg_chat'], '📊 ' . ec_tg_esc($line), [[['text' => '📊 ' . $t['report'], 'url' => $link]]]);
        }
        if ($o['email']) {
            wp_mail($o['email'], $t['report'] . ' — ' . ec_pm_period_name($prev, $lg), $line . "\n\n" . $link . "\n\n" . $agent['name']);
        }
    }
    update_option('ec_pm_owner_rep', $sent, false);
}

/** Atanan kişiye iş bildirimi (Telegram'a bağlıysa) */
function ec_pm_notify_person_task(array $t): void
{
    global $wpdb;
    $pp = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . ' WHERE id = %d AND account_id = %d', $t['person_id'], $t['account_id']), ARRAY_A);
    if (!$pp || !$pp['tg_chat'] || !function_exists('ec_tg_send') || !ec_tg_ready()) {
        return;
    }
    $p = ec_pm_row('pm_props', (int) $t['prop_id'], (int) $t['account_id']);
    $txt = '📌 <b>Yeni iş</b>: ' . ec_tg_esc(ec_pm_task_title($t)) . "\n🏠 " . ec_tg_esc($p ? ec_pm_prop_label($p) : '') . ($p && $p['address'] ? "\n📍 " . ec_tg_esc($p['address']) : '')
        . ($t['due_date'] ? "\n📅 " . ec_pm_date($t['due_date']) : '') . ($t['body'] ? "\n📝 " . ec_tg_esc(mb_substr($t['body'], 0, 500)) : '');
    $btn = [[['text' => '▶️ Başladım', 'callback_data' => 'pm:ts:' . $t['id']], ['text' => '✅ Bitti', 'callback_data' => 'pm:td:' . $t['id']]], [['text' => '📷 Fotoğraf ekle', 'url' => add_query_arg('ec_pm', $pp['token'], home_url('/')) . '#t' . $t['id']]]];
    $r = ec_tg_send($pp['tg_chat'], $txt, $btn);
    if (!is_wp_error($r)) {
        $wpdb->update(ec_table('pm_tasks'), ['notified' => 1], ['id' => $t['id']]);
    }
}

/* ================= Telegram ================= */

/** /start PMxxxxxxxx: temizlikçi / tamirci / ev sahibi bağlama. @return bool işlendi mi */
function ec_pm_tg_link(string $chat, string $code): bool
{
    global $wpdb;
    if (!str_starts_with($code, 'PM')) {
        return false;
    }
    $pp = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . ' WHERE tg_code = %s', $code), ARRAY_A);
    if (!$pp) {
        ec_tg_send($chat, 'Bu bağlantı geçersiz. Lütfen size gönderilen bağlantıyı yeniden açın.');
        return true;
    }
    $wpdb->update(ec_table('pm_people'), ['tg_chat' => $chat], ['id' => $pp['id']]);
    $map = (array) get_option('ec_tg_lang', []);
    $map[$chat] = ec_pm_lng($pp['lang']);
    update_option('ec_tg_lang', $map, false);
    $a = ec_agent((int) $pp['account_id']);
    $role = ['owner' => 'Aylık raporlarınız ve bilgilendirmeler buraya gelecek.', 'cleaner' => 'Size atanan temizlik işleri buraya gelecek; bitince ✅ düğmesine basmanız yeterli.', 'repair' => 'Size atanan tamir işleri buraya gelecek; bitince ✅ düğmesine basmanız yeterli.'][$pp['role']] ?? '';
    ec_tg_send($chat, '✅ Merhaba ' . ec_tg_esc($pp['name']) . '! ' . ec_tg_esc($a['name'] ?? '') . " ile bağlandınız.\n" . $role, [[['text' => '📋 Sayfam', 'url' => add_query_arg('ec_pm', $pp['token'], home_url('/'))]]]);
    if ($a) {
        ec_pm_notify($a, '🔗 Telegram bağlandı', $pp['name'] . ' artık işleri Telegram’dan alıyor.');
        // Bekleyen işleri hemen gönder
        foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE person_id = %d AND status IN ('new','open') AND notified = 0 LIMIT 10", $pp['id']), ARRAY_A) as $t) {
            ec_pm_notify_person_task($t);
        }
    }
    return true;
}

/** Düğmeler: pd = kira ödendi, ts = işe başlandı, td = iş bitti */
function ec_pm_tg_callback(string $chat, string $arg, callable $ack, array $q): void
{
    global $wpdb;
    [$act, $id] = array_pad(explode(':', $arg, 2), 2, '');
    $strip = function () use ($chat, $q) {
        if (!empty($q['message']['message_id'])) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
        }
    };
    if (in_array($act, ['ak', 'ax'], true) && function_exists('ec_pm_ai_callback')) {
        ec_pm_ai_callback($chat, $act, preg_replace('/[^a-f0-9]/', '', $id), $ack, $strip);
        return;
    }
    $id = (int) $id;
    if ($act === 'pd') {
        $a = ec_tg_agent_by_chat($chat);
        $c = $a ? ec_pm_row('pm_charges', $id, (int) $a['id']) : null;
        if (!$c) {
            $ack('Kayıt bulunamadı');
            return;
        }
        $wpdb->update(ec_table('pm_charges'), ['paid' => $c['amount'], 'paid_on' => wp_date('Y-m-d'), 'method' => $c['method'] ?: 'bank'], ['id' => $c['id']]);
        $ack('Ödendi olarak işaretlendi');
        $strip();
        ec_tg_send($chat, '✅ ' . ec_pm_period_name($c['period']) . ' kirası ödendi olarak kaydedildi (' . ec_pm_money((float) $c['amount'], $c['currency']) . ').');
        return;
    }
    if (in_array($act, ['ts', 'td'], true)) {
        $t = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . ' WHERE id = %d', $id), ARRAY_A);
        $pp = $t && $t['person_id'] ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . ' WHERE id = %d', $t['person_id']), ARRAY_A) : null;
        $a = ec_tg_agent_by_chat($chat);
        $mine = $t && (($pp && $pp['tg_chat'] === $chat) || ($a && (int) $a['id'] === (int) $t['account_id']));
        if (!$mine || in_array($t['status'], ['done', 'cancel'], true)) {
            $ack($t && $t['status'] === 'done' ? 'Bu iş zaten bitti' : 'İş bulunamadı');
            return;
        }
        $owner = ec_agent((int) $t['account_id']);
        $p = ec_pm_row('pm_props', (int) $t['prop_id'], (int) $t['account_id']);
        if ($act === 'ts') {
            if ($t['kind'] === 'clean') {
                $wpdb->update(ec_table('pm_props'), ['clean_status' => 'cleaning'], ['id' => $t['prop_id']]);
            }
            $wpdb->update(ec_table('pm_tasks'), ['status' => 'open', 'updated_at' => ec_now()], ['id' => $t['id']]);
            $ack('Kolay gelsin!');
            return;
        }
        $wpdb->update(ec_table('pm_tasks'), ['status' => 'done', 'done_at' => ec_now(), 'updated_at' => ec_now()], ['id' => $t['id']]);
        ec_pm_task_after(array_merge($t, ['status' => 'done']), $t);
        $ack('Teşekkürler!');
        $strip();
        ec_tg_send($chat, '✅ Kaydedildi: ' . ec_tg_esc(ec_pm_task_title($t)) . ' — ' . ec_tg_esc($p ? ec_pm_prop_label($p) : ''));
        if ($owner && (!$a || (int) $a['id'] !== (int) $owner['id'])) {
            ec_pm_notify($owner, '✅ ' . ec_pm_task_title($t) . ' bitti: ' . ($p ? ec_pm_prop_label($p) : ''), ($pp['name'] ?? '') . ($t['kind'] === 'clean' ? ' · ev yeni misafire hazır' : ''));
        }
        return;
    }
    $ack();
}

/** /mulk: anlık özet. @return bool işlendi mi */
function ec_pm_tg_command(string $chat, array $agent, string $text): bool
{
    $cmd = strtolower(strtok($text, ' @') ?: '');
    if (!in_array($cmd, ['/mulk', '/mulkler', '/mülk', '/properties', '/pm'], true)) {
        return function_exists('ec_pm_ai_tg') && ec_pm_ai_tg($chat, $agent, $text); // 1.37: "A-5 kirası geldi 650" → yapay zekâ önerisi
    }
    $txt = ec_pm_digest($agent);
    ec_tg_send($chat, $txt ?: '🏢 Mülk Yönetimi’nde henüz kayıtlı mülkünüz yok ya da bugün için bir uyarı yok.', [[['text' => '🏢 Mülk Yönetimi', 'url' => ec_pm_panel_url('', ec_pm_lang($agent))]]]);
    return true;
}

/** Bağlı kişi (temizlikçi vb.) bota bir şey yazarsa: iş listesi bağlantısı. @return bool işlendi mi */
function ec_pm_tg_person_text(string $chat): bool
{
    global $wpdb;
    $pp = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . ' WHERE tg_chat = %s AND active = 1 ORDER BY id DESC LIMIT 1', $chat), ARRAY_A);
    if (!$pp) {
        return false;
    }
    ec_tg_send($chat, 'Merhaba ' . ec_tg_esc($pp['name']) . '! İşlerinizi, fotoğraf eklemeyi ve geçmişi sayfanızda görebilirsiniz.', [[['text' => '📋 Sayfam', 'url' => add_query_arg('ec_pm', $pp['token'], home_url('/'))]]]);
    return true;
}
