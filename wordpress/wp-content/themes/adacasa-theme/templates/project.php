<?php
/** Proje detayı: /tr/proje/{slug}-{no}/ */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$p = $GLOBALS['ec_current_project'];
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_project($p['id'], ec_slugify($p['name']), $l);
}
$loc = $p['city_name'] . ($p['district'] ? ' / ' . $p['district'] : '');
$ornek = function_exists('ec_seo_is_demo') && ec_seo_is_demo('project', (int) $p['id']);
ae_seo([
    'title' => $p['name'] . ' – ' . $loc,
    'description' => ($ornek ? ae_t('demo_proj') . ': ' : '') . ($p['description'] ?: $p['name']),
    'canonical' => $p['url'],
    'alternates' => $alts,
    'image' => $p['cover']['large'] ?? '',
    'jsonld' => $ornek ? null : array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'ApartmentComplex',
        'name' => $p['name'],
        'url' => $p['url'],
        'image' => $p['cover']['large'] ?? null,
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => $loc, 'addressCountry' => 'CY'],
        'numberOfAccommodationUnits' => $p['units'],
        'offers' => $p['price_min_gbp'] ? array_filter(['@type' => 'AggregateOffer', 'priceCurrency' => 'GBP', 'lowPrice' => $p['price_min_gbp'], 'highPrice' => $p['price_max_gbp'] ?: null]) : null,
        'geo' => $p['lat'] && $p['lng'] ? ['@type' => 'GeoCoordinates', 'latitude' => $p['lat'], 'longitude' => $p['lng']] : null,
    ], fn($v) => $v !== null),
]);
$agentRow = $p['agent_id'] ? ec_agent($p['agent_id']) : null;
$tel = (string) ($agentRow['phone'] ?? '');
$wa = $agentRow ? ec_wa_num(($agentRow['whatsapp'] ?: $agentRow['phone'])) : preg_replace('/\D/', '', (string) (get_option('ec_contact')['whatsapp'] ?? ''));
$waLink = $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode(ae_t('wa_project', $p['name'], $p['url'])) : '';
$byFirm = $p['agent_id'] ? ec_projects_by_agent($p['agent_id'], $p['id'], $lang, 4) : [];
$others = $byFirm ?: array_values(array_filter(ec_projects($lang, 8), fn($x) => $x['id'] !== $p['id']));
$media = $p['media'];
$photos = array_merge($p['cover'] ? [$p['cover'] + ['cover' => true]] : [], $media['photo']);
$n = count($photos);
$coords = $p['lat'] && $p['lng'] ? [$p['lat'], $p['lng'], false] : (isset(ec_city_coords()[$p['city']]) ? [ec_city_coords()[$p['city']][0], ec_city_coords()[$p['city']][1], true] : null);
$units = $p['unit_types'];
$planFor = function (string $type) use ($media) {
    foreach ($media['plan'] as $pl) {
        if ($pl['title'] && mb_stripos($pl['title'], $type) !== false) {
            return $pl;
        }
    }
    return null;
};
$video = function_exists('ec_video_info') ? ec_video_info($p['video_url']) : null;
$priceFrom = $p['price_min_gbp'] ?: (array_filter(array_column($units, 'price_from_gbp')) ? min(array_filter(array_column($units, 'price_from_gbp'))) : null);
$stock = $p['stock'];
$stCount = ['avail' => 0, 'reserved' => 0, 'sold' => 0];
foreach ($stock as $su) {
    $stCount[$su['st'] ?? 'avail'] = ($stCount[$su['st'] ?? 'avail'] ?? 0) + 1;
}
$updates = $p['updates'];
$upd = fn(array $u) => (string) (($u[$lang] ?? '') ?: (in_array($lang, ['de', 'ar'], true) ? ($u['en'] ?? '') : '') ?: ($u['tr'] ?? '') ?: ($u['en'] ?? '') ?: ($u['ru'] ?? ''));
$monthsOld = $updates ? (int) floor((time() - strtotime($updates[0]['d'] . '-01')) / (30 * DAY_IN_SECONDS)) : 0;
$sections = ['ozet' => ae_t('sec_overview')];
if ($units) {
    $sections['daireler'] = ae_t('pj_units');
}
if ($stock) {
    $sections['stok'] = ae_t('pj_stock');
}
if ($p['down_payment_pct'] !== null || $p['payment_plan']) {
    $sections['odeme'] = ae_t('payment_plan');
}
if ($updates) {
    $sections['gunluk'] = ae_t('pj_log');
}
if ($media['plan']) {
    $sections['planlar'] = ae_t('pf_plans');
}
if ($coords) {
    $sections['konum'] = ae_t('location');
}
$sections['iletisim'] = ae_t('sec_contact');
get_header();
$priceShort = $priceFrom ? ae_t('price_from_x', ae_money($priceFrom)) : '';
echo ae_sticky_head(['logo' => !empty($agentRow['logo_path']) ? ec_image_urls($agentRow['logo_path'])['small'] : '', 'title' => $p['name'], 'price' => $priceShort, 'tel' => $tel, 'wa' => $waLink, 'sections' => $sections]);
?>
<main id="main" class="main detail project-detail" data-listing="<?php echo (int) (3000000000 + $p['id']); ?>"<?php echo ae_measure_attrs(3000000000 + (int) $p['id']); ?>>
  <?php if (!empty($GLOBALS['ec_preview'])) : ?><p class="note warn">👁 <?php ae_e('st_' . $p['status']); ?></p><?php endif; ?>
  <nav class="crumbs" aria-label="breadcrumb">
    <a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> ›
    <a href="<?php echo esc_url(ec_url_section('project')); ?>"><?php ae_e('projects'); ?></a> ›
    <span><?php echo esc_html($p['name']); ?></span>
  </nav>

  <header class="dhead" id="dhead">
    <div>
      <h1 class="dtitle"><?php echo esc_html($p['name']); ?></h1>
      <?php if ($ornek) : ?><p class="demonote"><span class="xbadge st"><?php ae_e('demo_proj'); ?></span> <?php ae_e('demo_pnote'); ?></p><?php endif; ?>
      <div class="sub"><?php echo ae_icon('pin', 16); ?> <?php echo esc_html($loc); ?><?php if ($p['developer']) : ?> · <?php echo esc_html($p['developer']); ?><?php endif; ?><?php if ($coords) : ?> · <a href="#konum" class="link"><?php ae_e('see_on_map'); ?></a><?php endif; ?></div>
    </div>
    <?php if ($priceFrom) : ?>
      <div class="dprice"><div class="sub"><?php ae_e('price_range'); ?></div><div class="price big"><?php echo ae_money($priceFrom); ?><?php if ($p['price_max_gbp']) : ?> – <?php echo ae_money($p['price_max_gbp']); ?><?php endif; ?></div></div>
    <?php endif; ?>
  </header>

  <?php if (!empty($p['sold_out'])) : ?><p class="pjsoldbar" role="status">🔴 <?php ae_e('pj_sold_out_note'); ?></p><?php endif; ?>
  <div class="dgrid">
    <div class="dgal">
      <div class="gallery" id="gallery">
        <?php if ($n) : ?>
          <div class="gtrack">
            <?php foreach ($photos as $i => $ph) : ?>
              <figure class="gslide<?php echo $i === 0 ? ' on' : ''; ?>"><?php $gsz = ae_gallery_srcset($ph); ?><img src="<?php echo esc_url($gsz['src']); ?>"<?php if ($gsz['srcset']) : ?> srcset="<?php echo esc_attr($gsz['srcset']); ?>" sizes="(max-width: 600px) 80vw, (max-width: 1000px) 100vw, 860px"<?php endif; ?> alt="<?php echo esc_attr($p['name'] . ' – ' . ($i + 1)); ?>" loading="<?php echo $i ? 'lazy' : 'eager'; ?>" decoding="async"></figure>
            <?php endforeach; ?>
          </div>
          <?php if ($n > 1) : ?><button class="sarrow prev" type="button" aria-label="<?php ae_e('prev'); ?>">‹</button><button class="sarrow next" type="button" aria-label="<?php ae_e('next'); ?>">›</button><?php endif; ?>
          <span class="gcount"><span class="gi">1</span> / <?php echo $n; ?></span>
          <span class="gbtns">
            <button type="button" class="gfull" data-gv="g"><?php echo ae_icon('expand', 16); ?> <?php ae_e('all_photos', $n); ?></button>
            <?php if ($video) : ?><button type="button" class="gfull" data-gv="v">▶ <?php ae_e('video'); ?></button><?php endif; ?>
          </span>
          <?php if ($p['cover_ai']) : ?><span class="aitag big"><?php ae_e('temsili'); ?></span><?php endif; ?>
        <?php else : ?>
          <div class="img noimg"><?php echo AE_ICON; ?></div>
        <?php endif; ?>
      </div>
      <?php if ($n > 1) : ?>
        <div class="thumbs" id="thumbs"><?php foreach ($photos as $i => $ph) : ?><button type="button" class="<?php echo $i ? '' : 'on'; ?>" data-go="<?php echo $i; ?>" aria-label="<?php echo esc_attr(ae_t('gallery', $i + 1, $n)); ?>"><img src="<?php echo esc_url($ph['thumb'] ?? $ph['small']); ?>" alt="" loading="lazy"></button><?php endforeach; ?></div>
      <?php endif; ?>
      <?php if ($n) : ?><script type="application/json" id="lb-data"><?php echo wp_json_encode(array_map(fn($x) => ['l' => $x['large'], 's' => $x['small'], 'w' => $x['width'] ?? null, 'h' => $x['height'] ?? null], $photos), JSON_UNESCAPED_SLASHES); ?></script><?php endif; ?>
    </div>

    <div class="ddesc">
      <section class="panel" id="ozet">
        <ul class="tiles">
          <?php foreach ([
              ['home', ae_t('pj_type'), $p['project_type_name']],
              ['crane', ae_t('pj_status'), $p['build_status_name']],
              ['units', ae_t('units_label'), $p['units']],
              ['calendar', ae_t('delivery_label'), $p['delivery_date'] ? ae_month_label($p['delivery_date']) : null],
              ['area', ae_t('pj_land'), $p['land_m2'] ? number_format_i18n($p['land_m2']) . ' m²' : null],
          ] as [$ic, $lb, $v]) : if ($v === null || $v === '') { continue; } ?>
            <li><?php echo ae_icon($ic, 24); ?><small><?php echo esc_html($lb); ?></small><b><?php echo esc_html((string) $v); ?></b></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($p['progress'] !== null) : ?>
          <div class="progress" role="progressbar" aria-valuenow="<?php echo (int) $p['progress']; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php ae_e('pf_progress'); ?>">
            <div class="pbar"><span style="width:<?php echo (int) $p['progress']; ?>%"></span></div>
            <div class="sub"><?php ae_e('pf_progress'); ?>: <b><?php echo (int) $p['progress']; ?>%</b></div>
          </div>
        <?php endif; ?>
        <?php if ($updates) : ?><p class="sub"><a href="#gunluk" class="link"><?php ae_e('pj_log_last', ae_month_label($updates[0]['d'])); ?></a></p><?php endif; ?>
        <div class="pjacts">
          <button type="button" class="ghost sm heart-btn<?php echo in_array((int) $p['id'], ae_pfavs(), true) ? ' on' : ''; ?>" data-pfav="<?php echo (int) $p['id']; ?>" aria-pressed="<?php echo in_array((int) $p['id'], ae_pfavs(), true) ? 'true' : 'false'; ?>">♥ <?php ae_e('favourites'); ?></button>
          <?php if ($p['status'] === 'published') : ?><button type="button" class="ghost sm alertbtn" data-alert-project="<?php echo (int) $p['id']; ?>" aria-pressed="false">🔔 <span class="allbl"><?php ae_e('al_pj_btn'); ?></span></button><?php endif; ?>
          <?php if (function_exists('ec_project_pdf_url')) : ?><a class="ghost sm btnlike" href="<?php echo esc_url(ec_project_pdf_url($p['id'], $lang)); ?>" rel="nofollow" target="_blank"><?php echo ae_icon('pdf', 16); ?> <?php ae_e('pj_pdf'); ?></a><?php endif; ?>
        </div>
        <?php $pst = function_exists('ec_project_stat_totals') ? ec_project_stat_totals($p['id']) : null;
        if ($pst && $pst['views'] >= ec_project_stat_min()) : ?>
          <p class="pjstats"><span>👁 <b><?php echo esc_html(number_format_i18n($pst['views'])); ?></b> <?php ae_e('pj_views'); ?></span><?php if ($pst['fav'] >= 5) : ?><span>♥ <b><?php echo esc_html(number_format_i18n($pst['fav'])); ?></b> <?php ae_e('pj_favs'); ?></span><?php endif; ?></p>
        <?php endif; ?>
        <?php if ($p['description']) : ?><h2><?php ae_e('description'); ?></h2><div class="desc"><?php echo wpautop(esc_html($p['description'])); ?></div><?php endif; ?>
        <?php if (!empty($p['places'])) : ?>
          <h2 id="yakin"><?php ae_e('pj_places_h'); ?></h2>
          <ul class="pjnamed"><?php foreach ($p['places'] as $pl) : ?><li><span><span aria-hidden="true"><?php echo esc_html($pl['icon']); ?></span> <?php echo esc_html($pl['name']); ?> <small class="sub">· <?php echo esc_html($pl['kind']); ?></small></span><b><?php echo esc_html($pl['dist']); ?></b></li><?php endforeach; ?></ul>
          <p class="sub"><?php ae_e('pj_places_note'); ?></p>
        <?php endif; ?>
        <?php if ($p['nearby'] && empty($p['places'])) : ?>
          <h2><?php ae_e('pj_nearby'); ?></h2>
          <ul class="pjnear"><?php foreach ($p['nearby'] as $nb) : $nk = ec_nearby_kinds()[$nb['k']] ?? null; if (!$nk) { continue; } ?><li><span aria-hidden="true"><?php echo esc_html($nk['icon']); ?></span> <?php echo esc_html($nk[$lang] ?? $nk['en']); ?> <b><?php echo esc_html(number_format_i18n((float) $nb['km'], $nb['km'] < 10 && floor($nb['km']) != $nb['km'] ? 1 : 0)); ?> km</b></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if ($p['developer'] || $p['dev_since'] || $p['dev_delivered'] !== null || $p['permit_no']) : ?>
          <div class="devbox">
            <h2><?php ae_e('pj_dev'); ?><?php if ($p['developer']) : ?>: <?php echo esc_html($p['developer']); ?><?php endif; ?></h2>
            <ul class="tiles sm">
              <?php if ($p['dev_since']) : ?><li><small><?php ae_e('pj_dev_since'); ?></small><b><?php echo (int) $p['dev_since']; ?></b></li><?php endif; ?>
              <?php if ($p['dev_delivered'] !== null) : ?><li><small><?php ae_e('pj_dev_delivered'); ?></small><b><?php echo (int) $p['dev_delivered']; ?></b></li><?php endif; ?>
              <?php if ($p['permit_no']) : ?><li><small><?php ae_e('pj_permit'); ?></small><b><?php echo esc_html($p['permit_no']); ?></b></li><?php endif; ?>
            </ul>
            <?php if ($agentRow && !empty($agentRow['slug'])) : ?><p><a class="link" href="<?php echo esc_url(ec_url_office($agentRow['slug'])); ?>"><?php echo esc_html($agentRow['name']); ?> →</a></p><?php endif; ?>
            <p class="sub"><?php ae_e('pj_trust_note'); ?></p>
          </div>
        <?php endif; ?>
      </section>

      <?php if ($units) : ?>
        <section class="panel" id="daireler"><h2><?php ae_e('pj_units'); ?></h2>
          <div class="unitcards">
            <?php foreach ($units as $u) : $pl = $planFor((string) $u['type']); ?>
              <article class="unitcard">
                <?php if ($pl) : ?><button type="button" class="uplan" data-plan="<?php echo esc_url($pl['large']); ?>" aria-label="<?php echo esc_attr(ae_t('pf_plans') . ' ' . $u['type']); ?>"><img src="<?php echo esc_url($pl['small']); ?>" alt="" loading="lazy"></button><?php endif; ?>
                <div><h3><?php echo esc_html((string) $u['type']); ?></h3>
                  <?php if ($u['m2_min']) : ?><p class="sub"><?php echo (int) $u['m2_min']; ?><?php if ($u['m2_max'] && $u['m2_max'] != $u['m2_min']) : ?>–<?php echo (int) $u['m2_max']; ?><?php endif; ?> m²</p><?php endif; ?>
                  <?php if ($u['price_from_gbp']) : ?><p class="price"><?php echo wp_kses_post(ae_t('price_from_x', ae_money((float) $u['price_from_gbp']))); ?></p><?php endif; ?>
                  <?php if ($u['available'] !== null) : ?><p class="sub"><?php echo $u['available'] > 0 ? esc_html(ae_t('pj_available', $u['available'])) : '<b>' . esc_html(ae_t('sold')) . '</b>'; ?></p><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($stock) : ?>
        <section class="panel" id="stok"><h2><?php ae_e('pj_stock'); ?></h2>
          <p class="sub"><?php ae_e('pj_stock_sum', $stCount['avail'], $stCount['reserved'], $stCount['sold']); ?></p>
          <div class="stockf" role="group">
            <label class="chk"><input type="checkbox" id="stockonly" checked> <?php ae_e('pj_only_avail'); ?></label>
            <?php $types = array_values(array_unique(array_filter(array_column($stock, 'type')))); if (count($types) > 1) : ?>
              <select id="stocktype" aria-label="<?php ae_e('pf_type'); ?>"><option value=""><?php ae_e('pj_all'); ?></option><?php foreach ($types as $ty) : ?><option><?php echo esc_html($ty); ?></option><?php endforeach; ?></select>
            <?php endif; ?>
          </div>
          <div class="tw"><table class="gtable stockt" id="stocktable" data-lead="<?php echo esc_attr(ae_t('pj_lead_unit', $p['name'], '%s')); ?>">
            <thead><tr><th><?php ae_e('pf_block'); ?></th><th><?php ae_e('pf_floor'); ?></th><th><?php ae_e('pf_unit_no'); ?></th><th><?php ae_e('pf_type'); ?></th><th>m²</th><th><?php ae_e('pj_price'); ?></th><th><?php ae_e('pf_status'); ?></th><th></th></tr></thead>
            <tbody>
              <?php foreach ($stock as $su) : $st = $su['st'] ?? 'avail'; ?>
                <tr data-st="<?php echo esc_attr($st); ?>" data-type="<?php echo esc_attr((string) $su['type']); ?>"<?php echo $st !== 'avail' ? ' hidden' : ''; ?>>
                  <td><?php echo esc_html((string) $su['b']); ?></td><td><?php echo esc_html((string) $su['f']); ?></td><td><b><?php echo esc_html((string) $su['no']); ?></b></td><td><?php echo esc_html((string) $su['type']); ?></td>
                  <td><?php echo $su['m2'] ? (int) $su['m2'] : '—'; ?></td>
                  <td><?php echo $su['price'] && $st !== 'sold' ? ae_money((float) $su['price']) : '—'; ?></td>
                  <td><span class="stbadge st-<?php echo esc_attr($st); ?>"><?php echo esc_html(ec_unit_statuses()[$st][$lang] ?? $st); ?></span></td>
                  <td><?php if ($st !== 'sold') : ?><button type="button" class="ghost sm" data-askunit="<?php echo esc_attr(trim(($su['no'] ?: '') . ' ' . ($su['type'] ? '(' . $su['type'] . ')' : ''))); ?>"><?php ae_e('pj_ask_unit'); ?></button><?php endif; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table></div>
        </section>
      <?php endif; ?>

      <?php if ($p['amenity_names']) : ?>
        <section class="panel"><h2><?php ae_e('pf_amenities'); ?></h2><ul class="featlist"><?php foreach ($p['amenity_names'] as $an) : ?><li><?php echo esc_html($an); ?></li><?php endforeach; ?></ul></section>
      <?php endif; ?>

      <?php if ($p['down_payment_pct'] !== null || $p['payment_plan']) : ?>
        <section class="panel" id="odeme"><h2><?php ae_e('payment_plan'); ?></h2>
          <?php if ($p['payment_plan']) : ?><p><b><?php echo esc_html($p['payment_plan']); ?></b></p><?php endif; ?>
          <?php if ($p['down_payment_pct'] !== null) :
              $instPct = max(0, 100 - (int) $p['down_payment_pct'] - (int) $p['key_pct']); ?>
            <ol class="paysteps" aria-label="<?php ae_e('pj_pay_steps'); ?>">
              <li><b>%<?php echo (int) $p['down_payment_pct']; ?></b><span><?php ae_e('pj_step_down'); ?></span></li>
              <?php if ($p['installments'] && $instPct) : ?><li><b>%<?php echo $instPct; ?></b><span><?php ae_e('pj_step_inst', (int) $p['installments']); ?><?php if ($p['post_months']) : ?> · <?php ae_e('pj_step_post', (int) $p['post_months']); ?><?php endif; ?><?php if ($p['interest_free']) : ?> · <?php ae_e('pj_interest_free'); ?><?php endif; ?></span></li><?php endif; ?>
              <?php if ($p['key_pct']) : ?><li><b>%<?php echo (int) $p['key_pct']; ?></b><span><?php ae_e('pj_step_key'); ?></span></li><?php endif; ?>
            </ol>
          <?php endif; ?>
          <?php if ($priceFrom) : ?>
            <form class="calcbox" id="instcalc" data-rates="<?php echo esc_attr(wp_json_encode(ec_rates())); ?>">
              <div class="fg">
                <label><?php ae_e('pj_calc_price'); ?>
                  <select name="price">
                    <?php foreach ($units as $u) : if (!$u['price_from_gbp']) { continue; } ?><option value="<?php echo esc_attr((string) $u['price_from_gbp']); ?>"><?php echo esc_html($u['type'] . ' – ' . ae_format_money((float) $u['price_from_gbp'])); ?></option><?php endforeach; ?>
                    <?php if (!array_filter(array_column($units, 'price_from_gbp'))) : ?><option value="<?php echo esc_attr((string) $priceFrom); ?>"><?php echo esc_html(ae_format_money($priceFrom)); ?></option><?php endif; ?>
                  </select></label>
                <label><?php ae_e('pf_down'); ?><input name="down" inputmode="numeric" value="<?php echo (int) ($p['down_payment_pct'] ?? 35); ?>"></label>
                <label><?php ae_e('pf_installments'); ?><input name="months" inputmode="numeric" value="<?php echo (int) ($p['installments'] ?: 36); ?>"></label>
                <label><?php ae_e('pf_key_pct'); ?><input name="key" inputmode="numeric" value="<?php echo (int) $p['key_pct']; ?>"></label>
              </div>
              <div class="calcout" aria-live="polite">
                <div><small><?php ae_e('pj_calc_down'); ?></small><b data-o="down">—</b></div>
                <div><small><?php ae_e('pj_calc_monthly'); ?></small><b data-o="monthly">—</b></div>
                <div data-keybox><small><?php ae_e('pj_calc_key'); ?></small><b data-o="key">—</b></div>
                <div><small><?php ae_e('pj_calc_total'); ?></small><b data-o="total">—</b></div>
              </div>
              <p class="sub"><?php ae_e('pj_calc_note'); ?></p>
            </form>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($updates) : ?>
        <section class="panel" id="gunluk"><h2><?php ae_e('pj_log'); ?></h2>
          <?php if ($monthsOld >= 4 && $p['build_status'] !== 'completed') : ?><p class="note warn"><?php ae_e('pj_log_old', $monthsOld); ?></p><?php endif; ?>
          <ol class="timeline">
            <?php foreach (array_slice($updates, 0, 12) as $u) : ?>
              <li><time datetime="<?php echo esc_attr($u['d']); ?>"><?php echo esc_html(ae_month_label($u['d'])); ?></time><?php if ($u['pct'] !== null) : ?> <b class="tpct">%<?php echo (int) $u['pct']; ?></b><?php endif; ?><?php if ($upd($u) !== '') : ?><p><?php echo esc_html($upd($u)); ?></p><?php endif; ?></li>
            <?php endforeach; ?>
          </ol>
        </section>
      <?php endif; ?>

      <?php if ($media['plan']) : ?>
        <section class="panel" id="planlar"><h2><?php ae_e('pf_plans'); ?></h2>
          <div class="plangrid"><?php foreach ($media['plan'] as $pl) : ?><figure><button type="button" data-plan="<?php echo esc_url($pl['large']); ?>"><img src="<?php echo esc_url($pl['small']); ?>" alt="<?php echo esc_attr((string) $pl['title']); ?>" loading="lazy"></button><?php if ($pl['title']) : ?><figcaption class="sub"><?php echo esc_html($pl['title']); ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div>
        </section>
      <?php endif; ?>

      <?php if ($media['brochure'] || $video) : ?>
        <section class="panel" id="video"><h2><?php ae_e($media['brochure'] ? 'pj_docs' : 'video'); ?></h2>
          <?php foreach ($media['brochure'] as $b) : ?><p><a class="btn" href="<?php echo esc_url($b['url']); ?>" target="_blank" rel="noopener"><?php echo ae_icon('pdf', 18); ?> <?php echo esc_html($b['title'] ?: ae_t('pf_brochure')); ?> (PDF)</a></p><?php endforeach; ?>
          <?php echo ae_video_html($video, $p['name']); ?>
        </section>
      <?php endif; ?>

      <?php if ($coords) : ?>
        <section class="panel" id="konum"><h2><?php ae_e('location'); ?> · <?php echo esc_html($loc); ?></h2><?php echo ae_map_box((float) $coords[0], (float) $coords[1], $coords[2], $p['name']); ?></section>
      <?php endif; ?>
    </div>

    <aside class="dside" id="iletisim">
      <div class="panel sticky">
        <?php if ($priceFrom) : ?><div class="sub"><?php ae_e('price_range'); ?></div><div class="price big"><?php echo ae_money($priceFrom); ?><?php if ($p['price_max_gbp']) : ?> – <?php echo ae_money($p['price_max_gbp']); ?><?php endif; ?></div><?php endif; ?>
        <?php echo ae_agent_card($agentRow, ['count' => null]); ?>
        <div class="row">
          <?php if ($tel) : ?><button class="btn" type="button" id="telbtn" data-tel="<?php echo esc_attr($tel); ?>"><?php echo ae_icon('phone', 16); ?> <?php ae_e('show_phone'); ?></button><?php endif; ?>
          <?php if ($waLink) : ?><a class="wa" data-ct="wa" data-cs="side" href="<?php echo esc_url($waLink); ?>" target="_blank" rel="noopener"><?php ae_e('ask_project'); ?></a><?php endif; ?>
        </div>
        <?php if ($p['status'] === 'published') {
            echo ae_lead_form('project', $p['id'], $p['name']);
        } ?>
        <?php if (function_exists('ec_project_pdf_url')) : ?><p><a class="ghost btnlike wide" href="<?php echo esc_url(ec_project_pdf_url($p['id'], $lang)); ?>" rel="nofollow" target="_blank"><?php echo ae_icon('pdf', 16); ?> <?php ae_e('pj_pdf_long'); ?></a></p><?php endif; ?>
        <?php echo ae_share_buttons($p['url'], $p['name'], $p['cover']['large'] ?? ''); ?>
        <p class="note"><?php ae_e('deed_warning'); ?></p>
      </div>
    </aside>
  </div>
  <?php if ($others) : ?>
    <h2 class="sec"><?php ae_e($byFirm ? 'pj_firm_other' : 'new_projects'); ?></h2>
    <div class="grid"><?php foreach (array_slice($others, 0, 4) as $o) {
        echo ae_project_card($o);
    } ?></div>
  <?php endif; ?>
</main>
<?php
$pjChips = array_values(array_filter([$p['units'] ? ae_t('units', (int) $p['units']) : '', $p['delivery_date'] ? ae_month_label($p['delivery_date']) : '']));
echo ae_gallery_view([
    'photos' => $photos, 'panos' => [], 'tourEmbed' => null, 'video' => $video, 'coords' => $coords,
    'title' => $p['name'], 'priceHtml' => $priceFrom ? ae_money($priceFrom) . ($p['price_max_gbp'] ? ' – ' . ae_money($p['price_max_gbp']) : '') : '', 'loc' => $loc, 'chips' => $pjChips,
    'agentHtml' => ae_agent_card($agentRow, ['count' => null]), 'tel' => $tel, 'wa' => $waLink,
]);
get_footer();
