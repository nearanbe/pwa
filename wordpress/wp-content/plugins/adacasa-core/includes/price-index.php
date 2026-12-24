<?php
/**
 * AdaCasa Fiyat Endeksi.
 * Her gün, yayındaki konut ilanlarının İSTENEN fiyatlarından şehir ve ilan türü (satılık/kiralık)
 * bazında m² medyanı hesaplanır ve o ayın satırına yazılır. Ay bitince satır sabit kalır,
 * böylece zamanla aylık bir fiyat geçmişi birikir.
 * Not: Bu gerçekleşen satış fiyatı değil, ilan fiyatı endeksidir; sayfada da böyle belirtilir.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_INDEX_MIN_N = 3;      // Bundan az ilan varsa değer gösterilmez
const EC_INDEX_ALL = 'all';    // Tüm KKTC satırı

function ec_median(array $v): float
{
    sort($v);
    $n = count($v);
    if (!$n) {
        return 0;
    }
    $m = intdiv($n, 2);
    return $n % 2 ? $v[$m] : ($v[$m - 1] + $v[$m]) / 2;
}

/** Bu ayın endeksini yayındaki GERÇEK ilanlardan hesaplar (demo/deneme/kopya ilanlar sayılmaz) */
function ec_index_compute(?string $period = null): int
{
    global $wpdb;
    $period = $period ?: gmdate('Y-m');
    $rows = $wpdb->get_results(
        'SELECT l.city, l.mode, l.ptype, l.price_gbp, l.area_m2 FROM ' . ec_table('listings') . ' l' .
        " WHERE l.status = 'published' AND l.mode IN ('sale','rent') AND l.ptype = 'konut' AND l.area_m2 >= 20 AND l.price_gbp > 0" .
        ec_index_real_where('l'),
        ARRAY_A
    );
    $groups = [];
    foreach ($rows as $r) {
        $m2 = (float) $r['price_gbp'] / (int) $r['area_m2'];
        foreach ([$r['city'], EC_INDEX_ALL] as $city) {
            $k = $city . '|' . $r['mode'] . '|' . $r['ptype'];
            $groups[$k]['m2'][] = $m2;
            $groups[$k]['price'][] = (float) $r['price_gbp'];
        }
    }
    $t = ec_table('price_index');
    // Bu ay için önceki hesaplamayı (ve varsa demo satırlarını) temizle
    $wpdb->delete($t, ['period' => $period]);
    foreach ($groups as $k => $g) {
        [$city, $mode, $ptype] = explode('|', $k);
        $wpdb->insert($t, [
            'period' => $period,
            'city' => $city,
            'mode' => $mode,
            'ptype' => $ptype,
            'median_m2_gbp' => round(ec_median($g['m2']), 2),
            'avg_price_gbp' => round(array_sum($g['price']) / count($g['price']), 2),
            'n' => count($g['m2']),
            'is_demo' => 0,
            'updated_at' => ec_now(),
        ]);
    }
    ec_index_live_check();
    return count($groups);
}

/** Bir şehir için aylık seri (eskiden yeniye) */
function ec_index_series(string $city, string $mode, string $ptype = 'konut', int $months = 24, bool $force = false): array
{
    global $wpdb;
    if (!$force && !ec_index_visible()) {
        return []; // endeks henüz yayında değil: ilan, ana sayfa, bölge sayfaları endeks göstermez
    }
    $rows = $wpdb->get_results($wpdb->prepare(
        'SELECT period, median_m2_gbp, avg_price_gbp, n, is_demo FROM ' . ec_table('price_index') .
        ' WHERE city = %s AND mode = %s AND ptype = %s AND n >= %d AND is_demo = 0 AND period >= %s ORDER BY period DESC LIMIT %d',
        $city, $mode, $ptype, EC_INDEX_MIN_N, ec_index_real_from(), $months
    ), ARRAY_A);
    return array_reverse(array_map(fn($r) => [
        'period' => $r['period'],
        'm2' => (float) $r['median_m2_gbp'],
        'avg' => (float) $r['avg_price_gbp'],
        'n' => (int) $r['n'],
        'demo' => (bool) $r['is_demo'],
    ], $rows));
}

/**
 * Son ayın şehir tablosu: m² medyanı, ortalama fiyat, 1 ve 12 aylık değişim.
 * @return array<int, array> 'all' satırı başta
 */
function ec_index_table(string $mode, string $ptype = 'konut', bool $force = false): array
{
    $cities = array_merge([EC_INDEX_ALL], array_keys(ec_cities()));
    $out = [];
    foreach ($cities as $c) {
        $s = ec_index_series($c, $mode, $ptype, 13, $force);
        if (!$s) {
            continue;
        }
        $last = end($s);
        $byPeriod = array_column($s, 'm2', 'period');
        $prev = $byPeriod[gmdate('Y-m', strtotime($last['period'] . '-01 -1 month'))] ?? null;
        $year = $byPeriod[gmdate('Y-m', strtotime($last['period'] . '-01 -12 months'))] ?? null;
        $out[] = [
            'city' => $c,
            'period' => $last['period'],
            'm2' => $last['m2'],
            'avg' => $last['avg'],
            'n' => $last['n'],
            'chg1' => $prev ? ($last['m2'] / $prev - 1) * 100 : null,
            'chg12' => $year ? ($last['m2'] / $year - 1) * 100 : null,
            'demo' => $last['demo'],
        ];
    }
    return $out;
}

/** İlanın m² fiyatının bölge (şehir) medyanına göre farkı, yüzde olarak */
function ec_index_compare(array $listing): ?array
{
    if ($listing['ptype'] !== 'konut' || !in_array($listing['mode'], ['sale', 'rent'], true) || !$listing['area_m2'] || $listing['area_m2'] < 20) {
        return null;
    }
    $s = ec_index_series($listing['city'], $listing['mode'], 'konut', 1);
    if (!$s || $s[0]['m2'] <= 0) {
        return null;
    }
    $m2 = $listing['price_gbp'] / $listing['area_m2'];
    return ['m2' => $m2, 'median' => $s[0]['m2'], 'diff' => ($m2 / $s[0]['m2'] - 1) * 100, 'demo' => $s[0]['demo']];
}


/* ---------------- Gerçek ilan süzgeci ve yayın kapısı (1.48.0) ----------------
 * Endeks yalnız gerçek ilanlardan hesaplanır. Demo ilanlar (source=demo, demo danışmanları),
 * başlığında "(Deneme)/(Test)/(Тест)" geçen deneme ilanları ve kopya ilanlar (dup_of) sayılmaz.
 * Gerçek ilan sayısı eşiğe ulaşınca (varsayılan 15 satılık konut, tüm KKTC) endeks KENDİLİĞİNDEN yayına girer:
 * menü/alt bilgi bağlantısı, ana sayfa kartları, bölge ve ilan sayfası grafikleri, site haritası açılır,
 * yöneticiye Telegram + e-posta gider. Eşiğin altına düşerse yeniden kapanır.
 * Ayar: Emlak → Ayarlar → "Fiyat endeksi yayını" (otomatik / hep açık / kapalı, eşik).
 */

/** Bu dönemden önceki endeks satırları demo ilanlarla hesaplandığı için kullanılmaz */
function ec_index_real_from(): string
{
    $v = (string) get_option('ec_index_real_from', '');
    return preg_match('/^\d{4}-\d{2}$/', $v) ? $v : gmdate('Y-m');
}

/** $copies = true: aynı koşullar, ama yalnız kopya (dup_of dolu) kayıtlar — AC-002 */
function ec_index_real_where(string $a = 'l', bool $copies = false): string
{
    $w = " AND $a.source <> 'demo' AND $a.dup_of IS " . ($copies ? 'NOT NULL' : 'NULL');
    $demo = array_filter(array_map('intval', (array) get_option('ec_demo_agents', [])));
    if ($demo) {
        $w .= " AND $a.agent_id NOT IN (" . implode(',', $demo) . ')';
    }
    $w .= ' AND NOT EXISTS (SELECT 1 FROM ' . ec_table('listing_i18n') . " i WHERE i.listing_id = $a.id AND (i.title LIKE '%(Deneme)%' OR i.title LIKE '%(Test)%' OR i.title LIKE '%(Тест)%'))";
    return $w;
}

function ec_index_settings(): array
{
    $s = (array) get_option('ec_index_ayar', []);
    $mod = in_array($s['mod'] ?? '', ['auto', 'on', 'off'], true) ? $s['mod'] : 'auto';
    return ['mod' => $mod, 'esik' => max(EC_INDEX_MIN_N, (int) ($s['esik'] ?? 15))];
}

/** Son gerçek dönemde tüm KKTC satılık konut ilan sayısı */
function ec_index_real_count(): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare(
        'SELECT n FROM ' . ec_table('price_index') . " WHERE city = %s AND mode = 'sale' AND ptype = 'konut' AND is_demo = 0 AND period >= %s ORDER BY period DESC LIMIT 1",
        EC_INDEX_ALL, ec_index_real_from()
    ));
}

/** Endeks herkese açık mı? */
function ec_index_live(): bool
{
    static $c = [];
    $s = ec_index_settings();
    $k = $s['mod'] . '|' . $s['esik'] . '|' . ($GLOBALS['ec_index_gen'] ?? 0); // ayar ya da yeni hesap değişince yeniden bakılır
    if (!isset($c[$k])) {
        $c[$k] = $s['mod'] === 'on' ? true : ($s['mod'] === 'off' ? false : ec_index_real_count() >= $s['esik']);
    }
    return $c[$k];
}

/** Yönetici endeksi yayında olmasa da önizleyebilir */
function ec_index_visible(): bool
{
    return ec_index_live() || (function_exists('current_user_can') && did_action('init') && current_user_can('manage_options'));
}

/** Yayın durumu değiştiyse kaydet, önbelleği temizle, yöneticiye haber ver */
function ec_index_live_check(): void
{
    $GLOBALS['ec_index_gen'] = ($GLOBALS['ec_index_gen'] ?? 0) + 1;
    $now = ec_index_live() ? 1 : 0;
    $was = (int) get_option('ec_index_durum', 0);
    if ($now === $was) {
        return;
    }
    update_option('ec_index_durum', $now, false);
    $urls = [home_url('/')];
    foreach (EC_LANGS as $l) {
        $urls[] = ec_url_section('index', $l);
        $urls[] = home_url('/' . $l . '/');
    }
    if (function_exists('ec_cf_purge')) {
        ec_cf_purge($urls);
    }
    if ($now) {
        update_option('ec_index_yayin_tarihi', ec_now(), false);
        if (function_exists('ec_indexnow_ping')) {
            ec_indexnow_ping(array_map(fn($l) => ec_url_section('index', $l), EC_LANGS));
        }
    }
    if (function_exists('ec_notify_admin')) {
        ec_notify_admin($now
            ? "📈 Fiyat endeksi yayına girdi\nGerçek satılık konut ilanı sayısı " . ec_index_real_count() . " oldu (eşik " . ec_index_settings()['esik'] . "). Menü, ana sayfa kartları, bölge/ilan grafikleri ve site haritası açıldı."
            : "📉 Fiyat endeksi yayından kalktı\nGerçek satılık konut ilanı sayısı " . ec_index_real_count() . " (eşik " . ec_index_settings()['esik'] . "). Sayfa 'hazırlanıyor' gösteriyor ve Google'a kapalı.",
            ec_url_section('index', 'tr'));
    }
}

/** Kurulum: gerçek veri dönemi bu ay başlar, bu ayın satırı hemen gerçek ilanlarla yeniden hesaplanır */
add_action('init', function () {
    if (get_option('ec_index_real_from')) {
        return;
    }
    update_option('ec_index_real_from', gmdate('Y-m'), false);
    update_option('ec_index_durum', 0, false);
    ec_index_compute();
}, 30);

/** Ayarlar ekranındaki kutu */
function ec_index_admin_box(): string
{
    $s = ec_index_settings();
    $n = ec_index_real_count();
    $live = ec_index_live();
    $since = (string) get_option('ec_index_yayin_tarihi', '');
    $h = '<h2>Fiyat endeksi yayını</h2><p>Durum: <b>' . ($live ? '🟢 Yayında' : '⚪ Yayında değil (sayfa “hazırlanıyor” gösteriyor, Google’a kapalı)') . '</b> · Gerçek satılık konut ilanı: <b>' . $n . '</b> / eşik ' . $s['esik'] . ($live && $since ? ' · yayın: ' . esc_html($since) : '') . '</p>';
    $h .= '<p class="description">Endeks yalnız gerçek ilanlardan hesaplanır (demo, “(Deneme)” ve kopya ilanlar sayılmaz). “Otomatik”te eşik aşılınca endeks kendiliğinden açılır ve size Telegram + e-posta gelir. Yönetici olarak giriş yaptığınızda endeksi yayında değilken de önizleyebilirsiniz.</p>';
    $h .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . wp_nonce_field('ec_index_ayar', '_wpnonce', true, false) . '<input type="hidden" name="action" value="ec_index_ayar">';
    $h .= '<select name="mod">';
    foreach (['auto' => 'Otomatik (eşiğe göre)', 'on' => 'Hep açık', 'off' => 'Kapalı'] as $k => $v) {
        $h .= '<option value="' . $k . '"' . selected($s['mod'], $k, false) . '>' . esc_html($v) . '</option>';
    }
    $h .= '</select> Eşik: <input type="number" name="esik" min="' . EC_INDEX_MIN_N . '" max="500" value="' . (int) $s['esik'] . '" style="width:80px"> gerçek satılık konut ilanı <button class="button">Kaydet</button></form>';
    return $h;
}

add_action('admin_post_ec_index_ayar', function () {
    if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'ec_index_ayar')) {
        wp_die('Yetkisiz işlem');
    }
    update_option('ec_index_ayar', ['mod' => sanitize_key($_POST['mod'] ?? 'auto'), 'esik' => (int) ($_POST['esik'] ?? 15)], false);
    ec_index_live_check();
    wp_safe_redirect(wp_get_referer() ?: admin_url());
    exit;
});
