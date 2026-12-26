<?php
/**
 * Panelim → İlan Asistanı (tema 1.32). Uygulama assets/js/asistan.js; veri GET /api/v1/me/assistant.
 * Değişkenler: $agent, $lang (panel.php).
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!function_exists('ec_la_state')) {
    echo '<p class="note">' . esc_html(ae_t('la_tab')) . ' …</p>';
    return;
}
$la = [
    'api' => home_url('/api/v1/'),
    'nonce' => wp_create_nonce('wp_rest'),
    'lang' => $lang,
    'edit' => (int) ($_GET['ilan'] ?? 0),
    'maxPhotoMb' => (int) (EC_LA_PHOTO_BYTES / MB_IN_BYTES),
    'maxVoiceSec' => 180,
    'purgeQ' => ae_t('act_purge_q', '%s'),
    't' => ae_la_strings(),
];
wp_enqueue_style('ae-asistan', get_theme_file_uri('assets/css/asistan.css'), ['ae-main'], AE_VER);
wp_enqueue_script('ae-asistan', get_theme_file_uri('assets/js/asistan.js'), [], AE_VER, ['in_footer' => true]);
?>
<script type="application/json" id="la-data"><?php echo wp_json_encode($la, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<div id="la-app" class="la"><p class="la-loading"><?php echo esc_html($la['t']['loading']); ?></p></div>
<noscript><p class="note"><?php ae_e('la_tab'); ?>: JavaScript</p></noscript>
