<?php
/**
 * AC-002 kabul testi: ortak dizine girme kuralı + dürüst stok (yalnız YEREL test kopyası).
 * Çalıştırma: bash /home/user/adatest/w eval-file ac002-dizin-test.php  (sunucu localhost:8080 açık olmalı)
 * Geçici ilanlar ekler (başlıkta "AC002"), sonunda yalnız kendi eklediklerini siler. Mevcut kayıtlara dokunmaz.
 */
if (strpos(home_url(), 'localhost') === false) {
    exit("Yalnız yerel kopyada çalışır.\n");
}
global $wpdb;
$L = ec_table('listings');
$I = ec_table('listing_i18n');
$ok = $bad = 0;
$t = function (string $ad, bool $k, $b = '') use (&$ok, &$bad) {
    $k ? $ok++ : $bad++;
    echo ($k ? '✔ ' : '✘ ') . $ad . ($k || $b === '' ? '' : '  → ' . (is_string($b) ? $b : wp_json_encode($b, JSON_UNESCAPED_UNICODE))) . "\n";
};
$ids = [];
$ekle = function (string $mode, string $city, string $kind, string $pub, array $x = []) use ($wpdb, $L, $I, &$ids) {
    $wpdb->insert($L, $x + ['mode' => $mode, 'city' => $city, 'ptype' => 'konut', 'subtype' => 'daire', 'district' => 'Merkez', 'price' => 500, 'currency' => 'GBP', 'price_gbp' => 500, 'rooms' => '2+1', 'area_m2' => 80, 'status' => 'published',
        'source' => $kind === 'demo' ? 'demo' : 'panel', 'dup_of' => $kind === 'kopya' ? 1 : null, 'agent_id' => 49, 'published_at' => $pub, 'created_at' => $pub, 'updated_at' => $pub]);
    $id = (int) $wpdb->insert_id;
    if (!$id) {
        exit('Eklenemedi: ' . $wpdb->last_error . "\n");
    }
    foreach (EC_LANGS as $l) {
        $wpdb->insert($I, ['listing_id' => $id, 'lang' => $l, 'title' => "AC002 $kind $id" . ($kind === 'deneme' ? ' (Deneme)' : ''), 'slug' => "ac002-$id", 'description' => 'AC002 deneme metni']);
    }
    return $ids[] = $id;
};
$sil = function () use ($wpdb, $L, $I, &$ids) {
    foreach ($ids as $id) {
        $wpdb->delete($I, ['listing_id' => $id]);
        $wpdb->delete($L, ['id' => $id]);
    }
    $ids = [];
};
register_shutdown_function($sil);
/** Sayfanın ham HTML'inden okunanlar */
$al = function (string $path) {
    $r = wp_remote_get('http://localhost:8080' . $path, ['timeout' => 30, 'redirection' => 0]);
    $h = (string) wp_remote_retrieve_body($r);
    preg_match('~<meta name=["\']robots["\'] content=["\'][^"\']*noindex~', $h, $rb);
    preg_match('~<link rel="canonical" href="([^"]+)"~', $h, $cn);
    preg_match_all('~rel="alternate" hreflang="([^"]+)"~', $h, $hl);
    preg_match('~<b class="scount">\s*(\d[\d.,]*)~u', $h, $sc);
    preg_match('~"@type":"ItemList","numberOfItems":(\d+)~', $h, $il);
    $grid = explode('class="srbox', explode('id="srgrid"', $h, 2)[1] ?? '', 2)[0];
    preg_match_all('~"@type":"ListItem","position":(\d+),"url":"([^"]+)"~', explode('"ItemList"', $h, 2)[1] ?? '', $li);
    return ['kod' => (int) wp_remote_retrieve_response_code($r), 'noindex' => (bool) $rb, 'canon' => html_entity_decode($cn[1] ?? ''), 'hl' => $hl[1], 'sayi' => (int) str_replace(['.', ','], '', $sc[1] ?? '-1'),
        'ld' => isset($il[1]) ? (int) $il[1] : null, 'ldpos' => array_map('intval', $li[1]), 'kart' => substr_count($grid, '<article class="card'), 'ornekKart' => substr_count($grid, 'dcard'),
        'ornekKutu' => str_contains($h, 'data-kesim="ornek"'), 'kopyaKutu' => str_contains($h, 'data-kesim="kopya"'), 'yok' => str_contains($h, 'srzero'), 'rehber' => str_contains($h, 'class="rent-guide"'), 'h' => $h];
};
$harita = function (): array {
    $r = wp_remote_get('http://localhost:8080/wp-sitemap-adacasa-sayfalar-1.xml', ['timeout' => 30]);
    preg_match_all('~<loc>([^<]+)</loc>~', wp_remote_retrieve_body($r), $m);
    return $m[1];
};
$u = fn(string $m, string $c, string $l = 'tr') => ec_url_section($m, $l, $c);
$p = fn(string $url) => substr($url, strlen(home_url()));
$once = [(int) $wpdb->get_var("SELECT COUNT(*) FROM $L"), (int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE source='demo'")];

// Boş şehirler: yerel kopyada kiralık lefke/guzelyurt/girne gerçek ilansız olmalı
$st = ec_seo_real_stock();
foreach ([['rent', 'girne'], ['rent', 'lefke'], ['sale', 'guzelyurt'], ['rent', 'iskele']] as [$m, $c]) {
    $t("ön koşul: $m/$c gerçek ilan yok", empty($st[$m][$c]));
}

echo "\n— 1. 0 gerçek + rehbersiz (satılık Güzelyurt, yalnız örnek ilan)\n";
$ekle('sale', 'guzelyurt', 'demo', '2026-12-01 10:00:00');
$ekle('sale', 'guzelyurt', 'deneme', '2026-12-01 10:00:00');
$a = $al($p($u('sale', 'guzelyurt')));
$sm = $harita();
$t('200 + noindex', $a['kod'] === 200 && $a['noindex'], $a['kod']);
$t('görünür sayı 0, ana listede kart yok, "ilan yok" kutusu var', $a['sayi'] === 0 && $a['kart'] === 0 && $a['yok'], [$a['sayi'], $a['kart']]);
$t('örnekler ayrı etiketli bölümde duruyor (silinmedi)', $a['ornekKutu'] && substr_count($a['h'], 'xdemo') >= 2);
$t('yapısal listede ilan yok, hreflang yok', $a['ld'] === null && !$a['hl']);
$t('site haritasında yok (5 dil)', !array_filter(EC_LANGS, fn($l) => in_array($u('sale', 'guzelyurt', $l), $sm, true)));

echo "\n— 2. 0 gerçek + onaylı rehber (pilot: kiralık Girne TR)\n";
$d1 = $ekle('rent', 'girne', 'demo', '2026-12-01 10:00:00');
// Yerelde bölge rehberi metni yok: bağlantı kuralını denemek için geçici iki bölge (sonunda eski değer geri yazılır)
$bolge = get_option('ec_areas', null);
$tx = ['texts' => ['tr' => ['title' => 'x', 'body' => '<p>x</p>']]];
update_option('ec_areas', ['girne' => $tx, 'alsancak' => $tx]);
register_shutdown_function(fn() => $bolge === null ? delete_option('ec_areas') : update_option('ec_areas', $bolge));
$a = $al($p($u('rent', 'girne')));
$t('200 + dizine açık', $a['kod'] === 200 && !$a['noindex']);
$t('canonical kendisi', $a['canon'] === $u('rent', 'girne'), $a['canon']);
$t('hreflang basılmıyor (diğer diller kapalı)', !$a['hl'], $a['hl']);
$t('site haritasında var', in_array($u('rent', 'girne'), $sm, true));
$t('"doğrulanmış kiralık ilan yok" açıkça yazıyor, sayı 0', $a['yok'] && str_contains($a['h'], 'şu anda doğrulanmış kiralık ilan yok') && $a['sayi'] === 0);
$t('özgün rehber + bölge rehberi bağlantısı var', $a['rehber'] && preg_match('~class="rent-guide".*?/tr/bolge/~s', $a['h']) === 1);
$t('yapısal listede örnek ilan yok', $a['ld'] === null);
$t('açıklamada ilan sayısı iddiası yok', preg_match('~<meta name="description" content="[^"]*\d+ güncel ilan~u', $a['h']) === 0);
$b = $al($p($u('rent', 'lefke')));
$t('listede olmayan rehberli şehir (Lefke) kapalı ve haritada yok', $b['noindex'] && $b['rehber'] && !in_array($u('rent', 'lefke'), $sm, true));
$ua = wp_remote_retrieve_body(wp_remote_get('http://localhost:8080' . $p($u('rent', 'girne')), ['timeout' => 30, 'user-agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']));
$sade = fn($h) => preg_replace(['~nonce[^,;}]+~', '~<script.*?</script>~s', '~\s+~'], ['', '', ' '], $h);
$t('Googlebot ile ziyaretçi aynı HTML\'i görüyor', $sade($ua) === $sade($a['h']));

echo "\n— 3. dilde rehber yok (kiralık Girne EN/RU/DE/AR)\n";
foreach (['en', 'ru', 'de', 'ar'] as $l) {
    $b = $al($p($u('rent', 'girne', $l)));
    $t("$l: noindex, hreflang yok, haritada yok", $b['noindex'] && !$b['hl'] && !$b['rehber'] && !in_array($u('rent', 'girne', $l), $sm, true));
}

echo "\n— 4. 1 gerçek + örnek ağırlıklı ilk sayfa, gerçek ilan en eski (eski kuralda 2. sayfaya düşerdi)\n";
for ($i = 0; $i < 30; $i++) {
    $ekle('rent', 'iskele', $i % 5 ? 'demo' : 'deneme', '2026-12-20 10:00:00');
}
$ekle('rent', 'iskele', 'kopya', '2026-12-20 10:00:00');
$g1 = $ekle('rent', 'iskele', 'gercek', '2026-01-01 10:00:00');
$ham = ec_listing_search(['mode' => 'rent', 'city' => 'iskele'], 'tr', 1, 24);
$t('ön koşul: karışık sırada gerçek ilan ilk 24 kartta değil', !in_array($g1, array_map('intval', array_column($ham['items'], 'id')), true) && $ham['total'] === 32, $ham['total']);
$a = $al($p($u('rent', 'iskele')));
$sm = $harita();
$t('dizine açık + canonical kendisi', !$a['noindex'] && $a['canon'] === $u('rent', 'iskele'));
$t('5 dil + x-default hreflang', count($a['hl']) === 6, $a['hl']);
$t('haritada 5 dil var', count(array_filter(EC_LANGS, fn($l) => in_array($u('rent', 'iskele', $l), $sm, true))) === 5);
$t('sayı 1, ana listede yalnız gerçek kart', $a['sayi'] === 1 && $a['kart'] === 1 && $a['ornekKart'] === 0, [$a['sayi'], $a['kart'], $a['ornekKart']]);
$t('ItemList toplamı 1 = görünür sayı', $a['ld'] === 1 && $a['ldpos'] === [1]);
$t('kopya ayrı bölümde, "örnek" denmiyor', $a['kopyaKutu'] && $a['ornekKutu']);
foreach (['en', 'ru', 'de', 'ar'] as $l) {
    $b = $al($p($u('rent', 'iskele', $l)));
    $t("$l: açık, karşılıklı hreflang", !$b['noindex'] && count($b['hl']) === 6);
}

echo "\n— 5. yayından kaldır / geri al: meta ve harita birlikte değişir\n";
$wpdb->update($L, ['status' => 'passive'], ['id' => $g1]);
$a = $al($p($u('rent', 'iskele')));
$t('kaldırınca: noindex + haritadan çıktı', $a['noindex'] && !in_array($u('rent', 'iskele'), $harita(), true) && $a['sayi'] === 0);
$wpdb->update($L, ['status' => 'published'], ['id' => $g1]);
$a = $al($p($u('rent', 'iskele')));
$t('geri alınca: açık + haritada', !$a['noindex'] && in_array($u('rent', 'iskele'), $harita(), true) && $a['sayi'] === 1);
$g2 = $ekle('rent', 'girne', 'gercek', '2026-12-20 10:00:00');
$a = $al($p($u('rent', 'girne')));
$t('pilotta gerçek ilan gelince: 5 dil açılır, sayı 1, "yok" kutusu kalkar', count($a['hl']) === 6 && $a['sayi'] === 1 && !$a['yok']);
$wpdb->update($L, ['status' => 'passive'], ['id' => $g2]);

echo "\n— 6. süzgeçli adresler\n";
foreach (['min=100' => 1, 'furnished=1' => 1, 'furnished=0' => 1, 'rooms=2%2B1' => 1, 'gorunum=liste' => 1, 'gorunum=harita' => 1, 'q=daire' => 1] as $q => $_) {
    $a = $al($p($u('rent', 'iskele')) . '?' . $q);
    $t("?$q → noindex, hreflang yok", $a['kod'] === 200 && $a['noindex'] && !$a['hl']);
}
$a = $al($p($u('rent', 'girne')) . '?furnished=0');
$t('pilot + ?furnished=0 → noindex, canonical asıl adres', $a['noindex'] && $a['canon'] === $u('rent', 'girne') && !$a['rehber']);
$a = $al($p($u('rent', 'iskele')) . '?ptype=konut');
$t('?ptype=konut (gerçek ilan var) → açık', !$a['noindex'] && $a['sayi'] === 1);
$a = $al($p($u('rent', 'iskele')) . '?ptype=arsa');
$t('?ptype=arsa (gerçek ilan yok) → noindex', $a['noindex']);
$a = $al($p($u('rent', 'girne')) . '?ptype=konut');
$t('pilot + ?ptype=konut → noindex', $a['noindex']);

echo "\n— 7. sayfalama (satılık Girne)\n";
$n = ec_listing_search(['kesim' => 'gercek', 'mode' => 'sale', 'city' => 'girne'], 'tr', 1, 24);
$t('ön koşul: birden çok sayfa', $n['pages'] > 2, $n['pages']);
$g = $p($u('sale', 'girne'));
$a = $al($g);
$t('1. sayfa: açık, sayı = gerçek toplam = ItemList', !$a['noindex'] && $a['sayi'] === $n['total'] && $a['ld'] === $n['total'], [$a['sayi'], $a['ld'], $n['total']]);
$a = $al($g . '?sayfa=2');
$t('2. sayfa: açık, kendi canonical\'ı, konum 25\'ten başlar, örnek bölümü yok', !$a['noindex'] && str_ends_with($a['canon'], '?sayfa=2') && ($a['ldpos'][0] ?? 0) === 25 && !$a['ornekKutu'], [$a['canon'], $a['ldpos'][0] ?? 0]);
$a = $al($g . '?sayfa=' . $n['pages']);
$t('son geçerli sayfa: 200, açık', $a['kod'] === 200 && !$a['noindex'] && $a['kart'] > 0);
foreach ([$n['pages'] + 1, 99] as $k) {
    $a = $al($g . '?sayfa=' . $k);
    $t("sayfa=$k → 404 + noindex + ilk sayfaya bağlantı", $a['kod'] === 404 && $a['noindex'] && !$a['hl'] && str_contains($a['h'], 'Listenin ilk sayfasına dön'), $a['kod']);
}
$a = $al($p($u('rent', 'girne')) . '?sayfa=2');
$t('pilotun 2. sayfası → 404', $a['kod'] === 404 && $a['noindex']);
$a = $al($g . '?min=999999999');
$t('süzgeçli boş sonuç → 200 + noindex', $a['kod'] === 200 && $a['noindex']);
$a = $al($g . '?min=999999999&sayfa=2');
$t('süzgeçli boş + sayfa=2 → 404', $a['kod'] === 404);

echo "\n— 8. pilot tek ayarla kapanır (geri alma)\n";
$eski = get_option('ec_seo_pilot', null);
update_option('ec_seo_pilot', []);
$a = $al($p($u('rent', 'girne')));
$t('boş liste → noindex + haritada yok', $a['noindex'] && !in_array($u('rent', 'girne'), $harita(), true));
update_option('ec_seo_pilot', ['rent:girne:tr', 'rent:lefke:tr', 'sale:lefke:tr']);
$a = $al($p($u('rent', 'lefke')));
$t('Lefke eklenince açılır; rehberi olmayan satılık Lefke açılmaz', !$a['noindex'] && $al($p($u('sale', 'lefke')))['noindex']);
$eski === null ? delete_option('ec_seo_pilot') : update_option('ec_seo_pilot', $eski);

echo "\n— 9. genel tutarlılık\n";
$f = ['mode' => 'rent', 'city' => 'iskele'];
$k = array_map(fn($x) => ec_listing_search(['kesim' => $x] + $f, 'tr', 1, 1)['total'], ['gercek' => 'gercek', 'ornek' => 'ornek', 'kopya' => 'kopya']);
$t('kümeler toplamı = tümü', array_sum($k) === ec_listing_search($f, 'tr', 1, 1)['total'], $k);
$uyum = [];
$sm = $harita();
foreach (ec_modes() as $m) {
    foreach (array_merge([''], array_keys(ec_cities())) as $c) {
        $url = ec_url_section($m, 'tr', $c ?: null);
        $x = $al($p($url));
        if (in_array($url, $sm, true) === $x['noindex']) {
            $uyum[] = $url;
        }
    }
}
$t('TR tüm tür×şehir sayfalarında: haritada ⇔ dizine açık', !$uyum, $uyum);
$dl = $al($p(ec_listing_get($d1, 'tr')['url']));
$t('örnek ilan ayrıntısı noindex kaldı', $dl['kod'] === 200 && $dl['noindex'], $dl['kod']);
$t('fiyat endeksi yayın durumu değişmedi (eşik 15)', ec_index_settings()['esik'] === 15);
$sil();
$t('hiçbir eski kayıt silinmedi', $once === [(int) $wpdb->get_var("SELECT COUNT(*) FROM $L"), (int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE source='demo'")]);
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
