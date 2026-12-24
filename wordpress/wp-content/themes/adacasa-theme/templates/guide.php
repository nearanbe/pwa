<?php
/** Satın alma rehberi: /tr/satin-alma-rehberi/ · /en/buying-guide/ … (içerik: inc/guide.php, oranlar: ec_cost_rules) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$g = ae_guide();
$p = fn(array $x) => ec_i18n_pick($x, $lang);
$r = function_exists('ec_cost_rules') ? ec_cost_rules() : null;
$f = fn(array $x) => $r ? ae_guide_fill($p($x), $r, $lang) : $p($x);
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('guide', $l);
}
$asOf = $r ? wp_date('d.m.Y', strtotime($r['as_of'] . ' 12:00')) : '';
$title = $p($g['title']);
ae_seo([
    'title' => $title,
    'description' => $p($g['sub']),
    'canonical' => $alts[$lang],
    'alternates' => $alts,
    'jsonld' => ['@context' => 'https://schema.org', '@graph' => [
        ae_breadcrumb_ld([[ae_t('home'), ec_url_home()], [$title, $alts[$lang]]]),
        ['@type' => 'Article', 'headline' => $title, 'description' => $p($g['sub']), 'inLanguage' => $lang, 'url' => $alts[$lang],
            'publisher' => ['@type' => 'Organization', 'name' => ae_brand(), 'url' => ec_url_home()],
            'dateModified' => $r ? gmdate('c', strtotime($r['as_of'] . ' 12:00 UTC')) : gmdate('c')],
    ]],
]);

/** Harç tablosu: satırlar alıcı türü, sütunlar kaçıncı taşınmaz */
$deedTable = function (array $deed) use ($g, $p, $lang) {
    $n = max(array_map('count', $deed));
    $fmt = fn($v) => in_array($lang, ['tr', 'de', 'ru'], true) ? str_replace('.', ',', (string) $v) : (string) $v;
    $h = '<div class="tw"><table class="gtable"><thead><tr><th>' . esc_html($p($g['col_buyer'])) . '</th>';
    for ($i = 1; $i <= $n; $i++) {
        $h .= '<th>' . esc_html(sprintf($p($g['col_nth']), $i)) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach (['kktc' => 'who_kktc', 'tr' => 'who_tr', 'foreign' => 'who_foreign'] as $k => $lbl) {
        $row = $deed[$k] ?? [];
        if ($k === 'kktc' && $row) {
            $row = array_pad($row, $n, end($row)); // KKTC vatandaşında sayı sınırı yok: son oran sonraki alımlarda da geçerli
        }
        $h .= '<tr><th scope="row">' . esc_html($p($g[$lbl])) . '</th>';
        for ($i = 0; $i < $n; $i++) {
            if (isset($row[$i])) {
                $h .= '<td>%' . esc_html($fmt($row[$i])) . (($k === 'kktc' && $i === $n - 1) ? ' <small>' . esc_html($p($g['col_later'])) . '</small>' : '') . '</td>';
            } else {
                $h .= '<td class="dim">—</td>';
            }
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
};
if ($lang !== 'tr') {
    // Yüzde işareti sona (12% / 12 %)
    $deedTable = (function ($inner) use ($lang) {
        return function (array $deed) use ($inner, $lang) {
            $sp = in_array($lang, ['de', 'ru'], true) ? ' ' : '';
            return preg_replace('~<td>%([0-9.,]+)~', '<td>$1' . $sp . '%', $inner($deed));
        };
    })($deedTable);
}
get_header();
?>
<div class="pagehead slim"><div class="in">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> › <span><?php echo esc_html($title); ?></span></nav>
  <h1><?php echo esc_html($title); ?></h1>
</div></div>
<main id="main" class="main guidepage">
  <p class="lead"><?php echo esc_html($p($g['sub'])); ?><?php if ($asOf) : ?> <span class="gupd"><?php echo esc_html(sprintf($p($g['updated']), $asOf)); ?></span><?php endif; ?></p>
  <div class="glayout">
    <nav class="gtoc" aria-label="<?php echo esc_attr($p($g['onthis'])); ?>"><b><?php echo esc_html($p($g['onthis'])); ?></b>
      <?php foreach ($g['toc'] as $id => $t) : ?><a href="#<?php echo esc_attr($id); ?>"><?php echo esc_html($p($t)); ?></a><?php endforeach; ?>
    </nav>
    <div class="gbody">
      <section class="panel" id="masraflar">
        <h2><?php echo esc_html($p($g['toc']['masraflar'])); ?></h2>
        <p><?php echo esc_html($p($g['cost_intro'])); ?></p>
        <?php if ($r) : ?>
          <h3><?php echo esc_html($p($g['deed_h'])); ?></h3>
          <p><?php echo esc_html($p($g[$r['promo'] ? 'deed_p' : 'deed_p_std'])); ?></p>
          <?php if ($r['promo']) :
              $until = wp_date('d.m.Y', strtotime($r['promo_until'] . ' 12:00'));
              $after = function_exists('ec_cost_rules') ? ec_cost_rules(strtotime($r['promo_until'] . ' 12:00') + 2 * DAY_IN_SECONDS) : null; ?>
            <h4><?php echo esc_html($p($g['now_h'])); ?></h4>
            <?php echo $deedTable($r['deed']); // phpcs:ignore ?>
            <p class="gnote"><?php echo esc_html(sprintf($p($g['deed_promo']), $until)); ?></p>
            <?php if ($after && empty($after['promo'])) : ?>
              <h4><?php echo esc_html(sprintf($p($g['after_h']), $until)); ?></h4>
              <?php echo $deedTable($after['deed']); // phpcs:ignore ?>
            <?php endif; ?>
          <?php else : ?>
            <?php echo $deedTable($r['deed']); // phpcs:ignore ?>
          <?php endif; ?>
          <p class="gnote"><?php echo esc_html($p($g['deed_foreign_pay'])); ?></p>
          <?php if ($r['promo']) : ?><p><?php echo esc_html($p($g['gift_p'])); ?></p><?php endif; ?>
          <?php if (!empty($r['exempt_until'])) : ?><p><?php echo esc_html(sprintf($p($g['exempt_p']), wp_date('d.m.Y', strtotime($r['exempt_until'] . ' 12:00')))); ?></p><?php endif; ?>
          <h3><?php echo esc_html($p($g['vat_h'])); ?></h3>
          <p><?php echo esc_html($f($g['vat_p'])); ?></p>
          <h3><?php echo esc_html($p($g['stamp_h'])); ?></h3>
          <p><?php echo esc_html($f($g['stamp_p'])); ?></p>
          <h3><?php echo esc_html($p($g['other_h'])); ?></h3>
          <ul><?php foreach ($g['other_items'] as $it) : ?><li><?php echo esc_html($f($it)); ?></li><?php endforeach; ?></ul>
          <p class="gnote"><?php echo esc_html($p($g['other_note'])); ?></p>
          <h3><?php echo esc_html($p($g['seller_h'])); ?></h3>
          <p><?php echo esc_html($p($g['seller_p'])); ?></p>
        <?php endif; ?>
      </section>

      <section class="panel" id="yabanci">
        <h2><?php echo esc_html($p($g['toc']['yabanci'])); ?></h2>
        <p><?php echo esc_html($p($g['for_p'])); ?></p>
        <h3><?php echo esc_html($p($g['for_lim_h'])); ?></h3>
        <ul><?php foreach ($g['for_lim'] as $it) : ?><li><?php echo esc_html($p($it)); ?></li><?php endforeach; ?></ul>
        <p><?php echo esc_html($p($g['for_tr'])); ?></p>
        <h3><?php echo esc_html($p($g['for_dl_h'])); ?></h3>
        <ul><?php foreach ($g['for_dl'] as $it) : ?><li><?php echo esc_html($p($it)); ?></li><?php endforeach; ?></ul>
        <h3><?php echo esc_html($p($g['for_watch_h'])); ?></h3>
        <ul><?php foreach ($g['for_watch'] as $it) : ?><li><?php echo esc_html($p($it)); ?></li><?php endforeach; ?></ul>
      </section>

      <section class="panel" id="ikamet">
        <h2><?php echo esc_html($p($g['toc']['ikamet'])); ?></h2>
        <p><?php echo esc_html($p($g['ik_p'])); ?></p>
        <div class="tw"><table class="gtable gwrap"><thead><tr><?php foreach (['ik_c0', 'ik_c1', 'ik_c2'] as $k) : ?><th><?php echo esc_html($p($g[$k])); ?></th><?php endforeach; ?></tr></thead><tbody>
          <?php foreach (['ik_r1', 'ik_r2'] as $k) : ?><tr><th scope="row"><?php echo esc_html($p($g[$k])); ?></th><td><?php echo esc_html($p($g[$k . 'a'])); ?></td><td><?php echo esc_html($p($g[$k . 'b'])); ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <ul><?php foreach ($g['ik_items'] as $it) : ?><li><?php echo esc_html($p($it)); ?></li><?php endforeach; ?></ul>
        <p class="gnote"><?php echo esc_html($p($g['ik_note'])); ?></p>
      </section>

      <section class="panel" id="tapu">
        <h2><?php echo esc_html($p($g['toc']['tapu'])); ?></h2>
        <p><?php echo esc_html($p($g['tapu_p'])); ?></p>
        <dl class="gdeeds">
          <?php foreach (ec_deed_types() as $k => $names) : if ($k === 'diger') { continue; } ?>
            <dt><?php echo esc_html(ec_i18n_pick($names, $lang)); ?></dt>
            <dd><?php echo esc_html(ec_deed_desc($k, $lang)); ?></dd>
          <?php endforeach; ?>
        </dl>
        <?php if (!empty($g['dig_h'])) : ?>
          <h3 id="dijital-tapu"><?php echo esc_html($p($g['dig_h'])); ?></h3>
          <p><?php echo esc_html($p($g['dig_p'])); ?></p>
          <ul><?php foreach ($g['dig_items'] as $it) : ?><li><?php echo esc_html($p($it)); ?></li><?php endforeach; ?></ul>
          <p class="gnote"><?php echo sprintf(esc_html($p($g['dig_note'])), '<a href="http://tapu.gov.ct.tr/" target="_blank" rel="noopener nofollow">tapu.gov.ct.tr</a>'); ?></p>
        <?php endif; ?>
      </section>

      <section class="panel" id="adimlar">
        <h2><?php echo esc_html($p($g['toc']['adimlar'])); ?></h2>
        <ol class="gsteps">
          <?php foreach ($g['steps'] as [$h, $t]) : ?><li><b><?php echo esc_html($p($h)); ?></b><span><?php echo esc_html($p($t)); ?></span></li><?php endforeach; ?>
        </ol>
        <p class="gnote"><?php echo esc_html($p($g['offplan'])); ?></p>
      </section>

      <section class="panel" id="olculer">
        <h2><?php echo esc_html($p($g['toc']['olculer'])); ?></h2>
        <p><?php echo esc_html($p($g['unit_p'])); ?></p>
        <?php $u = $g['units']; $sep = ['tr' => [',', '.'], 'de' => [',', '.'], 'ru' => [',', ' '], 'en' => ['.', ','], 'ar' => ['.', ',']][$lang] ?? ['.', ','];
        $nf = fn($n, $d = 0) => number_format($n, $d, $sep[0], $sep[1]); ?>
        <ul class="gunits">
          <li>1 <?php echo esc_html($p($u['donum'])); ?> = 4 <?php echo esc_html($p($u['evlek'])); ?> = <?php echo esc_html($nf(14400)); ?> <?php echo esc_html(mb_strtolower($p($u['ft']))); ?> ≈ <?php echo esc_html($nf(1338)); ?> m²</li>
          <li>1 <?php echo esc_html($p($u['evlek'])); ?> = <?php echo esc_html($nf(3600)); ?> <?php echo esc_html(mb_strtolower($p($u['ft']))); ?> ≈ <?php echo esc_html($nf(334.5, 1)); ?> m²</li>
          <li>1 m² ≈ <?php echo esc_html($nf(10.76, 2)); ?> <?php echo esc_html(mb_strtolower($p($u['ft']))); ?></li>
        </ul>
        <div class="gconv" id="gconv">
          <h3><?php echo esc_html($p($g['conv_h'])); ?></h3>
          <p><?php echo esc_html($p($g['conv_p'])); ?></p>
          <div class="gconv-row">
            <?php foreach (['donum', 'evlek', 'ft', 'm2'] as $k) : ?>
              <label><span><?php echo esc_html($p($u[$k])); ?></span><input type="text" inputmode="decimal" data-u="<?php echo esc_attr($k); ?>" autocomplete="off"></label>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <p class="gcta"><a class="btn" href="<?php echo esc_url(ec_url_section('sale')); ?>"><?php echo esc_html($p($g['cta'])); ?></a></p>
      <p class="gnote gdisc"><?php echo esc_html($p($g['disclaimer'])); ?></p>
    </div>
  </div>
</main>
<script>
(function () {
  // 1 dönüm = 4 evlek = 14.400 ayak kare ≈ 1.338 m² (geleneksel tanım; ayak kareden türetilir)
  var M = { donum: 14400 / 10.7639, evlek: 3600 / 10.7639, ft: 1 / 10.7639, m2: 1 };
  var box = document.getElementById('gconv'); if (!box) return;
  var ins = box.querySelectorAll('input[data-u]'), loc = document.documentElement.lang || 'tr';
  var parse = function (s) { s = String(s).trim().replace(/\s/g, ''); if (/,\d{1,3}$/.test(s) || (s.indexOf(',') > -1 && s.indexOf('.') > -1 && s.lastIndexOf(',') > s.lastIndexOf('.'))) s = s.replace(/\./g, '').replace(',', '.'); else s = s.replace(/,/g, ''); return parseFloat(s); };
  ins.forEach(function (inp) {
    inp.addEventListener('input', function () {
      var v = parse(inp.value), m2 = v * M[inp.dataset.u];
      ins.forEach(function (o) {
        if (o === inp) return;
        o.value = isFinite(m2) && inp.value.trim() !== '' ? (m2 / M[o.dataset.u]).toLocaleString(loc, { maximumFractionDigits: o.dataset.u === 'm2' || o.dataset.u === 'ft' ? 0 : 3 }) : '';
      });
    });
  });
})();
</script>
<?php
get_footer();
