<?php
/**
 * Emlakçının kendi sitesine ilan vitrini (1.22.0).
 *
 * Yerleştirme kodu (Panelim → Sitenize ilan vitrini):
 *   <div data-adacasa-vitrin="ofis-adi" data-dil="tr"></div>
 *   <script async src="https://adacasa.com/wp-content/plugins/adacasa-core/assets/vitrin.js"></script>
 * Betik bir iframe açar: /?ec_vitrin={kısa ad ya da üye no}&dil=tr&tur=all|sale|rent|daily&para=GBP&n=12
 * Sayfa yalnız yayındaki ilanları gösterir (üyenin kendi ilanları + ofis ekibinin ilanları), bağlantılar
 * AdaCasa ilan sayfasını yeni sekmede açar (utm_source=vitrin). Yüksekliği postMessage ile bildirir.
 * Bu yanıtta X-Frame-Options gönderilmez (her siteye gömülebilir); başka sayfalar korunmaya devam eder.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_widget_agent(string $key): ?array
{
    if (ctype_digit($key)) {
        $a = ec_agent((int) $key);
        return $a && $a['status'] === 'active' ? $a : null;
    }
    return ec_agent_by_slug(sanitize_title($key));
}

function ec_widget_code(array $agent, string $lang = 'tr'): string
{
    $key = $agent['slug'] ?: (string) $agent['id'];
    return '<div data-adacasa-vitrin="' . esc_attr($key) . '" data-dil="' . esc_attr($lang) . '"></div>' . "\n"
        . '<script async src="' . esc_url(plugins_url('assets/vitrin.js', EC_DIR . '/adacasa-core.php')) . '"></script>';
}

function ec_widget_items(array $agent, string $mode, int $n, string $lang): array
{
    global $wpdb;
    $t = ec_table('listings');
    $where = "status = 'published' AND (agent_id = %d OR office_id = %d)";
    $args = [(int) $agent['id'], (int) $agent['id']];
    if (in_array($mode, ec_modes(), true)) {
        $where .= ' AND mode = %s';
        $args[] = $mode;
    }
    $args[] = $n;
    $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $where ORDER BY COALESCE(bumped_at, published_at) DESC, id DESC LIMIT %d", ...$args), ARRAY_A);
    return $rows ? ec_listings_present($rows, $lang) : [];
}

add_action('init', function () {
    if (!isset($_GET['ec_vitrin'])) {
        return;
    }
    $agent = ec_widget_agent((string) wp_unslash($_GET['ec_vitrin']));
    $lang = in_array($_GET['dil'] ?? '', EC_LANGS, true) ? $_GET['dil'] : 'tr';
    $mode = (string) ($_GET['tur'] ?? 'all');
    $cur = in_array($_GET['para'] ?? '', EC_CURRENCIES, true) ? $_GET['para'] : 'GBP';
    $n = max(3, min(48, (int) ($_GET['n'] ?? 12)));
    set_query_var('ec_lang', $lang);

    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, follow');
    header('Cache-Control: public, max-age=600');
    header("Content-Security-Policy: frame-ancestors *");
    header_remove('X-Frame-Options');
    if (!$agent) {
        status_header(404);
        echo '<!doctype html><meta charset="utf-8"><p style="font:14px sans-serif">Vitrin bulunamadı.</p>';
        exit;
    }
    $items = ec_widget_items($agent, $mode, $n, $lang);
    $rates = ec_rates();
    $sym = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'];
    $money = function (float $gbp, string $m) use ($rates, $cur, $sym, $lang): string {
        $v = round($gbp * (float) ($rates[$cur] ?? 1));
        $suf = $m === 'rent' ? ec_i18n_pick(['tr' => ' / ay', 'en' => ' / month', 'ru' => ' / мес.', 'de' => ' / Monat', 'ar' => ' / شهر'], $lang)
            : ($m === 'daily' ? ec_i18n_pick(['tr' => ' / gece', 'en' => ' / night', 'ru' => ' / ночь', 'de' => ' / Nacht', 'ar' => ' / ليلة'], $lang) : '');
        return ($sym[$cur] ?? $cur . ' ') . number_format($v, 0, ',', '.') . $suf;
    };
    $utm = ['utm_source' => 'vitrin', 'utm_medium' => 'embed', 'utm_campaign' => $agent['slug'] ?: $agent['id']];
    $office = $agent['slug'] ? ec_url_office($agent['slug'], $lang) : ec_url_home($lang);
    $txt = [
        'empty' => ec_i18n_pick(['tr' => 'Şu anda yayında ilan yok.', 'en' => 'No listings at the moment.', 'ru' => 'Сейчас нет объявлений.', 'de' => 'Derzeit keine Angebote.', 'ar' => 'لا توجد إعلانات حالياً.'], $lang),
        'all' => ec_i18n_pick(['tr' => 'Tüm ilanlarımız', 'en' => 'All our listings', 'ru' => 'Все наши объявления', 'de' => 'Alle unsere Angebote', 'ar' => 'جميع إعلاناتنا'], $lang),
        'by' => ec_i18n_pick(['tr' => '5 dilde AdaCasa’da', 'en' => 'In 5 languages on AdaCasa', 'ru' => 'На 5 языках на AdaCasa', 'de' => 'In 5 Sprachen auf AdaCasa', 'ar' => 'بـ5 لغات على AdaCasa'], $lang),
    ];
    $rtl = $lang === 'ar';
    ?><!doctype html>
<html lang="<?php echo esc_attr($lang); ?>"<?php echo $rtl ? ' dir="rtl"' : ''; ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex, follow"><title><?php echo esc_html($agent['name']); ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font:14px/1.45 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#17233a;background:transparent}
.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
a.c{display:block;text-decoration:none;color:inherit;background:#fff;border:1px solid #e1e7f0;border-radius:12px;overflow:hidden;transition:box-shadow .2s}
a.c:hover{box-shadow:0 6px 20px rgba(20,40,75,.12)}
.i{aspect-ratio:16/10;background:#eef3f9;position:relative}.i img{width:100%;height:100%;object-fit:cover;display:block}
.t{position:absolute;left:8px;top:8px;background:rgba(255,255,255,.92);border-radius:999px;padding:2px 9px;font-size:12px;font-weight:600}
.s{position:absolute;right:8px;top:8px;background:#b42318;color:#fff;border-radius:999px;padding:2px 9px;font-size:12px;font-weight:600}
.b{padding:10px 12px 12px}
.p{font-weight:700;font-size:17px;color:#14284b}
.h{font-weight:600;margin:3px 0 2px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.l,.k{color:#5a677d;font-size:13px}
.f{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:12px;font-size:13px;color:#5a677d;flex-wrap:wrap}
.f a{color:#14284b;font-weight:600}
.e{padding:18px;border:1px dashed #cbd5e1;border-radius:12px;color:#5a677d}
</style></head><body>
<?php if (!$items) : ?>
<div class="e"><?php echo esc_html($txt['empty']); ?></div>
<?php else : ?>
<div class="g">
<?php foreach ($items as $a) :
        $specs = array_filter([$a['rooms'] ?: null, $a['baths'] ? $a['baths'] . ' 🛁' : null, $a['area_m2'] ? $a['area_m2'] . ' m²' : null]); ?>
  <a class="c" href="<?php echo esc_url(add_query_arg($utm, $a['url'])); ?>" target="_blank" rel="noopener">
    <div class="i"><?php if ($a['cover']) : ?><img src="<?php echo esc_url($a['cover']['small']); ?>" alt="" loading="lazy" width="640" height="400"><?php endif; ?>
      <span class="t"><?php echo esc_html($a['subtype_name']); ?></span><?php if ($a['status'] === 'sold') : ?><span class="s"><?php echo esc_html(ec_i18n_pick(['tr' => 'Satıldı', 'en' => 'Sold', 'ru' => 'Продано', 'de' => 'Verkauft', 'ar' => 'تم البيع'], $lang)); ?></span><?php endif; ?></div>
    <div class="b">
      <div class="p"><?php echo esc_html($a['price_gbp'] > 0 ? $money((float) $a['price_gbp'], $a['mode']) : '—'); ?></div>
      <div class="h"><?php echo esc_html($a['title']); ?></div>
      <div class="l"><?php echo esc_html(trim(($a['district'] ? $a['district'] . ', ' : '') . $a['city_name'])); ?></div>
      <?php if ($specs) : ?><div class="k"><?php echo esc_html(implode(' · ', $specs)); ?></div><?php endif; ?>
    </div>
  </a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<div class="f"><a href="<?php echo esc_url(add_query_arg($utm, $office)); ?>" target="_blank" rel="noopener"><?php echo esc_html($txt['all']); ?> →</a><span><?php echo esc_html($txt['by']); ?> · <a href="<?php echo esc_url(add_query_arg($utm, ec_url_home($lang))); ?>" target="_blank" rel="noopener">AdaCasa</a></span></div>
<script>
(function(){var last=0;function send(){var h=Math.ceil(document.body.getBoundingClientRect().height)+2;if(h!==last){last=h;parent.postMessage({adacasaVitrin:location.search,h:h},'*');}}
window.addEventListener('load',send);window.addEventListener('resize',send);setInterval(send,800);document.querySelectorAll('img').forEach(function(i){i.addEventListener('load',send);});})();
</script>
</body></html>
<?php
    exit;
}, 1);
