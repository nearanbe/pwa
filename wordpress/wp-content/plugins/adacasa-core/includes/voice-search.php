<?php
/**
 * Sesli arama: ana sayfadaki akıllı arama kutusunun 🎤 düğmesi.
 * Tarayıcı kısa bir ses kaydını gövde olarak gönderir → Cloudflare Whisper ile yazıya çevrilir
 * → mevcut akıllı arama (ec_ai_search) filtreleri çıkarır → sonuç sayısı ve en uygun fiyatla
 * kısa bir cevap cümlesi döner (ekranda yazılı gösterilir, sesli okunmaz).
 * Ses dosyası sunucuda saklanmaz; yalnızca yazıya çevirmek için Cloudflare'e gönderilir.
 */
defined('ABSPATH') || exit;

const EC_VOICE_MAX_BYTES = 2 * 1024 * 1024;

/**
 * Ses kaydını yazıya çevirir. $force_lang false ise konuşma dili kendiliğinden algılanır (İlan Asistanı:
 * panel dili ile konuşulan dil farklı olabilir); hata metinleri yine $lang dilindedir. @return string|WP_Error
 */
function ec_voice_transcribe(string $audio, string $lang, int $max = 300, bool $force_lang = true)
{
    $cf = (array) get_option('ec_cloudflare', []);
    if (empty($cf['account']) || empty($cf['token'])) {
        return new WP_Error('ec_voice_off', ec_voice_msg('off', $lang), ['status' => 503]);
    }
    $body = ['audio' => base64_encode($audio), 'task' => 'transcribe', 'vad_filter' => true];
    if ($force_lang && in_array($lang, ['tr', 'en', 'ru', 'de', 'ar'], true)) {
        $body['language'] = $lang;
    }
    $res = wp_remote_post('https://api.cloudflare.com/client/v4/accounts/' . rawurlencode($cf['account']) . '/ai/run/@cf/openai/whisper-large-v3-turbo', [
        'timeout' => $max > 300 ? 90 : 40,
        'headers' => ['Authorization' => 'Bearer ' . $cf['token'], 'Content-Type' => 'application/json'],
        'body' => wp_json_encode($body),
    ]);
    $j = is_wp_error($res) ? null : json_decode((string) wp_remote_retrieve_body($res), true);
    if (empty($j['success'])) {
        update_option('ec_voice_last_error', gmdate('Y-m-d H:i') . ' ' . (is_wp_error($res) ? $res->get_error_message() : wp_remote_retrieve_response_code($res) . ' ' . substr((string) wp_remote_retrieve_body($res), 0, 300)), false);
        return new WP_Error('ec_voice_api', ec_voice_msg('fail', $lang), ['status' => 503]);
    }
    $text = trim(preg_replace('/\s+/u', ' ', (string) ($j['result']['text'] ?? '')));
    $ghost = '/^(altyaz[ıi].{0,20}|abone ol.{0,30}|izlediğiniz için teşekkürler.?|thank you( for watching)?.?|thanks for watching.?|subtitles by.{0,40}|продолжение следует.{0,5}|субтитры.{0,40}|untertitel.{0,40}|ترجمة.{0,40})$/iu';
    if ($text === '' || preg_match($ghost, $text) || (float) ($j['result']['transcription_info']['duration_after_vad'] ?? 1) <= 0.2) {
        return new WP_Error('ec_voice_empty', ec_voice_msg('empty', $lang), ['status' => 422]);
    }
    return mb_substr($text, 0, $max);
}

/** Kısa hata/cevap metinleri (5 dil) */
function ec_voice_msg(string $k, string $lang): string
{
    $m = [
        'off' => ['Sesli arama şu an kullanılamıyor, lütfen yazarak arayın.', 'Voice search is not available right now, please type your search.', 'Голосовой поиск сейчас недоступен, введите запрос текстом.', 'Die Sprachsuche ist gerade nicht verfügbar, bitte tippen Sie Ihre Suche.', 'البحث الصوتي غير متاح حاليًا، يرجى كتابة بحثك.'],
        'fail' => ['Sesiniz şu an yazıya çevrilemedi, lütfen tekrar deneyin ya da yazın.', 'We could not understand the recording, please try again or type.', 'Не удалось распознать запись, попробуйте ещё раз или введите текст.', 'Die Aufnahme konnte nicht erkannt werden, bitte erneut versuchen oder tippen.', 'تعذر فهم التسجيل، يرجى المحاولة مرة أخرى أو الكتابة.'],
        'empty' => ['Konuşma duyulmadı. Mikrofona biraz daha yakın konuşup tekrar deneyin.', 'No speech was heard. Please speak a little closer to the microphone and try again.', 'Речь не услышана. Говорите ближе к микрофону и попробуйте снова.', 'Es wurde keine Sprache erkannt. Bitte näher am Mikrofon sprechen und erneut versuchen.', 'لم نسمع أي كلام. تحدث بالقرب من الميكروفون وحاول مرة أخرى.'],
        'size' => ['Kayıt çok uzun, lütfen kısa bir cümleyle tekrar deneyin.', 'The recording is too long, please try a short sentence.', 'Запись слишком длинная, скажите короткую фразу.', 'Die Aufnahme ist zu lang, bitte einen kurzen Satz sagen.', 'التسجيل طويل جدًا، يرجى قول جملة قصيرة.'],
        'many' => ['Çok fazla sesli arama yaptınız, biraz sonra tekrar deneyin.', 'Too many voice searches, please try again a little later.', 'Слишком много голосовых запросов, попробуйте позже.', 'Zu viele Sprachsuchen, bitte später erneut versuchen.', 'عدد كبير من عمليات البحث الصوتي، حاول لاحقًا.'],
    ];
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    return $m[$k][$i === false ? 0 : $i] ?? '';
}

/** Okunacak fiyat: "98.000 sterlin" */
function ec_voice_price(float $p, string $cur, string $lang): string
{
    $w = [
        'GBP' => ['sterlin', 'pounds', 'фунтов', 'Pfund', 'جنيه إسترليني'],
        'EUR' => ['euro', 'euros', 'евро', 'Euro', 'يورو'],
        'USD' => ['dolar', 'dollars', 'долларов', 'Dollar', 'دولار'],
        'TRY' => ['TL', 'lira', 'лир', 'Lira', 'ليرة'],
    ];
    $i = (int) array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    $n = in_array($lang, ['en', 'ar'], true) ? number_format($p, 0, '.', ',') : number_format($p, 0, ',', $lang === 'ru' ? ' ' : '.');
    return $n . ' ' . ($w[$cur][$i] ?? $cur);
}

/** Sesli aramanın kısa yazılı cevabı */
function ec_voice_answer(int $total, ?array $best, string $mode, string $lang): string
{
    $i = (int) array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    if ($total < 1) {
        return [
            'Bu aramaya uyan ilan şu an yok. Sonuç sayfasından talep bırakırsanız emlakçılar size ulaşabilir.',
            'There are no listings matching this search right now. Leave a request on the results page and agents can contact you.',
            'Сейчас нет объявлений по этому запросу. Оставьте заявку на странице результатов, и агенты свяжутся с вами.',
            'Zu dieser Suche gibt es gerade keine Anzeigen. Hinterlassen Sie auf der Ergebnisseite eine Anfrage, dann können Makler Sie kontaktieren.',
            'لا توجد إعلانات مطابقة لهذا البحث حاليًا. اترك طلبًا في صفحة النتائج ويمكن للوسطاء التواصل معك.',
        ][$i];
    }
    $found = [
        $total === 1 ? '1 ilan buldum.' : $total . ' ilan buldum.',
        $total === 1 ? 'I found 1 listing.' : 'I found ' . $total . ' listings.',
        'Найдено объявлений: ' . $total . '.',
        $total === 1 ? 'Ich habe 1 Anzeige gefunden.' : 'Ich habe ' . $total . ' Anzeigen gefunden.',
        'وجدت ' . $total . ($total === 1 ? ' إعلانًا.' : ' إعلانات.'),
    ][$i];
    if (!$best || empty($best['price'])) {
        return $found;
    }
    $p = ec_voice_price((float) $best['price'], (string) ($best['currency'] ?? 'GBP'), $lang);
    $per = $mode === 'rent' ? [' (aylık)', ' per month', ' в месяц', ' pro Monat', ' شهريًا'][$i] : ($mode === 'daily' ? [' (gecelik)', ' per night', ' за ночь', ' pro Nacht', ' لليلة'][$i] : '');
    $cheap = [
        ' En uygunu ' . $p . $per . '.',
        ' The lowest price is ' . $p . $per . '.',
        ' Самая низкая цена — ' . $p . $per . '.',
        ' Der günstigste Preis liegt bei ' . $p . $per . '.',
        ' أقل سعر هو ' . $p . $per . '.',
    ][$i];
    $one = [' Fiyatı ' . $p . $per . '.', ' The price is ' . $p . $per . '.', ' Цена — ' . $p . $per . '.', ' Der Preis liegt bei ' . $p . $per . '.', ' السعر ' . $p . $per . '.'][$i];
    return $found . ($total > 1 ? $cheap : $one);
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/voice-search', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $lang = in_array($r->get_param('lang'), EC_LANGS, true) ? $r->get_param('lang') : 'tr';
            $audio = (string) $r->get_body();
            if (strlen($audio) > EC_VOICE_MAX_BYTES) {
                return new WP_Error('ec_voice_size', ec_voice_msg('size', $lang), ['status' => 413]);
            }
            if (strlen($audio) < 1500) {
                return new WP_Error('ec_voice_empty', ec_voice_msg('empty', $lang), ['status' => 422]);
            }
            if (ec_rate_limited('voice', 20, HOUR_IN_SECONDS)) {
                return new WP_Error('ec_too_many', ec_voice_msg('many', $lang), ['status' => 429]);
            }
            $text = ec_voice_transcribe($audio, $lang);
            unset($audio);
            if (is_wp_error($text)) {
                return $text;
            }
            $f = ec_ai_search($text, $lang);
            if (is_wp_error($f)) {
                $f->add_data(array_merge((array) $f->get_error_data(), ['text' => $text]));
                return $f;
            }
            $res = ec_listing_search(['kesim' => 'gercek'] + $f + ['sort' => 'price_asc'], $lang, 1, 1); // AC-002: söylenen sayı = sayfadaki gerçek ilan sayısı
            $total = (int) ($res['total'] ?? 0);
            return [
                'text' => $text,
                'filters' => $f,
                'url' => ec_ai_search_url($f, $lang),
                'total' => $total,
                'say' => ec_voice_answer($total, $res['items'][0] ?? null, (string) ($f['mode'] ?? 'sale'), $lang),
            ];
        },
    ]);
});
