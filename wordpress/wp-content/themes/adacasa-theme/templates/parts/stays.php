<?php
/**
 * Panelim → Rezervasyonlar (tema 1.37). Uygulama assets/js/stays.js.
 * Günlük kiralık ilanlarda online rezervasyon: talepler, ilan başına ayarlar, misafir yorumları.
 * Değişkenler: $agent, $lang, $url (panel.php).
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!function_exists('ec_stay_dataset')) {
    echo '<p class="note">' . esc_html(ae_t('sy_tab')) . ' …</p>';
    return;
}
$syT = ae_stay_panel_strings();
$sy = [
    'api' => home_url('/api/v1/'),
    'nonce' => wp_create_nonce('wp_rest'),
    'lang' => $lang,
    'edit' => html_entity_decode($url('ilan', ['id' => ''])),
    'newUrl' => html_entity_decode($url('ilan', ['mod' => 'daily'])),
    't' => $syT,
];
wp_enqueue_style('ae-stay', get_theme_file_uri('assets/css/stay.css'), ['ae-main'], AE_VER);
wp_enqueue_script('ae-stays', get_theme_file_uri('assets/js/stays.js'), [], AE_VER, ['in_footer' => true]);
?>
<script type="application/json" id="sy-data"><?php echo wp_json_encode($sy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<div id="sy-app"><p class="sub"><?php echo esc_html($syT['loading']); ?></p></div>
<noscript><p class="note"><?php ae_e('sy_tab'); ?>: JavaScript</p></noscript>
