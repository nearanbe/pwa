<?php
/** AdaBook tanıtım sayfası: /tr/adabook/ · /en/adabook/ … (metinler: inc/i18n-adabook.php) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('stay', $l);
}
$title = ae_t('ab_title');
$desc = ae_t('ab_desc');
$faq = [];
for ($i = 1; $i <= 5; $i++) {
    $faq[] = [ae_t('ab_q' . $i), ae_t('ab_a' . $i)];
}
ae_seo([
    'title' => $title,
    'description' => $desc,
    'canonical' => $alts[$lang],
    'alternates' => $alts,
    'jsonld' => ['@context' => 'https://schema.org', '@graph' => [
        ae_breadcrumb_ld([[ae_t('home'), ec_url_home()], ['AdaBook', $alts[$lang]]]),
        ['@type' => 'Service', 'name' => 'AdaBook', 'serviceType' => 'Online booking for holiday rentals', 'description' => $desc, 'url' => $alts[$lang], 'inLanguage' => $lang,
            'areaServed' => ['@type' => 'Place', 'name' => 'North Cyprus'],
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'GBP', 'description' => ae_t('ab_free')],
            'provider' => ['@type' => 'Organization', 'name' => ae_brand(), 'url' => ec_url_home()]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $faq)],
    ]],
]);
$agent = function_exists('ec_current_agent') ? ec_current_agent() : null;
$start = $agent ? add_query_arg('bolum', 'rezervasyon', ec_url_section('panel')) : ec_url_section('register');
$find = add_query_arg('rez', 1, ec_url_section('daily'));
// Rezervasyona açık ilanlar (varsa en çok 6)
$homes = [];
if (function_exists('ec_listing_search')) {
    $res = ec_listing_search(['mode' => 'daily', 'book' => 1, 'sort' => 'new', 'currency' => ae_currency()], $lang, 1, 6);
    $homes = $res['items'] ?? [];
}
get_header();
?>
<div class="pagehead slim"><div class="in">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> › <span>AdaBook</span></nav>
  <h1><?php ae_e('ab_h1'); ?></h1>
</div></div>
<main id="main" class="main agentspage abpage">
  <p class="lead"><?php ae_e('ab_lead'); ?></p>
  <div class="agp-promo">
    <b>⚡ <?php ae_e('ab_free'); ?></b>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url($find); ?>"><?php ae_e('ab_find'); ?></a>
      <a class="ghost" href="<?php echo esc_url($start); ?>"><?php ae_e('ab_host_start'); ?></a>
    </div>
  </div>

  <h2 class="sec"><?php ae_e('ab_latest'); ?></h2>
  <?php if ($homes) : ?>
    <div class="grid"><?php foreach ($homes as $a) { echo ae_card($a); } // phpcs:ignore ?></div>
    <p class="center"><a class="link" href="<?php echo esc_url($find); ?>"><?php ae_e('ab_find'); ?> →</a></p>
  <?php else : ?>
    <p class="sub"><?php ae_e('ab_none'); ?></p>
  <?php endif; ?>

  <h2 class="sec"><?php ae_e('ab_g_title'); ?></h2>
  <div class="agp-grid">
    <?php for ($i = 1; $i <= 6; $i++) : ?><div class="agp-card"><p><?php ae_e('ab_g' . $i); ?></p></div><?php endfor; ?>
  </div>

  <h2 class="sec"><?php ae_e('ab_h_title'); ?></h2>
  <div class="agp-grid">
    <?php for ($i = 1; $i <= 6; $i++) : ?><div class="agp-card"><p><?php ae_e('ab_h' . $i . 'c'); ?></p></div><?php endfor; ?>
  </div>

  <h2 class="sec"><?php ae_e('ab_how'); ?></h2>
  <ol class="gsteps">
    <?php for ($i = 1; $i <= 4; $i++) : ?><li><span><?php ae_e('ab_s' . $i); ?></span></li><?php endfor; ?>
  </ol>

  <h2 class="sec"><?php ae_e('ab_faq'); ?></h2>
  <div class="faqlist">
    <?php foreach ($faq as [$q, $a]) : ?><details class="panel"><summary><b><?php echo esc_html($q); ?></b></summary><p><?php echo esc_html($a); ?></p></details><?php endforeach; ?>
  </div>

  <p class="center"><a class="btn" href="<?php echo esc_url($find); ?>"><?php ae_e('ab_find'); ?></a> <a class="ghost" href="<?php echo esc_url($start); ?>"><?php ae_e('ab_host_start'); ?></a></p>
</main>
<?php
get_footer();
