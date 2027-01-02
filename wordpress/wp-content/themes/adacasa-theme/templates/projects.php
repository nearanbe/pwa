<?php
/** Projeler: /tr/projeler/ — süzgeç, sıralama, ızgara/harita (tema 1.45) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('project', $l);
}
$g = fn(string $k) => sanitize_text_field(wp_unslash((string) ($_GET[$k] ?? '')));
$f = [
    'city' => isset(ec_cities()[$g('city')]) ? $g('city') : '',
    'district' => $g('district'),
    'type' => isset(ec_project_types()[$g('type')]) ? $g('type') : '',
    'build' => isset(ec_build_statuses()[$g('build')]) ? $g('build') : '',
    'delivery' => preg_match('/^(ready|\d{4})$/', $g('delivery')) ? $g('delivery') : '',
    'dev' => (int) $g('dev') ?: '',
    'max' => is_numeric($g('max')) ? (string) (int) $g('max') : '',
    'sort' => in_array($g('sort'), ['new', 'delivery', 'price_asc', 'price_desc'], true) ? $g('sort') : '',
];
$view = $g('gorunum') === 'harita' ? 'harita' : 'izgara';
$filtered = (bool) array_filter(array_diff_key($f, ['sort' => 1]));
$projects = ec_projects_search($f, $lang, 60);
$devs = ec_project_developers();
$years = [];
for ($y = (int) gmdate('Y'); $y <= (int) gmdate('Y') + 4; $y++) {
    $years[] = $y;
}
// Süzgeçli ve sıralı adresler aynı içeriği gösterir: kanonik her zaman taban adres; süzgeçli sayfa dizine alınmaz
ae_seo(['title' => ae_t('new_projects') . ' – ' . ae_t('tagline'), 'description' => ae_t('projects_desc'), 'canonical' => $alts[$lang], 'alternates' => $filtered || $f['sort'] || $view !== 'izgara' ? [] : $alts, 'noindex' => $filtered || $f['sort'] !== '' || $view !== 'izgara']);
if ($view === 'harita') {
    ae_enqueue_leaflet();
}
$q = array_filter($f + ['gorunum' => $view === 'harita' ? 'harita' : ''], fn($v) => $v !== '' && $v !== 0);
$viewUrl = fn(string $v) => add_query_arg(array_merge($q, ['gorunum' => $v === 'harita' ? 'harita' : null]), $alts[$lang]);
get_header();
?>
<div class="pagehead"><div class="in"><h1><?php ae_e('new_projects'); ?></h1><p class="sub"><?php ae_e('pj_list_sub'); ?></p></div></div>
<main id="main" class="main">
  <form class="pjfilter" method="get" action="<?php echo esc_url($alts[$lang]); ?>" role="search" aria-label="<?php ae_e('pj_f_title'); ?>">
    <label><span class="vh"><?php ae_e('city'); ?></span>
      <select name="city" id="pjf-city">
        <option value=""><?php ae_e('pj_f_city'); ?></option>
        <?php foreach (ec_cities() as $k => $c) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($f['city'], $k); ?>><?php echo esc_html($c['name'][$lang]); ?></option><?php endforeach; ?>
      </select></label>
    <label><span class="vh"><?php ae_e('district'); ?></span>
      <select name="district" id="pjf-dist" data-dists="<?php echo esc_attr(wp_json_encode(array_map(fn($c) => $c['districts'], ec_cities()))); ?>">
        <option value=""><?php ae_e('district'); ?></option>
        <?php foreach ((ec_cities()[$f['city']]['districts'] ?? []) as $d) : ?><option <?php selected($f['district'], $d); ?>><?php echo esc_html($d); ?></option><?php endforeach; ?>
      </select></label>
    <label><span class="vh"><?php ae_e('pj_type'); ?></span>
      <select name="type">
        <option value=""><?php ae_e('pj_f_type'); ?></option>
        <?php foreach (ec_project_types() as $k => $t) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($f['type'], $k); ?>><?php echo esc_html($t[$lang] ?? $t['en']); ?></option><?php endforeach; ?>
      </select></label>
    <label><span class="vh"><?php ae_e('pj_status'); ?></span>
      <select name="build">
        <option value=""><?php ae_e('pj_f_build'); ?></option>
        <?php foreach (ec_build_statuses() as $k => $t) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($f['build'], $k); ?>><?php echo esc_html($t[$lang] ?? $t['en']); ?></option><?php endforeach; ?>
      </select></label>
    <label><span class="vh"><?php ae_e('delivery_label'); ?></span>
      <select name="delivery">
        <option value=""><?php ae_e('pj_f_delivery'); ?></option>
        <option value="ready" <?php selected($f['delivery'], 'ready'); ?>><?php ae_e('pj_f_ready'); ?></option>
        <?php foreach ($years as $y) : ?><option value="<?php echo $y; ?>" <?php selected($f['delivery'], (string) $y); ?>><?php ae_e('pj_f_until', $y); ?></option><?php endforeach; ?>
      </select></label>
    <?php if ($devs) : ?>
      <label><span class="vh"><?php ae_e('pj_f_dev'); ?></span>
        <select name="dev">
          <option value=""><?php ae_e('pj_f_dev'); ?></option>
          <?php foreach ($devs as $id => $name) : ?><option value="<?php echo (int) $id; ?>" <?php selected((string) $f['dev'], (string) $id); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <label><span class="vh"><?php ae_e('max_price'); ?></span><input name="max" inputmode="numeric" placeholder="<?php ae_e('pj_f_max'); ?>" value="<?php echo esc_attr($f['max']); ?>"></label>
    <?php if ($view === 'harita') : ?><input type="hidden" name="gorunum" value="harita"><?php endif; ?>
    <button class="btn" type="submit"><?php ae_e('search'); ?></button>
    <?php if ($filtered) : ?><a class="link" href="<?php echo esc_url($alts[$lang]); ?>"><?php ae_e('pj_f_clear'); ?></a><?php endif; ?>
  </form>

  <div class="resbar">
    <p class="sub" aria-live="polite"><?php ae_e('pj_count', count($projects)); ?></p>
    <form method="get" action="<?php echo esc_url($alts[$lang]); ?>" class="pjsort">
      <?php foreach (array_diff_key($q, ['sort' => 1]) as $k => $v) : ?><input type="hidden" name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr((string) $v); ?>"><?php endforeach; ?>
      <label class="vh" for="pjsort"><?php ae_e('sort'); ?></label>
      <select id="pjsort" name="sort" class="mini" onchange="this.form.submit()">
        <?php foreach (['' => 'pj_sort_default', 'new' => 'sort_new', 'delivery' => 'pj_sort_delivery', 'price_asc' => 'sort_price_asc', 'price_desc' => 'sort_price_desc'] as $o => $lb) : ?><option value="<?php echo esc_attr($o); ?>" <?php selected($f['sort'], $o); ?>><?php ae_e($lb); ?></option><?php endforeach; ?>
      </select>
      <noscript><button class="ghost sm" type="submit"><?php ae_e('sort'); ?></button></noscript>
    </form>
    <nav class="views" aria-label="<?php ae_e('sf_view'); ?>">
      <?php foreach (['izgara' => ['grid', 'sf_grid'], 'harita' => ['pin', 'sf_map']] as $v => [$ic, $lb]) : ?>
        <a href="<?php echo esc_url($viewUrl($v)); ?>" class="<?php echo $view === $v ? 'on' : ''; ?>" aria-current="<?php echo $view === $v ? 'page' : 'false'; ?>" title="<?php ae_e($lb); ?>" rel="nofollow"><?php echo ae_icon($ic, 18); ?><span class="hide-s"> <?php ae_e($lb); ?></span></a>
      <?php endforeach; ?>
    </nav>
  </div>

  <?php if ($view === 'harita') :
      $pts = [];
      foreach ($projects as $p) {
          $c = $p['lat'] && $p['lng'] ? [$p['lat'], $p['lng']] : null;
          if (!$c) {
              continue;
          }
          $pts[] = ['lat' => $c[0], 'lng' => $c[1], 't' => $p['name'], 'u' => $p['url'], 'p' => $p['sold_out'] ? ae_t('pj_sold_out') : ($p['price_min_gbp'] ? ae_t('price_from_x', ae_format_money($p['price_min_gbp'])) : $p['name']), 'i' => $p['cover']['small'] ?? ''];
      } ?>
    <div class="resmap" id="resmap" data-pts="<?php echo esc_attr(wp_json_encode($pts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?>"></div>
    <p class="sub"><?php ae_e('pj_map_note', count($pts), count($projects)); ?></p>
  <?php else : ?>
    <div class="grid">
      <?php foreach ($projects as $p) {
          echo ae_project_card($p);
      } ?>
    </div>
  <?php endif; ?>
  <?php if (!$projects) : ?><div class="empty"><?php ae_e('no_results'); ?><?php if ($filtered) : ?> · <a class="link" href="<?php echo esc_url($alts[$lang]); ?>"><?php ae_e('pj_f_clear'); ?></a><?php endif; ?></div><?php endif; ?>
</main>
<?php
get_footer();
