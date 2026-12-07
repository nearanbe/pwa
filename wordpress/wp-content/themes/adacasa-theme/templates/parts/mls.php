<?php
/**
 * Panelim → Ofisler Arası (MLS) (tema 1.29). Uygulama assets/js/mls.js; veri GET /api/v1/me/mls.
 * Değişkenler: $agent, $lang (panel.php).
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!function_exists('ec_mls_dataset')) {
    echo '<p class="note">' . esc_html(ae_t('mls_tab')) . ' …</p>';
    return;
}
$cities = [];
foreach (ec_cities() as $ck => $c) {
    $cities[$ck] = ec_i18n_pick($c['name'], $lang);
}
$types = [];
foreach (ec_property_types() as $pk => $pt) {
    $types[$pk] = ec_i18n_pick($pt['name'], $lang);
}
$mls = [
    'api' => home_url('/api/v1/'),
    'nonce' => wp_create_nonce('wp_rest'),
    'lang' => $lang,
    'cities' => $cities,
    'types' => $types,
    'rooms' => ec_room_options(),
    'cur' => EC_CURRENCIES,
    't' => ae_mls_strings(),
];
wp_enqueue_style('ae-pm', get_theme_file_uri('assets/css/pm.css'), ['ae-main'], AE_VER);
wp_enqueue_style('ae-mls', get_theme_file_uri('assets/css/mls.css'), ['ae-pm'], AE_VER);
wp_enqueue_script('ae-mls', get_theme_file_uri('assets/js/mls.js'), [], AE_VER, ['in_footer' => true]);
?>
<script type="application/json" id="mls-data"><?php echo wp_json_encode($mls, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<div id="mls-app" class="pm-app mls-app"><p class="pm-loading"><?php echo esc_html($mls['t']['loading']); ?></p></div>
<noscript><p class="note"><?php ae_e('mls_tab'); ?>: JavaScript</p></noscript>
