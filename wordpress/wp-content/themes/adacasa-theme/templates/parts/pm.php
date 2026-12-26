<?php
/**
 * Panelim → Mülk Yönetimi (tema 1.27). Uygulama assets/js/pm.js; ilk 5 mülk herkese ücretsiz,
 * üstü “Mülk Yönetimi” paketleri (ilan paketlerinden ayrı hizmet).
 * Değişkenler: $agent, $lang, $url (panel.php).
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!function_exists('ec_pm_dataset')) {
    echo '<p class="note">' . esc_html(ae_t('pm_tab')) . ' …</p>';
    return;
}
$cities = [];
foreach (ec_cities() as $ck => $c) {
    $cities[$ck] = ec_i18n_pick($c['name'], $lang);
}
$pmT = ae_pm_strings();
$pm = [
    'api' => home_url('/api/v1/'),
    'nonce' => wp_create_nonce('wp_rest'),
    'lang' => $lang,
    'today' => wp_date('Y-m-d'),
    'cities' => $cities,
    'cur' => EC_CURRENCIES,
    'langs' => ['tr' => 'Türkçe', 'en' => 'English', 'ru' => 'Русский', 'de' => 'Deutsch', 'ar' => 'العربية'],
    'free' => ec_pm_free(),
    'digest' => empty(((array) get_option('ec_pm_digest_off', []))[(int) $agent['id']]),
    'tgUrl' => add_query_arg('bolum', 'bildirim', ec_url_section('panel')),
    'abUrl' => add_query_arg('bolum', 'rezervasyon', ec_url_section('panel')),
    'svc' => ae_pm_svc_msgs(),
    'me' => (string) $agent['name'],
    't' => $pmT,
];
wp_enqueue_style('ae-pm', get_theme_file_uri('assets/css/pm.css'), ['ae-main'], AE_VER);
wp_enqueue_script('ae-pm', get_theme_file_uri('assets/js/pm.js'), [], AE_VER, ['in_footer' => true]);
$methods = function_exists('ec_payment_methods') ? ec_payment_methods() : [];
$curCodes = [];
foreach (function_exists('ec_subscriptions_summary') ? ec_subscriptions_summary((int) $agent['id']) : [] as $x) {
    if (function_exists('ec_package_code') && ($c = ec_package_code((int) ($x['package_id'] ?? 0)))) {
        $curCodes[] = $c;
    }
}
?>
<script type="application/json" id="pm-data"><?php echo wp_json_encode($pm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<div id="pm-app" class="pm-app"><p class="pm-loading"><?php echo esc_html($pmT['loading']); ?></p></div>
<noscript><p class="note"><?php ae_e('pm_tab'); ?>: JavaScript</p></noscript>

<section class="panel pm-plans" id="pm-paket">
  <h2><?php ae_e('pm_plans'); ?></h2>
  <p class="lead"><?php ae_e('pm_free_note', ec_pm_free()); ?></p>
  <p class="sub"><?php ae_e('pm_sep'); ?></p>
  <?php echo ae_plans_html(['mode' => 'buy', 'methods' => $methods, 'current' => $curCodes, 'set' => 'pm']); ?>
  <p class="sub"><?php ae_e('pm_more'); ?></p>
  <div class="bankbox panel" id="bankbox" hidden></div>
</section>
