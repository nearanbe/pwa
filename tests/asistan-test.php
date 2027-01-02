<?php
// Müşteri asistanı testi: wp eval-file tests/asistan-test.php (Claude taklidi: tests/claude-taklit.php dosyasını wp-content/mu-plugins/ altına kopyalayın)
$ok = 0; $bad = 0;
$t = function ($ad, $kosul) use (&$ok, &$bad) { if ($kosul) { $ok++; echo "✓ $ad\n"; } else { $bad++; echo "✗ $ad\n"; } };
delete_transient('ec_asistan_gun_' . wp_date('Ymd'));
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_ec_rl_%' OR option_name LIKE '_transient_timeout_ec_rl_%'");
update_option('ec_turnstile', []);

// 1 Ayar ve açık/kapalı
update_option('ec_asistan', ['on' => 0]);
$t('kapalıyken 503', is_wp_error($r = ec_asistan_sohbet([['role' => 'user', 'content' => 'merhaba']], 'tr')) && $r->get_error_code() === 'ec_off');
update_option('ec_asistan', ['on' => 1, 'model' => 'claude-haiku-5-5', 'daily' => 800, 'hourly' => 40]);

// 2 Basit yanıt + Koçanı düzeltmesi
$r = ec_asistan_sohbet([['role' => 'user', 'content' => 'merhaba']], 'tr');
$t('basit yanıt', is_array($r) && str_contains($r['reply'], 'Merhaba'));
$t('"Koçanı" → "Koçan"', !str_contains($r['reply'], 'Koçanı') && str_contains($r['reply'], 'Koçan'));

// 3 Arama aracı → kartlar
$r = ec_asistan_sohbet([['role' => 'user', 'content' => 'Girne satılık 2+1']], 'tr');
$t('arama sonrası metin', is_array($r) && str_contains($r['reply'], 'Sonuçlar'));
$t('kartlar geldi (≤5)', count($r['cards']) > 0 && count($r['cards']) <= 5);
$k = $r['cards'][0] ?? [];
$t('kart alanları', !empty($k['url']) && !empty($k['price_text']) && str_starts_with($k['price_text'], '£') && isset($k['img']));
$t('kart Girne', str_contains($k['place'] ?? '', 'Girne'));
$did = (int) $wpdb->get_var("SELECT id FROM {$wpdb->prefix}ec_listings WHERE source='demo' AND status='published' LIMIT 1");
$f0 = null;
[$o0] = ec_asistan_arac_calistir('get_listing', ['id' => $did], 'tr', $f0);
$t('demo ilan işaretli', !$did || json_decode($o0, true)['demo_listing'] === true);

// 4 Masraf aracı
$r = ec_asistan_sohbet([['role' => 'user', 'content' => 'ev alırken masraflar?']], 'tr');
$t('masraf aracı sonucu', str_contains($r['reply'], 'deed'));

// 5 Form aracı
$r = ec_asistan_sohbet([['role' => 'user', 'content' => 'Girne evleri'], ['role' => 'assistant', 'content' => 'x'], ['role' => 'user', 'content' => 'görmek istiyorum']], 'tr');
$t('form istendi', is_array($r['form']) && $r['form']['topic'] === 'search' && str_contains($r['form']['summary'], 'Girne'));

// 6 Geçmiş temizliği: boş, asistanla başlayan, aynı rol
$t('boş mesaj reddi', is_wp_error(ec_asistan_sohbet([], 'tr')));
$t('son mesaj asistansa ret', is_wp_error(ec_asistan_sohbet([['role' => 'user', 'content' => 'a'], ['role' => 'assistant', 'content' => 'b']], 'tr')));
$r = ec_asistan_sohbet([['role' => 'assistant', 'content' => 'önce'], ['role' => 'user', 'content' => 'merhaba'], ['role' => 'user', 'content' => 'nasılsın']], 'tr');
$t('asistanla başlayan geçmiş kırpıldı', is_array($r));

// 7 İlan sayfası bağlamı ve get_listing
$lid = (int) $wpdb->get_var("SELECT id FROM {$wpdb->prefix}ec_listings WHERE status='published' ORDER BY id LIMIT 1");
$form = null;
[$out, $cards] = ec_asistan_arac_calistir('get_listing', ['id' => $lid], 'tr', $form);
$d = json_decode($out, true);
$t('get_listing ayrıntı', ($d['id'] ?? 0) === $lid && isset($d['title_deed']) && count($cards) === 1);
[$out] = ec_asistan_arac_calistir('get_listing', ['id' => 999999], 'tr', $form);
$t('olmayan ilan hatası', str_contains($out, 'not found'));
[$out] = ec_asistan_arac_calistir('offer_contact_form', ['topic' => 'listing', 'listing_id' => 999999, 'summary' => 'x'], 'tr', $form);
$t('geçersiz ilanda form → search', $form['topic'] === 'search' && $form['listing_id'] === null);

// 8 Yönerge içeriği
$y = ec_asistan_yonerge('tr');
$t('yönergede SSS', str_contains($y, 'Q: ') && str_contains($y, 'FAQ'));
$t('yönergede yasaklar', str_contains($y, 'evlek') && str_contains($y, 'Koçanı'));
$t('yönergede site adresleri', str_contains($y, ec_url_section('agents', 'tr')));
$t('RU yönergesi RU SSS', str_contains(ec_asistan_yonerge('ru'), 'Нужно ли платить'));

// 9 İletişim: ilan talebi
$n0 = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ec_leads");
$r = ec_asistan_iletisim(['topic' => 'listing', 'listing_id' => $lid, 'name' => 'Test Kişi', 'phone' => '+90 548 000 00 00', 'note' => 'Cumartesi görmek istiyorum', 'consent' => 1, 'lang' => 'tr']);
$row = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}ec_leads ORDER BY id DESC LIMIT 1", ARRAY_A);
$t('ilan talebi kaydedildi', $r === true && (int) $row['listing_id'] === $lid && str_contains($row['message'], 'Site asistanı'));
// onaysız
$r = ec_asistan_iletisim(['topic' => 'listing', 'listing_id' => $lid, 'name' => 'Test', 'phone' => '5480000000', 'consent' => 0]);
$t('onay kutusu zorunlu', is_wp_error($r) && $r->get_error_code() === 'ec_invalid');
// emlak talebi (search)
$r = ec_asistan_iletisim(['topic' => 'search', 'name' => 'Arayan', 'phone' => '5481112233', 'note' => 'Girne 2+1 satılık arıyorum', 'consent' => 1]);
$t('emlak talebi iletildi', $r === true && (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ec_leads WHERE kind='request' AND message LIKE '%Site asistanı%'") > 0);
// emlakçı
$mails = [];
add_filter('pre_wp_mail', function ($n, $a) use (&$mails) { $mails[] = $a; return true; }, 10, 2);
$r = ec_asistan_iletisim(['topic' => 'agent', 'name' => 'Ofis Sahibi', 'phone' => '5482223344', 'note' => 'İlan vermek istiyoruz', 'consent' => 1]);
$t('emlakçı ilgisi yöneticiye', $r === true && $mails && str_contains($mails[0]['message'], 'Emlakçı') && str_contains($mails[0]['message'], 'Ofis Sahibi'));
$r = ec_asistan_iletisim(['topic' => 'other', 'name' => 'Bot', 'phone' => '5482223344', 'consent' => 1, 'website' => 'spam']);
$t('bal küpü engeli', is_wp_error($r));
$r = ec_asistan_iletisim(['topic' => 'other', 'name' => '', 'phone' => '12', 'consent' => 1]);
$t('ad/telefon doğrulaması', is_wp_error($r) && isset($r->get_error_data()['fields']['name'], $r->get_error_data()['fields']['phone']));
$s = get_option('ec_asistan_sayac')[wp_date('Y-m-d')] ?? [];
$t('sayaçlar', ($s['mesaj'] ?? 0) >= 5 && ($s['form_listing'] ?? 0) >= 1 && ($s['form_agent'] ?? 0) >= 1);

// 10 Günlük sınır
update_option('ec_asistan', ['on' => 1, 'daily' => 1]);
set_transient('ec_asistan_gun_' . wp_date('Ymd'), 5, DAY_IN_SECONDS);
$r = ec_asistan_sohbet([['role' => 'user', 'content' => 'merhaba']], 'tr');
$t('günlük sınır 429', is_wp_error($r) && $r->get_error_data()['status'] === 429);
update_option('ec_asistan', ['on' => 1, 'model' => 'claude-haiku-5-5', 'daily' => 800, 'hourly' => 40]);
delete_transient('ec_asistan_gun_' . wp_date('Ymd'));

// 11 REST
$req = new WP_REST_Request('POST', '/' . EC_NS . '/assistant');
$req->set_header('content-type', 'application/json');
$req->set_body(wp_json_encode(['messages' => [['role' => 'user', 'content' => 'merhaba']], 'lang' => 'en']));
$res = rest_do_request($req);
$t('REST /assistant 200', $res->get_status() === 200 && isset($res->get_data()['reply']));

echo "\n$ok geçti, $bad kaldı\n";
