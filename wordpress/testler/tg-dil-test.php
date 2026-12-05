<?php
/**
 * Telegram botu dil testi (eklenti 1.29.0). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/tg-dil-test.php
 * Telegram ve yapay zekâ taklit edilir; hiçbir şey dışarı gitmez. Kendi ayarlarını sonunda geri alır.
 */
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
add_filter('pre_option_ec_telegram', fn() => ['bot' => 'adatestbot', 'token' => 'TEST', 'admin_chat' => '900', 'secret' => 'x']);
add_filter('pre_option_ec_ai', fn() => ['key' => 'TEST']);
$langBackup = get_option('ec_tg_lang', []);
delete_option('ec_tg_lang');

$tg = [];       // Telegram'a giden istekler
$ai = [];       // yapay zekâya giden istekler
$aiMode = 'ok'; // ok | bozuk-etiket | hata
add_filter('pre_http_request', function ($pre, $args, $url) use (&$tg, &$ai, &$aiMode) {
    if (str_contains($url, 'api.telegram.org')) {
        $tg[] = ['m' => basename(parse_url($url, PHP_URL_PATH)), 'p' => json_decode($args['body'] ?? '{}', true)];
        return ['response' => ['code' => 200], 'body' => '{"ok":true,"result":{}}', 'headers' => [], 'cookies' => []];
    }
    if (str_contains($url, 'api.anthropic.com')) {
        $b = json_decode($args['body'], true);
        $ai[] = $b;
        if ($aiMode === 'hata') {
            return ['response' => ['code' => 500], 'body' => '{}', 'headers' => [], 'cookies' => []];
        }
        $items = json_decode($b['messages'][0]['content'], true)['items'];
        $out = array_map(fn($s) => $aiMode === 'bozuk-etiket' ? 'EN ' . strip_tags($s) : 'EN ' . $s, $items);
        return ['response' => ['code' => 200], 'body' => wp_json_encode(['content' => [['type' => 'text', 'text' => wp_json_encode(['items' => $out])]], 'stop_reason' => 'end_turn']), 'headers' => [], 'cookies' => []];
    }
    return $pre;
}, 99, 3); // yerel claude-taklit eklentisinden (10) sonra çalışsın
$last = function () use (&$tg) {
    return end($tg)['p'] ?? [];
};
$uniq = ' ' . wp_rand(100000, 999999); // önbellekten gelmesin

// 1) Türkçe sohbet: değişmez, yapay zekâya gitmez
ec_tg_send('111', 'Merhaba, ilanınız yayında.' . $uniq);
$t('Türkçe sohbet: metin aynen', ($last()['text'] ?? '') === 'Merhaba, ilanınız yayında.' . $uniq, $last());
$t('Türkçe sohbet: yapay zekâya gitmez', count($ai) === 0);

// 2) İngilizce sohbet: metin + düğme çevrilir, adres İngilizceye, telefon yapay zekâya gitmez
ec_tg_set_chat_lang('111', 'en');
$panel = ec_url_section('panel', 'tr');
ec_tg_send('111', "<b>Yeni müşteri</b>: Ahmet, 0533 111 22 33, ali@example.com\nPanel: $panel" . $uniq, [[['text' => '📋 Panoyu aç', 'url' => $panel], ['text' => '✅ Kaydet', 'callback_data' => 'ct:1']]]);
$p = $last();
$t('EN: metin çevrildi', str_starts_with($p['text'] ?? '', 'EN <b>Yeni müşteri</b>'), $p['text'] ?? '');
$t('EN: telefon ve e-posta geri kondu', str_contains($p['text'], '0533 111 22 33') && str_contains($p['text'], 'ali@example.com'));
$sentAi = wp_json_encode($ai[0] ?? []);
$t('EN: telefon/e-posta yapay zekâya gitmedi', !str_contains($sentAi, '0533') && !str_contains($sentAi, 'ali@example'), $sentAi);
$t('EN: metindeki panel adresi /en/my-account/', str_contains($p['text'], home_url('/en/my-account/')), $p['text']);
$t('EN: düğme yazıları çevrildi', ($p['reply_markup']['inline_keyboard'][0][0]['text'] ?? '') === 'EN 📋 Panoyu aç' && ($p['reply_markup']['inline_keyboard'][0][1]['text'] ?? '') === 'EN ✅ Kaydet', $p['reply_markup'] ?? []);
$t('EN: düğme adresi /en/my-account/', ($p['reply_markup']['inline_keyboard'][0][0]['url'] ?? '') === home_url('/en/my-account/'), $p['reply_markup']['inline_keyboard'][0][0]['url'] ?? '');
$t('EN: callback verisi değişmedi', ($p['reply_markup']['inline_keyboard'][0][1]['callback_data'] ?? '') === 'ct:1');
$t('EN: tek istekte toplu çeviri', count($ai) === 1, count($ai));

// 3) Önbellek: aynı metin bir daha yapay zekâya gitmez
$n = count($ai);
ec_tg_send('111', "<b>Yeni müşteri</b>: Ahmet, 0533 111 22 33, ali@example.com\nPanel: $panel" . $uniq, [[['text' => '📋 Panoyu aç', 'url' => $panel], ['text' => '✅ Kaydet', 'callback_data' => 'ct:1']]]);
$t('Önbellek: ikinci gönderimde yapay zekâ yok', count($ai) === $n, count($ai) - $n);
$t('Önbellek: aynı çeviri', str_starts_with($last()['text'] ?? '', 'EN <b>Yeni müşteri</b>'));

// 4) Etiket bozulursa Türkçesi gider (Telegram biçim hatası olmasın)
$aiMode = 'bozuk-etiket';
ec_tg_send('111', '<b>Görev</b> zamanı geldi' . $uniq);
$t('Bozuk etiket: Türkçe gönderildi', ($last()['text'] ?? '') === '<b>Görev</b> zamanı geldi' . $uniq, $last()['text'] ?? '');
// 5) Yapay zekâ hatası: Türkçe gider
$aiMode = 'hata';
ec_tg_send('111', 'Bugün görev yok' . $uniq);
$t('Yapay zekâ hatası: Türkçe gönderildi', ($last()['text'] ?? '') === 'Bugün görev yok' . $uniq);
$aiMode = 'ok';

// 6) Harf içermeyen metin çevrilmez
$n = count($ai);
ec_tg_send('111', '✅ 12:30' . $uniq);
$t('Harfsiz metin: yapay zekâ yok', count($ai) === $n);

// 7) Yönetici sohbeti her zaman Türkçe
ec_tg_set_chat_lang('900', 'en');
ec_tg_send('900', 'Yönetici mesajı' . $uniq);
$t('Yönetici sohbeti Türkçe', ($last()['text'] ?? '') === 'Yönetici mesajı' . $uniq);

// 8) /dil komutu: 5 dil düğmesi, çevrilmeden
$n = count($ai);
$t('/language komutu yakalandı', ec_tg_lang_command('111', '/language'));
$kb = $last()['reply_markup']['inline_keyboard'] ?? [];
$t('/language: 5 düğme, çevrilmedi', count(array_merge(...$kb)) === 5 && count($ai) === $n && ($kb[0][0]['callback_data'] ?? '') === 'lg:tr', $kb);
$t('/dil ve /язык da çalışır', ec_tg_lang_command('111', '/dil') && ec_tg_lang_command('111', '/язык'));
$t('Başka metin /dil sayılmaz', !ec_tg_lang_command('111', 'dil öğrenmek istiyorum'));

// 9) Dil düğmesi: ru seçilir, onay balonu ve mesaj Rusça
$acks = [];
$GLOBALS['ec_tg_cur_chat'] = '111';
ec_tg_lang_callback('111', 'ru', function ($s = '') use (&$acks) { $acks[] = $s; });
$t('Düğme: dil ru oldu', ec_tg_chat_lang('111') === 'ru');
$t('Düğme: onay mesajı çevrildi', str_starts_with($last()['text'] ?? '', 'EN ✅'), $last()['text'] ?? '');
$t('Yönetici dili değiştiremez', (function () { $a = []; ec_tg_lang_callback('900', 'de', function ($s = '') use (&$a) { $a[] = $s; }); return ec_tg_chat_lang('900') === 'tr'; })());

// 10) answerCallbackQuery: o anki sohbetin dili
ec_tg_api('answerCallbackQuery', ['callback_query_id' => 'q1', 'text' => 'Kaydedildi' . $uniq], false);
$t('Balon (answerCallbackQuery) çevrildi', ($last()['text'] ?? '') === 'EN Kaydedildi' . $uniq, $last());

// 11) Bağlanma: panel dili (bekleyen) öncelikli, yoksa Telegram uygulama dili
ec_tg_lang_pending_set(4242, 'de');
ec_tg_lang_on_link('222', 4242, ['language_code' => 'ru']);
$t('Bağlanma: panel dili (de)', ec_tg_chat_lang('222') === 'de');
ec_tg_lang_on_link('223', 4243, ['language_code' => 'uk']);
$t('Bağlanma: Ukraynaca uygulama → ru', ec_tg_chat_lang('223') === 'ru');
ec_tg_lang_on_link('224', 4244, ['language_code' => 'tr']);
$t('Bağlanma: Türkçe uygulama → tr', ec_tg_chat_lang('224') === 'tr');
ec_tg_lang_on_link('225', 4245, ['language_code' => 'fr']);
$t('Bağlanma: bilinmeyen dil → tr', ec_tg_chat_lang('225') === 'tr');

// 12) Adres çevirisi: ilan ve bölüm
$t('Adres: ilan sayfası', ec_tg_localize_url(home_url('/tr/ilan/girne-daire-123/'), 'ru') === home_url('/ru/' . ec_sections()['listing']['ru'] . '/girne-daire-123/'));
$t('Adres: site dışı adres değişmez', ec_tg_localize_url('https://wa.me/905330000000', 'de') === 'https://wa.me/905330000000');

// 13) Fotoğraf açıklaması (caption) da çevrilir
ec_tg_set_chat_lang('111', 'en');
ec_tg_api('sendPhoto', ['chat_id' => '111', 'photo' => 'x', 'caption' => 'İlan önizlemesi' . $uniq]);
$t('Fotoğraf açıklaması çevrildi', ($last()['caption'] ?? '') === 'EN İlan önizlemesi' . $uniq);

update_option('ec_tg_lang', $langBackup, false);
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
