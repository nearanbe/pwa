<?php
/** Site asistanı yönergesinde ikamet izni bilgisi (5 dil). */
$ok = 0; $bad = 0;
foreach (EC_LANGS as $l) {
    $y = ec_asistan_yonerge($l);
    foreach (['RESIDENCE PERMIT FOR HOME BUYERS', '= 10 years', 'NOT citizenship', ec_url_section('guide', $l) . '#ikamet', 'SITE PAGES (' . $l . ')'] as $x) {
        strpos($y, $x) !== false ? $ok++ : ($bad++ . print("✗ $l $x\n"));
    }
}
echo "$ok geçti, $bad kaldı; asistan " . (ec_asistan_acik() ? 'açık' : 'kapalı') . "\n";
