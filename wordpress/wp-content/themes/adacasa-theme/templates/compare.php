<?php
/**
 * İlan karşılaştırma: /tr/karsilastir/?ids=1,2,3 (en çok 4). Liste tarayıcıda (ec_cmp çerezi) tutulur,
 * adres paylaşılabilir. Arama motorlarına kapalı.
 */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$raw = (string) ($_GET['ids'] ?? ($_COOKIE['ec_cmp'] ?? ''));
$ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', $raw))))), 0, 4);
$items = [];
foreach ($ids as $id) {
    $it = ec_listing_get($id, $lang);
    if ($it) {
        $items[] = $it;
    }
}
add_action('wp_head', fn() => print('<meta name="robots" content="noindex, follow">' . "\n"));
ae_seo(['title' => ae_t('cmp_title'), 'canonical' => ec_url_section('compare', $lang)]);

$yn = fn($v) => $v === null ? '–' : ($v ? ae_t('cmp_yes') : ae_t('cmp_no'));
$num = fn($v, $suf = '') => $v ? esc_html(number_format_i18n((float) $v) . $suf) : '–';
// m² fiyatı: yalnız satılıkta ve alanı olanlarda; en düşüğü işaretlenir
$pm2 = [];
foreach ($items as $i => $it) {
    $pm2[$i] = ($it['mode'] === 'sale' && $it['area_m2'] && $it['price_gbp'] > 0) ? $it['price_gbp'] / $it['area_m2'] : null;
}
$valid = array_filter($pm2);
$minPm2 = $valid ? min($valid) : null;
$prices = array_filter(array_map(fn($it) => $it['price_gbp'] > 0 ? $it['price_gbp'] : null, $items));
$minPrice = count($prices) > 1 ? min($prices) : null;
$allFeat = [];
foreach ($items as $it) {
    foreach ((array) ($it['features'] ?? []) as $f) {
        $allFeat[$f] = ec_features()[$f][$lang] ?? (ec_features()[$f]['en'] ?? $f);
    }
}
$rows = [
    [ae_t('cmp_price'), fn($it) => ae_price($it['price_gbp'], $it['mode'], false) . ($minPrice && $it['price_gbp'] == $minPrice ? ' <span class="cmplow">' . esc_html(ae_t('cmp_lowest')) . '</span>' : '')],
    [ae_t('cmp_per_m2'), function ($it) use ($items, $pm2, $minPm2) {
        $i = array_search($it, $items, true);
        return $pm2[$i] ? ae_money(round($pm2[$i])) . ($minPm2 && $pm2[$i] == $minPm2 && count(array_filter($pm2)) > 1 ? ' <span class="cmplow">' . esc_html(ae_t('cmp_lowest')) . '</span>' : '') : '–';
    }],
    [ae_t('cmp_type'), fn($it) => esc_html(trim(ae_t($it['mode'] === 'sale' ? 'sale' : ($it['mode'] === 'rent' ? 'rent' : 'daily')) . ' · ' . $it['subtype_name'], ' ·'))],
    [ae_t('cmp_location'), fn($it) => esc_html(trim(($it['district'] ? $it['district'] . ', ' : '') . $it['city_name']))],
    [ae_t('bedrooms'), fn($it) => esc_html($it['rooms'] ?: '–')],
    [ae_t('baths'), fn($it) => $num($it['baths'])],
    [ae_t('area'), fn($it) => $num($it['area_m2'], ' m²')],
    [ae_t('deed'), fn($it) => esc_html($it['deed_name'] ?: '–')],
    [ae_t('cmp_floor'), fn($it) => esc_html(($it['floor'] ?? '') !== '' && $it['floor'] !== null ? $it['floor'] . (!empty($it['total_floors']) ? ' / ' . $it['total_floors'] : '') : '–')],
    [ae_t('cmp_year'), fn($it) => esc_html($it['year_built'] ?: '–')],
    [ae_t('cmp_sea'), fn($it) => $it['sea_distance_m'] ? esc_html($it['sea_distance_m'] >= 1000 ? number_format_i18n($it['sea_distance_m'] / 1000, 1) . ' km' : $it['sea_distance_m'] . ' m') : '–'],
    [ae_t('cmp_furnished'), fn($it) => esc_html($yn($it['furnished']))],
    [ae_t('cmp_fee'), fn($it) => ($it['fee_type'] ?? '') === 'amount' && $it['fee_amount'] ? ae_money(ec_to_gbp((float) $it['fee_amount'], $it['currency'])) : esc_html(($it['fee_type'] ?? '') === 'none' ? ae_t('cmp_no') : '–')],
];
get_header();
?>
<div class="pagehead"><div class="in"><h1>⇄ <?php ae_e('cmp_title'); ?></h1></div></div>
<main id="main" class="main cmpmain">
  <?php if (count($items) < 1) : ?>
    <div class="empty" style="margin-top:24px"><?php ae_e('cmp_empty'); ?></div>
  <?php else : ?>
  <div class="cmpwrap">
    <table class="cmptbl" data-ids="<?php echo esc_attr(implode(',', array_column($items, 'id'))); ?>">
      <thead><tr><th></th>
        <?php foreach ($items as $it) : ?>
          <th scope="col">
            <a class="cmpimg" href="<?php echo esc_url($it['url']); ?>"><?php echo $it['cover'] ? '<img src="' . esc_url($it['cover']['small']) . '" alt="" loading="lazy" width="640" height="400">' : AE_ICON; ?></a>
            <a class="cmpt" href="<?php echo esc_url($it['url']); ?>">#<?php echo (int) $it['id']; ?> <?php echo esc_html($it['title']); ?></a>
            <?php if (!empty($it['demo'])) : ?><span class="xbadge sm"><?php ae_e('demo_badge'); ?></span><?php endif; ?>
            <button type="button" class="cmprm" data-cmprm="<?php echo (int) $it['id']; ?>"><?php ae_e('cmp_remove'); ?></button>
          </th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($rows as [$label, $fn]) : ?>
          <tr><th scope="row"><?php echo esc_html($label); ?></th><?php foreach ($items as $it) : ?><td><?php echo $fn($it); ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <?php foreach ($allFeat as $fk => $fname) : ?>
          <tr class="cmpf"><th scope="row"><?php echo esc_html($fname); ?></th><?php foreach ($items as $it) : ?><td><?php echo in_array($fk, (array) ($it['features'] ?? []), true) ? '<span class="cmpok">✓</span>' : '<span class="cmpno">–</span>'; ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <tr><th scope="row"><?php ae_e('cmp_agent'); ?></th><?php foreach ($items as $it) : ?><td><?php echo esc_html($it['agent']['name'] ?? '–'); ?></td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
  <p style="margin-top:14px"><button type="button" class="btn ghost" data-cmpclear><?php ae_e('cmp_clear'); ?></button></p>
  <?php endif; ?>
</main>
<?php
get_footer();
