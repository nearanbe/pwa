<?php
/** Site asistanı: düz metin temizliği ve "(Deneme)" ilanlarının örnek sayılması (1.69.5). */
global $wpdb; $ok = 0; $bad = 0;
$t = function ($ad, $k) use (&$ok, &$bad) { $k ? $ok++ : ($bad++ . print("✗ $ad\n")); };
$t('kalın', ec_asistan_duz_metin("- **Alsancak 2+1**: £145.000") === '- Alsancak 2+1: £145.000');
$t('başlık', ec_asistan_duz_metin("## Sonuç\nmetin #ikamet") === "Sonuç\nmetin #ikamet");
$t('bağlantı', ec_asistan_duz_metin('[Rehber](https://a.com/tr/x/#ikamet) bakın') === 'Rehber: https://a.com/tr/x/#ikamet bakın');
$t('adres bozulmaz', ec_asistan_duz_metin('https://a.com/?rooms%5B0%5D=2%2B1&ai=1') === 'https://a.com/?rooms%5B0%5D=2%2B1&ai=1');
$t('arapça', ec_asistan_duz_metin('رسوم **5.5%** هنا') === 'رسوم 5.5% هنا');
$L = ec_table('listings'); $I = ec_table('listing_i18n'); $wpdb->query('START TRANSACTION');
$demo = array_filter(array_map('intval', (array) get_option('ec_demo_agents', [])));
$id = (int) $wpdb->get_var("SELECT l.id FROM $L l WHERE 1=1" . ec_index_real_where('l') . ' ORDER BY l.id DESC LIMIT 1');
$t('gerçek ilan bulundu', $id > 0);
$t('gerçek ilan örnek değil', ec_asistan_demo_ids([$id]) === []);
$wpdb->query("UPDATE $I SET title = CONCAT('(Deneme) ', title) WHERE listing_id = $id AND lang = 'tr'");
$t('(Deneme) örnek sayılır', ec_asistan_demo_ids([$id]) === [$id]);
$wpdb->query('ROLLBACK');
$t('geri alındı', ec_asistan_demo_ids([$id]) === []);
$t('boş liste', ec_asistan_demo_ids([]) === []);
echo "$ok geçti, $bad kaldı\n";
