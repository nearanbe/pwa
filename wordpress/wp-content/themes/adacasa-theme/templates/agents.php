<?php
/** Emlakçılar için tanıtım sayfası: /tr/emlakcilar-icin/ · /en/for-agents/ (içerik: inc/agents.php) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$a = ae_agents();
$tl = in_array($lang, ['tr', 'en', 'ru', 'de', 'ar'], true) ? $lang : 'en'; // içerik beş dilde (ru/de/ar: inc/agents-{dil}.php)
$p = fn(array $x) => (string) ($x[$tl] ?? $x['en'] ?? '');
$alts = [];
foreach (['tr', 'en', 'ru', 'de', 'ar'] as $l) {
    $alts[$l] = ec_url_section('agents', $l);
}
$title = $p($a['title']);
ae_seo([
    'title' => $title,
    'description' => $p($a['sub']),
    'canonical' => $alts[$tl],
    'alternates' => $alts,
    'jsonld' => ['@context' => 'https://schema.org', '@graph' => [
        ae_breadcrumb_ld([[ae_t('home'), ec_url_home()], [$title, ec_url_section('agents')]]),
        ['@type' => 'WebPage', 'name' => $title, 'description' => $p($a['sub']), 'inLanguage' => $tl, 'url' => $alts[$tl],
            'publisher' => ['@type' => 'Organization', 'name' => ae_brand(), 'url' => ec_url_home()]],
    ]],
]);
$contact = (array) get_option('ec_contact', []);
$wa = preg_replace('/\D/', '', (string) ($contact['whatsapp'] ?? ''));
$waText = [
    'tr' => 'Merhaba, AdaCasa Emlakçılar İçin sayfasından yazıyorum.',
    'en' => 'Hello, I am writing from the AdaCasa For Agents page.',
    'ru' => 'Здравствуйте, пишу со страницы AdaCasa для агентов.',
    'de' => 'Hallo, ich schreibe von der AdaCasa-Seite für Makler.',
    'ar' => 'مرحبًا، أكتب إليكم من صفحة AdaCasa للوكلاء العقاريين.',
][$tl];
get_header();
?>
<div class="pagehead slim"><div class="in">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> › <span><?php echo esc_html($title); ?></span></nav>
  <h1><?php echo esc_html($p($a['h1'])); ?></h1>
</div></div>
<main id="main" class="main agentspage">
  <p class="lead"><?php echo esc_html($p($a['sub'])); ?></p>

  <div class="agp-promo">
    <b><?php echo esc_html($p($a['promo_h'])); ?></b>
    <p><?php echo esc_html($p($a['promo'])); ?></p>
    <?php if (function_exists('ec_kurucu_left')) : ?><p class="kleft"><b><?php ae_e('kurucu_left', ec_kurucu_left()); ?><?php if (function_exists('ec_firma_lansman_left')) : ?> · <?php ae_e('firma_left', ec_firma_lansman_left()); ?><?php endif; ?></b></p><?php endif; ?>
    <p class="gnote"><?php echo esc_html($p($a['demo'])); ?></p>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url(ec_url_section('register')); ?>"><?php echo esc_html($p($a['cta_register'])); ?></a>
      <?php if ($wa) : ?><a class="wa" href="https://wa.me/<?php echo esc_attr($wa); ?>?text=<?php echo esc_attr(rawurlencode($waText)); ?>" target="_blank" rel="noopener"><?php echo esc_html($p($a['cta_wa'])); ?></a><?php endif; ?>
      <?php [$guidePdf, $guideTxt] = ae_guide_pdf($lang); ?><a class="ghost" href="<?php echo esc_url($guidePdf); ?>" target="_blank" rel="noopener"><?php echo esc_html($guideTxt); ?></a>
      <?php [$zPdf, $zTxt] = ae_brochure_pdf($lang); ?><a class="ghost" href="<?php echo esc_url($zPdf); ?>" target="_blank" rel="noopener"><?php echo esc_html($zTxt); ?></a>
      <?php if (function_exists('ae_dev_pdf')) : [$devPdf, $devTxt] = ae_dev_pdf($lang); ?><a class="ghost" href="<?php echo esc_url($devPdf); ?>" target="_blank" rel="noopener"><?php echo esc_html($devTxt); ?></a><?php endif; ?>
      <?php if (function_exists('ae_crm_pdf')) : [$crmPdf, $crmTxt] = ae_crm_pdf($lang); ?><a class="ghost" href="<?php echo esc_url($crmPdf); ?>" target="_blank" rel="noopener"><?php echo esc_html($crmTxt); ?></a><?php endif; ?>
    </div>
  </div>

  <h2 class="sec"><?php echo esc_html($p($a['why_h'])); ?></h2>
  <p><?php echo esc_html($p($a['why_p'])); ?></p>
  <div class="agp-grid">
    <?php foreach ($a['why'] as $wi => [$h, $t]) : ?><div class="agp-card"><h3><?php echo esc_html($p($h)); ?></h3><p><?php echo esc_html($p($t)); ?></p><?php if ($wi === 1 && defined('EC_EXT_STORE_URL')) : ?><p><a href="<?php echo esc_url(EC_EXT_STORE_URL); ?>" target="_blank" rel="noopener"><?php echo esc_html(['tr' => 'Chrome eklentisini yükle →', 'en' => 'Add the Chrome extension →', 'ru' => 'Установить расширение Chrome →', 'de' => 'Chrome-Erweiterung installieren →', 'ar' => 'تثبيت إضافة Chrome ←'][$lang] ?? 'Add the Chrome extension →'); ?></a></p><?php endif; ?></div><?php endforeach; ?>
  </div>

  <?php // 1.38.5: AdaBook bölümü (metinler inc/i18n-adabook.php)
  $abStart = function_exists('ec_current_agent') && ec_current_agent() ? add_query_arg('bolum', 'rezervasyon', ec_url_section('panel')) : ec_url_section('register'); ?>
  <h2 class="sec" id="adabook">⚡ <?php ae_e('ab_ag_h'); ?></h2>
  <div class="agp-promo abagents">
    <p><?php ae_e('ab_ag_p'); ?></p>
    <ul class="abag-list"><?php for ($i = 1; $i <= 5; $i++) : ?><li><?php ae_e('ab_ag_' . $i); ?></li><?php endfor; ?></ul>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url($abStart); ?>"><?php ae_e('ab_host_start'); ?></a>
      <a class="ghost" href="<?php echo esc_url(ec_url_section('stay')); ?>"><?php ae_e('ab_home_more'); ?></a>
    </div>
  </div>

  <h2 class="sec"><?php echo esc_html($p($a['how_h'])); ?></h2>
  <ol class="gsteps">
    <?php foreach ($a['how'] as [$h, $t]) : ?><li><b><?php echo esc_html($p($h)); ?></b><span><?php echo esc_html($p($t)); ?></span></li><?php endforeach; ?>
  </ol>

  <h2 class="sec"><?php echo esc_html($p($a['buyer_h'])); ?></h2>
  <div class="agp-grid">
    <?php foreach ($a['buyer'] as [$h, $t]) : ?><div class="agp-card"><h3><?php echo esc_html($p($h)); ?></h3><p><?php echo esc_html($p($t)); ?></p></div><?php endforeach; ?>
  </div>

  <h2 class="sec"><?php echo esc_html($p($a['cmp_h'])); ?></h2>
  <div class="tw"><table class="gtable">
    <thead><tr><?php foreach ($a['cmp_cols'] as $c) : ?><th><?php echo esc_html($p($c)); ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($a['cmp'] as [$x, $y, $z]) : ?><tr><td><?php echo esc_html($p($x)); ?></td><td><?php echo esc_html($p($y)); ?></td><td class="agp-yes"><?php echo esc_html($p($z)); ?></td></tr><?php endforeach; ?></tbody>
  </table></div>

  <h2 class="sec" id="fiyatlar"><?php echo esc_html($p($a['pk_h'])); ?></h2>
  <p><?php echo esc_html($p($a['pk_p'])); ?></p>
  <?php echo ae_plans_html(['mode' => 'info', 'who' => 'agent']); ?>
  <h2 class="sec" id="proje-paketleri"><?php ae_e('pp_h'); ?></h2>
  <p><?php ae_e('pp_p'); ?></p>
  <?php echo ae_plans_html(['mode' => 'info', 'set' => 'project']); ?>
  <p class="agp-promo">📸 <?php echo esc_html($p($a['svc_p'])); ?> <a href="<?php echo esc_url(ec_url_section('services')); ?>"><?php ae_e('nav_services'); ?> →</a></p>

  <div class="agp-promo agp-start">
    <b><?php echo esc_html($p($a['start_h'])); ?></b>
    <ol><?php foreach ($a['start'] as $s) : ?><li><?php echo esc_html($p($s)); ?></li><?php endforeach; ?></ol>
    <p><?php echo esc_html($p($a['start_p'])); ?></p>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url(ec_url_section('register')); ?>"><?php echo esc_html($p($a['cta_register'])); ?></a>
      <?php if ($wa) : ?><a class="wa" href="https://wa.me/<?php echo esc_attr($wa); ?>?text=<?php echo esc_attr(rawurlencode($waText)); ?>" target="_blank" rel="noopener"><?php echo esc_html($p($a['cta_wa'])); ?></a><?php endif; ?>
    </div>
  </div>
</main>
<?php
get_footer();
