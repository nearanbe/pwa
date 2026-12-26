<?php
/**
 * CRM Pro testi (eklenti 1.28.0). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/crm-pro-test.php
 * Kendi geçici üyelerini, ilanlarını ve müşterilerini oluşturur, sonunda siler. Telegram ve anlık bildirim gönderilmez.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request', function ($pre, $args, $url) {
    return str_contains($url, 'api.telegram.org') ? ['response' => ['code' => 200], 'body' => '{"ok":true,"result":{}}', 'headers' => [], 'cookies' => []] : $pre;
}, 10, 3);
$routeBackup = get_option('ec_crm_route', []);
$kurucuBackup = get_option('ec_kurucu', []);
$rrBackup = get_option('ec_crm_rr', []);
$codes = array_flip((array) get_option('ec_pkg_codes', []));
$made = [];
$users = [];
$mk = function (string $kind, string $name, ?int $parent = null, bool $user = false) use ($wpdb, &$made, &$users) {
    $uid = null;
    if ($user) {
        $uid = wp_insert_user(['user_login' => 'crmtest' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'crm' . wp_rand() . '@example.org']);
        $users[] = $uid;
    }
    $wpdb->insert(ec_table('agents'), ['kind' => $kind, 'name' => $name, 'slug' => sanitize_title($name . '-' . wp_rand(1000, 9999)), 'email' => 'crm' . wp_rand() . '@example.com', 'status' => 'active', 'email_verified' => 1, 'parent_id' => $parent, 'team_share' => $parent ? 1 : 0, 'wp_user_id' => $uid, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    $made[] = (int) $wpdb->insert_id;
    return (int) $wpdb->insert_id;
};
$listing = function (int $aid, array $x = []) {
    $id = ec_listing_create(array_merge(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'daire', 'city' => 'girne', 'price' => 150000, 'currency' => 'GBP', 'deed_type' => 'turk-kocani', 'rooms' => '2+1', 'status' => 'published',
        'i18n' => ['tr' => ['title' => 'CRM test daire ' . wp_rand(), 'description' => 'CRM testi']]], $x), $aid, 'panel');
    return is_int($id) ? $id : 0;
};
$rest = function (string $method, string $path, array $body = [], array $query = []) {
    $r = new WP_REST_Request($method, '/emlak/v1' . $path);
    if ($body) {
        $r->set_header('content-type', 'application/json');
        $r->set_body(wp_json_encode($body));
    }
    foreach ($query as $k => $v) {
        $r->set_param($k, $v);
    }
    $res = rest_do_request($r);
    return [$res->get_status(), $res->get_data()];
};
try {
    // ---- Yardımcılar ----
    $t('sayı: "150.000" → 150000', ec_crm_num('150.000') === 150000.0);
    $t('sayı: "1.250,50" → 1250.5', ec_crm_num('1.250,50') === 1250.5);
    $t('sayı: "85,5" → 85.5', ec_crm_num('85,5') === 85.5);
    $t('sayı: "£2,500" → 2500', ec_crm_num('£2,500') === 2500.0);
    $t('sayı: boş → null', ec_crm_num('') === null);
    $red = ec_crm_redact('Ahmet 0533 123 45 67 ahmet@ornek.com 2+1 150000 sterlin', $f);
    $t('kişisel veri ayıklandı (yapay zekâya gitmez)', !str_contains($red, '0533') && !str_contains($red, 'ahmet@') && $f['phone'] === '0533 123 45 67' && $f['email'] === 'ahmet@ornek.com', $red);
    $t('ayıklama fiyatı bozmaz', str_contains($red, '150000'), $red);
    $t('kriter: yalnız mode → boş', ec_crm_criteria_clean(['mode' => 'sale']) === []);
    $c = ec_crm_criteria_clean(['mode' => 'rent', 'city' => 'girne', 'rooms' => ['2+1', 'xx'], 'max' => '900', 'q' => 'x']);
    $t('kriter temizlendi', $c['mode'] === 'rent' && $c['city'] === 'girne' && $c['rooms'] === ['2+1'] && $c['max'] === 900 && !isset($c['q']), $c);

    // ---- Yetki ----
    update_option('ec_kurucu', array_fill_keys(range(900001, 900100), ec_now()), false); // kurucu kontenjanı dolu
    $S = $mk('danisman', 'CRM Standart Danışman', null, true);
    ec_subscription_grant($S, ['package_id' => $codes['standart']]);
    $P = $mk('ofis', 'CRM Premium Ofis', null, true);
    ec_subscription_grant($P, ['package_id' => $codes['premium']]);
    $M1 = $mk('danisman', 'CRM Ekip Ayşe', $P, true);
    $M2 = $mk('danisman', 'CRM Ekip Mehmet', $P);
    $t('Standart: CRM Pro yok', !ec_crm_pro(ec_agent($S)));
    $t('Premium: CRM Pro var', ec_crm_pro(ec_agent($P)));
    $t('Premium ofisin danışmanı: CRM Pro var', ec_crm_pro(ec_agent($M1)));
    $t('ofis kapsamı ekibi içerir', ec_crm_scope(ec_agent($P)) == [$P, $M1, $M2], ec_crm_scope(ec_agent($P)));
    wp_set_current_user((int) ec_agent($S)['wp_user_id']);
    [$code] = $rest('GET', '/me/crm/board');
    $t('REST: Standart üyeye 402 (paket gerekli)', $code === 402, $code);

    // ---- Müşteri + eşleşme ----
    $L1 = $listing($M2, ['price' => 140000]);
    $L2 = $listing($M2, ['price' => 160000, 'city' => 'girne']);
    $Lx = $listing($M2, ['price' => 400000]); // bütçe dışı
    $Ly = $listing($S, ['price' => 150000]); // başka ofis (Standart üye)
    wp_set_current_user((int) ec_agent($P)['wp_user_id']);
    [$code, $d] = $rest('POST', '/me/crm/leads', ['name' => 'Test Müşteri Ahmet', 'phone' => '+90 533 111 22 33', 'lang' => 'en', 'value' => '150.000', 'currency' => 'GBP', 'commission_pct' => '3', 'tags' => 'sıcak, yatırımcı',
        'criteria' => ['mode' => 'sale', 'city' => 'girne', 'ptype' => 'konut', 'rooms' => ['2+1'], 'min' => 120000, 'max' => 200000, 'currency' => 'GBP']]);
    $lead = $d['lead'] ?? [];
    $lid = (int) ($lead['id'] ?? 0);
    $t('REST: müşteri eklendi', $code === 200 && $lid > 0, [$code, $d]);
    $mids = array_column($lead['matches'] ?? [], 'id');
    $t('eşleşme: bütçedeki ilanlar bulundu', in_array($L1, $mids, true) && in_array($L2, $mids, true), $mids);
    $t('eşleşme: bütçe dışı ilan yok', !in_array($Lx, $mids, true));
    $t('eşleşme: başka ofisin ilanı da var (AdaCasa geneli)', in_array($Ly, $mids, true));
    $m1 = array_values(array_filter($lead['matches'], fn($m) => $m['id'] === $L1))[0] ?? [];
    $t('eşleşme: kendi portföyü işaretli', !empty($m1['own']));
    $t('WhatsApp metni müşterinin dilinde (EN)', str_starts_with($m1['text'] ?? '', 'Hello Test') && str_contains($m1['wa'] ?? '', 'wa.me/905331112233'), $m1['text'] ?? '');
    $t('tutar + komisyon', $lead['value'] == 150000 && $lead['commission'] == 4500 && $lead['tags'] === ['sıcak', 'yatırımcı'], [$lead['value'], $lead['commission'], $lead['tags']]);

    [$code, $d] = $rest('POST', "/me/crm/leads/$lid", ['criteria' => ['mode' => 'sale', 'city' => 'girne', 'ptype' => 'konut', 'rooms' => ['2+1'], 'min' => 120000, 'max' => 200000, 'currency' => 'GBP', 'own' => 1]]);
    $mids = array_column($d['lead']['matches'] ?? [], 'id');
    $t('yalnız kendi portföyüm seçeneği', in_array($L1, $mids, true) && !in_array($Ly, $mids, true), $mids);

    // Gönderildi işaretle
    [$code] = $rest('POST', "/me/crm/leads/$lid/matches/$L1", ['sent' => 1]);
    $row = ec_crm_lead_row($lid, ec_agent($P));
    $t('ilan gönderildi → ilk temas ve aşama "Arandı"', $code === 200 && $row['first_contact'] && $row['stage'] === 'contacted', [$row['stage'], $row['first_contact']]);

    // Yeni ilan → saatlik tarama bildirir
    $wpdb->update(ec_table('leads'), ['match_at' => gmdate('Y-m-d H:i:s', time() - 120)], ['id' => $lid]);
    $L3 = $listing($M1, ['price' => 155000]);
    $per = ec_crm_match_sweep();
    $t('saatlik tarama: yeni ilan bulundu', !empty($per[$P]) && $per[$P][0]['n'] >= 1, $per[$P] ?? $per);
    $t('yeni eşleşme kayıtlı', (bool) $wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . ec_table('crm_matches') . ' WHERE lead_id = %d AND listing_id = %d', $lid, $L3)));

    // İlan sayfasından gelen talep → otomatik kriter
    $wpdb->insert(ec_table('leads'), ['agent_id' => $M2, 'listing_id' => $L1, 'name' => 'Test İlan Soran', 'phone' => '05339998877', 'message' => 'Bilgi', 'lang' => 'tr', 'status' => 'new', 'kind' => 'message', 'source' => 'site', 'created_at' => gmdate('Y-m-d H:i:s', time() - 3 * HOUR_IN_SECONDS)]);
    $q = (int) $wpdb->insert_id;
    ec_crm_match_sweep();
    $qr = $wpdb->get_row("SELECT * FROM " . ec_table('leads') . " WHERE id = $q", ARRAY_A);
    ec_crm_event_add($qr, $P, 'call', 'Aradım');
    $qc = ec_crm_criteria_clean((string) $qr['criteria']);
    $t('ilan talebi: kriter ilandan çıkarıldı (±%25)', !empty($qc['auto']) && $qc['city'] === 'girne' && $qc['min'] === 105000 && $qc['max'] === 175000, $qc);
    $qm = $wpdb->get_col("SELECT listing_id FROM " . ec_table('crm_matches') . " WHERE lead_id = $q");
    $t('ilan talebi: benzer ilanlar eşleşti, sorduğu ilan hariç', in_array((string) $L2, $qm, true) && !in_array((string) $L1, $qm, true), $qm);

    // Olaylar ve görevler
    [$code] = $rest('POST', "/me/crm/leads/$lid/events", ['type' => 'task', 'body' => 'Teklifi sor', 'due' => wp_date('Y-m-d\TH:i', time() + 10 * MINUTE_IN_SECONDS)]);
    $t('görev eklendi', $code === 200);
    $t('görev hatırlatması gönderildi (1)', ec_crm_task_reminders() === 1);
    $t('görev hatırlatması bir kez', ec_crm_task_reminders() === 0);
    [$code, $tk] = $rest('GET', '/me/crm/tasks');
    $task = array_values(array_filter($tk['tasks'], fn($x) => $x['lead_id'] === $lid))[0] ?? [];
    $t('görev listesi: bugün', ($task['bucket'] ?? '') === 'today', $task);
    $dg = ec_crm_digest_text(ec_agent($P));
    $t('sabah özeti görevi içeriyor', str_contains($dg, 'Teklifi sor') && str_contains($dg, 'Test Müşteri Ahmet'), $dg);
    [$code] = $rest('POST', '/me/crm/events/' . $task['id'], ['done' => 1]);
    $t('görev tamamlandı', $code === 200 && $wpdb->get_var('SELECT done_at FROM ' . ec_table('crm_events') . ' WHERE id = ' . (int) $task['id']));
    ec_crm_tg_callback('x', 'ct', (string) $task['id'], fn() => null); // bağlı olmayan sohbet: hata vermemeli
    $t('Telegram geri çağrısı güvenli', true);

    // Aşama: kazanıldı
    [$code, $d] = $rest('POST', "/me/crm/leads/$lid", ['stage' => 'won']);
    $t('aşama kazanıldı', ($d['lead']['stage'] ?? '') === 'won' && $d['lead']['status'] === 'done');
    $types = array_column($d['lead']['events'], 'type');
    $t('geçmişte aşama kayıtları var', count(array_keys($types, 'stage', true)) >= 2, $types);

    // Sessiz müşteri uyarısı
    $wpdb->insert(ec_table('leads'), ['agent_id' => $M1, 'name' => 'Test Sessiz Müşteri', 'phone' => '0533 000 11 22', 'message' => '', 'lang' => 'tr', 'status' => 'read', 'kind' => 'manual', 'stage' => 'contacted', 'source' => 'manual', 'created_at' => gmdate('Y-m-d H:i:s', time() - 20 * DAY_IN_SECONDS), 'last_contact' => gmdate('Y-m-d H:i:s', time() - 10 * DAY_IN_SECONDS), 'first_contact' => gmdate('Y-m-d H:i:s', time() - 19 * DAY_IN_SECONDS)]);
    $sid = (int) $wpdb->insert_id;
    [$code, $b] = $rest('GET', '/me/crm/board');
    $sl = array_values(array_filter($b['leads'], fn($x) => $x['id'] === $sid))[0] ?? [];
    $t('pano: ekibin müşterisi görünüyor + danışman adı', ($sl['agent_name'] ?? '') === 'CRM Ekip Ayşe', $sl['agent_name'] ?? '');
    $t('pano: 10 gündür aranmadı uyarısı', !empty($sl['stale']) && $sl['idle_days'] === 10, [$sl['stale'] ?? null, $sl['idle_days'] ?? null]);
    $t('pano: 6 aşama', count($b['stages']) === 6);

    // Atama
    [$code] = $rest('POST', "/me/crm/leads/$sid/assign", ['to' => $M2]);
    $t('ofis atama yaptı', $code === 200 && (int) $wpdb->get_var("SELECT agent_id FROM " . ec_table('leads') . " WHERE id = $sid") === $M2);
    [$code] = $rest('POST', "/me/crm/leads/$sid/assign", ['to' => $S]);
    $t('ekip dışına atama engellendi', $code === 403, $code);
    // Danışman başka danışmanın müşterisini göremez
    wp_set_current_user((int) ec_agent($M1)['wp_user_id']);
    [$code] = $rest('GET', "/me/crm/leads/$sid");
    $t('danışman başkasının müşterisini göremez', $code === 404, $code);
    wp_set_current_user((int) ec_agent($P)['wp_user_id']);

    // Sırayla dağıtım
    $rest('POST', '/me/crm/settings', ['route_rr' => 1]);
    $wpdb->insert(ec_table('leads'), ['agent_id' => $P, 'name' => 'Test RR 1', 'message' => 'x', 'lang' => 'tr', 'status' => 'new', 'kind' => 'request', 'source' => 'request', 'created_at' => ec_now()]);
    $r1 = (int) $wpdb->insert_id;
    $wpdb->insert(ec_table('leads'), ['agent_id' => $P, 'name' => 'Test RR 2', 'message' => 'x', 'lang' => 'tr', 'status' => 'new', 'kind' => 'request', 'source' => 'request', 'created_at' => ec_now()]);
    $r2 = (int) $wpdb->insert_id;
    update_option('ec_crm_rr', [], false);
    ec_crm_route_sweep();
    $a1 = (int) $wpdb->get_var("SELECT agent_id FROM " . ec_table('leads') . " WHERE id = $r1");
    $a2 = (int) $wpdb->get_var("SELECT agent_id FROM " . ec_table('leads') . " WHERE id = $r2");
    $t('sırayla dağıtım: iki talep iki farklı danışmana', in_array($a1, [$M1, $M2], true) && in_array($a2, [$M1, $M2], true) && $a1 !== $a2, [$a1, $a2]);
    $rest('POST', '/me/crm/settings', ['route_rr' => 0]);

    // Rapor ve CSV
    [$code, $rp] = $rest('GET', '/me/crm/report', [], ['days' => 0]);
    $t('rapor: kazanılan tutar ve komisyon', ($rp['total']['won'] ?? 0) === 1 && ($rp['total']['won_gbp'] ?? 0) == 150000 && ($rp['total']['comm_gbp'] ?? 0) == 4500, $rp['total'] ?? $rp);
    $t('rapor: ilk dönüş süresi hesaplandı', $rp['total']['resp_avg_h'] !== null, $rp['total']);
    $t('rapor: danışman karşılaştırması', count($rp['agents']) >= 2, count($rp['agents']));
    $t('rapor: huni 5 basamak', count($rp['funnel']) === 5 && $rp['funnel'][0]['n'] >= $rp['funnel'][4]['n']);
    ob_start();
    try {
        add_filter('wp_die_handler', fn() => fn() => null);
        $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('leads') . ' WHERE id = ' . $lid, ARRAY_A);
        $o = fopen('php://memory', 'w+');
        fputcsv($o, [ec_crm_criteria_text(ec_crm_criteria_clean((string) $rows[0]['criteria']))], ';');
        rewind($o);
        $csvLine = stream_get_contents($o);
    } finally {
        ob_end_clean();
    }
    $t('CSV kriter metni Türkçe', str_contains($csvLine, 'Satılık') && str_contains($csvLine, 'Girne'), $csvLine);

    // Telegram önerisi (yapay zekâsız): kaydet
    $prop = ['name' => 'Test Telegram Müşteri', 'phone' => '0542 555 66 77', 'email' => '', 'lang' => 'ru', 'notes' => 'Bütçe esnek', 'value' => 90000.0, 'currency' => 'GBP', 'stage' => null,
        'criteria' => ec_crm_criteria_clean(['mode' => 'sale', 'city' => 'girne', 'ptype' => 'konut', 'max' => 170000]), 'task' => ['text' => 'Ara', 'due_utc' => gmdate('Y-m-d H:i:s', time() + DAY_IN_SECONDS)]];
    $nid = ec_crm_apply_proposal(ec_agent($P), $prop);
    $nr = ec_crm_lead_row((int) $nid, ec_agent($P));
    $t('Telegram önerisi kaydedildi (kaynak telegram, dil RU)', $nr && $nr['source'] === 'telegram' && $nr['lang'] === 'ru' && (float) $nr['value'] === 90000.0, $nr);
    $t('Telegram önerisi: görev kuruldu', (int) $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('crm_events') . " WHERE lead_id = $nid AND type = 'task'") === 1);
    $ex = ec_crm_find_existing(ec_agent($P), 'Kimse', '+90 (542) 555 6677');
    $t('aynı telefon → mevcut müşteri bulundu', $ex && (int) $ex['id'] === (int) $nid);
    $nid2 = ec_crm_apply_proposal(ec_agent($P), ['notes' => 'Cuma gezmeye gelecek', 'task' => null, 'criteria' => [], 'value' => null, 'stage' => 'viewing'] + $prop, (int) $nid);
    $t('mevcut müşteriye not + aşama eklendi', $nid2 === (int) $nid && ec_crm_lead_row((int) $nid, ec_agent($P))['stage'] === 'viewing');
    $mr = ec_crm_matches_present((int) $nid, ec_crm_lead_row((int) $nid, ec_agent($P)), ec_agent($P));
    $t('Rusça WhatsApp metni', $mr && str_starts_with($mr[0]['text'], 'Здравствуйте'), $mr[0]['text'] ?? '');

    // Telegram komutu: Standart üyeye kilit mesajı
    $sent = [];
    add_filter('pre_http_request', function ($pre, $args, $url) use (&$sent) {
        if (str_contains($url, 'api.telegram.org')) {
            $sent[] = json_decode($args['body'] ?? '{}', true)['text'] ?? '';
        }
        return $pre;
    }, 5, 3);
    if (ec_tg_ready()) {
        $handled = ec_crm_tg_command('1', ec_agent($S), 'Müşteri: Ali Veli 0533 111 22 33 Girne 2+1');
        $t('Telegram: Standart üye kilit mesajı', $handled && str_contains(end($sent) ?: '', 'Premium'), end($sent));
        $handled = ec_crm_tg_command('1', ec_agent($P), '/gorevler');
        $t('Telegram /gorevler yanıtı', $handled && str_contains(end($sent) ?: '', 'CRM özetiniz'), end($sent));
    }
    $t('Telegram: ilan metni CRM komutu sayılmaz', !ec_crm_tg_command('1', ec_agent($P), 'Girne merkezde satılık 2+1 daire 150.000 sterlin'));

    // ---- Kalıcı silme ----
    [$code, $d] = $rest('POST', '/me/crm/leads', ['name' => 'Silinecek Müşteri', 'phone' => '0533 999 88 77']);
    $delId = (int) ($d['lead']['id'] ?? $d['id'] ?? 0);
    $rest('POST', "/me/crm/leads/$delId/events", ['type' => 'note', 'body' => 'not']);
    [$code] = $rest('POST', "/me/crm/leads/$delId", ['spam' => 1]);
    $t('müşteri kalıcı silindi (notlarıyla)', $code === 200 && $delId && !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('leads') . ' WHERE id = %d', $delId)) && !$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('crm_events') . ' WHERE lead_id = %d', $delId)), $delId);

    // ---- Kira takibi ----
    $start = wp_date('Y-m-d', strtotime('first day of -2 months'));
    $dueDay = (int) wp_date('j', strtotime('-5 days'));
    [$code, $d] = $rest('POST', '/me/rentals', ['title' => 'Test Kira Dairesi', 'tenant_name' => 'Test Kiracı John', 'tenant_phone' => '+44 7700 900123', 'tenant_lang' => 'en', 'owner_name' => 'Test Ev Sahibi', 'owner_phone' => '0533 444 55 66',
        'amount' => '800', 'currency' => 'GBP', 'due_day' => $dueDay, 'start_date' => $start, 'end_date' => wp_date('Y-m-d', strtotime('+25 days')), 'deposit' => '1.600', 'fee_pct' => '10']);
    $rid = (int) ($d['id'] ?? 0);
    $t('kira sözleşmesi eklendi', $code === 200 && $rid > 0, $d);
    [$code, $rl] = $rest('GET', '/me/rentals');
    $rr = array_values(array_filter($rl['rentals'], fn($x) => $x['id'] === $rid))[0] ?? [];
    $t('3 dönem, gecikmede', count($rr['periods'] ?? []) === 3 && $rr['state'] === 'overdue', [$rr['state'] ?? null, count($rr['periods'] ?? [])]);
    $t('borç = 3 × 800 (bu ayınki de geçti)', ($rr['owed'] ?? 0) == 2400 || ($dueDay > (int) wp_date('j') && ($rr['owed'] ?? 0) == 1600), $rr['owed'] ?? null);
    $t('kiracıya İngilizce hatırlatma bağlantısı', str_contains(rawurldecode($rr['remind_wa'] ?? ''), 'Hello Test') && str_contains($rr['remind_wa'], 'wa.me/447700900123'));
    $t('depozito 1.600', ($rr['deposit'] ?? 0) == 1600);
    foreach (array_column($rr['periods'], 'period') as $per) {
        $rest('POST', "/me/rentals/$rid/pay", ['period' => $per, 'amount' => 800, 'paid_on' => wp_date('Y-m-d')]);
    }
    [$code, $d] = $rest('POST', "/me/rentals/$rid/pay", ['period' => wp_date('Y-m'), 'amount' => 800]);
    $t('tüm dönemler ödendi → durum normal', in_array($d['rental']['state'] ?? '', ['ok', 'soon'], true) && $d['rental']['owed'] == 0, [$d['rental']['state'] ?? null, $d['rental']['owed'] ?? null]);
    [$code, $os] = $rest('GET', "/me/rentals/$rid/owner", [], ['year' => wp_date('Y')]);
    $t('ev sahibi özeti: komisyon %10 ve net', str_contains($os['text'] ?? '', 'Yönetim ücreti') && str_contains($os['text'], 'Size net') && str_contains($os['wa'], 'wa.me/905334445566'), $os['text'] ?? $os);
    $wpdb->update(ec_table('rentals'), ['rem_sent' => ''], ['id' => $rid]);
    $wpdb->delete(ec_table('rent_payments'), ['rental_id' => $rid, 'period' => wp_date('Y-m', strtotime('first day of -1 month'))]);
    $n1 = ec_rentals_reminders();
    $flags = $wpdb->get_var("SELECT rem_sent FROM " . ec_table('rentals') . " WHERE id = $rid");
    $t('kira hatırlatması: gecikme + sözleşme bitişi', $n1 >= 2 && str_contains($flags, ':o') && str_contains($flags, 'end30'), [$n1, $flags]);
    $t('kira hatırlatması bir kez', ec_rentals_reminders() === 0);
    $t('sabah özetinde geciken kira', str_contains(implode("\n", ec_rentals_digest_lines(ec_agent($P))), 'Geciken kiralar'));

    // ---- Günlük kiralık takvimi ----
    $DL = $listing($M1, ['mode' => 'daily', 'price' => 120, 'deed_type' => null, 'min_nights' => 3]);
    [$code, $d] = $rest('POST', '/me/units', ['name' => 'Test Villa', 'listing_id' => $DL, 'ical_in' => 'http://kotu-adres.test/x.ics webcal://www.airbnb.com/calendar/ical/123.ics?s=abc']);
    $uid = (int) ($d['id'] ?? 0);
    $urow = $wpdb->get_row("SELECT * FROM " . ec_table('units') . " WHERE id = $uid", ARRAY_A);
    $t('ev eklendi, yalnız https iCal kabul (webcal → https)', $uid && $urow['ical_in'] === 'https://www.airbnb.com/calendar/ical/123.ics?s=abc', $urow['ical_in'] ?? $d);
    $in = wp_date('Y-m-d', strtotime('+3 days'));
    $out = wp_date('Y-m-d', strtotime('+7 days'));
    [$code] = $rest('POST', "/me/units/$uid/bookings", ['id' => 0, 'guest_name' => 'Test Misafir', 'guest_phone' => '0533 222 33 44', 'in' => $in, 'out' => $out, 'price' => '480', 'source' => 'direct']);
    $t('rezervasyon eklendi', $code === 200);
    [$code, $e] = $rest('POST', "/me/units/$uid/bookings", ['guest_name' => 'Çakışan', 'in' => wp_date('Y-m-d', strtotime('+5 days')), 'out' => wp_date('Y-m-d', strtotime('+9 days'))]);
    $t('çakışma uyarısı (409)', $code === 409, $code);
    [$code] = $rest('POST', "/me/units/$uid/bookings", ['guest_name' => 'Çakışan', 'in' => wp_date('Y-m-d', strtotime('+5 days')), 'out' => wp_date('Y-m-d', strtotime('+9 days')), 'force' => 1]);
    $t('yine de kaydet', $code === 200);
    [$code] = $rest('POST', "/me/units/$uid/bookings", ['in' => $out, 'out' => $in]);
    $t('ters tarih reddedildi', $code === 400);
    [$code, $cal] = $rest('GET', '/me/units', [], ['month' => wp_date('Y-m', strtotime($in))]);
    $cu = array_values(array_filter($cal['units'], fn($x) => $x['id'] === $uid))[0] ?? [];
    $t('takvim: rezervasyonlar ve doluluk', count($cu['bookings'] ?? []) >= 1 && ($cu['occupancy'] ?? 0) > 0, $cu['occupancy'] ?? $cal);
    $ics = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:abc123@airbnb\r\nDTSTART;VALUE=DATE:20270110\r\nDTEND;VALUE=DATE:20270114\r\nSUMMARY:Reserved\r\nEND:VEVENT\r\nBEGIN:VEVENT\r\nUID:x2\r\nDTSTART:20270201T140000Z\r\nDTEND:20270203T100000Z\r\nSUMMARY:Booking\\, John\r\nEND:VEVENT\r\nEND:VCALENDAR";
    $ev = ec_ical_parse($ics);
    $t('iCal okuma (tarih + saatli)', count($ev) === 2 && $ev[0]['in'] === '2027-01-10' && $ev[0]['out'] === '2027-01-14' && $ev[1]['in'] === '2027-02-01' && $ev[1]['summary'] === 'Booking, John', $ev);
    $html = wp_remote_retrieve_body(wp_remote_get(add_query_arg('ec_ical', $urow['token'], home_url('/')), ['timeout' => 20]));
    $t('iCal dışa aktarma: VEVENT, misafir adı yok', str_contains($html, 'BEGIN:VCALENDAR') && substr_count($html, 'BEGIN:VEVENT') === 2 && !str_contains($html, 'Test Misafir'), substr($html, 0, 200));
    $busy = rest_do_request(new WP_REST_Request('GET', "/emlak/v1/listings/$DL/busy"))->get_data();
    $t('ilan sayfası için dolu günler (herkese açık, isimsiz)', count($busy['busy']) === 2 && !str_contains(wp_json_encode($busy), 'Misafir'), $busy);
    $wpdb->insert(ec_table('bookings'), ['unit_id' => $uid, 'guest_name' => 'Test Bugün Giren', 'check_in' => wp_date('Y-m-d'), 'check_out' => wp_date('Y-m-d', strtotime('+2 days')), 'source' => 'direct', 'created_at' => ec_now()]);
    $t('sabah özetinde bugün giriş', str_contains(implode("\n", ec_rentals_digest_lines(ec_agent($P))), 'Bugün giriş'));

    // ---- Panel sayfası ----
    wp_set_current_user(0);
} catch (Throwable $e) {
    $t('istisna yok', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
} finally {
    foreach ($made as $aid) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $aid)) as $lid2) {
            $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $lid2]);
            $wpdb->delete(ec_table('usage'), ['listing_id' => $lid2]);
            $wpdb->delete(ec_table('listings'), ['id' => $lid2]);
            $wpdb->delete(ec_table('crm_matches'), ['listing_id' => $lid2]);
        }
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('leads') . ' WHERE agent_id = %d', $aid)) as $ld) {
            $wpdb->delete(ec_table('crm_events'), ['lead_id' => $ld]);
            $wpdb->delete(ec_table('crm_matches'), ['lead_id' => $ld]);
            $wpdb->delete(ec_table('leads'), ['id' => $ld]);
        }
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('rentals') . ' WHERE agent_id = %d', $aid)) as $r) {
            $wpdb->delete(ec_table('rent_payments'), ['rental_id' => $r]);
            $wpdb->delete(ec_table('rentals'), ['id' => $r]);
        }
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('units') . ' WHERE agent_id = %d', $aid)) as $u) {
            $wpdb->delete(ec_table('bookings'), ['unit_id' => $u]);
            $wpdb->delete(ec_table('units'), ['id' => $u]);
        }
        $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $aid]);
        $wpdb->delete(ec_table('agents'), ['id' => $aid]);
    }
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach ($users as $u) {
        wp_delete_user($u);
    }
    update_option('ec_kurucu', $kurucuBackup, false);
    update_option('ec_crm_route', $routeBackup, false);
    update_option('ec_crm_rr', $rrBackup, false);
}
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
