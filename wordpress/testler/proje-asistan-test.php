<?php
/**
 * Proje asistanı testi (eklenti 1.59.0). YALNIZCA YEREL:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/proje-asistan-test.php
 * Yapay zekâ ve Telegram istekleri taklit edilir; geçici üyeler/projeler sonunda silinir.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
$aiReply = [];
$aiSent = [];
$tgSent = [];
$fake = function ($pre, $args, $url) use (&$aiReply, &$aiSent, &$tgSent) {
    $r = fn($b) => ['headers' => [], 'body' => wp_json_encode($b), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    if (str_contains($url, 'api.anthropic.com')) {
        $aiSent[] = json_decode($args['body'], true);
        return $r(['content' => [['type' => 'text', 'text' => wp_json_encode(array_shift($aiReply) ?: [])]]]);
    }
    if (str_contains($url, 'api.telegram.org')) {
        $b = is_array($args['body']) ? $args['body'] : (json_decode((string) $args['body'], true) ?: []);
        $tgSent[] = ['m' => basename(strtok($url, '?')), 'text' => (string) ($b['text'] ?? ''), 'kb' => is_array($b['reply_markup'] ?? '') ? wp_json_encode($b['reply_markup']) : (string) ($b['reply_markup'] ?? '')];
        return $r(['ok' => true, 'result' => ['message_id' => 1]]);
    }
    return $pre;
};
add_filter('pre_http_request', $fake, 90, 3);
$keyBk = get_option('ec_ai');
update_option('ec_ai', array_merge((array) $keyBk, ['key' => 'test-anahtar']), false);
$tgBk = get_option('ec_telegram');
$mk = function (string $kind, string $name) use ($wpdb) {
    $wpdb->insert(ec_table('agents'), ['kind' => $kind, 'name' => $name, 'slug' => sanitize_title($name . '-' . wp_rand(1000, 9999)), 'email' => 'pa' . wp_rand() . '@example.com', 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return ec_agent((int) $wpdb->insert_id);
};
$A = $mk('insaat', 'Test Asistan İnşaat');
$D = $mk('danisman', 'Test Asistan Danışman');
$pids = [];
$sample = [
    'name' => 'Test Zeytin Evleri', 'city' => 'girne', 'district' => 'Alsancak', 'developer' => '', 'project_type' => 'konut', 'build_status' => 'ongoing',
    'delivery_date' => '2027-06', 'units' => 24, 'land_m2' => 4000, 'progress' => 30, 'price_min_gbp' => 120000, 'price_max_gbp' => 260000, 'currency_note' => '',
    'down_payment_pct' => 35, 'installments' => 36, 'key_pct' => 15, 'post_months' => 0, 'interest_free' => true, 'payment_plan' => '', 'permit_no' => '',
    'amenities' => ['havuz', 'spor_salonu', 'bilinmeyen'],
    'unit_types' => [['type' => '1+1', 'm2_min' => 60, 'm2_max' => 70, 'price_from_gbp' => 120000, 'available' => 4], ['type' => '2+1', 'm2_min' => 90, 'm2_max' => 100, 'price_from_gbp' => 160000, 'available' => 6]],
    'stock' => [['b' => 'A', 'f' => '1', 'no' => 'A-1', 'type' => '1+1', 'm2' => 62, 'price' => 120000, 'st' => 'avail'], ['b' => 'B', 'f' => '2', 'no' => 'B-3', 'type' => '2+1', 'm2' => 95, 'price' => 165000, 'st' => 'avail']],
    'desc_tr' => 'Alsancak’ta havuzlu site.', 'desc_en' => 'A complex with pool in Alsancak.', 'desc_ru' => 'Комплекс с бассейном.', 'desc_de' => 'Anlage mit Pool.', 'desc_ar' => 'مجمع مع مسبح.',
    'gallery_images' => [1, 2, 9], 'plan_images' => [], 'cover_image' => 1, 'missing' => ['Ruhsat no'],
];
try {
    $t('inşaat firması kullanabilir', ec_pa_can($A));
    $t('danışman kullanamaz', !ec_pa_can($D));

    // Dosyalar: Excel (xlsx), CSV, görsel, PDF
    $key = 'test' . wp_rand();
    $tmpd = get_temp_dir();
    $x = $tmpd . 'pa-test.xlsx';
    $z = new ZipArchive();
    $z->open($x, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $z->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Daire</t></si><si><t>Fiyat</t></si><si><t>A-1</t></si></sst>');
    $z->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row><row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2"><v>120000</v></c></row></sheetData></worksheet>');
    $z->close();
    $fx = ec_pa_store($key, $x, 'fiyat-listesi.xlsx');
    $t('xlsx kabul edildi', !is_wp_error($fx) && $fx['kind'] === 'sheet', $fx);
    $txt = ec_pa_sheet_text($fx['path']);
    $t('xlsx metne çevrildi', str_contains($txt, 'A-1 | 120000') && str_contains($txt, 'Daire | Fiyat'), $txt);
    file_put_contents($tmpd . 'pa-test.csv', "Daire;Fiyat\nB-3;165000\n");
    $fc = ec_pa_store($key, $tmpd . 'pa-test.csv', 'liste.csv');
    $t('csv (noktalı virgül) okunur', !is_wp_error($fc) && str_contains(ec_pa_sheet_text($fc['path']), 'B-3 | 165000'));
    $img = glob(ec_photo_base()['dir'] . '/*/*-l.webp')[0] ?? '';
    $fi = ec_pa_store($key, $img, 'render.webp');
    $fi2 = ec_pa_store($key, $img, 'render2.webp');
    $t('görsel kabul edildi', !is_wp_error($fi) && $fi['kind'] === 'image');
    $pdfSrc = $tmpd . 'pa-test.pdf';
    file_put_contents($pdfSrc, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $fp = ec_pa_store($key, $pdfSrc, 'brosur.pdf');
    $t('PDF kabul edildi', !is_wp_error($fp) && $fp['kind'] === 'pdf');
    file_put_contents($tmpd . 'pa-test.exe', 'MZ....');
    $t('tanınmayan dosya reddedilir', is_wp_error(ec_pa_store($key, $tmpd . 'pa-test.exe', 'x.exe')));
    $files = [$fx, $fc, $fi, $fi2, $fp];

    // Çıkarım
    $aiReply = [$sample];
    $r = ec_pa_extract($A, $files, 'Teslim Haziran 2027');
    $t('çıkarım çalıştı', !is_wp_error($r), is_wp_error($r) ? $r->get_error_message() : '');
    $blocks = $aiSent[0]['messages'][0]['content'] ?? [];
    $types = array_count_values(array_column($blocks, 'type'));
    $t('istek: PDF belge + 2 görsel + tablo metni', ($types['document'] ?? 0) === 1 && ($types['image'] ?? 0) === 2 && str_contains(wp_json_encode($blocks, JSON_UNESCAPED_UNICODE), 'A-1 | 120000'), $types);
    $t('şema ve sistem metni', isset($aiSent[0]['output_config']['format']['schema']['properties']['stock']) && str_contains($aiSent[0]['system'], 'Never invent'));
    $t('geliştirici boşsa firma adı', $r['fields']['developer'] === 'Test Asistan İnşaat');
    $t('geçersiz görsel numarası atıldı', $r['images']['gallery'] === [1, 2], $r['images']);
    $sum = ec_pa_summary($r);
    $t('özet: ad, şehir, fiyat, daire listesi, eksikler', str_contains($sum, 'Test Zeytin Evleri') && str_contains($sum, 'Girne / Alsancak') && str_contains($sum, '£120.000') && str_contains($sum, '2 daire') && str_contains($sum, 'Ruhsat no'), $sum);
    $t('özet: ödeme planı', str_contains($sum, '%35 peşinat') && str_contains($sum, 'faizsiz'), $sum);

    // Düzeltme: dosyalar yeniden gönderilmez
    $fixed = $sample;
    $fixed['delivery_date'] = '2027-09';
    $aiReply = [$fixed];
    $r2 = ec_pa_extract($A, $files, '', $r, 'teslim eylül 2027');
    $last = end($aiSent)['messages'][0]['content'];
    $t('düzeltmede dosya gönderilmez', !array_filter($last, fn($b) => in_array($b['type'], ['document', 'image'], true)) && str_contains($last[0]['text'], 'teslim eylül 2027'));
    $t('düzeltme uygulandı', ($r2['fields']['delivery_date'] ?? '') === '2027-09');

    // Kayıt: her zaman taslak
    $pid = ec_pa_save($A, $r2, $files, 'telegram');
    $pids[] = is_int($pid) ? $pid : 0;
    $row = is_int($pid) ? ec_project_row($pid) : null;
    $t('taslak proje oluştu', $row && $row['status'] === 'draft' && (int) $row['agent_id'] === (int) $A['id'], is_wp_error($pid) ? $pid->get_error_message() : $row['status'] ?? '');
    $t('alanlar kaydedildi', $row && $row['city'] === 'girne' && substr($row['delivery_date'], 0, 7) === '2027-09' && (int) $row['down_payment_pct'] === 35 && (int) $row['interest_free'] === 1);
    $t('bilinmeyen özellik atıldı', $row && json_decode($row['amenities'], true) === ['havuz', 'spor_salonu'], $row['amenities'] ?? '');
    $t('5 dilde açıklama', $row && $row['desc_de'] === 'Anlage mit Pool.' && $row['desc_ar'] !== '');
    $t('daire listesi kaydedildi', $row && count(json_decode($row['stock'], true)) === 2);
    $med = ec_project_media($pid);
    $t('kapak + 1 galeri fotoğrafı + broşür', $row && $row['cover_path'] && count($med['photo']) === 1 && count($med['brochure']) === 1, [count($med['photo']), count($med['brochure'])]);
    $t('ad/şehir yoksa kaydetmez', is_wp_error(ec_pa_save($A, ['fields' => ['name' => 'X'], 'images' => []], [], 'panel')));

    // Güncelleme
    $aiReply = [['stock_changes' => [['no' => 'B3', 'st' => 'sold', 'price' => null], ['no' => 'Z-9', 'st' => 'sold', 'price' => null]], 'new_units' => [], 'type_changes' => [['type' => '2+1', 'price_from_gbp' => 170000, 'available' => 5]],
        'log' => ['add' => true, 'pct' => 60, 'tr' => 'Kaba inşaat bitti', 'en' => 'Shell completed', 'ru' => 'Коробка готова'], 'build_status' => '', 'progress' => null, 'delivery_date' => '', 'price_min_gbp' => null, 'question' => '']];
    $u = ec_pa_update_extract($A, ec_project_row($pid), 'B blok 3 satıldı, Z-9 da satıldı, kaba inşaat bitti %60, 2+1 170 bin');
    $L = implode("\n", $u['lines'] ?? []);
    $t('B3 → B-3 eşleşti', str_contains($L, 'B-3: Satışta → Satıldı'), $L);
    $t('olmayan daire uyarısı', str_contains($L, 'Z-9 numaralı daire listede yok'), $L);
    $t('günlük + ilerleme + tip fiyatı', str_contains($L, 'Kaba inşaat bitti (%60)') && str_contains($L, 'İlerleme: %60') && str_contains($L, '2+1 başlangıç fiyatı: £170.000'), $L);
    $t('güncelleme isteğinde mevcut stok gönderildi', str_contains(end($aiSent)['messages'][0]['content'][0]['text'], '"no":"B-3"'));
    ec_project_update($pid, $u['in']);
    $row = ec_project_row($pid);
    $st = array_column(json_decode($row['stock'], true), 'st', 'no');
    $t('kaydedince stok ve günlük güncellendi', $st['B-3'] === 'sold' && $st['A-1'] === 'avail' && (int) $row['progress'] === 60 && json_decode($row['updates'], true)[0]['tr'] === 'Kaba inşaat bitti');

    // Telegram akışı (yalnız yazı; dosya indirme taklit edilmez)
    $chat = 'test' . wp_rand(10000, 99999);
    $wpdb->update(ec_table('agents'), ['telegram_chat_id' => $chat], ['id' => $A['id']]);
    update_option('ec_telegram', array_merge((array) $tgBk, ['token' => '123:TEST']), false);
    $A = ec_agent((int) $A['id']);
    $msg = fn(string $text) => ec_tg_handle_update(['message' => ['message_id' => wp_rand(), 'chat' => ['id' => $chat, 'type' => 'private'], 'from' => ['id' => 1], 'text' => $text]]);
    $cb = fn(string $data) => ec_tg_handle_callback(['id' => 'q' . wp_rand(), 'from' => ['id' => 1], 'message' => ['chat' => ['id' => $chat]], 'data' => $data]);
    $run = function () {
        while ($job = array_shift($GLOBALS['ec_tg_jobs'])) {
            $job();
        }
    };
    $tgSent = [];
    $msg('/proje');
    $t('/proje → yönerge + Hazırla düğmesi', (bool) array_filter($tgSent, fn($s) => str_contains($s['text'], 'Proje ekleme') && str_contains($s['kb'], 'pa:go')), array_column($tgSent, 'text'));
    $msg('Adı Test Zeytin Evleri, Girne Alsancak, 24 daire');
    $t('not oturuma eklendi', count(ec_pa_tg_session($chat)['texts'] ?? []) === 1);
    $aiReply = [$sample];
    $tgSent = [];
    $cb('pa:go');
    $run();
    $t('Hazırla → "Anladıklarım" + onay sorusu', (bool) array_filter($tgSent, fn($s) => str_contains($s['text'], 'Anladıklarım') && str_contains($s['text'], 'Onaylıyor musunuz') && str_contains($s['kb'], 'pa:ok')), array_column($tgSent, 'text'));
    $aiReply = [array_merge($sample, ['name' => 'Test Zeytin Evleri 2'])];
    $msg('adı Test Zeytin Evleri 2 olsun');
    $run();
    $t('yazılı düzeltme yeniden özet', ec_pa_tg_session($chat)['result']['fields']['name'] === 'Test Zeytin Evleri 2');
    $tgSent = [];
    $cb('pa:ok');
    $new = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('projects') . " WHERE agent_id = %d AND name = 'Test Zeytin Evleri 2'", $A['id']));
    $pids[] = $new;
    $t('onayla → taslak kaydedildi, oturum kapandı', $new > 0 && ec_project_row($new)['status'] === 'draft' && !ec_pa_tg_session($chat) && (bool) array_filter($tgSent, fn($s) => str_contains($s['text'], 'taslak')));
    $aiReply = [['stock_changes' => [['no' => 'A-1', 'st' => 'reserved', 'price' => null]], 'new_units' => [], 'type_changes' => [], 'log' => ['add' => false, 'pct' => null, 'tr' => '', 'en' => '', 'ru' => ''], 'build_status' => '', 'progress' => null, 'delivery_date' => '', 'price_min_gbp' => null, 'question' => '']];
    $tgSent = [];
    $msg("proje $new: A-1 opsiyonlu");
    $run();
    $t('"proje N: …" → değişiklik özeti + Kaydet', (bool) array_filter($tgSent, fn($s) => str_contains($s['text'], 'A-1: Satışta → Opsiyonlu') && str_contains($s['kb'], 'pa:uok')), array_column($tgSent, 'text'));
    $cb('pa:uok');
    $t('Kaydet → stok güncellendi', array_column(json_decode(ec_project_row($new)['stock'], true), 'st', 'no')['A-1'] === 'reserved');
    $tgSent = [];
    $msg('proje ' . $pids[0] . '9999: deneme');
    $t('başkasının / olmayan projesi reddedilir', (bool) array_filter($tgSent, fn($s) => str_contains($s['text'], 'size ait değil')));
    $Dchat = 'd' . $chat;
    $wpdb->update(ec_table('agents'), ['telegram_chat_id' => $Dchat], ['id' => $D['id']]);
    $tgSent = [];
    ec_tg_handle_update(['message' => ['message_id' => 1, 'chat' => ['id' => $Dchat, 'type' => 'private'], 'from' => ['id' => 2], 'text' => '/proje']]);
    $t('danışmana /proje kapalı', (bool) array_filter($tgSent, fn($s) => str_contains($s['text'], 'İnşaat Firması hesabı gerekir')));

    ec_pa_dir_clear($key);
    $t('geçici dosyalar silindi', !glob(ec_pa_dir($key) . '/*'));
    ec_pa_dir_clear($key);
} finally {
    remove_filter('pre_http_request', $fake, 90);
    update_option('ec_ai', $keyBk, false);
    update_option('ec_telegram', $tgBk, false);
    foreach (array_filter($pids) as $id) {
        foreach (['new', 'log'] as $k) {
            wp_clear_scheduled_hook('ec_pj_social_post', [$id, $k]);
        }
        wp_clear_scheduled_hook('ec_project_fill_langs', [$id]);
        $wpdb->delete(ec_table('project_media'), ['project_id' => $id]);
        foreach ((array) glob(ec_photo_base()['dir'] . '/proje-' . $id . '/*') as $f) {
            @unlink($f);
        }
        @rmdir(ec_photo_base()['dir'] . '/proje-' . $id);
        $wpdb->delete(ec_table('projects'), ['id' => $id]);
    }
    $wpdb->delete(ec_table('agents'), ['id' => $A['id']]);
    $wpdb->delete(ec_table('agents'), ['id' => $D['id']]);
    foreach (['xlsx', 'csv', 'pdf', 'exe'] as $e) {
        @unlink(get_temp_dir() . 'pa-test.' . $e);
    }
}
echo "\n$ok başarılı, $bad hatalı\n";
