<?php
// AC-003 sunucu testi: ilan türü (real|sample|copy), 37→38 yükseltmesi, sayaçlar. Yalnız yerel: wp eval-file. Kendi eklediği kayıtları siler; şema yükseltmesi ayrı tablo önekinde (ac3t_) denenir.
if (!preg_match('#^https?://(localhost|127\.0\.0\.1)([:/]|$)#', home_url())) { echo "Yalnız yerel sentetik veritabanında çalışır.\n"; exit(2); }
if (!wp_is_uuid((string) get_option('ec_test_db'))) { echo "Bu veritabanı sınama veritabanı olarak işaretli değil (ec_test_db).\n"; exit(2); }
add_filter('pre_http_request', fn() => new WP_Error('kapali', 'sınamada dış ağ kapalı'), 9999);
global $wpdb; $ok = $no = 0; $L = ec_table('listings'); $S = ec_table('stats');
$t = function ($ad, $v) use (&$ok, &$no) { $v ? $ok++ : $no++; echo ($v ? '✔ ' : '✘ ') . $ad . "\n"; };
$r = $wpdb->get_row("SELECT * FROM $L l WHERE l.status = 'published'" . ec_index_real_where('l') . ' ORDER BY l.id DESC LIMIT 1', ARRAY_A);
$yeni = []; $asil = $wpdb->prefix; try { $ekle = function (array $d) use ($wpdb, $L, $r, &$yeni) { $x = array_merge(array_filter($r, fn($v) => $v !== null), $d); unset($x['id']); $wpdb->insert($L, $x); $wpdb->last_error && print($wpdb->last_error . "\n"); return $yeni[] = (int) $wpdb->insert_id; };
$g = $ekle(['source' => 'panel']); $k = $ekle(['source' => 'panel', 'dup_of' => (int) $r['id']]); $d = $ekle(['source' => 'demo']); $dk = $ekle(['source' => 'demo', 'dup_of' => (int) $r['id']]);
$n = $ekle(['source' => 'panel']); $wpdb->insert(ec_table('listing_i18n'), ['listing_id' => $n, 'lang' => 'tr', 'title' => 'Ev (Deneme)', 'slug' => 'ac003-' . $n]);
$t('gerçek ilan = real', ec_stats_listing_kind($g) === 'real'); $t('kopya ilan = copy', ec_stats_listing_kind($k) === 'copy');
$t('örnek ilan = sample', ec_stats_listing_kind($d) === 'sample'); $t('örnek + kopya = sample', ec_stats_listing_kind($dk) === 'sample'); $t('(Deneme) başlıklı = sample', ec_stats_listing_kind($n) === 'sample');
ec_stats_add($g, 'telshow'); ec_stats_add($g, 'telcall'); ec_stats_add($g, 'telcall'); ec_stats_add($g, 'wa');
$x = $wpdb->get_row("SELECT * FROM $S WHERE listing_id = $g", ARRAY_A); $t('gösterme, arama, WhatsApp ayrı sütunlarda; 12 saatte tekrar sayılmaz', $x['telshow'] == 1 && $x['telcall'] == 1 && $x['tel'] == 0 && $x['wa'] == 1);
$t('bilinmeyen olay kabul edilmez', !in_array('reveal', EC_STATS_EVENTS, true) && in_array('telshow', EC_STATS_EVENTS, true));
// DB yazımı başarısızsa tekrar kuralı işletilmez
$wpdb->prefix = 'yok_'; $wpdb->suppress_errors(true); $h = ec_stats_add($g, 'share'); $wpdb->suppress_errors(false); $wpdb->prefix = $asil;
$t('kayıt hatasında olay kaybolmaz: sonraki deneme sayılır', $h === false && ec_stats_add($g, 'share') === true);
// Yarış: başka bağlantı kilidi tutarken ikinci istek yazmaz
$key = 'ec_st_' . substr(md5(ec_ip_hash() . '|' . $k . '|wa'), 0, 20); $db2 = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST); $db2->get_var($db2->prepare('SELECT GET_LOCK(%s, 0)', $key));
$y1 = ec_stats_add($k, 'wa'); $db2->get_var($db2->prepare('SELECT RELEASE_LOCK(%s)', $key)); $y2 = ec_stats_add($k, 'wa'); $t('eşzamanlı ikinci istek çift saymaz', $y1 === false && $y2 === true);
// Eski/yeni ölçüm ayrımı: üç aralık (yalnız eski, yalnız yeni, karma)
$ag = (int) $r['agent_id']; $wpdb->delete($S, ['listing_id' => $g]);
foreach ([['2001-01-10', 0, 0, 7], ['2001-02-05', 3, 2, 4], ['2001-03-10', 5, 1, 0]] as [$gun, $s1, $c1, $e1]) $wpdb->insert($S, ['listing_id' => $g, 'day' => $gun, 'telshow' => $s1, 'telcall' => $c1, 'tel' => $e1, 'views' => 9]);
$top = fn($a, $b) => array_intersect_key(ec_stats_for_agent($ag, $a, $b)['rows'][$g], ['telshow' => 1, 'telcall' => 1, 'tel' => 1]);
$t('yalnız eski dönem: arama 0, eski sayı ayrı', $top('2001-01-01', '2001-02-01') == ['telshow' => 0, 'telcall' => 0, 'tel' => 7]);
$t('aynı gün yayın (karma): sayılar karışmaz', $top('2001-02-01', '2001-03-01') == ['telshow' => 3, 'telcall' => 2, 'tel' => 4]);
$t('yalnız yeni dönem: eski sayı 0', $top('2001-03-01', '2001-04-01') == ['telshow' => 5, 'telcall' => 1, 'tel' => 0]);
$t('karma toplam', $top('2001-01-01', '2001-04-01') == ['telshow' => 8, 'telcall' => 3, 'tel' => 11]);
$wpdb->query("UPDATE $L SET created_at = '2000-01-01' WHERE id = $g"); $rp = fn($m) => ec_stats_report_text(ec_agent($ag), $m)['plain'];
$t('rapor: eski ay "eski ölçüm" diye yazar, arama 0', str_contains($rp('2001-01'), 'Arama başlatma: 0') && str_contains($rp('2001-01'), 'eski ölçüm, gösterme ve arama birlikte): 7'));
$t('rapor: yeni ayda eski ölçüm satırı yok', str_contains($rp('2001-03'), 'Arama başlatma: 1') && !str_contains($rp('2001-03'), 'eski ölçüm'));
// 37 → 39 yükseltmesi ve geri dönüş, ayrı tablo önekinde
$surum = get_option('ec_db_version'); $wpdb->prefix = 'ac3t_'; $T = ec_table('stats');
$wpdb->query("CREATE TABLE $T (listing_id bigint(20) unsigned NOT NULL, day date NOT NULL, views int(10) unsigned NOT NULL DEFAULT 0, tel int(10) unsigned NOT NULL DEFAULT 0, wa int(10) unsigned NOT NULL DEFAULT 0, share int(10) unsigned NOT NULL DEFAULT 0, fav int(10) unsigned NOT NULL DEFAULT 0, PRIMARY KEY (listing_id,day), KEY day (day))");
$wpdb->query("INSERT INTO $T (listing_id, day, views, tel) VALUES (1, '2001-01-01', 5, 3), (2, '2001-01-02', 6, 4)"); ec_install_schema();
$t('37 → 39: iki sütun eklenir', count($wpdb->get_col("SHOW COLUMNS FROM $T WHERE Field IN ('telshow','telcall')")) === 2);
$t('yükseltmede eski satırlar ve telefon toplamı korunur, yeni sütunlar 0', $wpdb->get_row("SELECT COUNT(*) n, SUM(tel) t, SUM(telshow + telcall) y FROM $T", ARRAY_A) == ['n' => 2, 't' => 7, 'y' => 0]);
$wpdb->query("ALTER TABLE $T DROP COLUMN telcall"); update_option('ec_db_version', '38'); if (get_option('ec_db_version') !== EC_DB_VERSION) ec_install_schema(); // önceki test sürümü (38, telcall yok)
$t('telcall eksik 38 → 39 yükselir, ikinci kurulum zararsız', (bool) $wpdb->get_var("SHOW COLUMNS FROM $T LIKE 'telcall'") && (ec_install_schema() || true) && (int) $wpdb->get_var("SELECT SUM(tel) FROM $T") === 7 && get_option('ec_db_version') === '39');
$wpdb->query("INSERT INTO $T (listing_id, day, tel) VALUES (1, '2001-01-01', 1) ON DUPLICATE KEY UPDATE tel = tel + 1"); $t('geri dönüşte eski kod yeni şemaya sorunsuz yazar', (int) $wpdb->get_var("SELECT tel FROM $T WHERE listing_id = 1") === 4);
} catch (Throwable $e) { $t('beklenmeyen hata: ' . $e->getMessage(), false); } finally {
$wpdb->prefix = $asil; foreach ($wpdb->get_col("SHOW TABLES LIKE 'ac3t\\_%'") as $x) $wpdb->query("DROP TABLE `$x`"); if (isset($surum)) update_option('ec_db_version', $surum);
$i = implode(',', $yeni ?: [0]); $wpdb->query("DELETE FROM $S WHERE listing_id IN ($i)"); $wpdb->query("DELETE FROM " . ec_table('listing_i18n') . " WHERE listing_id IN ($i)"); $wpdb->query("DELETE FROM $L WHERE id IN ($i)"); }
echo "\nSONUÇ: $ok geçti, $no kaldı\n";
