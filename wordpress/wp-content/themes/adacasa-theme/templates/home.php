<?php
/** Ana sayfa: fotoğraflı giriş + arama kutusu + öne çıkanlar + son ilanlar + danışmanlar + hızlı linkler */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_home($l);
}
ae_seo([
    'title' => ae_brand() . ' | ' . ae_t('seo_home_title'), // 1.50.10: marka aramasında ana sayfa öne çıksın diye ad başta
    'description' => ae_t('seo_home_desc'),
    'canonical' => ec_url_home(),
    'alternates' => $alts,
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@graph' => [
            ae_org_ld(),
            [
                '@type' => 'WebSite',
                '@id' => home_url('/#website'),
                'name' => ae_brand(),
                'alternateName' => ['Ada Casa', 'AdaCasa Kıbrıs', 'adacasa.com'],
                'url' => home_url('/'), // Google site adı kök adresten okunur
                'inLanguage' => $lang,
                'publisher' => ['@id' => home_url('/#org')],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => ec_url_section('sale') . '?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ],
]);
$GLOBALS['ae_quicklinks'] = true;

$featured = ec_listing_featured($lang, null, 8);
$latest = ec_listing_search(['sort' => 'latest'], $lang, 1, 12)['items']; // tüm türler (satılık, kiralık, günlük), en yeni yayın başta
$agents = function_exists('ec_agents_recent') ? ec_agents_recent(12) : []; // 1.41: en son ilan ekleyen başta
$projects = ec_projects($lang, 4);
$idx = array_slice(ec_index_table('sale'), 0, 7);
$posts = function_exists('ec_blog_lang_mq') ? get_posts(['numberposts' => 3, 'meta_query' => ec_blog_lang_mq($lang)]) : ($lang === 'tr' ? get_posts(['numberposts' => 3]) : []); // yalnız bu dildeki blog yazıları
$hp = ae_hero_photo();
// LCP görseli: tarayıcı CSS/JS'i beklemeden hemen indirsin (05.12 hız)
add_action('wp_head', function () use ($hp) {
    if ($hp['mobile']) {
        echo '<link rel="preload" as="image" href="' . esc_url($hp['mobile']) . '" media="(max-width: 720px)" fetchpriority="high">' . "\n";
    }
    echo '<link rel="preload" as="image" href="' . esc_url($hp['src']) . '"' . ($hp['srcset'] ? ' imagesrcset="' . esc_attr($hp['srcset']) . '" imagesizes="100vw"' : '') . ($hp['mobile'] ? ' media="(min-width: 721px)"' : '') . ' fetchpriority="high">' . "\n";
}, 2);
get_header();
?>
<?php
global $wpdb;
// 1.50.11: yalnız gerçek ilanlar sayılır (örnek/deneme hariç); 20 gerçek ilana ulaşınca satır kendiliğinden görünür
$real = ec_index_real_where('l');
$nList = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('listings') . " l WHERE l.status = 'published'" . $real);
$nFirm = $nList >= 20 ? (int) $wpdb->get_var("SELECT COUNT(DISTINCT l.agent_id) FROM " . ec_table('listings') . " l WHERE l.status = 'published'" . $real) : 0;
?>
<section class="hero hs">
  <picture class="hbg">
    <?php if ($hp['mobile']) : ?><source media="(max-width: 720px)" srcset="<?php echo esc_url($hp['mobile']); ?>"><?php endif; ?>
    <img src="<?php echo esc_url($hp['src']); ?>"<?php echo $hp['srcset'] ? ' srcset="' . esc_attr($hp['srcset']) . '" sizes="100vw"' : ''; ?> alt="" fetchpriority="high">
  </picture>
  <div class="hero-in">
    <h1><?php ae_e('hero_title'); ?></h1>
    <p class="hsub"><?php ae_e('hero_sub'); ?></p>
    <?php ae_search_box(['mode' => 'sale']); ?>
    <?php echo ae_ai_search_box('ais-hero'); ?>
    <?php if ($nList >= 20) : ?><p class="hstats"><?php ae_e('hero_stats', number_format_i18n($nList), number_format_i18n($nFirm)); ?></p><?php endif; ?>
  </div>
  <?php if (!empty($hp['credit'])) : ?><p class="hcredit"><?php echo $hp['credit']; // phpcs:ignore -- kaçışlı ?></p><?php endif; ?>
</section>

<main id="main" class="main home">
  <?php $cc = ae_city_counts(); ?>
  <h2 class="sec"><?php ae_e('cities_title'); ?></h2>
  <div class="citygrid">
    <?php foreach (ec_cities() as $ck => $c) : $img = ae_city_photo($ck); $imgset = ae_city_photo_srcset($ck); $n = $cc[$ck] ?? []; ?>
      <a class="citycard<?php echo $img ? '' : ' noimg c-' . esc_attr($ck); ?>" href="<?php echo esc_url(ec_url_section('sale', $lang, $ck)); ?>">
        <?php if ($img) : ?><img src="<?php echo esc_url($img); ?>"<?php if ($imgset) : ?> srcset="<?php echo esc_attr($imgset); ?>" sizes="(max-width: 600px) 48vw, 260px"<?php endif; ?> alt="" loading="lazy" decoding="async"><?php endif; ?>
        <span class="cc-in">
          <b><?php echo esc_html($c['name'][$lang]); ?></b>
          <span class="cc-n">
            <span class="cn-sale" data-href="<?php echo esc_url(ec_url_section('sale', $lang, $ck)); ?>"><?php ae_e('city_sale_n', ae_plus((int) ($n['sale'] ?? 0))); ?></span>
            <span class="cn-rent" data-href="<?php echo esc_url(ec_url_section('rent', $lang, $ck)); ?>"><?php ae_e('city_rent_n', ae_plus((int) ($n['rent'] ?? 0))); ?></span>
            <?php if (!empty($n['daily'])) : ?><span class="cn-daily" data-href="<?php echo esc_url(ec_url_section('daily', $lang, $ck)); ?>"><?php ae_e('city_daily_n', ae_plus((int) $n['daily'])); ?></span><?php endif; ?>
            <?php if (!empty($n['project'])) : ?><span class="cn-proj" data-href="<?php echo esc_url(ec_url_section('project', $lang, null, ['city' => $ck])); ?>"><?php ae_e((int) $n['project'] === 1 ? 'city_proj_1' : 'city_proj_n', ae_plus((int) $n['project'])); ?></span><?php endif; ?>
          </span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php
  // Özgür lisanslı fotoğraflar için zorunlu atıf: medya açıklamasından (Foto: Ad · Lisans · Wikimedia Commons (adres))
  $credits = [];
  foreach ((array) get_option('ec_city_photos', []) as $ck => $v) {
      if (is_int($v) || ctype_digit((string) $v)) {
          $cap = (string) wp_get_attachment_caption((int) $v);
          if (preg_match('~^Foto:\s*(.+?)\s*·\s*(.+?)\s*·.*?\((https?://\S+)\)\s*$~u', $cap, $m)) {
              $credits[] = '<a href="' . esc_url($m[3]) . '" rel="noopener" target="_blank">' . esc_html(ec_city_name($ck, $lang)) . '</a>: ' . esc_html($m[1] . ', ' . $m[2]);
          }
      }
  }
  if ($credits) : ?><details class="credits"><summary>ⓘ <?php ae_e('photo_sources'); ?></summary><p><?php echo implode(' · ', $credits); // phpcs:ignore -- kaçışlı ?> (Wikimedia Commons)</p></details><?php endif; ?>

  <?php $vitrin = ec_listing_showcase('home', $lang, [], 12); if ($vitrin) : ?>
    <div class="sechead"><h2 class="sec">✦ <?php ae_e('showcase'); ?></h2></div>
    <div class="grid vitrin"><?php foreach ($vitrin as $a) {
        echo ae_card($a);
    } ?></div>
  <?php endif; ?>

  <?php if ($featured) : ?>
    <h2 class="sec"><?php ae_e('featured'); ?></h2>
    <div class="feat"><?php foreach ($featured as $a) {
        echo ae_card($a);
    } ?></div>
  <?php endif; ?>

  <?php // 1.38.3: ana sayfada "Bu alana reklam verebilirsiniz" kutuları yok; yalnız gerçek reklam (doğrudan/AdSense) çıkar. Üst reklam yerinde AdaBook, alttakinde Mülk Yönetimi bandı
  $home_ad = fn(string $s): string => function_exists('ec_ad_resolve') && (ec_ad_resolve($s)['type'] ?? '') !== 'house' ? ae_ad($s) : '';
  echo $home_ad('top'); ?>

  <?php // 1.38.1: AdaBook bandı — rezervasyona açık evler varsa en çok 4 kart
  $ab_homes = function_exists('ec_listing_search') ? (ec_listing_search(['mode' => 'daily', 'book' => 1, 'sort' => 'new', 'currency' => ae_currency()], $lang, 1, 4)['items'] ?? []) : [];
  $ab_find = add_query_arg('rez', 1, ec_url_section('daily')); ?>
  <section class="agp-promo abhome" aria-labelledby="abh">
    <b id="abh">⚡ <?php ae_e('ab_h1'); ?></b>
    <p><?php ae_e('ab_home_p'); ?></p>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url($ab_find); ?>"><?php ae_e('ab_find'); ?></a>
      <a class="ghost" href="<?php echo esc_url(ec_url_section('stay')); ?>"><?php ae_e('ab_home_more'); ?></a>
    </div>
  </section>
  <?php if ($ab_homes) : ?><div class="grid"><?php foreach ($ab_homes as $a) { echo ae_card($a); } ?></div><?php endif; ?>

  <div class="sechead"><h2 class="sec"><?php ae_e('latest'); ?></h2><a href="<?php echo esc_url(ec_url_section('sale')); ?>"><?php ae_e('see_all'); ?> →</a></div>
  <div class="grid">
    <?php foreach ($latest as $i => $a) {
        echo ae_card($a);
        if (($i + 1) % 6 === 0) {
            $f = $home_ad('feed');
            echo $f ? '<div class="card ad-feed">' . $f . '</div>' : '';
        }
    } ?>
    <?php if (!$latest) : ?><div class="empty"><?php ae_e('no_results'); ?></div><?php endif; ?>
  </div>

  <?php if ($projects) : ?>
    <div class="sechead"><h2 class="sec"><?php ae_e('new_projects'); ?></h2><a href="<?php echo esc_url(ec_url_section('project')); ?>"><?php ae_e('see_all'); ?> →</a></div>
    <div class="grid"><?php foreach ($projects as $p) {
        echo ae_project_card($p);
    } ?></div>
  <?php endif; ?>

  <?php if ($idx) : ?>
    <div class="sechead"><h2 class="sec"><?php ae_e('price_index'); ?></h2><a href="<?php echo esc_url(ec_url_section('index')); ?>"><?php ae_e('idx_see'); ?> →</a></div>
    <div class="idxstrip">
      <?php foreach ($idx as $r) : ?>
        <a class="idxcard<?php echo $r['city'] === EC_INDEX_ALL ? ' total' : ''; ?>" href="<?php echo esc_url(add_query_arg($r['city'] === EC_INDEX_ALL ? [] : ['sehir' => $r['city']], ec_url_section('index'))); ?>">
          <span class="sub"><?php echo esc_html($r['city'] === EC_INDEX_ALL ? ae_t('idx_all') : ec_city_name($r['city'], $lang)); ?></span>
          <b class="price"><?php echo ae_money($r['m2']); ?></b><span class="sub"><?php ae_e('per_m2'); ?></span>
          <span class="sub"><?php ae_e('idx_chg12'); ?>: <?php echo ae_pct($r['chg12']); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php echo $home_ad('mid'); ?>

  <?php // 1.38.2: Mülk Yönetimi bandı
  $pm_free = function_exists('ec_pm_free') ? ec_pm_free() : 5;
  $pm_start = function_exists('ec_current_agent') && ec_current_agent() ? add_query_arg('bolum', 'mulk', ec_url_section('panel')) : ec_url_section('register'); ?>
  <section class="agp-promo pmhome" aria-labelledby="pmh">
    <b id="pmh">🏠 <?php ae_e('pm_menu'); ?>: <?php ae_e('pm_lp_h1'); ?></b>
    <p><?php ae_e('pm_home_p', $pm_free); ?></p>
    <div class="agp-cta">
      <a class="btn" href="<?php echo esc_url($pm_start); ?>"><?php ae_e('pm_start_free'); ?></a>
      <a class="ghost" href="<?php echo esc_url(ec_url_section('pm')); ?>"><?php ae_e('pm_home_more'); ?></a>
    </div>
  </section>

  <?php if (true) : // 1.41.1: danışman yokken de davet kartı
      $ag_cta = function_exists('ec_current_agent') && ec_current_agent() ? ec_url_section('add') : ec_url_section('agents'); ?>
    <section class="agrec" aria-labelledby="agrech">
      <div class="sechead"><div><h2 class="sec" id="agrech"><?php ae_e('agr_h'); ?></h2><p class="sub agr-sub"><?php ae_e('agr_sub'); ?></p></div><a href="<?php echo esc_url(ec_url_section('offices')); ?>"><?php ae_e('firms_all'); ?> →</a></div>
      <div class="adv agr-row">
        <?php foreach ($agents as $ag) : ?>
          <a class="ag agr" href="<?php echo esc_url($ag['url'] ?: ec_url_section('sale', $lang, null, ['agent' => $ag['id']])); ?>">
            <span class="agr-ph">
              <?php echo $ag['logo'] ? '<img src="' . esc_url($ag['logo']['small']) . '" alt="" loading="lazy" width="96" height="96">' : '<span class="av">' . esc_html(mb_substr($ag['name'], 0, 1)) . '</span>'; ?>
              <?php if (!empty($ag['kurucu'])) : ?><span class="agr-k" title="<?php echo esc_attr(ae_t('agr_kurucu')); ?>">🏅</span><?php endif; ?>
            </span>
            <b><?php echo esc_html($ag['name']); ?></b>
            <span class="sub agr-org"><?php echo esc_html($ag['parent'] ?: implode(' · ', array_filter([ec_member_kinds()[$ag['kind']]['name'][$lang] ?? '', $ag['city'] ? ec_city_name($ag['city'], $lang) : '']))); ?></span>
            <span class="agr-when"><?php echo esc_html(ae_agr_when((string) $ag['last_at'])); ?></span>
            <span class="sub"><?php ae_e('agent_listings', $ag['listing_count']); ?></span>
          </a>
        <?php endforeach; ?>
        <a class="ag agr agr-cta<?php echo $agents ? '' : ' agr-first'; ?>" href="<?php echo esc_url($ag_cta); ?>">
          <span class="agr-ph"><span class="av">+</span></span>
          <span class="agr-txt"><b><?php ae_e($agents ? 'agr_cta_h' : 'agr_first_h'); ?></b>
          <span class="sub"><?php ae_e($agents ? 'agr_cta_p' : 'agr_first_p'); ?></span></span>
        </a>
      </div>
    </section>
  <?php endif; ?>

  <?php // 1.42 firma şeridi; 1.44: yalnız ofis/inşaat (ilk 100 firma dolana kadar yeni katılanlar, sonra en çok ilanı olanlar)
  // + "Kurucu üyelerimiz" (kurucu üyelik yalnız emlak danışmanlarına: ilk 100)
  $ae_fr_card = function (array $f, bool $showJoined) use ($lang) {
      $furl = $f['url'] ?: ec_url_section('sale', $lang, null, ['agent' => $f['id']]); ?>
      <div class="fr">
        <a class="fr-top" href="<?php echo esc_url($furl); ?>">
          <span class="fr-logo"><?php echo $f['logo'] ? '<img src="' . esc_url($f['logo']['small']) . '" alt="" loading="lazy" width="56" height="56">' : '<span class="av">' . esc_html(mb_substr($f['name'], 0, 1)) . '</span>'; ?></span>
          <span class="fr-txt"><b><?php echo esc_html($f['name']); ?><?php echo !empty($f['verified']) ? ' <span class="vbadge sm" title="' . esc_attr(ae_t('of_verified_t')) . '">✔</span>' : ''; ?><?php echo !empty($f['kurucu']) ? ' <span title="' . esc_attr(ae_t('agr_kurucu')) . '">🏅</span>' : ''; ?></b>
            <span class="sub"><?php echo esc_html(implode(' · ', array_filter([ec_member_kinds()[$f['kind']]['name'][$lang] ?? '', $f['city'] ? ec_city_name($f['city'], $lang) : '']))); ?></span>
            <?php if ($showJoined && $f['joined']) : ?><span class="sub fr-j"><?php ae_e('fh_joined', ae_date((int) strtotime($f['joined'] . ' UTC'))); ?></span><?php endif; ?></span>
        </a>
        <div class="fr-n">
          <a href="<?php echo esc_url(ec_url_section('sale', $lang, null, ['agent' => $f['id']])); ?>"><b><?php echo (int) $f['n_sale']; ?></b> <?php ae_e('fh_sale'); ?></a>
          <a href="<?php echo esc_url(ec_url_section('rent', $lang, null, ['agent' => $f['id']])); ?>"><b><?php echo (int) $f['n_rent']; ?></b> <?php ae_e('fh_rent'); ?></a>
          <?php if ($f['n_daily']) : ?><a href="<?php echo esc_url(ec_url_section('daily', $lang, null, ['agent' => $f['id']])); ?>"><b><?php echo (int) $f['n_daily']; ?></b> <?php ae_e('fh_daily'); ?></a><?php endif; ?>
        </div>
      </div>
  <?php };
  $ae_fr_cta = function (string $h, string $p, string $url) { ?>
      <a class="fr fr-cta" href="<?php echo esc_url($url); ?>"><span class="fr-logo"><span class="av">+</span></span><span class="fr-txt"><b><?php echo esc_html($h); ?></b><span class="sub"><?php echo esc_html($p); ?></span></span></a>
  <?php };
  $fh = function_exists('ec_firms_home') ? ec_firms_home(12) : ['mode' => 'top', 'items' => []];
  if ($fh['items'] || $fh['mode'] === 'new') :
      $fl = function_exists('ec_firma_lansman_left') ? ec_firma_lansman_left() : 0; ?>
    <section class="frhome" aria-labelledby="frh">
      <div class="sechead"><div><h2 class="sec" id="frh"><?php ae_e($fh['mode'] === 'new' ? 'fh_new_h' : 'fh_top_h'); ?></h2>
        <p class="sub agr-sub"><?php echo esc_html($fh['mode'] === 'new' ? ae_t('fh_new_sub', $fl, defined('EC_FIRMA_LANSMAN_LIMIT') ? EC_FIRMA_LANSMAN_LIMIT : 100) : ae_t('fh_top_sub')); ?></p></div>
        <a href="<?php echo esc_url(ec_url_section('offices')); ?>"><?php ae_e('firms_all'); ?> →</a></div>
      <div class="fr-grid">
        <?php foreach ($fh['items'] as $f) { $ae_fr_card($f, $fh['mode'] === 'new'); }
        if ($fh['mode'] === 'new') { $ae_fr_cta(ae_t('fh_cta_h'), ae_t('fh_cta_p'), add_query_arg('tur', 'ofis', ec_url_section('register'))); } ?>
      </div>
    </section>
  <?php endif;
  $kh = function_exists('ec_kurucu_home') ? ec_kurucu_home(12) : [];
  $kl = function_exists('ec_kurucu_left') ? ec_kurucu_left() : 0;
  if ($kh || $kl > 0) : ?>
    <section class="frhome khome" aria-labelledby="khh">
      <div class="sechead"><div><h2 class="sec" id="khh"><?php ae_e('kh_h'); ?></h2>
        <p class="sub agr-sub"><?php echo esc_html(ae_t('kh_sub', $kl, defined('EC_KURUCU_LIMIT') ? EC_KURUCU_LIMIT : 100)); ?></p></div></div>
      <div class="fr-grid">
        <?php foreach ($kh as $f) { $ae_fr_card($f, true); }
        if ($kl > 0) { $ae_fr_cta(ae_t('kh_cta_h'), ae_t('kh_cta_p'), add_query_arg('tur', 'danisman', ec_url_section('register'))); } ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($posts) : ?>
    <div class="sechead"><h2 class="sec"><?php ae_e('from_blog'); ?></h2><a href="<?php echo esc_url(ae_blog_url()); ?>"><?php ae_e('all_posts'); ?> →</a></div>
    <div class="grid posts"><?php foreach ($posts as $r) : ?>
      <article class="card post"><a class="cardlink" href="<?php echo esc_url(get_permalink($r)); ?>" aria-label="<?php echo esc_attr(get_the_title($r)); ?>"></a>
        <div class="img"><?php echo get_the_post_thumbnail($r, 'medium_large', ['loading' => 'lazy', 'alt' => get_the_title($r)]) ?: AE_ICON; ?></div>
        <div class="body"><div class="sub"><?php echo esc_html(ae_date((int) get_post_timestamp($r))); ?></div><h3 class="ttl"><?php echo esc_html(get_the_title($r)); ?></h3><p class="sub"><?php echo esc_html(get_the_excerpt($r)); ?></p></div>
      </article>
    <?php endforeach; ?></div>
  <?php endif; ?>
</main>
<?php
get_footer();
