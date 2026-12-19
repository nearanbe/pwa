<?php
/**
 * Fiyat endeksi: yalnız gerçek ilan + yayın kapısı (adacasa-core 1.48.0).
 * Çalıştırma: wp eval-file fiyat-endeksi-test.php  (yerel test sitesi; canlıda ÇALIŞTIRMA)
 */
global $wpdb;
$ok = 0; $bad = 0;
$t = function (bool $c, string $m) use (&$ok, &$bad) { $c ? $ok++ : $bad++; echo ($c ? 'OK   ' : 'HATA ') . $m . "\n"; };
$L = ec_table('listings'); $I = ec_table('listing_i18n');
$yedek = ['ec_index_ayar' => get_option('ec_index_ayar'), 'ec_index_durum' => get_option('ec_index_durum'), 'ec_index_yayin_tarihi' => get_option('ec_index_yayin_tarihi')];
$mails = [];
add_filter('pre_wp_mail', function ($r, $a) use (&$mails) { $mails[] = $a['subject']; return true; }, 10, 2);
add_filter('pre_http_request', fn($r, $a, $u) => (strpos($u, 'api.telegram.org') !== false || strpos($u, 'cloudflare') !== false || strpos($u, 'indexnow') !== false) ? ['response' => ['code' => 200], 'body' => '{}', 'headers' => [], 'cookies' => []] : $r, 99, 3);

$t((bool) preg_match('/^\d{4}-\d{2}$/', (string) get_option('ec_index_real_from')), 'gerçek veri başlangıç dönemi kurulmuş: ' . get_option('ec_index_real_from'));

ec_index_compute();
$n0 = ec_index_real_count();
$beklenen = (int) $wpdb->get_var("SELECT COUNT(*) FROM $L l WHERE l.status='published' AND l.mode='sale' AND l.ptype='konut' AND l.area_m2>=20 AND l.price_gbp>0" . ec_index_real_where('l'));
$t($n0 === $beklenen, "gerçek satılık konut sayısı süzgeçle aynı ($n0)");
$demoSayi = (int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE status='published' AND mode='sale' AND ptype='konut' AND area_m2>=20 AND price_gbp>0 AND source='demo'");
$t($demoSayi === 0 || $n0 < $beklenen + $demoSayi, "demo ilanlar sayılmıyor (yerelde $demoSayi demo)");

// Test ilanları: demo, deneme, kopya, gerçek
$mk = function (string $src, string $title, ?int $dup = null) use ($wpdb, $L, $I) {
    $wpdb->insert($L, ['agent_id' => 1, 'status' => 'published', 'mode' => 'sale', 'ptype' => 'konut', 'city' => 'girne', 'price_gbp' => 150000, 'area_m2' => 100, 'source' => $src, 'dup_of' => $dup, 'created_at' => ec_now(), 'updated_at' => ec_now(), 'published_at' => ec_now()]);
    $id = (int) $wpdb->insert_id;
    $wpdb->insert($I, ['listing_id' => $id, 'lang' => 'tr', 'title' => $title, 'slug' => 'fe-test-' . $id, 'description' => 'x']);
    return $id;
};
$ids = [$mk('demo', 'FE test demo'), $mk('panel', 'FE test ilan (Deneme)'), $mk('panel', 'FE test ilan (Тест)'), $mk('panel', 'FE test kopya', 1), $mk('panel', 'FE test gerçek'), $mk('panel', 'FE test gerçek 2'), $mk('xml', 'FE test gerçek 3'), $mk('panel', 'FE test gerçek 4')];
ec_index_compute();
$t(ec_index_real_count() === $n0 + 4, 'demo, (Deneme), (Тест) ve kopya sayılmadı; 4 gerçek ilan sayıldı (' . ec_index_real_count() . ')');
$n1 = ec_index_real_count();

// Eşiğin altı: kapalı
update_option('ec_index_ayar', ['mod' => 'auto', 'esik' => $n1 + 1]);
$mails = [];
ec_index_compute();
$t(!ec_index_live(), 'eşiğin altında endeks yayında değil');
wp_set_current_user(0);
$t(ec_index_series(EC_INDEX_ALL, 'sale') === [] && ec_index_table('sale') === [], 'ziyaretçi için seri ve tablo boş');
$t(ec_index_series(EC_INDEX_ALL, 'sale', 'konut', 13, true) !== [], 'zorla (force) okuma veri döndürür');
$adm = (int) ($wpdb->get_var("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='{$wpdb->prefix}capabilities' AND meta_value LIKE '%administrator%' LIMIT 1"));
wp_set_current_user($adm);
$t(ec_index_visible() && ec_index_series(EC_INDEX_ALL, 'sale') !== [], 'yönetici önizleyebilir');
wp_set_current_user(0);
$t(ec_index_compare(['ptype' => 'konut', 'mode' => 'sale', 'area_m2' => 100, 'city' => 'girne', 'price_gbp' => 150000]) === null, 'ilan karşılaştırması ziyaretçiye gizli');

// Eşiğe ulaşınca kendiliğinden açılır + bildirim
update_option('ec_index_durum', 0);
update_option('ec_index_ayar', ['mod' => 'auto', 'esik' => $n1]);
$mails = [];
ec_index_compute();
$t(ec_index_live(), 'eşiğe ulaşınca endeks yayında');
$t((int) get_option('ec_index_durum') === 1 && get_option('ec_index_yayin_tarihi'), 'durum ve yayın tarihi kaydedildi');
$t((bool) array_filter($mails, fn($s) => strpos($s, 'Fiyat endeksi yayına girdi') !== false), 'yöneticiye "yayına girdi" e-postası');
$t(ec_index_series(EC_INDEX_ALL, 'sale') !== [], 'ziyaretçi seriyi görür');
$mails = [];
ec_index_compute();
$t(!$mails, 'durum değişmeyince tekrar bildirim yok');

// Eşik altına düşünce kapanır
$wpdb->update($L, ['status' => 'passive'], ['id' => $ids[4]]);
$mails = [];
ec_index_compute();
$t(!ec_index_live() && (int) get_option('ec_index_durum') === 0, 'gerçek ilan azalınca yeniden kapandı');
$t((bool) array_filter($mails, fn($s) => strpos($s, 'yayından kalktı') !== false), 'yöneticiye "yayından kalktı" e-postası');

// Elle aç / kapat
update_option('ec_index_ayar', ['mod' => 'on', 'esik' => 999]);
$t(ec_index_live(), '"Hep açık" eşiğe bakmaz');
update_option('ec_index_ayar', ['mod' => 'off', 'esik' => 1]);
$t(!ec_index_live(), '"Kapalı" eşiğe bakmaz');

// Eski (demo dönemli) satırlar seride yok
$eski = gmdate('Y-m', strtotime(ec_index_real_from() . '-01 -1 month'));
$wpdb->replace(ec_table('price_index'), ['period' => $eski, 'city' => EC_INDEX_ALL, 'mode' => 'sale', 'ptype' => 'konut', 'median_m2_gbp' => 9999, 'avg_price_gbp' => 1, 'n' => 50, 'is_demo' => 0, 'updated_at' => ec_now()]);
$s = ec_index_series(EC_INDEX_ALL, 'sale', 'konut', 24, true);
$t(!in_array($eski, array_column($s, 'period'), true), 'gerçek dönem öncesi satır kullanılmaz');
$wpdb->delete(ec_table('price_index'), ['period' => $eski, 'median_m2_gbp' => 9999]);

// Temizlik
foreach ($ids as $id) { $wpdb->delete($L, ['id' => $id]); $wpdb->delete($I, ['listing_id' => $id]); }
foreach ($yedek as $k => $v) { $v === false ? delete_option($k) : update_option($k, $v); }
ec_index_compute();
echo "\nSonuç: $ok başarılı, $bad hata\n";
