<?php
/**
 * Panelim → CRM Pro (tema 1.23). Premium / kurucu üyeye uygulama (assets/js/crm.js), diğerlerine tanıtım.
 * Değişkenler: $agent, $lang, $url (panel.php).
 */
if (!defined('ABSPATH')) {
    exit;
}
global $wpdb;
if (!function_exists('ec_crm_pro') || !ec_crm_pro($agent)) : ?>
  <section class="cb-upsell">
    <h2><?php ae_e('crm_up_title'); ?></h2>
    <p class="lead"><?php ae_e('crm_up_lead'); ?></p>
    <ul>
      <?php for ($i = 1; $i <= 9; $i++) : ?><li><?php ae_e('crm_up_' . $i); ?></li><?php endfor; ?>
    </ul>
    <p class="sub"><?php ae_e('crm_up_price'); ?></p>
    <p><a class="btn" href="<?php echo $url('paket'); ?>"><?php ae_e('crm_up_btn'); ?></a> <a class="ghost" href="<?php echo $url('talepler'); ?>"><?php ae_e('p_leads'); ?></a></p>
    <p class="sub"><?php ae_e('crm_up_basic'); ?></p>
  </section>
<?php return; endif;

$scope = implode(',', ec_crm_scope($agent));
$mine = function (string $mode) use ($wpdb, $scope, $lang) {
    $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('listings') . " WHERE agent_id IN ($scope) AND mode = %s AND status IN ('published','passive','draft','pending') ORDER BY id DESC LIMIT 300", $mode), ARRAY_A);
    return array_map(fn($it) => ['id' => $it['id'], 'title' => $it['title']], ec_listings_present($rows, $lang));
};
$types = [];
foreach (ec_property_types() as $k => $t) {
    $types[$k] = ['name' => ec_i18n_pick($t['name'], $lang), 'sub' => array_map(fn($n) => ec_i18n_pick($n, $lang), $t['sub'])];
}
$stages = [];
foreach (ec_crm_stages() as $k => $s) {
    $stages[] = ['key' => $k, 'name' => ec_i18n_pick($s, $lang), 'prob' => ec_crm_stage_prob()[$k]];
}
$crm = [
    'api' => home_url('/api/v1/'),
    'nonce' => wp_create_nonce('wp_rest'),
    'lang' => $lang,
    'tz' => (int) round(wp_timezone()->getOffset(new DateTime('now')) / 60),
    'today' => wp_date('Y-m-d'),
    'cities' => array_map(fn($c) => ec_i18n_pick($c['name'], $lang), ec_cities()),
    'types' => $types,
    'rooms' => ec_room_options(),
    'feats' => array_map(fn($f) => ec_i18n_pick($f, $lang), ec_features()),
    'langs' => EC_LANGS,
    'cur' => EC_CURRENCIES,
    'stages' => $stages,
    'daily' => $mine('daily'),
    'rents' => $mine('rent'),
    'isOffice' => ec_team_can_lead($agent),
    'routeRR' => !empty(((array) get_option('ec_crm_route', []))[(int) $agent['id']]),
    'digest' => empty(((array) get_option('ec_crm_digest_off', []))[(int) $agent['id']]),
    'pkgUrl' => add_query_arg('bolum', 'paket', ec_url_section('panel')),
    'exportUrl' => add_query_arg(['_wpnonce' => wp_create_nonce('wp_rest')], home_url('/api/v1/me/crm/export')),
    't' => $crmT = ae_crm_strings(),
];
wp_enqueue_style('ae-crm', get_theme_file_uri('assets/css/crm.css'), ['ae-main'], AE_VER);
wp_enqueue_script('ae-crm', get_theme_file_uri('assets/js/crm.js'), [], AE_VER, ['in_footer' => true]);
?>
<script type="application/json" id="crm-data"><?php echo wp_json_encode($crm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<div id="crm-app" class="crm-app"><p class="cb-loading"><?php echo esc_html($crmT['loading']); ?></p></div>
<noscript><p class="note"><?php ae_e('crm_up_title'); ?>: JavaScript</p></noscript>
