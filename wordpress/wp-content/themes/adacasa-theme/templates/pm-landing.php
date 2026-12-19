<?php
/** Mülk Yönetimi tanıtım sayfası: /tr/mulk-yonetimi/ · /en/property-management/ … (metinler: inc/i18n-pm.php) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('pm', $l);
}
$title = ae_t('pm_lp_title');
$desc = ae_t('pm_lp_desc');
$free = function_exists('ec_pm_free') ? ec_pm_free() : 5;
$offers = [];
if (function_exists('ec_plans')) {
    foreach (['mulk', 'mulk_pro'] as $c) {
        $pl = ec_plans()[$c] ?? null;
        if ($pl) {
            $offers[] = ['@type' => 'Offer', 'name' => ec_plan_pick($pl['name'], $lang), 'price' => (string) $pl['amount'], 'priceCurrency' => 'GBP',
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (string) $pl['amount'], 'priceCurrency' => 'GBP', 'billingDuration' => 'P1M']];
        }
    }
}
ae_seo([
    'title' => $title,
    'description' => $desc,
    'canonical' => $alts[$lang],
    'alternates' => $alts,
    'jsonld' => ['@context' => 'https://schema.org', '@graph' => [
        ae_breadcrumb_ld([[ae_t('home'), ec_url_home()], [ae_t('pm_tab'), $alts[$lang]]]),
        ['@type' => 'SoftwareApplication', 'name' => ae_brand() . ' · ' . ae_t('pm_tab'), 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web',
            'description' => $desc, 'url' => $alts[$lang], 'inLanguage' => $lang,
            'offers' => array_merge([['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'GBP', 'description' => ae_t('pm_free_note', $free)]], $offers),
            'provider' => ['@type' => 'Organization', 'name' => ae_brand(), 'url' => ec_url_home()]],
    ]],
]);
$agent = function_exists('ec_current_agent') ? ec_current_agent() : null;
$start = $agent ? add_query_arg('bolum', 'mulk', ec_url_section('panel')) : ec_url_section('register');
$contact = (array) get_option('ec_contact', []);
$wa = preg_replace('/\D/', '', (string) ($contact['whatsapp'] ?? ''));
get_header();
?>
<div class="pagehead slim"><div class="in">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> › <span><?php ae_e('pm_tab'); ?></span></nav>
  <h1><?php ae_e('pm_lp_h1'); ?></h1>
</div></div>
<main id="main" class="main agentspage pmpage">
  <p class="lead"><?php ae_e('pm_up_lead'); ?></p>
  <div class="agp-promo">
    <b><?php ae_e('pm_free_note', $free); ?></b>
    <p><?php ae_e('pm_sep'); ?></p>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url($start); ?>"><?php ae_e($agent ? 'pm_open' : 'pm_start_free'); ?></a>
      <a class="ghost" href="#fiyatlar"><?php ae_e('pm_plans'); ?></a>
      <?php if ($wa) : ?><a class="wa" href="https://wa.me/<?php echo esc_attr($wa); ?>?text=<?php echo esc_attr(rawurlencode(ae_t('pm_tab'))); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
    </div>
  </div>

  <h2 class="sec"><?php ae_e('pm_up_title'); ?></h2>
  <div class="agp-grid">
    <?php for ($i = 1; $i <= 8; $i++) : ?><div class="agp-card"><p><?php ae_e('pm_up_' . $i); ?></p></div><?php endfor; ?>
  </div>

  <h2 class="sec"><?php ae_e('pm_lp_who'); ?></h2>
  <div class="agp-grid">
    <?php for ($i = 1; $i <= 4; $i++) : ?><div class="agp-card"><p><?php ae_e('pm_lp_who' . $i); ?></p></div><?php endfor; ?>
  </div>

  <h2 class="sec"><?php ae_e('pm_lp_how'); ?></h2>
  <ol class="gsteps">
    <?php for ($i = 1; $i <= 4; $i++) : ?><li><span><?php ae_e('pm_lp_s' . $i); ?></span></li><?php endfor; ?>
  </ol>

  <h2 class="sec" id="fiyatlar"><?php ae_e('pm_plans'); ?></h2>
  <p class="sub"><?php ae_e('pm_free_note', $free); ?></p>
  <?php echo ae_plans_html(['mode' => 'info', 'set' => 'pm']); ?>
  <p class="sub"><?php ae_e('pm_more'); ?></p>

  <p class="agp-promo">🔒 <?php ae_e('pm_lp_priv'); ?> <a href="<?php echo esc_url(ec_url_legal('privacy')); ?>"><?php ae_e('privacy'); ?> →</a></p>
  <p class="center"><a class="btn" href="<?php echo esc_url($start); ?>"><?php ae_e($agent ? 'pm_open' : 'pm_start_free'); ?></a></p>
</main>
<?php
get_footer();
