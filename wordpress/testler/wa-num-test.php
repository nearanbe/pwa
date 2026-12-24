<?php
/** WhatsApp numarası ülke kodu (1.69.2). YALNIZCA YEREL: bash /home/user/adatest/w eval-file …/wa-num-test.php */
global $wpdb; $ok = $bad = 0;
$t = function (string $n, bool $c, $i = '') use (&$ok, &$bad) { $c ? $ok++ : $bad++; echo ($c ? '✔ ' : '✘ ') . $n . ($c ? '' : ' → ' . wp_json_encode($i, JSON_UNESCAPED_UNICODE)) . "\n"; };
foreach (['0533 111 22 33' => '905331112233', '533 111 22 33' => '905331112233', '+90 533 111 22 33' => '905331112233', '0090 533 111 22 33' => '905331112233', '905331112233' => '905331112233',
    '(0533) 111-22-33' => '905331112233', '0392 815 00 00' => '903928150000', '+44 7700 900123' => '447700900123', '0044 7700 900123' => '447700900123', '+7 912 345-67-89' => '79123456789', '+49 1512 3456789' => '4915123456789', '' => ''] as $n => $b) {
    $t("$n", ec_wa_num($n) === $b, ec_wa_num($n));
}
$t('null', ec_wa_num(null) === '');
$t('ec_pm_wa kodsuz + metin', ec_pm_wa('5331112233', 'a b') === 'https://wa.me/905331112233?text=a%20b');
$t('ec_pm_wa kısa numara boş', ec_pm_wa('123') === '');
/* Gerçek ilan sayfası */
$r = $wpdb->get_row('SELECT l.*, a.whatsapp FROM ' . ec_table('listings') . ' l JOIN ' . ec_table('agents') . " a ON a.id=l.agent_id WHERE l.status='published' AND a.whatsapp<>'' ORDER BY l.id DESC LIMIT 1", ARRAY_A);
$url = ec_url_listing((int) $r['id'], (string) ($r['slug_tr'] ?? $r['slug'] ?? 'x'), 'tr');
foreach (['5331112233', '05331112233', '905331112233'] as $n) {
    $wpdb->update(ec_table('agents'), ['whatsapp' => $n], ['id' => $r['agent_id']]); wp_cache_flush();
    $h = wp_remote_retrieve_body(wp_remote_get(add_query_arg('t', wp_rand(), $url), ['timeout' => 20]));
    preg_match_all('~wa\.me/(\d+)~', $h, $m);
    $t("ilan sayfası, kayıt $n", in_array('905331112233', $m[1], true) && !in_array('5331112233', $m[1], true) && !in_array('05331112233', $m[1], true), [$url, $m[1]]);
}
$wpdb->update(ec_table('agents'), ['whatsapp' => $r['whatsapp']], ['id' => $r['agent_id']]); wp_cache_flush();
echo "\nSonuç: $ok başarılı, $bad başarısız\n";
