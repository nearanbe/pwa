<?php
/** İlan detayı: /tr/ilan/{slug}-{no}/ */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$a = $GLOBALS['ec_current_listing'];
ec_listing_add_view($a['id']);
$loc = trim(($a['district'] ? $a['district'] . ', ' : '') . $a['city_name']);
$alts = [];
foreach ($a['translations'] as $l => $tr) {
    $alts[$l] = $tr['url'];
}
foreach (EC_LANGS as $l) {
    // Çevirisi olmayan dilde de sayfa açılır (TR metinle); link yapısı aynı kalsın.
    $alts[$l] = $alts[$l] ?? ec_url_listing($a['id'], ec_slugify($a['title']), $l);
}
// 1.57: örnek/deneme ilan → arama sonucunda da belli olsun, satış teklifi verisi basılmasın
$ornek = function_exists('ec_seo_is_demo') && ec_seo_is_demo('listing', (int) $a['id']);
ae_seo([
    'title' => $a['title'] . ' – ' . $loc,
    'description' => ($ornek ? ae_t('demo_badge') . ': ' : '') . ($a['description'] ?: $a['title']),
    'canonical' => $a['url'],
    'alternates' => $alts,
    'image' => $a['cover']['large'] ?? '',
    'jsonld' => ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([
        ae_breadcrumb_ld(array_values(array_filter([
            [ae_t('home'), ec_url_home()],
            [ae_t($a['mode']), ec_url_section($a['mode'])],
            isset(ec_cities()[$a['city']]) ? [$a['city_name'], ec_url_section($a['mode'], $lang, $a['city'])] : null,
            [$a['title'], $a['url']],
        ]))),
        $ornek ? null : array_filter([
        '@type' => 'RealEstateListing',
        'name' => $a['title'],
        'description' => $a['description'] ? wp_trim_words(wp_strip_all_tags($a['description']), 60, '…') : null,
        'url' => $a['url'],
        'image' => array_map(fn($p) => $p['large'], $a['photos']) ?: (!empty($a['cover']['large']) ? [$a['cover']['large']] : null),
        'datePosted' => $a['published_at'] ? gmdate('c', strtotime($a['published_at'] . ' UTC')) : null,
        'dateModified' => !empty($a['updated_at']) ? gmdate('c', strtotime($a['updated_at'] . ' UTC')) : null,
        // 1.39: kiralıkta birim (ay/gece) ve "kiraya verme" işlevi; satılıkta "satış"
        'offers' => array_filter([
            '@type' => 'Offer', 'price' => $a['price'], 'priceCurrency' => $a['currency'],
            'businessFunction' => 'http://purl.org/goodrelations/v1#' . ($a['mode'] === 'sale' ? 'Sell' : 'LeaseOut'),
            'priceSpecification' => $a['mode'] === 'sale' ? null : ['@type' => 'UnitPriceSpecification', 'price' => $a['price'], 'priceCurrency' => $a['currency'], 'unitCode' => $a['mode'] === 'daily' ? 'DAY' : 'MON'],
            'availability' => 'https://schema.org/InStock',
        ]),
        'about' => $a['ptype'] === 'arsa' ? array_filter(['@type' => 'Landform', 'name' => $a['subtype_name'] ?: $a['ptype_name']]) : array_filter([
            '@type' => in_array($a['subtype'], ['daire', 'rezidans', 'penthouse', 'studyo'], true) ? 'Apartment' : (in_array($a['subtype'], ['villa', 'mustakil', 'ikiz', 'bungalow'], true) ? 'House' : 'Accommodation'),
            'floorSize' => $a['area_m2'] ? ['@type' => 'QuantitativeValue', 'value' => (float) $a['area_m2'], 'unitCode' => 'MTK'] : null,
            'numberOfRooms' => preg_match('/^(\d+)\+(\d+)/', (string) $a['rooms'], $rm) ? (int) $rm[1] + (int) $rm[2] : null,
            'numberOfBedrooms' => isset($rm[1]) ? (int) $rm[1] : null,
            'numberOfBathroomsTotal' => $a['baths'] ? (int) $a['baths'] : null,
        ]),
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => $loc, 'addressCountry' => 'CY'],
        ]),
    ]))],
]);
$ag = $a['agent'];
$tel = $ag['phone'] ?? '';
$wa = $ag ? ec_wa_num($ag['whatsapp']) : preg_replace('/\D/', '', (string) (get_option('ec_contact')['whatsapp'] ?? ''));
$waText = rawurlencode(ae_t('wa_msg', $a['id'], $a['url'], $a['title']));
$similar = array_values(array_filter(
    ec_listing_search(['mode' => $a['mode'], 'city' => $a['city'], 'ptype' => $a['ptype']], $lang, 1, 5)['items'],
    fn($x) => $x['id'] !== $a['id']
));
$similar = array_slice($similar, 0, 4);
$n = count($a['photos']);
$agentRow = $a['agent_id'] ? ec_agent($a['agent_id']) : null;
$agentCount = $agentRow ? ec_listing_search(['agent_id' => $a['agent_id']], $lang, 1, 1)['total'] : 0;
// 1.46: ofisin (danışman ekipteyse bağlı olduğu ofisin) diğer ilanları, kayan şerit
$offRow = $agentRow && !empty($agentRow['parent_id']) && function_exists('ec_team_parent') ? (ec_team_parent($agentRow) ?: $agentRow) : $agentRow;
$offOthers = [];
$offTotal = 0;
if ($offRow && in_array($a['status'], ['published', 'sold'], true)) {
    $or = ec_listing_search(['owner_id' => (int) $offRow['id']], $lang, 1, 13);
    $offOthers = array_slice(array_values(array_filter($or['items'], fn($x) => $x['id'] !== $a['id'])), 0, 12);
    $offTotal = max(0, (int) $or['total'] - 1);
    $offIds = array_column($offOthers, 'id');
    $similar = array_values(array_filter($similar, fn($x) => !in_array($x['id'], $offIds, true)));
}
$offPub = $offRow ? ec_agent_public($offRow) : null;
$fmtDate = fn($d) => $d ? wp_date('d.m.Y', strtotime($d . ' UTC')) : null;
$postedOn = $fmtDate($a['published_at'] ?? null);
$updatedOn = $fmtDate($a['updated_at'] ?? null);
$coords = $a['lat'] && $a['lng'] ? [$a['lat'], $a['lng'], false] : (isset(ec_city_coords()[$a['city']]) ? [ec_city_coords()[$a['city']][0], ec_city_coords()[$a['city']][1], true] : null);
$series = in_array($a['mode'], ['sale', 'rent'], true) ? ec_index_series($a['city'], $a['mode'], $a['ptype'] === 'arsa' ? 'arsa' : 'konut', 24) : [];
if (count($series) < 2) {
    $series = in_array($a['mode'], ['sale', 'rent'], true) ? ec_index_series(EC_INDEX_ALL, $a['mode'], 'konut', 24) : [];
    $seriesCity = ae_t('idx_all');
} else {
    $seriesCity = $a['city_name'];
}
$feat = $a['features'];
$groups = [];
foreach (ec_feature_groups() as $gk => $g) {
    $names = [];
    foreach ($g['keys'] as $fk) {
        if (in_array($fk, $feat, true)) {
            $names[] = ec_features()[$fk][$lang];
        }
    }
    if ($names) {
        $groups[$gk] = ['name' => $g['name'][$lang], 'items' => $names];
    }
}
$age = $a['year_built'] ? max(0, (int) gmdate('Y') - $a['year_built']) : null;
$yn = fn($v) => $v === null ? null : ae_t($v ? 'yes' : 'no');
$details = [
    'dg_general' => [
        [ae_t('ref'), '#' . $a['id']],
        [ae_t('ld_posted'), $postedOn],
        [ae_t('ld_updated'), $updatedOn && $updatedOn !== $postedOn ? $updatedOn : null],
        [ae_t('listing_type'), ae_t($a['mode'])],
        [ae_t('property_type'), $a['subtype_name']],
        [ae_t('bedrooms'), $a['rooms'] ? ae_ltr((string) $a['rooms']) : null],
        [ae_t('baths'), $a['baths']],
        [ae_t('area'), $a['area_m2'] ? ae_ltr($a['area_m2'] . ' m²') : null],
        [ae_t('ld_zoning'), !empty($a['zoning_ratio']) ? '%' . rtrim(rtrim(number_format((float) $a['zoning_ratio'], 1, ',', ''), '0'), ',') : null],
        [ae_t('ld_floors'), !empty($a['floor_permit']) ? ae_t('ld_floors_n', (int) $a['floor_permit']) : null],
        [ae_t('ms_title'), $a['mode'] === 'daily' && !empty($a['min_nights']) ? ec_i18n_pick(ec_min_stay_options()[$a['min_nights']], $lang) : null],
        [ae_t('furnished'), $a['furnished'] !== null && $a['ptype'] === 'konut' ? ae_t($a['furnished'] ? 'furnished_yes' : 'furnished_no') : null],
    ],
    'dg_building' => [
        [ae_t('f_floor'), $a['floor']],
        [ae_t('dt_total_floors'), $a['total_floors']],
        [ae_t('year_built'), $a['year_built'] ? $a['year_built'] . ($age !== null ? ' (' . ae_t('dt_age', $age) . ')' : '') : null],
        [ae_t('dt_gated'), in_array('site_icinde', $feat, true) ? ae_t('yes') : null],
        [ae_t('dt_pool'), in_array('ozel_havuz', $feat, true) ? ec_features()['ozel_havuz'][$lang] : (in_array('ortak_havuz', $feat, true) ? ec_features()['ortak_havuz'][$lang] : null)],
        [ae_t('dt_lift'), in_array('asansor', $feat, true) ? ae_t('yes') : null],
        [ae_t('dt_parking'), in_array('kapali_otopark', $feat, true) ? ec_features()['kapali_otopark'][$lang] : (in_array('otopark', $feat, true) ? ae_t('yes') : null)],
    ],
    'dg_sale' => [
        [ae_t('deed'), $a['mode'] === 'sale' ? ($a['deed_name'] ?: ae_t('deed_unknown')) : null],
        [ae_t('ld_swap'), $a['mode'] === 'sale' && in_array('takas', $feat, true) ? ae_t('ld_swap_yes') : null],
        [ae_t('f_vat'), $a['mode'] === 'sale' && $a['vat_paid'] !== null ? ae_t($a['vat_paid'] ? 'paid' : 'not_paid') : null],
        [ae_t('f_transformer'), $a['mode'] === 'sale' && $a['transformer_paid'] !== null ? ae_t($a['transformer_paid'] ? 'paid' : 'not_paid') : null],
        [ae_t('payment_plan'), $a['payment_plan']],
        [ae_t('rt_fee'), $a['mode'] === 'sale' && $a['fee_type'] ? (($fg = function_exists('ec_fee_gbp') ? ec_fee_gbp($a) : 0) > 0 ? ae_format_money($fg) . ae_price_suffix('rent') : ec_i18n_pick(ec_fee_options()[$a['fee_type']], $lang)) : null],
    ],
    'dg_location' => [
        [ae_t('city'), $a['city_name']],
        [ae_t('district'), $a['district']],
        [ae_t('f_sea'), $a['sea_distance_m'] ? ae_t('sea_m', number_format_i18n($a['sea_distance_m'])) : null],
    ],
];
$panos = $a['panos'];
$video = function_exists('ec_video_info') ? ec_video_info($a['video_url']) : null;
$tourEmbed = function_exists('ec_tour_embed') ? ec_tour_embed($a['tour_url']) : null;
$sections = ['ozet' => ae_t('sec_overview')];
if ($panos || $tourEmbed) {
    $sections['tur'] = ae_t('pano_tour');
}
$sections['detaylar'] = ae_t('sec_details');
// Kiralık: ödeme dönemi, depozito, komisyon ve taşınma maliyeti
$rentInfo = $a['mode'] === 'rent' && !empty($a['rent_term']) && function_exists('ec_movein_cost');
if ($rentInfo) {
    $sections['tasinma'] = ae_t('mv_title');
    $mv = ec_movein_cost($a);
    $termName = ec_i18n_pick(ec_rent_terms()[$a['rent_term']], $lang);
    $depName = $a['deposit_months'] === null ? ae_t('mv_unknown') : ec_i18n_pick(ec_deposit_options()[(string) (int) round($a['deposit_months'])] ?? ['tr' => $a['deposit_months'] . ' kira', 'en' => $a['deposit_months'] . ' months'], $lang);
    $feeGbp = ec_fee_gbp($a);
    $feeName = $a['fee_type'] ? ec_i18n_pick(ec_fee_options()[$a['fee_type']], $lang) : null;
    $comName = !$a['commission'] ? null : ($a['commission'] === 'fixed' ? ec_i18n_pick(ec_commission_options()['fixed'], $lang) : ec_i18n_pick(ec_commission_options()[$a['commission']], $lang));
}
if ($groups) {
    $sections['ozellikler'] = ae_t('f_features');
}
if ($video) {
    $sections['video'] = ae_t('video');
}
if ($coords) {
    $sections['konum'] = ae_t('location');
}
if (count($series) >= 2) {
    $sections['trend'] = ae_t('sec_trend');
}
$sections['iletisim'] = ae_t('sec_contact');
$waLink = $wa ? 'https://wa.me/' . $wa . '?text=' . $waText : '';
$priceHist = function_exists('ec_price_history') ? ec_price_history($a['id']) : [];
$showCosts = $a['mode'] === 'sale' && $a['status'] === 'published' && function_exists('ec_cost_rules') && $a['price_gbp'] > 0;
if ($a['ptype'] === 'arsa' && !empty($a['area_m2'])) {
    wp_enqueue_script('ae-calc', get_theme_file_uri('assets/js/calc.js'), ['ae-main'], AE_VER, ['in_footer' => true, 'strategy' => 'defer']);
}
if ($showCosts) {
    $cr = ec_cost_rules();
    wp_enqueue_script('ae-costs', get_theme_file_uri('assets/js/costs.js'), ['ae-main'], AE_VER, ['in_footer' => true, 'strategy' => 'defer']);
    $ct = [];
    foreach (['deed' => 'co_deed', 'deedNote' => 'co_deed_note', 'promoNote' => 'co_promo_note', 'onceNote' => 'co_once_note', 'limitNote' => 'co_limit_note', 'vat' => 'co_vat', 'vatNote' => 'co_vat_note', 'stamp' => 'co_stamp', 'stampNote' => 'co_stamp_note', 'lawyer' => 'co_lawyer', 'lawyerNote' => 'co_lawyer_note', 'trafo' => 'co_trafo', 'trafoNote' => 'co_trafo_note', 'util' => 'co_util', 'permit' => 'co_permit', 'permitNote' => 'co_permit_note', 'extra' => 'co_extra', 'total' => 'co_total'] as $k => $key) {
        $ct[$k] = ae_t($key);
    }
    if ($cr['promo']) {
        $ct['promoNote'] = ae_t('co_promo_note', wp_date('d.m.Y', strtotime($cr['promo_until'] . ' 12:00')));
    }
    wp_enqueue_script('ae-calc', get_theme_file_uri('assets/js/calc.js'), ['ae-main'], AE_VER, ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('ae-calc', 'AECALC', ['t' => ['loan' => ae_t('mg_loan'), 'monthly' => ae_t('mg_monthly'), 'total' => ae_t('mg_total'), 'interest' => ae_t('mg_interest'), 'gross' => ae_t('yl_gross'), 'net' => ae_t('yl_net'), 'payback' => ae_t('yl_payback'), 'years' => ae_t('yl_years', '%s')]]);
    wp_localize_script('ae-costs', 'AECOST', ['r' => $cr, 'price' => (float) $a['price_gbp'], 'area' => (int) $a['area_m2'], 'ptype' => $a['ptype'], 't' => $ct]);
}
$cfDays = $a['confirmed_at'] ? max(0, (int) floor((time() - strtotime($a['confirmed_at'] . ' UTC')) / DAY_IN_SECONDS)) : null;
get_header();
$priceHtml = ae_price($a['price_gbp'], $a['mode']);
echo ae_sticky_head(['logo' => $a['agent']['logo']['small'] ?? '', 'title' => $a['title'], 'price' => ae_money($a['price_gbp']) . esc_html(ae_price_suffix($a['mode'])), 'tel' => $tel, 'wa' => $waLink, 'sections' => $sections]);
?>
<main id="main" class="main detail" data-listing="<?php echo (int) $a['id']; ?>"<?php echo ae_measure_attrs((int) $a['id']); ?>>
  <?php if (!empty($GLOBALS['ec_preview']) && $a['status'] === 'mls') : ?><p class="note"><?php ae_e('mls_preview'); ?></p><?php elseif (!empty($GLOBALS['ec_preview'])) : ?><p class="note warn">👁 <?php ae_e('st_' . $a['status']); ?><?php if ($a['reject_reason']) : ?> — <?php echo esc_html($a['reject_reason']); ?><?php endif; ?></p><?php endif; ?>
  <nav class="crumbs" aria-label="breadcrumb">
    <a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> ›
    <a href="<?php echo esc_url(ec_url_section($a['mode'])); ?>"><?php ae_e($a['mode']); ?></a> ›
    <a href="<?php echo esc_url(ec_url_section($a['mode'], $lang, $a['city'])); ?>"><?php echo esc_html($a['city_name']); ?></a> ›
    <span>#<?php echo (int) $a['id']; ?></span>
  </nav>

  <header class="dhead" id="dhead">
    <div>
      <h1 class="dtitle"><?php echo esc_html($a['title']); ?></h1>
      <?php if (!empty($a['demo'])) : ?><p class="demonote"><span class="xbadge st"><?php ae_e('demo_badge'); ?></span> <?php ae_e('demo_lnote'); ?></p><?php endif; ?>
      <div class="sub"><?php echo ae_icon('pin', 16); ?> <?php echo esc_html($loc); ?> · <?php ae_e('ref'); ?> #<?php echo (int) $a['id']; ?><?php if ($postedOn) : ?> · <time datetime="<?php echo esc_attr(substr((string) $a['published_at'], 0, 10)); ?>"><?php echo esc_html(ae_t('ld_posted_short', $postedOn)); ?></time><?php endif; ?><?php if ($a['mode'] === 'sale' && in_array('takas', $feat, true)) : ?> · <span class="swapline">⇄ <?php ae_e('ld_swap_yes'); ?></span><?php endif; ?><?php if ($coords) : ?> · <a href="#konum" class="link"><?php ae_e('see_on_map'); ?></a><?php endif; ?></div>
      <div class="dtrust">
        <?php if (!empty($a['verified'])) : ?><span class="vfbadge" title="<?php ae_e('vf_desc'); ?>">✔ <?php ae_e('vf_badge'); ?></span><?php endif; ?>
        <?php if ($cfDays !== null && $a['status'] === 'published' && $cfDays <= 45) : ?><span class="cfline">🟢 <?php ae_e('cf_line', $cfDays === 0 ? ae_t('cf_today') : ae_t('cf_days', $cfDays)); ?></span><?php endif; ?>
      </div>
    </div>
    <div class="dprice">
      <div class="price big"><?php echo $priceHtml; ?></div>
      <?php if (!empty($a['bookable'])) : ?><a class="btn stjump" href="#rezervasyon"><?php ae_e('sy_jump'); ?></a><?php endif; ?>
      <?php if (!empty($a['price_drop'])) : ?><div class="dropline"><span class="dbadge"><?php ae_e('ph_drop_badge'); ?></span> <s class="sub"><?php echo ae_money($a['price_drop']['from']); ?></s></div><?php endif; ?>
      <?php if ($a['currency'] !== ae_currency()) : ?><div class="sub"><?php ae_e('original_price'); ?>: <?php echo esc_html(AE_SYM[$a['currency']] . number_format($a['price'], 0, ',', '.')); ?></div><?php endif; ?>
      <?php if ($rl = ae_rate_line()) : ?><div class="sub rateline"><button type="button" class="linkbtn" data-conv="<?php echo esc_attr((string) $a['price_gbp']); ?>">⇄ <?php ae_e('conv_title'); ?></button> · <?php echo esc_html($rl); ?></div><?php endif; ?>
    </div>
  </header>

  <div class="dgrid">
    <div class="dgal">
      <div class="gallery" id="gallery" aria-roledescription="carousel">
        <?php if ($n) : ?>
          <div class="gtrack">
            <?php foreach ($a['photos'] as $i => $p) : ?>
              <figure class="gslide<?php echo $i === 0 ? ' on' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr(ae_t('gallery', $i + 1, $n)); ?>">
                <?php $gsz = ae_gallery_srcset($p); /* 1.48: telefona orta boy (960px), büyük ekrana büyük */ ?><img <?php echo $i === 0 ? 'src' : 'data-src'; /* 1.39: üst üste duran slaytların hepsi açılışta inmesin; JS sırası gelince yükler */ ?>="<?php echo esc_url($gsz['src']); ?>"<?php if ($gsz['srcset']) : ?> <?php echo $i === 0 ? 'srcset' : 'data-srcset'; ?>="<?php echo esc_attr($gsz['srcset']); ?>" sizes="(max-width: 600px) 80vw, (max-width: 1000px) 100vw, 860px"<?php endif; ?> alt="<?php echo esc_attr($a['title'] . ' – ' . ($i + 1)); ?>" loading="<?php echo $i === 0 ? 'eager' : 'lazy'; ?>" <?php echo $i === 0 ? 'fetchpriority="high"' : ''; ?> decoding="async" <?php if ($p['width']) : ?>width="<?php echo (int) $p['width']; ?>" height="<?php echo (int) $p['height']; ?>"<?php endif; ?>>
                <?php if (!empty($p['staged'])) : ?><figcaption class="stagecap">🛋 <?php ae_e('staged_cap'); ?></figcaption><?php endif; ?>
              </figure>
            <?php endforeach; ?>
          </div>
          <?php if ($n > 1) : ?>
            <button class="sarrow prev" type="button" aria-label="<?php ae_e('prev'); ?>">‹</button>
            <button class="sarrow next" type="button" aria-label="<?php ae_e('next'); ?>">›</button>
          <?php endif; ?>
          <span class="gcount"><span class="gi">1</span> / <?php echo $n; ?></span>
          <span class="gbtns">
            <button type="button" class="gfull" data-gv="g"><?php echo ae_icon('expand', 16); ?> <?php ae_e('all_photos', $n); ?></button>
            <?php if ($video) : ?><button type="button" class="gfull" data-gv="v">▶ <?php ae_e('video'); ?></button><?php endif; ?>
            <?php if ($panos || $tourEmbed) : ?><button type="button" class="gfull" data-gv="p">🌐 <?php echo $panos ? esc_html(ae_t('pano_tour_n', count($panos))) : esc_html(ae_t('tour')); ?></button><?php endif; ?>
          </span>
          <?php if ($a['status'] === 'sold') : ?><span class="sbadge big"><?php ae_e('sold'); ?></span><?php endif; ?>
        <?php else : ?>
          <div class="img noimg"><?php echo AE_ICON; ?><span><?php ae_e('no_photo'); ?></span></div>
        <?php endif; ?>
      </div>
      <?php if ($n > 1) : ?>
        <div class="thumbs" id="thumbs">
          <?php foreach ($a['photos'] as $i => $p) : ?>
            <button type="button" class="<?php echo $i === 0 ? 'on' : ''; ?>" data-go="<?php echo $i; ?>" aria-label="<?php echo esc_attr(ae_t('gallery', $i + 1, $n)); ?>"><img src="<?php echo esc_url($p['thumb'] ?? $p['small']); ?>" alt="" loading="lazy"></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($n) : ?>
        <script type="application/json" id="lb-data"><?php echo wp_json_encode(array_map(fn($p) => ['l' => $p['large'], 's' => $p['small'], 'w' => $p['width'], 'h' => $p['height']], $a['photos']), JSON_UNESCAPED_SLASHES); ?></script>
      <?php endif; ?>
    </div>

    <div class="ddesc">
      <section class="panel" id="ozet">
        <?php echo ae_info_strip([
            ['home', ae_t('property_type'), $a['subtype_name']],
            ['bed', ae_t('bedrooms'), $a['rooms'] ? ae_ltr((string) $a['rooms']) : null],
            ['bath', ae_t('baths'), $a['baths']],
            ['area', ae_t('area'), $a['area_m2'] ? ae_ltr($a['area_m2'] . ' m²') : null],
            ['deed', ae_t('deed'), $a['deed_name'] ? $a['deed_name'] : ($a['mode'] === 'sale' ? ae_t('deed_unknown') : null)],
        ]); ?>
        <h2><?php ae_e('description'); ?></h2>
        <div class="desc"><?php echo wpautop(esc_html($a['description'])); ?></div>
      </section>

      <?php if ($panos || $tourEmbed) : ?>
        <section class="panel" id="tur"><h2>🌐 <?php ae_e('pano_tour'); ?></h2>
          <?php if ($panos) : ?>
            <div class="panobox" id="panobox" data-panos="<?php echo esc_attr(wp_json_encode(array_map(fn($p) => ['u' => $p['url'], 't' => $p['title'] ?: ae_t('pano_room', 1), 'th' => $p['thumb']], $panos), JSON_UNESCAPED_SLASHES)); ?>">
              <div class="panoview" id="panoview">
                <button type="button" class="panostart" id="panostart" style="background-image:url('<?php echo esc_url($panos[0]['thumb']); ?>')"><span>▶ <?php ae_e('pano_start'); ?></span><small><?php ae_e('pano_hint'); ?></small></button>
              </div>
              <?php if (count($panos) > 1) : ?>
                <div class="panorooms" role="tablist" aria-label="<?php ae_e('pano_rooms'); ?>">
                  <?php foreach ($panos as $i => $p) : ?><button type="button" role="tab" data-i="<?php echo $i; ?>" class="<?php echo $i ? '' : 'on'; ?>"><img src="<?php echo esc_url($p['thumb']); ?>" alt="" loading="lazy"><span><?php echo esc_html($p['title'] ?: ae_t('pano_room', $i + 1)); ?></span></button><?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if ($tourEmbed) : ?>
            <div class="tourframe"><iframe src="<?php echo esc_url($tourEmbed); ?>" title="<?php ae_e('tour'); ?>" loading="lazy" allow="fullscreen; xr-spatial-tracking; gyroscope; accelerometer" allowfullscreen></iframe></div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <section class="panel" id="detaylar">
        <h2><?php ae_e($a['ptype'] === 'konut' ? 'sec_details_home' : 'sec_details'); ?></h2>
        <div class="dgroups">
          <?php foreach ($details as $gk => $rows) : $rows = array_filter($rows, fn($r) => $r[1] !== null && $r[1] !== ''); if (!$rows) { continue; } ?>
            <div class="dgroup"><h3><?php ae_e($gk); ?></h3>
              <dl><?php foreach ($rows as [$k, $v]) : ?><div><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html((string) $v); ?></dd></div><?php endforeach; ?></dl>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <?php if ($a['mode'] === 'sale') : ?>
      <section class="panel deedpanel">
        <h2><?php ae_e('deed'); ?></h2>
        <?php if ($a['deed_type']) : ?>
          <p class="deedname"><b><?php echo esc_html($a['deed_name']); ?></b></p>
          <p class="sub"><?php echo esc_html($a['deed_desc']); ?></p>
        <?php else : ?>
          <p class="deedname unknown"><b><?php ae_e('deed_unknown'); ?></b></p>
        <?php endif; ?>
        <p class="note"><?php ae_e('deed_warning'); ?></p>
      </section>
      <?php endif; ?>

      <?php if ($a['mode'] === 'daily' && !empty($a['min_nights']) && $a['price_gbp'] > 0) : ?>
      <section class="panel movein" id="konaklama">
        <h2><?php ae_e('ms_title'); ?>: <?php echo esc_html(ec_i18n_pick(ec_min_stay_options()[$a['min_nights']], $lang)); ?></h2>
        <table class="mvtable">
          <tr class="mvtotal"><th scope="row"><?php echo esc_html(ae_t('ms_cost', (int) $a['min_nights'])); ?></th><td><?php echo ae_price((float) $a['price_gbp'] * (int) $a['min_nights'], 'sale'); // phpcs:ignore ?></td></tr>
        </table>
        <p class="sub"><?php ae_e('ms_note'); ?></p>
      </section>
      <?php endif; ?>

      <?php if ($a['mode'] === 'daily' && (!empty($a['bookable']) || (function_exists('ec_listing_has_calendar') && ec_listing_has_calendar((int) $a['id'])))) :
          $avBusy = [];
          foreach (ec_listing_busy((int) $a['id']) as $bk) {
              for ($dd = strtotime($bk[0] . ' 12:00'); $dd < strtotime($bk[1] . ' 12:00'); $dd += 86400) {
                  $avBusy[gmdate('Y-m-d', $dd)] = true;
              }
          }
          $avMon = [
              'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
              'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
              'ru' => ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'],
              'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
              'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
          ][$lang] ?? null;
          $avDow = ['tr' => ['Pt', 'Sa', 'Ça', 'Pe', 'Cu', 'Ct', 'Pz'], 'en' => ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'], 'ru' => ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'], 'de' => ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'], 'ar' => ['ن', 'ث', 'ر', 'خ', 'ج', 'س', 'ح']][$lang] ?? ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
          $avMon = $avMon ?: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
          $avToday = wp_date('Y-m-d');
          $avFirst = strtotime(wp_date('Y-m-01') . ' 12:00');
          ?>
      <section class="panel" id="musaitlik">
        <h2>📅 <?php ae_e('av_title'); ?></h2>
        <div class="avcal">
          <?php for ($mi = 0; $mi < 3; $mi++) :
              $ms = strtotime('+' . $mi . ' month', $avFirst);
              $days = (int) gmdate('t', $ms);
              $lead = (int) gmdate('N', $ms) - 1; ?>
          <div class="avm">
            <strong><?php echo esc_html($avMon[(int) gmdate('n', $ms) - 1] . ' ' . gmdate('Y', $ms)); ?></strong>
            <div class="avg" role="grid">
              <?php foreach ($avDow as $dw) : ?><span class="avh"><?php echo esc_html($dw); ?></span><?php endforeach; ?>
              <?php echo str_repeat('<span></span>', $lead); // phpcs:ignore ?>
              <?php for ($d = 1; $d <= $days; $d++) :
                  $ds = gmdate('Y-m-', $ms) . sprintf('%02d', $d);
                  $cls = $ds < $avToday ? 'past' : (isset($avBusy[$ds]) ? 'busy' : 'free'); ?>
              <span class="<?php echo esc_attr($cls); ?>" data-d="<?php echo esc_attr($ds); ?>" title="<?php echo esc_attr($cls === 'busy' ? ae_t('av_busy') : ($cls === 'free' ? ae_t('av_free') : '')); ?>"><?php echo (int) $d; ?></span>
              <?php endfor; ?>
            </div>
          </div>
          <?php endfor; ?>
        </div>
        <p class="avlg"><span class="free"></span> <?php ae_e('av_free'); ?> <span class="busy"></span> <?php ae_e('av_busy'); ?></p>
        <p class="sub"><?php ae_e('av_note'); ?></p>
      </section>
      <?php endif; ?>
      <?php if ($a['mode'] === 'daily' && function_exists('ae_stay_reviews_html')) { echo ae_stay_reviews_html((int) $a['id']); } // phpcs:ignore ?>

      <?php if ($rentInfo) : ?>
      <section class="panel movein" id="tasinma">
        <h2><?php ae_e('mv_title'); ?></h2>
        <dl class="rterms">
          <div><dt><?php ae_e('rt_term'); ?></dt><dd><?php echo esc_html($termName); ?></dd></div>
          <div><dt><?php ae_e('rt_deposit'); ?></dt><dd><?php echo esc_html($depName); ?></dd></div>
          <?php if ($comName) : ?><div><dt><?php ae_e('rt_commission'); ?></dt><dd><?php echo esc_html($comName); ?></dd></div><?php endif; ?>
          <?php if ($feeName) : ?><div><dt><?php ae_e('rt_fee'); ?></dt><dd><?php echo $feeGbp > 0 ? ae_price($feeGbp, 'rent', false) : esc_html($feeName); // phpcs:ignore ?></dd></div><?php endif; ?>
        </dl>
        <p class="sub"><?php ae_e('mv_sub'); ?></p>
        <table class="mvtable">
          <tr><th scope="row"><?php echo esc_html($mv['term'] > 1 ? ae_t('mv_rent', $mv['term']) : ae_t('mv_rent1')); ?></th><td><?php echo ae_price($mv['rent'], 'sale'); // phpcs:ignore ?></td></tr>
          <?php if ($a['deposit_months'] !== null && $mv['deposit'] > 0) : ?><tr><th scope="row"><?php echo esc_html(ae_t('mv_deposit', $depName)); ?></th><td><?php echo ae_price($mv['deposit'], 'sale'); // phpcs:ignore ?></td></tr><?php endif; ?>
          <?php if ($comName && $mv['commission'] > 0) : ?><tr><th scope="row"><?php echo esc_html(ae_t('mv_commission', $comName)); ?></th><td><?php echo ae_price($mv['commission'], 'sale'); // phpcs:ignore ?></td></tr><?php endif; ?>
          <tr class="mvtotal"><th scope="row"><?php ae_e('mv_total'); ?></th><td><?php echo ae_price($mv['total'], 'sale'); // phpcs:ignore ?></td></tr>
        </table>
        <?php if ($feeName) : ?>
        <h3 class="mvh"><?php ae_e('mv_monthly'); ?></h3>
        <table class="mvtable">
          <tr><th scope="row"><?php ae_e('mv_rent_monthly'); ?></th><td><?php echo ae_price((float) $a['price_gbp'], 'sale'); // phpcs:ignore ?></td></tr>
          <tr><th scope="row"><?php ae_e('rt_fee'); ?><?php if ($feeGbp <= 0) : ?> <small class="sub">(<?php echo esc_html($feeName); ?>)</small><?php endif; ?></th><td><?php echo $feeGbp > 0 ? ae_price($feeGbp, 'sale') : '—'; // phpcs:ignore ?></td></tr>
          <tr class="mvtotal"><th scope="row"><?php ae_e('mv_monthly_total'); ?></th><td><?php echo ae_price((float) $a['price_gbp'] + $feeGbp, 'rent'); // phpcs:ignore ?></td></tr>
        </table>
        <?php endif; ?>
        <p class="sub"><?php ae_e('mv_note'); ?></p>
      </section>
      <?php endif; ?>

      <?php if ($groups) : ?>
        <section class="panel" id="ozellikler"><h2><?php ae_e('f_features'); ?></h2>
          <div class="fgroups"><?php foreach ($groups as $g) : ?><div><h3><?php echo esc_html($g['name']); ?></h3><ul class="featlist"><?php foreach ($g['items'] as $fn) : ?><li><?php echo esc_html($fn); ?></li><?php endforeach; ?></ul></div><?php endforeach; ?></div>
        </section>
      <?php endif; ?>

      <?php if ($video || ($a['tour_url'] && !$tourEmbed)) : ?>
        <section class="panel" id="video"><h2><?php ae_e('video'); ?></h2>
          <?php echo ae_video_html($video, $a['title']); ?>
          <?php if ($a['tour_url'] && !$tourEmbed) : ?><p><a class="btn" href="<?php echo esc_url($a['tour_url']); ?>" target="_blank" rel="noopener nofollow">⟳ <?php ae_e('tour'); ?></a></p><?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($coords) : ?>
        <section class="panel" id="konum"><h2><?php ae_e('location'); ?> · <?php echo esc_html($loc); ?></h2>
          <?php echo ae_map_box((float) $coords[0], (float) $coords[1], $coords[2], $a['title']); ?>
        </section>
      <?php endif; ?>

      <?php if ($showCosts) : $feeY = (($a['fee_type'] ?? '') === 'amount' && !empty($a['fee_amount'])) ? round(ec_to_gbp((float) $a['fee_amount'], $a['currency']) * 12) : 0; ?>
      <section class="panel" id="kredi" data-price="<?php echo esc_attr((string) (float) $a['price_gbp']); ?>" data-fee="<?php echo (int) $feeY; ?>">
        <h2><?php ae_e('mg_title'); ?> · <?php ae_e('yl_title'); ?></h2>
        <div class="kcols">
          <form class="cform kform" onsubmit="return false">
            <label><?php ae_e('mg_down'); ?><input type="number" name="down" value="30" min="0" max="100" step="5" inputmode="decimal"></label>
            <label><?php ae_e('mg_years'); ?><input type="number" name="years" value="10" min="1" max="35" inputmode="numeric"></label>
            <label><?php ae_e('mg_rate'); ?><input type="number" name="rate" value="8" min="0" max="60" step="0.1" inputmode="decimal"></label>
          </form>
          <div class="kout" data-k="mg" aria-live="polite"></div>
        </div>
        <p class="sub cdisc">⚠️ <?php ae_e('mg_note'); ?></p>
        <h3 class="ksub"><?php ae_e('yl_title'); ?></h3>
        <div class="kcols">
          <form class="cform yform" onsubmit="return false">
            <label><span><?php ae_e('yl_rent'); ?> (<span class="kcur">£</span>)</span><input type="number" name="rent" min="0" step="50" inputmode="decimal" placeholder="0"></label>
            <label><span><?php ae_e('yl_cost'); ?> (<span class="kcur">£</span>)</span><input type="number" name="cost" min="0" step="50" inputmode="decimal" placeholder="0"></label>
            <label><?php ae_e('yl_occ'); ?><input type="number" name="occ" value="11" min="1" max="12" inputmode="numeric"></label>
          </form>
          <div class="kout" data-k="yl" aria-live="polite"></div>
        </div>
        <p class="sub cdisc">ℹ️ <?php ae_e('yl_note'); ?> <a href="<?php echo esc_url(ec_url_section('rent', null, $a['city'])); ?>"><?php ae_e('yl_hint'); ?> →</a></p>
      </section>
      <?php endif; ?>
      <?php if ($a['ptype'] === 'arsa' && !empty($a['area_m2'])) : ?>
      <section class="panel" id="alan" data-m2="<?php echo (int) $a['area_m2']; ?>">
        <h2><?php ae_e('ac_title'); ?></h2>
        <form class="cform aform" onsubmit="return false">
          <label>m²<input type="number" name="m2" min="0" step="any" inputmode="decimal" value="<?php echo (int) $a['area_m2']; ?>"></label>
          <label><?php ae_e('ac_donum'); ?><input type="number" name="donum" min="0" step="any" inputmode="decimal"></label>
          <label><?php ae_e('ac_sqft'); ?><input type="number" name="sqft" min="0" step="any" inputmode="decimal"></label>
          <label><?php ae_e('ac_acre'); ?><input type="number" name="acre" min="0" step="any" inputmode="decimal"></label>
        </form>
        <p class="sub cdisc">ℹ️ <?php ae_e('ac_note'); ?></p>
      </section>
      <?php endif; ?>

        <?php if ($showCosts) : $isNew = !empty($a['project_id']) || ((int) ($a['year_built'] ?? 0) >= (int) wp_date('Y') - 1); ?>
        <section class="panel" id="maliyet"><h2><?php ae_e('co_title'); ?></h2>
          <p class="sub"><?php ae_e('co_sub'); ?></p>
          <form class="cform" onsubmit="return false">
            <label><?php ae_e('co_who'); ?><select name="who"><option value="foreign"><?php ae_e('co_who_foreign'); ?></option><option value="tr"><?php ae_e('co_who_tr'); ?></option><option value="kktc"><?php ae_e('co_who_kktc'); ?></option></select></label>
            <label><?php ae_e('co_nth'); ?><select name="nth"><option value="1"><?php ae_e('co_nth_1'); ?></option><option value="2">2.</option><option value="3">3.</option><option value="4">4.+</option></select></label>
            <label><?php ae_e('co_seller'); ?><select name="seller"><option value="new" <?php selected($isNew); ?>><?php ae_e('co_seller_new'); ?></option><option value="resale" <?php selected(!$isNew); ?>><?php ae_e('co_seller_resale'); ?></option></select></label>
          </form>
          <div class="cout" aria-live="polite"></div>
          <p class="sub cdisc">⚠️ <?php ae_e('co_disclaimer', wp_date('d.m.Y', strtotime($cr['as_of'] . ' 12:00'))); ?></p>
          <p class="sub"><a href="<?php echo esc_url(ec_url_section('guide')); ?>#masraflar">📘 <?php ae_e('guide'); ?> →</a></p>
        </section>
        <?php endif; ?>
        <?php if (count($priceHist) >= 2) : ?>
        <section class="panel" id="fiyatgecmisi"><h2><?php ae_e('ph_title'); ?></h2>
          <ol class="phlist">
            <?php foreach (array_reverse($priceHist) as $i => $h) : $prevH = $priceHist[count($priceHist) - 2 - $i] ?? null; $diff = $prevH ? (float) $h['price_gbp'] - (float) $prevH['price_gbp'] : 0; ?>
              <li><span class="sub"><?php echo esc_html(wp_date('d.m.Y', strtotime($h['created_at'] . ' UTC'))); ?></span> <b><?php echo esc_html(AE_SYM[$h['currency']] . number_format((float) $h['price'], 0, ',', '.')); ?></b>
                <?php if ($prevH && abs($diff) >= 1) : ?><span class="<?php echo $diff < 0 ? 'down' : 'up'; ?>"><?php echo $diff < 0 ? '▼' : '▲'; ?> <?php echo esc_html(abs((int) round(100 * $diff / max(1, (float) $prevH['price_gbp'])))); ?>%</span><?php elseif (!$prevH) : ?><span class="sub"><?php ae_e('ph_first'); ?></span><?php endif; ?></li>
            <?php endforeach; ?>
          </ol>
        </section>
        <?php endif; ?>
      <?php if (count($series) >= 2) : $cmp = ec_index_compare($a); ?>
        <section class="panel" id="trend"><h2><?php ae_e('trend_title', $seriesCity); ?></h2>
          <p class="sub"><?php ae_e($a['mode'] === 'rent' ? 'trend_sub_rent' : 'trend_sub'); ?><?php if (!empty(end($series)['demo'])) : ?> · <b><?php ae_e('demo_data'); ?></b><?php endif; ?></p>
          <?php echo ae_chart($series, ae_t('trend_title', $seriesCity)); ?>
          <?php if ($cmp) :
              $pct = ae_pct_label($cmp['diff']);
              $key = abs($cmp['diff']) < 3 ? 'idx_compare_equal' : ($cmp['diff'] < 0 ? 'idx_compare_below' : 'idx_compare_above'); ?>
            <p class="cmp <?php echo $cmp['diff'] < -3 ? 'below' : ($cmp['diff'] > 3 ? 'above' : ''); ?>"><b><?php echo esc_html(ae_t($key, $a['city_name'], $pct)); ?></b><span class="sub"><?php echo ae_money($cmp['m2']); ?> <?php ae_e('per_m2'); ?> · <?php ae_e('price_index'); ?>: <?php echo ae_money($cmp['median']); ?> <?php ae_e('per_m2'); ?></span></p>
          <?php endif; ?>
          <p><a class="link" href="<?php echo esc_url(add_query_arg(array_filter(['sehir' => $a['city'], 'tur' => $a['mode'] === 'rent' ? 'rent' : '']), ec_url_section('index'))); ?>"><?php ae_e('idx_see'); ?> →</a></p>
        </section>
      <?php endif; ?>
      <?php echo ae_ad('detail'); ?>
    </div>

    <aside class="dside" id="iletisim">
      <div class="panel sticky">
        <div class="price big"><?php echo $priceHtml; ?></div>
        <?php if (function_exists('ae_stay_box')) { echo ae_stay_box($a); } // phpcs:ignore ?>
        <?php echo ae_agent_card($agentRow, ['count' => $agentCount > 1 ? $agentCount : null]); ?>
        <div class="row">
          <button class="btn" type="button" id="telbtn" data-tel="<?php echo esc_attr($tel); ?>"><?php echo ae_icon('phone', 16); ?> <?php ae_e('show_phone'); ?></button>
          <?php if ($wa) : ?><a class="wa" data-ct="wa" data-cs="side" href="<?php echo esc_url($waLink); ?>" target="_blank" rel="noopener"><?php ae_e('whatsapp'); ?></a><?php endif; ?>
        </div>
        <?php if ($a['status'] === 'published' && $a['mode'] !== 'daily') : ?>
          <button type="button" class="ghost alertbtn" data-alert-price="<?php echo (int) $a['id']; ?>" aria-pressed="false">🔔 <span class="allbl"><?php ae_e('al_price_btn'); ?></span></button>
        <?php endif; ?>
        <?php if ($a['status'] === 'published' && $agentRow) : ?>
          <button type="button" class="ghost alertbtn" data-open="vtov">📹 <?php ae_e('vt_btn'); ?></button>
        <?php endif; ?>
        <?php if (in_array($a['status'], ['published', 'sold'], true)) {
            echo ae_lead_form('listing', $a['id'], '#' . $a['id'] . ' ' . $a['title']);
        } ?>
        <div class="row tools">
          <button class="ghost sm heart-btn<?php echo in_array($a['id'], ae_favs(), true) ? ' on' : ''; ?>" type="button" data-fav="<?php echo (int) $a['id']; ?>">♥ <?php ae_e('favourites'); ?></button>
          <button class="ghost sm" type="button" data-note="<?php echo (int) $a['id']; ?>"><?php echo ae_icon('note', 16); ?> <?php ae_e('my_note'); ?></button>
          <button class="ghost sm" type="button" onclick="window.print()"><?php echo ae_icon('print', 16); ?> <?php ae_e('print'); ?></button>
        </div>
        <div class="mynote" id="mynote" hidden>
          <label class="vh" for="note-in"><?php ae_e('my_note'); ?></label>
          <textarea id="note-in" rows="3" placeholder="<?php ae_e('note_ph'); ?>"></textarea>
          <p class="sub"><?php ae_e('note_hint'); ?></p>
        </div>
        <?php echo ae_share_buttons($a['url'], $a['title'], $a['cover']['large'] ?? ''); ?>
        <p class="sub reportline"><button type="button" class="linkbtn" data-open="reportov"><?php echo ae_icon('flag', 14); ?> <?php ae_e('report_title'); ?></button></p>
      </div>
    </aside>
  </div>

  <?php if ($similar) : ?>
    <h2 class="sec"><?php ae_e('similar'); ?></h2>
    <div class="grid"><?php foreach ($similar as $s) {
        echo ae_card($s);
    } ?></div>
  <?php endif; ?>
  <?php if ($offOthers) : ?>
    <section class="offother" aria-labelledby="offother-h">
      <div class="offhead">
        <h2 class="sec" id="offother-h"><?php echo esc_html(ae_t('of_other_h', $offPub['name'] ?? '')); ?></h2>
        <?php if (!empty($offPub['url'])) : ?><a class="link" href="<?php echo esc_url($offPub['url']); ?>"><?php ae_e('of_other_all', $offTotal); ?> →</a><?php endif; ?>
      </div>
      <div class="feat offrow"><?php foreach ($offOthers as $s) {
          echo ae_card($s);
      } ?></div>
    </section>
  <?php elseif ($agentRow && $agentCount > 1 && !empty($a['agent']['url'])) : ?>
    <p class="center"><a class="ghost" href="<?php echo esc_url($a['agent']['url']); ?>"><?php ae_e('agent_other', $agentCount); ?> →</a></p>
  <?php endif; ?>

  <div class="printonly printfoot"><?php echo esc_html($a['url']); ?> · <?php echo esc_html(ae_brand()); ?><?php if ($ag) : ?> · <?php echo esc_html($ag['name'] . ' ' . $tel); ?><?php endif; ?></div>
</main>

<?php
$gvChips = array_values(array_filter([$a['area_m2'] ? $a['area_m2'] . ' m²' : '', $a['rooms'] ?: '', $a['subtype_name'] ?? '']));
echo ae_gallery_view([
    'photos' => $a['photos'], 'panos' => $panos, 'tourEmbed' => $tourEmbed, 'video' => $video, 'coords' => $coords,
    'title' => $a['title'], 'priceHtml' => $priceHtml, 'loc' => $loc, 'chips' => $gvChips,
    'agentHtml' => ae_agent_card($agentRow, ['count' => $agentCount > 1 ? $agentCount : null]), 'tel' => $tel, 'wa' => $waLink,
]);
?>
<?php if ($a['status'] === 'published' && $agentRow) : ?>
<div class="ov" id="vtov" hidden role="dialog" aria-modal="true" aria-labelledby="vt-h">
  <div class="sheet">
    <button class="ovx" type="button" data-close aria-label="<?php ae_e('close'); ?>">✕</button>
    <h2 id="vt-h">📹 <?php ae_e('vt_title'); ?></h2>
    <p class="sub"><?php ae_e('vt_sub'); ?></p>
    <form class="leadform vtform" data-lead="listings/<?php echo (int) $a['id']; ?>" data-kind="video" novalidate>
      <div class="fg">
        <label><?php ae_e('lead_name'); ?> *<input name="name" autocomplete="name" required></label>
        <label><?php ae_e('vt_phone'); ?> *<input name="phone" type="tel" autocomplete="tel"></label>
        <label><?php ae_e('vt_date'); ?><input name="vt_date" type="date" min="<?php echo esc_attr(wp_date('Y-m-d')); ?>" value="<?php echo esc_attr(wp_date('Y-m-d', time() + DAY_IN_SECONDS)); ?>"></label>
        <label><?php ae_e('vt_time'); ?><select name="vt_slot"><?php foreach (['10:00–12:00', '12:00–14:00', '14:00–16:00', '16:00–18:00', '18:00–20:00'] as $sl) : ?><option><?php echo esc_html($sl); ?></option><?php endforeach; ?></select></label>
        <label class="wide"><?php ae_e('vt_app'); ?><select name="vt_app"><option>WhatsApp</option><option>Google Meet</option><option>Zoom</option><option>FaceTime</option><option>Telegram</option></select></label>
        <input type="hidden" name="email" value="">
        <textarea name="message" hidden></textarea>
      </div>
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <label class="chk sub"><input type="checkbox" name="consent" value="1" required> <?php ae_e('lead_consent'); ?> <a href="<?php echo esc_url(ec_url_legal('privacy')); ?>" target="_blank"><?php ae_e('privacy'); ?></a></label>
      <?php echo ae_turnstile(); ?>
      <p class="formmsg" role="status"></p>
      <button class="btn wide" type="submit"><?php ae_e('vt_send'); ?></button>
    </form>
  </div>
</div>
<?php endif; ?>
<div class="ov" id="reportov" hidden role="dialog" aria-modal="true" aria-labelledby="report-h">
  <div class="sheet">
    <button class="ovx" type="button" data-close aria-label="<?php ae_e('close'); ?>">✕</button>
    <h2 id="report-h"><?php ae_e('report_title'); ?></h2>
    <form class="reportform" data-report="<?php echo (int) $a['id']; ?>">
      <fieldset><legend class="sub"><?php ae_e('report_reason'); ?></legend>
        <?php foreach (ec_report_reasons() as $rk => $rn) : ?><label class="chk"><input type="radio" name="reason" value="<?php echo esc_attr($rk); ?>" required> <?php echo esc_html($rn[$lang]); ?></label><?php endforeach; ?>
      </fieldset>
      <label><?php ae_e('report_note'); ?><textarea name="note" rows="3"></textarea></label>
      <label><?php ae_e('email'); ?> (<?php ae_e('optional'); ?>)<input type="email" name="email"></label>
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <p class="formmsg" role="status"></p>
      <button class="btn wide" type="submit"><?php ae_e('report_send'); ?></button>
    </form>
  </div>
</div>
<?php
get_footer();
