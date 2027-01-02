<?php
/**
 * Telegram botu: emlakçının dilinde cevap.
 *
 * Bot metinleri Türkçe yazılıdır. Sohbetin dili Türkçe değilse giden her mesaj
 * (metin, açıklama, düğme yazıları, kısa bildirim balonları) ec_tg_api() içinde
 * yapay zekâyla çevrilir ve önbelleğe alınır (aynı metin bir daha çevrilmez).
 *
 * - Sohbet dili: `ec_tg_lang` seçeneği [chat_id => dil]. Varsayılan tr.
 * - Bağlanırken: panelde "Telegram'ı bağla"ya basılan site dili (`ec_tg_lang_bekleyen_{üye}`).
 * - Değiştirme: /dil, /language, /язык, /sprache, /لغة → düğmeler (lg:xx).
 * - Yönetici sohbeti her zaman Türkçe kalır.
 * - Gizlilik: telefon, e-posta ve bağlantılar yapay zekâya gitmeden yer tutucuyla değiştirilir.
 * - Çeviri yapılamazsa (anahtar yok, hata, günlük sınır) mesaj Türkçe gider.
 */

defined('ABSPATH') || exit;

const EC_TG_LANG_LIST = ['tr' => '🇹🇷 Türkçe', 'en' => '🇬🇧 English', 'ru' => '🇷🇺 Русский', 'de' => '🇩🇪 Deutsch', 'ar' => '🇸🇦 العربية'];
const EC_TG_LANG_NAMES = ['en' => 'English', 'ru' => 'Russian', 'de' => 'German', 'ar' => 'Arabic'];

function ec_tg_lang_map(): array
{
    $m = get_option('ec_tg_lang', []);
    return is_array($m) ? $m : [];
}

function ec_tg_chat_lang($chat): string
{
    $chat = (string) $chat;
    if ($chat === '' || (function_exists('ec_tg_is_admin') && ec_tg_is_admin($chat))) {
        return 'tr';
    }
    $l = ec_tg_lang_map()[$chat] ?? 'tr';
    return isset(EC_TG_LANG_LIST[$l]) ? $l : 'tr';
}

function ec_tg_set_chat_lang($chat, string $lang): void
{
    $m = ec_tg_lang_map();
    if ($lang === 'tr') {
        unset($m[(string) $chat]);
    } elseif (isset(EC_TG_LANG_LIST[$lang])) {
        $m[(string) $chat] = $lang;
    }
    update_option('ec_tg_lang', $m, false);
}

/** Panelden bağlantı kodu alınırken sayfanın dili (Referer'daki /en/ gibi). */
function ec_tg_lang_from_referer(): string
{
    $p = (string) wp_parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
    return preg_match('~^/(tr|en|ru|de|ar)/~', $p, $m) ? $m[1] : '';
}

function ec_tg_lang_pending_set(int $agent_id, string $lang): void
{
    if (isset(EC_TG_LANG_LIST[$lang])) {
        set_transient('ec_tg_lang_bekleyen_' . $agent_id, $lang, HOUR_IN_SECONDS);
    }
}

/** Bağlanan sohbetin dilini ayarlar: panel dili, yoksa Telegram uygulamasının dili. */
function ec_tg_lang_on_link(string $chat, int $agent_id, array $from): void
{
    $l = (string) get_transient('ec_tg_lang_bekleyen_' . $agent_id);
    delete_transient('ec_tg_lang_bekleyen_' . $agent_id);
    if ($l === '') {
        $c = strtolower(substr((string) ($from['language_code'] ?? ''), 0, 2));
        $l = ['ru' => 'ru', 'uk' => 'ru', 'be' => 'ru', 'kk' => 'ru', 'de' => 'de', 'ar' => 'ar', 'en' => 'en'][$c] ?? 'tr';
    }
    ec_tg_set_chat_lang($chat, $l);
}

function ec_tg_lang_buttons(): array
{
    $b = [];
    foreach (EC_TG_LANG_LIST as $k => $v) {
        $b[] = ['text' => $v, 'callback_data' => 'lg:' . $k];
    }
    return [array_slice($b, 0, 3), array_slice($b, 3)];
}

/** /dil komutu. true dönerse işlendi. */
function ec_tg_lang_command(string $chat, string $text): bool
{
    $cmd = mb_strtolower(strtok(trim($text), " @\n") ?: '');
    if (!in_array($cmd, ['/dil', '/language', '/lang', '/язык', '/sprache', '/لغة'], true)) {
        return false;
    }
    ec_tg_send_raw($chat, "🌐 Dil seçin · Choose language · Выберите язык · Sprache wählen · اختر اللغة", ec_tg_lang_buttons());
    return true;
}

function ec_tg_lang_callback(string $chat, string $arg, callable $ack): void
{
    if (!isset(EC_TG_LANG_LIST[$arg])) {
        $ack();
        return;
    }
    if (ec_tg_is_admin($chat) && $arg !== 'tr') {
        $ack('Yönetici sohbeti Türkçe kalır.');
        return;
    }
    ec_tg_set_chat_lang($chat, $arg);
    $ack(EC_TG_LANG_LIST[$arg]);
    ec_tg_send($chat, '✅ Bundan sonra size ' . EC_TG_LANG_LIST[$arg] . ' yazacağım. Dili değiştirmek için /dil yazın.');
}

/** Çeviriden geçmeden gönder (dil seçim mesajı). */
function ec_tg_send_raw($chat, string $text, array $buttons = [])
{
    $GLOBALS['ec_tg_no_translate'] = true;
    $r = ec_tg_send($chat, $text, $buttons);
    unset($GLOBALS['ec_tg_no_translate']);
    return $r;
}

/** Sitedeki /tr/... adreslerini emlakçının dilindeki karşılığına çevirir. */
function ec_tg_localize_url(string $url, string $lang): string
{
    $home = rtrim(home_url('/'), '/');
    if (!str_starts_with($url, $home . '/tr/')) {
        return $url;
    }
    $rest = substr($url, strlen($home . '/tr/'));
    $parts = explode('/', $rest, 2);
    if (function_exists('ec_sections')) {
        foreach (ec_sections() as $slugs) {
            if (($slugs['tr'] ?? null) === $parts[0] && !empty($slugs[$lang])) {
                $parts[0] = $slugs[$lang];
                break;
            }
        }
    }
    return $home . '/' . $lang . '/' . implode('/', $parts);
}

/**
 * Bir dizi Türkçe metni çevirir. Önbellekte olanları kullanır, kalanları tek istekte çevirir.
 * Hata olursa ilgili metin olduğu gibi döner.
 */
function ec_tg_translate(array $texts, string $lang): array
{
    if ($lang === 'tr' || !isset(EC_TG_LANG_NAMES[$lang])) {
        return $texts;
    }
    $out = $texts;
    $todo = [];
    foreach ($texts as $i => $t) {
        $t = (string) $t;
        // Harf yoksa (yalnız sayı, emoji, işaret) çevirmeye gerek yok
        if (trim($t) === '' || !preg_match('/\p{L}{2,}/u', strip_tags($t))) {
            continue;
        }
        $hit = get_transient('ec_tgt_' . md5($lang . '|' . $t));
        if (is_string($hit) && $hit !== '') {
            $out[$i] = $hit;
            continue;
        }
        $todo[$i] = $t;
    }
    if (!$todo || !function_exists('ec_crm_ai_call')) {
        return $out;
    }
    // Günlük sınır
    $nk = 'ec_tgt_n_' . gmdate('Ymd');
    $n = (int) get_transient($nk);
    if ($n >= (int) apply_filters('ec_tg_translate_daily', 1500)) {
        return $out;
    }
    set_transient($nk, $n + 1, DAY_IN_SECONDS);

    // Yer tutucular: bağlantılar, e-posta, telefon (yapay zekâya gitmez, aynen geri konur)
    $ph = [];
    $prot = [];
    foreach ($todo as $i => $t) {
        $k = 0;
        $p = [];
        $t = preg_replace_callback('~https?://[^\s"<>]+~u', function ($m) use (&$p, &$k, $lang) {
            $key = '⟦U' . (++$k) . '⟧';
            $p[$key] = ec_tg_localize_url($m[0], $lang);
            return $key;
        }, $t);
        $t = preg_replace_callback('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', function ($m) use (&$p, &$k) {
            $key = '⟦E' . (++$k) . '⟧';
            $p[$key] = $m[0];
            return $key;
        }, $t);
        $t = preg_replace_callback('/(?<![\d+])(?:\+|0)\d[\d\s().-]{7,}\d/', function ($m) use (&$p, &$k) {
            if (strlen(preg_replace('/\D/', '', $m[0])) < 9) {
                return $m[0];
            }
            $key = '⟦T' . (++$k) . '⟧';
            $p[$key] = $m[0];
            return $key;
        }, $t);
        $ph[$i] = $p;
        $prot[$i] = $t;
    }
    $name = EC_TG_LANG_NAMES[$lang];
    $system = "You translate Telegram bot messages of a real-estate listings platform (North Cyprus) from Turkish into $name for an estate agent.\n"
        . "Rules:\n- Return exactly one translation per input item, same order.\n"
        . "- Keep HTML tags (<b>, <i>, <a href=\"…\">, <code>, <u>, <s>, <pre>) exactly as they are, only translate the text between them.\n"
        . "- Keep placeholders like ⟦U1⟧ ⟦E1⟧ ⟦T1⟧ unchanged.\n"
        . "- Keep emojis, numbers, prices, currency, dates, times, listing numbers (#123), codes, people's and company names, and slash commands (/yeni, /gorevler …) unchanged.\n"
        . "- Turkish place names may use their usual $name names (Girne → Kyrenia, Gazimağusa → Famagusta, Lefkoşa → Nicosia, Güzelyurt → Morphou).\n"
        . "- Natural, short, polite business tone. Translate quoted examples too. Do not add explanations.";
    $schema = ['type' => 'object', 'properties' => ['items' => ['type' => 'array', 'items' => ['type' => 'string']]], 'required' => ['items'], 'additionalProperties' => false];
    $r = ec_crm_ai_call($system, wp_json_encode(['items' => array_values($prot)], JSON_UNESCAPED_UNICODE), $schema, 4000);
    if (is_wp_error($r) || !is_array($r['items'] ?? null) || count($r['items']) !== count($prot)) {
        return $out;
    }
    $tags = fn(string $s) => preg_match_all('~</?([a-z]+)~i', $s, $m) ? implode(',', array_map('strtolower', $m[1])) : '';
    foreach (array_keys($prot) as $j => $i) {
        $tr = (string) $r['items'][$j];
        // Etiketler ya da yer tutucular bozulduysa Türkçesini gönder (Telegram biçim hatası vermesin)
        if ($tr === '' || $tags($tr) !== $tags($prot[$i]) || count(array_filter(array_keys($ph[$i]), fn($k) => !str_contains($tr, $k)))) {
            continue;
        }
        $tr = strtr($tr, $ph[$i]);
        $out[$i] = $tr;
        set_transient('ec_tgt_' . md5($lang . '|' . $todo[$i]), $tr, 14 * DAY_IN_SECONDS);
    }
    return $out;
}

/** ec_tg_api() içinden çağrılır: giden isteğin metinlerini sohbetin diline çevirir. */
function ec_tg_localize_params(string $method, array $p): array
{
    if (!empty($GLOBALS['ec_tg_no_translate'])) {
        return $p;
    }
    $chat = (string) ($p['chat_id'] ?? ($method === 'answerCallbackQuery' ? ($GLOBALS['ec_tg_cur_chat'] ?? '') : ''));
    $lang = ec_tg_chat_lang($chat);
    if ($lang === 'tr') {
        return $p;
    }
    $slots = [];
    foreach (['text', 'caption'] as $k) {
        if (isset($p[$k]) && is_string($p[$k])) {
            $slots[] = [$k];
        }
    }
    foreach ((array) ($p['media'] ?? []) as $i => $m) {
        if (is_array($m) && isset($m['caption'])) {
            $slots[] = ['media', $i, 'caption'];
        }
    }
    foreach ((array) ($p['reply_markup']['inline_keyboard'] ?? []) as $r => $row) {
        foreach ((array) $row as $c => $btn) {
            if (isset($btn['text'])) {
                $slots[] = ['reply_markup', 'inline_keyboard', $r, $c, 'text'];
            }
        }
    }
    if (!$slots) {
        return $p;
    }
    $get = function (array $a, array $path) {
        foreach ($path as $k) {
            $a = $a[$k];
        }
        return (string) $a;
    };
    $texts = array_map(fn($s) => $get($p, $s), $slots);
    $tr = ec_tg_translate($texts, $lang);
    foreach ($slots as $i => $path) {
        $ref = &$p;
        foreach ($path as $k) {
            $ref = &$ref[$k];
        }
        $ref = $tr[$i];
        unset($ref);
    }
    // Çeviri uzayabilir: Telegram sınırları (metin 4096, açıklama 1024)
    if (isset($p['text']) && is_string($p['text']) && mb_strlen($p['text']) > 4000) {
        $p['text'] = mb_substr($p['text'], 0, 4000);
    }
    if (isset($p['caption']) && is_string($p['caption']) && mb_strlen($p['caption']) > 1000) {
        $p['caption'] = mb_substr($p['caption'], 0, 1000);
    }
    // Düğmelerdeki site adresleri de emlakçının diline
    foreach ((array) ($p['reply_markup']['inline_keyboard'] ?? []) as $r => $row) {
        foreach ((array) $row as $c => $btn) {
            if (!empty($btn['url'])) {
                $p['reply_markup']['inline_keyboard'][$r][$c]['url'] = ec_tg_localize_url((string) $btn['url'], $lang);
            }
        }
    }
    return $p;
}
