<?php
/** Tapu harcı kuralları: indirim dönemi (RG 197/2026) ve sonrası, muafiyet ve bir defalık hak sınırı. */
$ok = 0; $bad = 0;
$t = function (string $ad, bool $c) use (&$ok, &$bad) { $c ? $ok++ : $bad++; echo ($c ? '✓ ' : '✗ ') . $ad . "\n"; };
$g = fn($d) => ec_cost_rules((new DateTime($d . ' 12:00', wp_timezone()))->getTimestamp());
$a = $g('2026-12-24');
$t('KKTC 2 sonra 3', $a['deed']['kktc'] === [2, 3]);
$t('TC 4/4/5,5/5,5/6/6', $a['deed']['tr'] == [4, 4, 5.5, 5.5, 6, 6]);
$t('Yabancı 4/5,5/6', $a['deed']['foreign'] == [4, 5.5, 6]);
$t('Bir defalık hak sınırı', $a['kktc_once_m2'] === ['konut' => 200, 'arsa' => 1338, 'ticari' => 100]);
$t('Muafiyet 31.12 dahil', $g('2026-12-31')['exempt_until'] === '2026-12-31');
$t('Muafiyet 01.01 yok', $g('2027-01-01')['exempt_until'] === null);
$t('İndirim 05.01 dahil', $g('2027-01-05')['promo'] === true);
$b = $g('2027-01-06');
$t('06.01 eski tablo', !$b['promo'] && $b['deed']['foreign'] === [9, 9, 9] && $b['kktc_once_m2'] === null);
foreach (ae_guide_flat() as $yol => $x) { foreach (EC_LANGS as $l) { if (empty($x[$l])) { $t("eksik dil $yol $l", false); } } }
$t('Rehberde 5 dil tam', $bad === 0);
echo "\n$ok geçti, $bad kaldı\n";
function ae_guide_flat(): array {
    $o = []; $w = function ($n, $p) use (&$w, &$o) { if (isset($n['tr'])) { $o[$p] = $n; return; } foreach ($n as $k => $v) { if (is_array($v)) { $w($v, "$p.$k"); } } };
    $w(ae_guide(), 'g'); return $o;
}
