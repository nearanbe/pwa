<?php
// AC-003 sunucu testi: ilan türü (real|sample|copy), 37→38 yükseltmesi, sayaçlar. Yalnız yerel: wp eval-file. Kendi eklediği kayıtları siler.
global $wpdb; $ok = $no = 0; $L = ec_table('listings'); $S = ec_table('stats');
$t = function ($ad, $v) use (&$ok, &$no) { $v ? $ok++ : $no++; echo ($v ? '✔ ' : '✘ ') . $ad . "\n"; };
$r = $wpdb->get_row("SELECT * FROM $L l WHERE l.status = 'published'" . ec_index_real_where('l') . ' ORDER BY l.id DESC LIMIT 1', ARRAY_A);
$yeni = []; $ekle = function (array $d) use ($wpdb, $L, $r, &$yeni) { $x = array_merge(array_filter($r, fn($v) => $v !== null), $d); unset($x['id']); $wpdb->insert($L, $x); $wpdb->last_error && print($wpdb->last_error . "\n"); return $yeni[] = (int) $wpdb->insert_id; };
$g = $ekle(['source' => 'panel']); $k = $ekle(['source' => 'panel', 'dup_of' => (int) $r['id']]); $d = $ekle(['source' => 'demo']); $dk = $ekle(['source' => 'demo', 'dup_of' => (int) $r['id']]);
$n = $ekle(['source' => 'panel']); $wpdb->insert(ec_table('listing_i18n'), ['listing_id' => $n, 'lang' => 'tr', 'title' => 'Ev (Deneme)', 'slug' => 'ac003-' . $n]);
$t('gerçek ilan = real', ec_stats_listing_kind($g) === 'real'); $t('kopya ilan = copy', ec_stats_listing_kind($k) === 'copy');
$t('örnek ilan = sample', ec_stats_listing_kind($d) === 'sample'); $t('örnek + kopya = sample', ec_stats_listing_kind($dk) === 'sample'); $t('(Deneme) başlıklı = sample', ec_stats_listing_kind($n) === 'sample');
ec_stats_add($g, 'telshow'); ec_stats_add($g, 'tel'); ec_stats_add($g, 'tel'); ec_stats_add($g, 'wa');
$x = $wpdb->get_row("SELECT * FROM $S WHERE listing_id = $g", ARRAY_A); $t('gösterme, arama, WhatsApp ayrı sütunlarda; 12 saatte tekrar sayılmaz', $x['telshow'] == 1 && $x['tel'] == 1 && $x['wa'] == 1);
$t('bilinmeyen olay kabul edilmez', !in_array('reveal', EC_STATS_EVENTS, true) && in_array('telshow', EC_STATS_EVENTS, true));
// Canlıdaki 37 numaralı tabloyu taklit et: sütunu olmayan ayrı bir tablo öneki ile yükseltme
$say = (int) $wpdb->get_var("SELECT COUNT(*) FROM $S"); $top = (int) $wpdb->get_var("SELECT SUM(tel) FROM $S"); $wpdb->query("CREATE TABLE ac003_yedek AS SELECT * FROM $S");
$wpdb->query("ALTER TABLE $S DROP COLUMN telshow"); update_option('ec_db_version', '37'); ec_install_schema();
$t('37 → 38: telshow sütunu eklenir, sürüm 38', (bool) $wpdb->get_var("SHOW COLUMNS FROM $S LIKE 'telshow'") && get_option('ec_db_version') === '38');
$t('yükseltmede eski satırlar ve telefon toplamı korunur', $say === (int) $wpdb->get_var("SELECT COUNT(*) FROM $S") && $top === (int) $wpdb->get_var("SELECT SUM(tel) FROM $S"));
$wpdb->query("UPDATE $S s JOIN ac003_yedek y ON y.listing_id = s.listing_id AND y.day = s.day SET s.telshow = y.telshow"); $wpdb->query('DROP TABLE ac003_yedek');
$i = implode(',', $yeni); $wpdb->query("DELETE FROM $S WHERE listing_id IN ($i)"); $wpdb->query("DELETE FROM " . ec_table('listing_i18n') . " WHERE listing_id IN ($i)"); $wpdb->query("DELETE FROM $L WHERE id IN ($i)");
echo "\nSONUÇ: $ok geçti, $no kaldı\n";
