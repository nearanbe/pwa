<?php
/**
 * Telegram botu (tek merkezi bot). Sürüm 0.5.
 *
 * Akış:
 *  1. Üye Panelim → Telegram → "Telegram'ı bağla" der; 10 dakika geçerli kodla t.me/<bot>?start=KOD açılır.
 *     Bot kodu doğrular ve üyenin telegram_chat_id alanını doldurur.
 *  2. Üye fotoğrafları ve ilan metnini arka arkaya gönderir. Hepsi açık "taslak"ta (ec_tg_drafts) toplanır.
 *     Bot tek bir durum mesajını günceller: "4 fotoğraf, 1 metin alındı · [İlanı hazırla]".
 *  3. "İlanı hazırla" (ya da 45 sn sessizlik): Claude metinden alanları çıkarır, 5 dile çevirir,
 *     sitede taslak ilan açılır, fotoğraflar eklenir ve önizleme gönderilir: [✅ Yayınla] [✏️ Düzelt] [🗑 İptal].
 *  4. Düzelt: üye düzeltmeyi yazar ("fiyat 165.000 sterlin, tapu eşdeğer"), ilan güncellenir, yeni önizleme gelir.
 *  5. Yayınla: ofis ve inşaat firması → anında yayında. Bireysel danışman / mülk sahibi → onaya düşer ve
 *     yöneticiye Telegram'dan [Onayla] [Reddet] düğmeleriyle bildirim gider.
 *
 * Webhook adresi: /api/v1/telegram/webhook  (Telegram "X-Telegram-Bot-Api-Secret-Token" başlığı ile doğrulanır)
 * Komutlar: /start, /yeni (taslağı sıfırla), /iptal, /ilanlarim, /duzenle [no], /yardim, (yönetici) /bekleyen
 *
 * Mevcut ilanı düzenleme (0.5): /duzenle 123 ya da /ilanlarim → ✏️. Taslak satırı data.existing=1 ile açılır;
 * doğal dille düzeltme (bilgi ekleme/çıkarma), fotoğraf ekleme, fotoğraf silme / kapak yapma, satıldı,
 * yayından kaldırma (⏸ İlanı kaldır = pasif; panelden geri açılır), 🗑 Tamamen sil (1.69: onaylı, geri alınamaz; ec_listing_member_delete). İptal mevcut ilanı silmez.
 * Yetki: yalnızca ilanın sahibi olan üye (ec_tg_can_edit), yönetici sohbeti de dahil.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_tg_settings(): array
{
    return array_merge(['bot' => '', 'token' => '', 'admin_chat' => '', 'secret' => ''], (array) get_option('ec_telegram', []));
}

function ec_tg_ready(): bool
{
    $s = ec_tg_settings();
    return $s['token'] !== '';
}

/** Telegram Bot API çağrısı. @return array|WP_Error result alanı */
function ec_tg_api(string $method, array $params = [], bool $blocking = true)
{
    $s = ec_tg_settings();
    if (!$s['token']) {
        return new WP_Error('ec_tg_token', 'Bot anahtarı girilmemiş');
    }
    if (function_exists('ec_tg_localize_params')) {
        $params = ec_tg_localize_params($method, $params); // emlakçının dilinde (tg-lang.php)
    }
    $res = wp_remote_post('https://api.telegram.org/bot' . $s['token'] . '/' . $method, [
        'timeout' => 15,
        'blocking' => $blocking,
        'headers' => ['content-type' => 'application/json'],
        'body' => wp_json_encode($params),
    ]);
    if (!$blocking) {
        return [];
    }
    if (is_wp_error($res)) {
        return $res;
    }
    $j = json_decode((string) wp_remote_retrieve_body($res), true);
    if (empty($j['ok'])) {
        return new WP_Error('ec_tg_api', 'Telegram: ' . ($j['description'] ?? 'HTTP ' . wp_remote_retrieve_response_code($res)));
    }
    return is_array($j['result']) ? $j['result'] : ['value' => $j['result']];
}

function ec_tg_send($chat, string $text, array $buttons = [], array $extra = [])
{
    $p = ['chat_id' => (string) $chat, 'text' => mb_substr($text, 0, 4000), 'parse_mode' => 'HTML', 'disable_web_page_preview' => true] + $extra;
    if ($buttons) {
        $p['reply_markup'] = ['inline_keyboard' => $buttons];
    }
    return ec_tg_api('sendMessage', $p);
}

function ec_tg_esc(string $s): string
{
    return htmlspecialchars($s, ENT_NOQUOTES, 'UTF-8');
}

/* ---------------- Taslak (gelen mesajları toplama) ---------------- */

function ec_tg_draft_open(string $chat, ?int $agent_id): array
{
    global $wpdb;
    $t = ec_table('tg_drafts');
    $d = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing') ORDER BY id DESC LIMIT 1", $chat), ARRAY_A);
    if ($d) {
        return $d;
    }
    $wpdb->insert($t, ['chat_id' => $chat, 'agent_id' => $agent_id, 'state' => 'collecting', 'texts' => '[]', 'photos' => '[]', 'data' => '{}', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $wpdb->insert_id), ARRAY_A);
}

function ec_tg_draft_get(int $id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('tg_drafts') . ' WHERE id = %d', $id), ARRAY_A);
    return $r ?: null;
}

function ec_tg_draft_save(int $id, array $f): void
{
    global $wpdb;
    foreach (['texts', 'photos', 'data'] as $k) {
        if (isset($f[$k]) && is_array($f[$k])) {
            $f[$k] = wp_json_encode($f[$k], JSON_UNESCAPED_UNICODE);
        }
    }
    $f['updated_at'] = ec_now();
    $wpdb->update(ec_table('tg_drafts'), $f, ['id' => $id]);
}

function ec_tg_j(?string $s): array
{
    $v = $s ? json_decode($s, true) : [];
    return is_array($v) ? $v : [];
}

/** Durum mesajını gönderir ya da günceller */
function ec_tg_status(array $d): void
{
    $texts = ec_tg_j($d['texts']);
    $photos = ec_tg_j($d['photos']);
    $data = ec_tg_j($d['data']);
    $txt = sprintf("📥 <b>%d fotoğraf</b>, <b>%d metin</b> alındı.\n\nHepsini gönderdiyseniz <b>İlanı hazırla</b>'ya basın. Bir şey eklemek isterseniz göndermeye devam edin.", count($photos), count($texts));
    if (!$texts) {
        $txt .= "\n\n✍️ İlanın metnini de yazın. Gerekli: ilan türü, emlak tipi, şehir, fiyat; satılıkta tapu türü, kiralıkta ödeme dönemi, günlükte minimum konaklama. Daha fazlası (m², oda, aidat, özellikler…) için /bilgi";
    }
    $kb = ['inline_keyboard' => [[['text' => '🪄 İlanı hazırla', 'callback_data' => 'prep:' . $d['id']], ['text' => '🗑 Vazgeç', 'callback_data' => 'cancel:' . $d['id']]]]];
    if (!empty($data['status_msg'])) {
        $r = ec_tg_api('editMessageText', ['chat_id' => $d['chat_id'], 'message_id' => (int) $data['status_msg'], 'text' => $txt, 'parse_mode' => 'HTML', 'reply_markup' => $kb]);
        if (!is_wp_error($r) || str_contains($r->get_error_message(), 'not modified')) {
            return;
        }
    }
    $r = ec_tg_api('sendMessage', ['chat_id' => $d['chat_id'], 'text' => $txt, 'parse_mode' => 'HTML', 'reply_markup' => $kb]);
    if (!is_wp_error($r) && !empty($r['message_id'])) {
        $data['status_msg'] = (int) $r['message_id'];
        ec_tg_draft_save((int) $d['id'], ['data' => $data]);
    }
}

/* ---------------- Gelen güncellemeyi işleme ---------------- */

function ec_tg_agent_by_chat(string $chat): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('agents') . ' WHERE telegram_chat_id = %s', $chat), ARRAY_A);
    return $r ?: null;
}

function ec_tg_is_admin(string $chat): bool
{
    $a = ec_tg_settings()['admin_chat'];
    return $a !== '' && $a === $chat;
}

/** Ağır işler (yapay zekâ, fotoğraf indirme) cevaptan sonra yapılsın: Telegram beklemesin */
function ec_tg_defer(callable $job): void
{
    $GLOBALS['ec_tg_jobs'][] = $job;
}

add_action('shutdown', function () {
    if (empty($GLOBALS['ec_tg_jobs'])) {
        return;
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    ignore_user_abort(true);
    @set_time_limit(300);
    while ($job = array_shift($GLOBALS['ec_tg_jobs'])) {
        $job();
    }
});

function ec_tg_handle_update(array $u): void
{
    global $wpdb;
    if (!empty($u['callback_query'])) {
        ec_tg_handle_callback($u['callback_query']);
        return;
    }
    $m = $u['message'] ?? $u['edited_message'] ?? null;
    if (!$m || empty($m['chat']['id']) || ($m['chat']['type'] ?? '') !== 'private') {
        return;
    }
    $chat = (string) $m['chat']['id'];
    $GLOBALS['ec_tg_cur_chat'] = $chat;
    $text = trim((string) ($m['text'] ?? $m['caption'] ?? ''));
    $agent = ec_tg_agent_by_chat($chat);

    // Eşleştirme
    if (preg_match('~^/start(?:\s+([A-Za-z0-9]{6,20}))?~', $text, $mm)) {
        if (!empty($mm[1]) && function_exists('ec_pm_tg_link') && ec_pm_tg_link($chat, strtoupper($mm[1]))) {
            return; // Mülk Yönetimi: temizlikçi / tamirci / ev sahibi bağlantısı
        }
        if (!empty($mm[1])) {
            ec_tg_link($chat, strtoupper($mm[1]), $m['from'] ?? []);
            return;
        }
        ec_tg_send($chat, $agent ? ec_tg_help($agent) : "Merhaba! 👋\nBu bot, " . get_bloginfo('name') . " üyelerinin Telegram'dan ilan vermesi içindir.\n\nHesabınızı bağlamak için siteye giriş yapın: <b>Panelim → Telegram → Telegram'ı bağla</b>.\n" . ec_url_section('panel', 'tr'));
        return;
    }

    // Yönetici: red sebebi bekleniyor mu?
    if (function_exists('ec_tg_lang_command') && ec_tg_lang_command($chat, $text)) {
        return;
    }
    if (ec_tg_is_admin($chat) && ($lid = get_transient('ec_tg_reject_' . $chat))) {
        delete_transient('ec_tg_reject_' . $chat);
        $reason = $text === '/atla' ? '' : $text;
        ec_review_listing((int) $lid, 'reject', $reason);
        ec_tg_send($chat, "❌ #$lid reddedildi." . ($reason ? "\nSebep: " . ec_tg_esc($reason) : ''));
        return;
    }
    if (ec_tg_is_admin($chat) && $text === '/bekleyen') {
        ec_tg_admin_pending($chat);
        return;
    }
    if (function_exists('ec_tga_command') && ec_tga_command($chat, $text)) {
        return;
    }

    if (!$agent && function_exists('ec_pm_tg_person_text') && ec_pm_tg_person_text($chat)) {
        return;
    }
    if (!$agent) {
        ec_tg_send($chat, "Bu sohbet bir üyeliğe bağlı değil.\nSiteye giriş yapıp <b>Panelim → Telegram → Telegram'ı bağla</b> düğmesine basın.\n" . ec_url_section('panel', 'tr'));
        return;
    }
    if ($agent['status'] === 'suspended') {
        ec_tg_send($chat, 'Hesabınız askıya alınmış. Lütfen site yönetimiyle iletişime geçin.');
        return;
    }
    if (preg_match('~^/hitap(?:@\S+)?\s*(.*)$~su', $text, $hm)) {
        $hv = trim(wp_strip_all_tags($hm[1]));
        if ($hv === '') {
            ec_tg_send($chat, "Size nasıl hitap edeyim? Örnek: <i>/hitap Aylin Hanım</i> ya da <i>/hitap Ahmet Bey</i>.\nŞu an: <b>" . ec_tg_esc(ec_tg_hitap($agent)) . "</b>");
        } else {
            update_option('ec_tg_hitap_' . (int) $agent['id'], mb_substr($hv, 0, 40), false);
            ec_tg_send($chat, '👍 Bundan sonra size <b>' . ec_tg_esc(mb_substr($hv, 0, 40)) . '</b> diye hitap edeceğim.');
        }
        return;
    }
    ec_tg_daily_hello($chat, $agent);

    // Sesli mesaj (ya da ses dosyası): yazıya çevrilir, sonra yazılı mesaj gibi işlenir
    if ($text === '' && (!empty($m['voice']) || !empty($m['audio']))) {
        $v = $m['voice'] ?? $m['audio'];
        if ((int) ($v['duration'] ?? 0) > EC_TG_VOICE_MAX) {
            ec_tg_send($chat, '🎙 Sesli mesaj en fazla ' . (EC_TG_VOICE_MAX / 60) . ' dakika olabilir. Lütfen bölerek gönderin.');
            return;
        }
        if (!empty($v['file_size']) && (int) $v['file_size'] > 15 * MB_IN_BYTES) {
            ec_tg_send($chat, '🎙 Ses dosyası çok büyük. Lütfen daha kısa bir kayıt gönderin.');
            return;
        }
        ec_tg_api('sendChatAction', ['chat_id' => $chat, 'action' => 'typing'], false);
        ec_tg_defer(function () use ($u, $m, $chat, $v) {
            $t = ec_tg_transcribe((string) $v['file_id']);
            if (is_wp_error($t)) {
                ec_tg_send($chat, '🎙 ' . ec_tg_esc($t->get_error_message()));
                return;
            }
            ec_tg_send($chat, '🎙 <i>Anladığım:</i> “' . ec_tg_esc($t) . '”');
            $m2 = $m;
            unset($m2['voice'], $m2['audio']);
            $m2['text'] = $t;
            ec_tg_handle_update(isset($u['edited_message']) ? ['edited_message' => $m2] : ['message' => $m2]);
        });
        return;
    }

    // Chrome eklentisi SMS kodu bekliyor mu? (101evler / hangiev doğrulama kodu)
    if (($site = get_transient('ec_sms_wait_' . $agent['id'])) && preg_match('/^\D*(\d{4,8})\D*$/', $text, $sm)) {
        set_transient('ec_sms_code_' . $agent['id'], ['code' => $sm[1], 'site' => $site, 'at' => time()], 5 * MINUTE_IN_SECONDS);
        delete_transient('ec_sms_wait_' . $agent['id']);
        ec_tg_send($chat, '✅ Kod eklentiye iletildi (' . ec_tg_esc((string) $site) . ').');
        return;
    }

    // Proje asistanı: /proje, /projeler, "proje 45: B-3 satıldı" ve açık proje oturumu (dosya + yazı)
    if (function_exists('ec_pa_tg_handle') && ec_pa_tg_handle($chat, $agent, $m, $text)) {
        return;
    }
    if ($text !== '' && function_exists('ec_pm_tg_command') && ec_pm_tg_command($chat, $agent, $text)) {
        return;
    }
    // CRM Pro: "Müşteri: …" / /musteri (yazı ya da ses), /gorevler
    if ($text !== '' && function_exists('ec_crm_tg_command') && ec_crm_tg_command($chat, $agent, $text)) {
        return;
    }

    if ($text !== '' && function_exists('ec_ref_tg_command') && ec_ref_tg_command($chat, $agent, $text)) {
        return;
    }

    switch (strtolower(strtok($text, ' @') ?: '')) {
        case '/yardim':
        case '/help':
            ec_tg_send($chat, ec_tg_help($agent));
            return;
        case '/bilgi':
        case '/rehber':
        case '/info':
            ec_tg_send($chat, ec_tg_ilan_rehberi());
            return;
        case '/yeni':
        case '/new':
        case '/iptal':
        case '/cancel':
            ec_tg_cancel_open($chat);
            ec_tg_send($chat, in_array(strtolower(strtok($text, ' @')), ['/yeni', '/new'], true) ? "🆕 Yeni ilan için fotoğrafları ve metni gönderin.\n\n" . ec_tg_ilan_rehberi() : '🗑 Açık taslak silindi.');
            return;
        case '/ilanlarim':
        case '/listings':
        case '/duzenle':
        case '/edit':
            if (preg_match('~^/(?:duzenle|edit)\s+#?(\d+)~i', $text, $em)) {
                ec_tg_edit_start($chat, $agent, (int) $em[1]);
            } else {
                ec_tg_my_listings($chat, $agent);
            }
            return;
    }

    // Mesajda ilan numarası varsa ("11017 nolu ilanın fiyatı 270.000 oldu", "#11017 …", sesli de): o ilanı düzenlemeye aç ve değişikliği uygula
    if ($text !== '' && $text[0] !== '/' && function_exists('ec_la_ref_id') && ($ref = ec_la_ref_id($text))) {
        $openSql = 'SELECT * FROM ' . ec_table('tg_drafts') . " WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing') ORDER BY id DESC LIMIT 1";
        $open = $wpdb->get_row($wpdb->prepare($openSql, $chat), ARRAY_A);
        $same = $open && !empty(ec_tg_j($open['data'])['existing']) && (int) $open['listing_id'] === $ref;
        if (!$same) {
            ec_tg_edit_start($chat, $agent, $ref, true);
            $open = $wpdb->get_row($wpdb->prepare($openSql, $chat), ARRAY_A);
            if (!$open || empty(ec_tg_j($open['data'])['existing']) || (int) $open['listing_id'] !== $ref) {
                return; // sebebi ec_tg_edit_start bildirdi (size ait değil, yarım taslak, ofis…)
            }
        }
        if ($open['state'] === 'processing') {
            ec_tg_send($chat, '⏳ Önceki değişiklik uygulanıyor, birkaç saniye sonra tekrar gönderin.');
            return;
        }
        if ($kmt = ec_la_komut($text)) { // "11017 nolu ilanı tamamen sil / yayından kaldır": yapay zekâya gitmez, onay düğmesi çıkar
            ec_tg_edit_callback($open, $kmt === 'delete' ? 'sil' : 'del', '', fn() => null);
            return;
        }
        ec_tg_send($chat, "✏️ #$ref: değişiklik hazırlanıyor, onayınıza sunacağım…");
        $oid = (int) $open['id'];
        ec_tg_defer(fn() => ec_tg_correct($oid, $text));
        return;
    }

    if (!ec_member_can($agent, 'telegram')) {
        ec_tg_send($chat, '🔒 Telegram’dan ilan verme paketinizde yok ya da süresi doldu. Site yönetimiyle iletişime geçin.');
        return;
    }
    $d = ec_tg_draft_open($chat, (int) $agent['id']);
    if ($d['state'] === 'processing') {
        ec_tg_send($chat, '⏳ İlanınız hazırlanıyor, birkaç saniye içinde önizleme gelecek.');
        return;
    }
    if (in_array($d['state'], ['preview', 'editing'], true)) {
        $ddata = ec_tg_j($d['data']);
        if ($text !== '' && !empty($ddata['existing']) && function_exists('ec_la_komut') && ($kmt = ec_la_komut($text))) {
            ec_tg_edit_callback($d, $kmt === 'delete' ? 'sil' : 'del', '', fn() => null); // düzenlenen ilan için numarasız komut
            return;
        }
        if (!empty($ddata['awaiting_doc']) && (!empty($m['photo']) || !empty($m['document'])) && function_exists('ec_verify_submit')) {
            unset($ddata['awaiting_doc']);
            ec_tg_draft_save((int) $d['id'], ['data' => $ddata]);
            $fid = !empty($m['photo']) ? (end($m['photo'])['file_id'] ?? '') : ($m['document']['file_id'] ?? '');
            ec_tg_defer(function () use ($d, $chat, $fid) {
                $tmp = ec_tg_download($fid);
                $res = is_wp_error($tmp) ? $tmp : ec_verify_submit((int) $d['listing_id'], (int) $d['agent_id'], $tmp, 'tapu');
                if (!is_wp_error($tmp)) {
                    @unlink($tmp);
                }
                ec_tg_send($chat, is_wp_error($res) ? '⚠️ ' . ec_tg_esc($res->get_error_message()) : '📄 Belge alındı. İnceleme sonucunu buradan bildireceğiz.');
            });
            return;
        }
        if (!empty($m['photo']) || !empty($m['document'])) {
            ec_tg_collect_photo($d, $m);
            $d = ec_tg_draft_get((int) $d['id']);
            ec_tg_defer(function () use ($d, $chat) {
                ec_tg_sync_photos($d);
                ec_tg_send($chat, '📷 Fotoğraf ilana eklendi.');
            });
            return;
        }
        if ($text !== '') {
            ec_tg_send($chat, !empty($ddata['existing']) ? '✏️ Değişiklik hazırlanıyor, onayınıza sunacağım…' : '✏️ Düzeltme uygulanıyor…');
            ec_tg_defer(fn() => ec_tg_correct((int) $d['id'], $text));
        }
        return;
    }

    // Toplama
    $texts = ec_tg_j($d['texts']);
    if ($text !== '' && $text[0] !== '/') {
        $texts[] = $text;
    }
    ec_tg_draft_save((int) $d['id'], ['texts' => $texts]);
    if (!empty($m['photo']) || !empty($m['document'])) {
        ec_tg_collect_photo($d, $m);
    }
    $d = ec_tg_draft_get((int) $d['id']);
    // Albümler (media_group) tek seferde birkaç güncelleme olarak gelir: durum mesajını bir kez güncelle
    $gk = 'ec_tg_grp_' . ($m['media_group_id'] ?? 'x' . $m['message_id']);
    if (empty($m['media_group_id']) || !get_transient($gk)) {
        set_transient($gk, 1, 20);
        ec_tg_status($d);
    }
    // 45 sn yeni mesaj gelmezse kendiliğinden hazırla (metin ve en az 1 fotoğraf varsa)
    wp_clear_scheduled_hook('ec_tg_auto', [(int) $d['id']]);
    wp_schedule_single_event(time() + 45, 'ec_tg_auto', [(int) $d['id']]);
}

/** Uzun tanışma mesajı: yalnızca hesap ilk bağlandığında bir kez */
function ec_tg_welcome(array $agent): string
{
    return "Merhaba <b>" . ec_tg_esc(ec_tg_hitap($agent)) . "</b> 👋 Ben AdaCasa ilan asistanınızım. Siz bana görselleri gönderin, portföyünüzün özelliklerini yazın veya sesli mesaj atın; sizin için ilanınızı 1 dakika içinde hazırlar, onayınıza sunarım.";
}

/** Hitap: üyenin /hitap ile seçtiği (ör. "Aylin Hanım"), yoksa hesaptaki ad */
function ec_tg_hitap(array $agent): string
{
    $h = trim((string) get_option('ec_tg_hitap_' . (int) $agent['id'], ''));
    return $h !== '' ? $h : (string) $agent['name'];
}

/** Günün ilk işleminde kısa selam (saate göre); aynı gün bir daha gönderilmez */
function ec_tg_daily_hello(string $chat, array $agent): void
{
    $tz = wp_timezone();
    $today = wp_date('Y-m-d', null, $tz);
    $key = 'ec_tg_selam_' . (int) $agent['id'];
    if (get_option($key) === $today) {
        return;
    }
    update_option($key, $today, false);
    $h = (int) wp_date('G', null, $tz);
    $n = '<b>' . ec_tg_esc(ec_tg_hitap($agent)) . '</b>';
    $msg = $h >= 5 && $h < 11 ? "Günaydın $n ☀️ Umarım gününüz güzel geçer."
        : ($h >= 11 && $h < 17 ? "Merhaba $n 👋 Umarım gününüz güzel geçiyordur."
        : ($h >= 17 && $h < 22 ? "İyi akşamlar $n 🌇 Umarım gününüz güzel geçmiştir."
        : "İyi geceler $n 🌙 Geç saatte de buradayım, buyurun."));
    ec_tg_send($chat, $msg);
}

function ec_tg_help(array $agent): string
{
    return "📸 İlan vermek için fotoğrafları ve ilan metnini gönderin (sırası önemli değil).\n"
        . "🎙 İsterseniz metni yazmak yerine <b>sesli mesaj</b> gönderin; yazıya çevrilip aynı şekilde işlenir (düzeltmeler de sesle olur).\n"
        . "🪄 Sonra <b>İlanı hazırla</b>'ya basın: yapay zekâ bilgileri çıkarır, Türkçe, İngilizce, Rusça, Almanca ve Arapçaya çevirir.\n"
        . "✅ Önizlemeyi kontrol edip <b>Yayınla</b> ya da <b>Düzelt</b> deyin.\n\n"
        . "🧩 İlanlarınızı diğer ilan sitelerine aktarmak için Chrome eklentisi: " . EC_EXT_STORE_URL . "\n\n"
        . "✏️ İlan numarasıyla yazmanız ya da söylemeniz yeterli, ör. <i>11017 nolu ilanın fiyatı 270.000 sterlin oldu</i>; değişiklik <b>✅ Onayla</b> dediğinizde kaydedilir.\n"
        . "✏️ Yayındaki bir ilanı değiştirmek, bilgi eklemek, fotoğraf eklemek/silmek ya da ilanı kaldırmak için /ilanlarim yazıp ilanın düğmesine basın (ya da <i>/duzenle 123</i>).\n\n"
        . "Komutlar:\n/yeni – yeni ilana başla\n/iptal – açık taslağı ya da düzenlemeyi kapat\n/ilanlarim – son ilanlarım ve düzenleme\n/duzenle 123 – 123 numaralı ilanı düzenle\n/bilgi – ilan için gerekli ve önerilen bilgiler\n/hitap Aylin Hanım – size nasıl hitap edeyim\n/dil – bot dili (Türkçe, English, Русский, Deutsch, العربية)\n/davet – meslektaşınızı davet edin (iki tarafa puan)\n/yardim – bu mesaj"
        . "\n\n👤 <b>Müşteri takibi (CRM Pro):</b> <i>Müşteri: Ahmet Yılmaz 0533…, Girne’de 2+1 satılık arıyor, bütçe 150 bin £, yarın 11’de ara</i> yazın ya da sesli söyleyin; müşteri kaydedilir, görev kurulur, uygun ilanlar bulunur.\n/gorevler – bugünkü görevler ve aranmayan müşteriler"
        . (function_exists('ec_pa_can') && ec_pa_can($agent) ? "\n\n🏗 <b>Projeler:</b> /proje yazıp broşür (PDF), fiyat/stok listesi (Excel ya da fotoğrafı) ve görselleri gönderin; proje 5 dilde taslak olarak hazırlanır.\n/projeler – projelerim ve güncelleme\n<i>proje 45: B blok 3 satıldı, kaba inşaat bitti</i> – daire listesini ve inşaat günlüğünü günceller" : '')
        . (!empty($agent['telegram_chat_id']) && ec_tg_is_admin((string) $agent['telegram_chat_id']) ? "\n\n🛠 Yönetici: /yonetim yazın (tüm ilanlar ve üyeler)." : '');
}

/** İlan verirken gerekli (zorunlu) ve önerilen bilgiler: bağlanınca, /yeni ve /bilgi ile gönderilir */
function ec_tg_ilan_rehberi(): string
{
    return "📋 <b>İlan için gerekli bilgiler</b>\n"
        . "Bunlar olmadan ilan yayınlanamaz:\n"
        . "• İlan türü: satılık / kiralık / günlük kiralık\n"
        . "• Emlak tipi: konut / arsa / ticari\n"
        . "• Şehir (Girne, Lefkoşa, Gazimağusa, İskele, Güzelyurt, Lefke)\n"
        . "• Fiyat ve para birimi (sterlin, euro, dolar, TL)\n"
        . "• Satılıkta: tapu türü (Türk koçan, eşdeğer, tahsis…)\n"
        . "• Kiralıkta: kira ödeme dönemi (aylık / 6 aylık peşin / yıllık peşin)\n"
        . "• Günlük kiralıkta: minimum konaklama (1, 3, 5 gece ya da 1 hafta)\n\n"
        . "💡 <b>Bunları da eklerseniz müşterinize daha net bilgi verirsiniz</b> (ilan aramalarda da daha çok çıkar):\n"
        . "• Konut tipi (daire, villa, ikiz villa, penthouse…) ve bölge / köy\n"
        . "• m², oda sayısı (ör. 2+1), banyo sayısı\n"
        . "• Kat ve binanın kat sayısı, yapım yılı\n"
        . "• Eşyalı / eşyasız\n"
        . "• Aidat (yok / kiraya dahil / aylık tutar)\n"
        . "• Özellikler: havuz, deniz/dağ manzarası, otopark, klima, asansör, bahçe, site içinde…\n"
        . "• Satılıkta: KDV, trafo, ödeme planı / taksit\n"
        . "• Kiralıkta: depozito, komisyon\n"
        . "• Arsada: imar oranı, kat izni, kat karşılığı, yol / elektrik / su\n"
        . "• En az 5–6 net fotoğraf (ilk fotoğraf kapak olur)\n\n"
        . "✍️ Örnek: <i>Girne Alsancak'ta satılık 2+1 daire, 85 m², 2. kat, site içinde ortak havuz, eşyalı, Türk koçan, aidat aylık 40 sterlin, fiyat 145.000 sterlin.</i>\n\n"
        . "Bu listeyi tekrar görmek için: /bilgi";
}

function ec_tg_link(string $chat, string $code, array $from): void
{
    global $wpdb;
    $t = ec_table('agents');
    $a = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE telegram_link_code = %s AND telegram_link_expires > UTC_TIMESTAMP()", $code), ARRAY_A);
    if (!$a) {
        ec_tg_send($chat, '⛔ Kod geçersiz ya da süresi dolmuş (10 dakika). Panelim → Telegram ekranından yeni kod alın.');
        return;
    }
    // Bu sohbet başka üyeye bağlıysa çöz
    $wpdb->query($wpdb->prepare("UPDATE $t SET telegram_chat_id = NULL WHERE telegram_chat_id = %s AND id <> %d", $chat, $a['id']));
    $wpdb->update($t, [
        'telegram_chat_id' => $chat,
        'telegram_username' => isset($from['username']) ? mb_substr((string) $from['username'], 0, 64) : null,
        'telegram_link_code' => null,
        'telegram_link_expires' => null,
        'telegram_opt_in' => 1,
        'updated_at' => ec_now(),
    ], ['id' => $a['id']]);
    $ag = ec_agent((int) $a['id']);
    if (function_exists('ec_tg_lang_on_link')) {
        ec_tg_lang_on_link($chat, (int) $a['id'], $from);
    }
    update_option('ec_tg_selam_' . (int) $a['id'], wp_date('Y-m-d', null, wp_timezone()), false); // bugün tekrar selam yok
    ec_tg_send($chat, "✅ Hesabınız bağlandı.\n\n" . ec_tg_welcome($ag) . "\n\n" . ec_tg_help($ag));
    ec_tg_send($chat, ec_tg_ilan_rehberi());
}

function ec_tg_cancel_open(string $chat): void
{
    global $wpdb;
    $t = ec_table('tg_drafts');
    foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing')", $chat), ARRAY_A) as $d) {
        ec_tg_cancel($d);
    }
}

function ec_tg_cancel(array $d): void
{
    global $wpdb;
    // Yayına gönderilmemiş taslak ilanı sil (mevcut ilan düzenlemesinde ilana dokunulmaz)
    if (empty(ec_tg_j($d['data'])['existing']) && $d['listing_id'] && ($row = ec_listing_row((int) $d['listing_id'])) && $row['status'] === 'draft' && $row['source'] === 'telegram') {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('photos') . ' WHERE listing_id = %d', $row['id'])) as $pid) {
            ec_photo_delete((int) $row['id'], (int) $pid);
        }
        $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $row['id']]);
        $wpdb->delete(ec_table('listings'), ['id' => $row['id']]);
    }
    ec_tg_draft_save((int) $d['id'], ['state' => 'cancelled']);
    wp_clear_scheduled_hook('ec_tg_auto', [(int) $d['id']]);
}

function ec_tg_collect_photo(array $d, array $m): void
{
    $photos = ec_tg_j($d['photos']);
    $fid = null;
    if (!empty($m['photo'])) {
        $big = end($m['photo']); // en büyük boyut en sonda
        $fid = $big['file_id'] ?? null;
    } elseif (!empty($m['document']) && str_starts_with((string) ($m['document']['mime_type'] ?? ''), 'image/')) {
        $fid = $m['document']['file_id'];
    }
    if ($fid && count($photos) < EC_PHOTO_MAX + EC_PANO_MAX) {
        $photos[] = ['file_id' => $fid, 'done' => false];
        ec_tg_draft_save((int) $d['id'], ['photos' => $photos]);
    }
    // 360° fotoğraf "fotoğraf" olarak gönderildiyse Telegram 1280 px'e sıkıştırır: dosya olarak göndermesini söyle
    if (!empty($m['photo'])) {
        $big = end($m['photo']);
        if (!empty($big['width']) && !empty($big['height']) && abs($big['width'] / $big['height'] - 2) < 0.06) {
            ec_tg_send($d['chat_id'], "🌐 360° fotoğraf algıladım. Telegram fotoğrafları küçülttüğü için 360° görüntü bulanık olur.\nEn iyi sonuç için 360° fotoğrafı <b>📎 → Dosya</b> olarak gönderin.");
        }
    }
}

/** Telegram dosyasını geçici dosyaya indirir. @return string|WP_Error */
/** Sesli mesajın en uzun süresi (saniye) */
const EC_TG_VOICE_MAX = 180;

/**
 * Telegram sesli mesajını yazıya çevirir: Cloudflare Workers AI Whisper (Emlak → Ayarlar → Cloudflare hesabı).
 * Dil kendiliğinden algılanır (Türkçe, İngilizce, Rusça …). @return string|WP_Error
 */
function ec_tg_transcribe(string $fileId)
{
    $cf = (array) get_option('ec_cloudflare', []);
    if (empty($cf['account']) || empty($cf['token'])) {
        return new WP_Error('ec_voice', 'Sesli mesaj şu an kullanılamıyor. Lütfen yazarak gönderin.');
    }
    $tmp = ec_tg_download($fileId);
    if (is_wp_error($tmp)) {
        return new WP_Error('ec_voice', 'Ses dosyası alınamadı. Lütfen tekrar gönderin.');
    }
    $audio = (string) file_get_contents($tmp);
    @unlink($tmp);
    $res = wp_remote_post('https://api.cloudflare.com/client/v4/accounts/' . rawurlencode($cf['account']) . '/ai/run/@cf/openai/whisper-large-v3-turbo', [
        'timeout' => 90,
        'headers' => ['Authorization' => 'Bearer ' . $cf['token'], 'Content-Type' => 'application/json'],
        'body' => wp_json_encode(['audio' => base64_encode($audio), 'task' => 'transcribe', 'vad_filter' => true]),
    ]);
    $j = is_wp_error($res) ? null : json_decode((string) wp_remote_retrieve_body($res), true);
    if (empty($j['success'])) {
        if (function_exists('ec_notify_admin')) {
            ec_notify_admin('⚠️ Sesli mesaj yazıya çevrilemedi: ' . (is_wp_error($res) ? $res->get_error_message() : wp_remote_retrieve_response_code($res) . ' ' . substr((string) wp_remote_retrieve_body($res), 0, 200)), '', false);
        }
        return new WP_Error('ec_voice', 'Sesli mesaj şu an yazıya çevrilemedi. Lütfen yazarak gönderin.');
    }
    $text = trim(preg_replace('/\s+/u', ' ', (string) ($j['result']['text'] ?? '')));
    // Whisper sessizlikte bilinen "hayalet" altyazı cümleleri üretebilir
    $ghost = '/^(altyaz[ıi].{0,20}|abone ol.{0,30}|izlediğiniz için teşekkürler.?|thank you( for watching)?.?|thanks for watching.?|subtitles by.{0,40}|продолжение следует.{0,5}|субтитры.{0,40})$/iu';
    if ($text === '' || preg_match($ghost, $text) || (float) ($j['result']['transcription_info']['duration_after_vad'] ?? 1) <= 0.2) {
        return new WP_Error('ec_voice', 'Sesli mesajda konuşma anlaşılamadı. Lütfen daha yakından ve sessiz bir yerde tekrar deneyin.');
    }
    return $text;
}

function ec_tg_download(string $fileId)
{
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $f = ec_tg_api('getFile', ['file_id' => $fileId]);
    if (is_wp_error($f) || empty($f['file_path'])) {
        return new WP_Error('ec_tg_file', 'Dosya Telegram\'dan alınamadı');
    }
    return download_url('https://api.telegram.org/file/bot' . ec_tg_settings()['token'] . '/' . $f['file_path'], 60);
}

/** Telegram'daki fotoğrafları indirip ilana ekler (eklenmemiş olanları) */
function ec_tg_sync_photos(array $d): void
{
    if (!$d['listing_id']) {
        return;
    }
    $s = ec_tg_settings();
    $photos = ec_tg_j($d['photos']);
    require_once ABSPATH . 'wp-admin/includes/file.php';
    foreach ($photos as $i => $p) {
        if (!empty($p['done'])) {
            continue;
        }
        $f = ec_tg_api('getFile', ['file_id' => $p['file_id']]);
        if (is_wp_error($f) || empty($f['file_path'])) {
            continue;
        }
        $tmp = download_url('https://api.telegram.org/file/bot' . $s['token'] . '/' . $f['file_path'], 60);
        if (is_wp_error($tmp)) {
            continue;
        }
        $sz = @getimagesize($tmp);
        if ($sz && ec_is_pano_size((int) $sz[0], (int) $sz[1])) {
            $r = ec_pano_add((int) $d['listing_id'], $tmp); // 2:1 oran: 360° fotoğraf
            $photos[$i]['pano'] = true;
        } else {
            $r = ec_photo_add((int) $d['listing_id'], $tmp);
        }
        @unlink($tmp);
        $photos[$i]['done'] = !is_wp_error($r);
    }
    ec_tg_draft_save((int) $d['id'], ['photos' => $photos]);
}

/* ---------------- İlanı hazırlama ve önizleme ---------------- */

add_action('ec_tg_auto', function ($id) {
    $d = ec_tg_draft_get((int) $id);
    if ($d && $d['state'] === 'collecting' && ec_tg_j($d['texts']) && ec_tg_j($d['photos']) && strtotime($d['updated_at'] . ' UTC') <= time() - 40) {
        ec_tg_prepare((int) $id);
    }
});

function ec_tg_prepare(int $id): void
{
    $d = ec_tg_draft_get($id);
    if (!$d || $d['state'] !== 'collecting') {
        return;
    }
    $chat = $d['chat_id'];
    $texts = ec_tg_j($d['texts']);
    if (!$texts) {
        ec_tg_send($chat, '✍️ Önce ilan metnini yazın (tür, şehir, fiyat, m², oda, tapu türü…).');
        return;
    }
    ec_tg_draft_save($id, ['state' => 'processing']);
    $agent = ec_agent((int) $d['agent_id']);
    $ai = ec_ai_extract(implode("\n\n", $texts));
    if (is_wp_error($ai)) {
        ec_tg_draft_save($id, ['state' => 'collecting', 'error' => mb_substr($ai->get_error_message(), 0, 255)]);
        ec_tg_send($chat, '⚠️ ' . ec_tg_esc($ai->get_error_message()) . "\n\nTekrar denemek için <b>İlanı hazırla</b>'ya basın.", [[['text' => '🔁 Tekrar dene', 'callback_data' => 'prep:' . $id]]]);
        return;
    }
    $in = ec_tg_ai_to_listing($ai);
    $in['status'] = 'draft';
    $lid = ec_listing_create($in, (int) $agent['id'], 'telegram');
    if (is_wp_error($lid)) {
        // Zorunlu alanlar (fiyat/şehir/tip) eksik: veriyi sakla, eksikleri sor
        $data = ec_tg_j($d['data']);
        $data['ai'] = $ai;
        ec_tg_draft_save($id, ['state' => 'editing', 'data' => $data]);
        $f = array_keys((array) ($lid->get_error_data()['fields'] ?? []));
        ec_tg_send($chat, "🤔 Bazı zorunlu bilgileri bulamadım: <b>" . ec_tg_esc(implode(', ', array_map('ec_tg_field_name', $f))) . "</b>\nLütfen bunları yazın, ilanı tamamlayayım.");
        return;
    }
    $data = ec_tg_j($d['data']);
    $data['ai'] = $ai;
    ec_tg_draft_save($id, ['state' => 'preview', 'listing_id' => $lid, 'data' => $data, 'error' => null]);
    ec_tg_sync_photos(ec_tg_draft_get($id));
    ec_tg_preview($id);
    ec_tg_fee_ask($id);
    if (function_exists('ec_stage_offer')) {
        ec_stage_offer($id); // boş oda varsa "eşyalı hâlini de gösterelim mi?"
    }
}

/** Yapay zekâ çıktısından ilan alanları (boş olanlar atlanır) */
function ec_tg_ai_to_listing(array $ai): array
{
    $in = [];
    foreach (['mode', 'ptype', 'subtype', 'city', 'district', 'price', 'currency', 'area_m2', 'rooms', 'baths', 'deed_type', 'furnished', 'vat_paid', 'transformer_paid', 'floor', 'total_floors', 'year_built', 'sea_distance_m', 'payment_plan', 'features', 'i18n'] as $k) {
        if (array_key_exists($k, $ai) && $ai[$k] !== null && $ai[$k] !== []) {
            $in[$k] = $ai[$k];
        }
    }
    // Kiralık koşulları: 0 / -1 / '' = belirtilmemiş (yapay zekâ şeması)
    if (($ai['mode'] ?? '') === 'rent') {
        if (!empty($ai['rent_term'])) {
            $in['rent_term'] = (int) $ai['rent_term'];
        }
        if (isset($ai['deposit_months']) && (float) $ai['deposit_months'] >= 0) {
            $in['deposit_months'] = (float) $ai['deposit_months'];
        }
        if (!empty($ai['commission'])) {
            $in['commission'] = $ai['commission'];
            $in['commission_amount'] = $ai['commission'] === 'fixed' && !empty($ai['commission_amount']) ? (float) $ai['commission_amount'] : null;
        }
    }
    if (($ai['ptype'] ?? '') === 'arsa') {
        if (!empty($ai['zoning_ratio'])) {
            $in['zoning_ratio'] = (float) $ai['zoning_ratio'];
        }
        if (!empty($ai['floor_permit'])) {
            $in['floor_permit'] = (int) $ai['floor_permit'];
        }
    }
    if (($ai['mode'] ?? '') === 'daily' && !empty($ai['min_nights'])) {
        $in['min_nights'] = (int) $ai['min_nights'];
    }
    if (in_array($ai['mode'] ?? '', ['sale', 'rent'], true) && !empty($ai['fee_type'])) {
        $in['fee_type'] = $ai['fee_type'];
        $in['fee_amount'] = $ai['fee_type'] === 'amount' && !empty($ai['fee_amount']) ? (float) $ai['fee_amount'] : null;
    }
    return $in;
}

function ec_tg_field_name(string $f): string
{
    return ['mode' => 'ilan türü (satılık/kiralık)', 'ptype' => 'emlak tipi', 'city' => 'şehir', 'price' => 'fiyat', 'i18n' => 'başlık', 'deed_type' => 'tapu türü', 'rent_term' => 'kira ödeme dönemi (aylık / 6 aylık / yıllık)', 'min_nights' => 'minimum konaklama (1, 3, 5 gece ya da 1 hafta)'][$f] ?? $f;
}

function ec_tg_preview(int $id): void
{
    $d = ec_tg_draft_get($id);
    $row = $d && $d['listing_id'] ? ec_listing_row((int) $d['listing_id']) : null;
    if (!$row) {
        return;
    }
    $it = ec_listings_present([$row], 'tr', true)[0];
    $ai = ec_tg_j($d['data'])['ai'] ?? [];
    $sym = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'][$it['currency']] ?? '';
    $lines = [
        '📝 <b>Önizleme</b> · #' . $it['id'],
        '',
        '<b>' . ec_tg_esc($it['title']) . '</b>',
        ec_tg_esc(implode(' · ', array_filter([['sale' => 'Satılık', 'rent' => 'Kiralık', 'daily' => 'Günlük kiralık'][$it['mode']], $it['subtype_name'], trim(($it['district'] ? $it['district'] . ', ' : '') . $it['city_name'])]))),
        '💰 ' . $sym . number_format($it['price'], 0, ',', '.') . ($it['mode'] === 'rent' ? ' / ay' : ($it['mode'] === 'daily' ? ' / gece' : '')),
        ec_tg_esc(implode(' · ', array_filter([$it['area_m2'] ? $it['area_m2'] . ' m²' : null, $it['rooms'], $it['baths'] ? $it['baths'] . ' banyo' : null]))),
    ];
    if ($it['mode'] === 'sale') {
        $lines[] = '📜 Tapu: ' . ec_tg_esc($it['deed_name'] ?: '— (belirtilmemiş)');
        $lines[] = '🏢 Aidat: ' . ec_tg_esc($it['fee_type'] ? ($it['fee_type'] === 'amount' && $it['fee_amount'] ? $sym . number_format($it['fee_amount'], 0, ',', '.') . ' / ay' : ec_fee_options()[$it['fee_type']]['tr']) : '— (belirtilmemiş)');
    }
    if ($it['ptype'] === 'arsa') {
        $lines[] = ec_tg_esc('🏗 İmar: ' . ($it['zoning_ratio'] ? '%' . rtrim(rtrim(number_format($it['zoning_ratio'], 1, ',', ''), '0'), ',') : '—') . ' · Kat izni: ' . ($it['floor_permit'] ? $it['floor_permit'] . ' kat' : '—'));
    }
    if ($it['mode'] === 'daily') {
        $lines[] = '🛏 Minimum konaklama: ' . ec_tg_esc($it['min_nights'] ? ec_min_stay_options()[$it['min_nights']]['tr'] : '— (belirtilmemiş, zorunlu)');
    }
    if ($it['mode'] === 'rent') {
        $lines[] = '🗓 Ödeme: ' . ec_tg_esc($it['rent_term'] ? ec_rent_terms()[$it['rent_term']]['tr'] : '— (belirtilmemiş, zorunlu)');
        $dep = $it['deposit_months'] === null ? '—' : ec_i18n_pick(ec_deposit_options()[(string) (int) $it['deposit_months']] ?? ['tr' => $it['deposit_months'] . ' kira'], 'tr');
        $com = $it['commission'] ? ($it['commission'] === 'fixed' && $it['commission_amount'] ? $sym . number_format($it['commission_amount'], 0, ',', '.') : ec_commission_options()[$it['commission']]['tr']) : '—';
        $fee = $it['fee_type'] ? ($it['fee_type'] === 'amount' && $it['fee_amount'] ? $sym . number_format($it['fee_amount'], 0, ',', '.') . ' / ay' : ec_fee_options()[$it['fee_type']]['tr']) : '—';
        $lines[] = ec_tg_esc('🔐 Depozito: ' . $dep . ' · 🤝 Komisyon: ' . $com . ' · 🏢 Aidat: ' . $fee);
    }
    if ($it['feature_names']) {
        $lines[] = '✨ ' . ec_tg_esc(implode(', ', array_slice($it['feature_names'], 0, 10)));
    }
    $lines[] = '📷 ' . count($it['photos']) . ' fotoğraf' . ($it['pano_count'] ? ' · 360° ' . $it['pano_count'] : '') . ' · 🌐 ' . strtoupper(implode(' / ', array_keys($it['translations'])));
    $dups = function_exists('ec_dup_check_listing') ? ec_dup_check_listing((int) $it['id']) : [];
    if ($dups) {
        $lines[] = '';
        $lines[] = '⚠️ ' . ec_tg_esc(ec_dup_message($dups, 'tr'));
    }
    if (!empty($ai['missing'])) {
        $lines[] = '';
        $lines[] = '⚠️ Eksik: ' . ec_tg_esc(implode(', ', $ai['missing']));
    }
    $lines[] = '';
    $lines[] = '<i>' . ec_tg_esc(mb_substr((string) $it['description'], 0, 500)) . (mb_strlen((string) $it['description']) > 500 ? '…' : '') . '</i>';
    $panel = add_query_arg(['bolum' => 'ilan', 'id' => $it['id']], ec_url_section('panel', 'tr'));
    if (!empty(ec_tg_j($d['data'])['existing'])) {
        $st = ['draft' => '📝 Taslak', 'pending' => '🕓 Onay bekliyor', 'published' => '✅ Yayında', 'rejected' => '❌ Reddedildi', 'sold' => '🏷 Satıldı / kiralandı', 'passive' => '⏸ Yayında değil'];
        $lines[0] = '✏️ <b>Düzenleme</b> · #' . $it['id'] . ' · ' . ($st[$it['status']] ?? $it['status']);
        $kb = ec_tg_edit_keyboard($id, $it, $panel);
    } else {
        $kb = [
            [['text' => '✅ Yayınla', 'callback_data' => 'pub:' . $id], ['text' => '✏️ Düzelt', 'callback_data' => 'edit:' . $id]],
            [['text' => '🖥 Panelde aç', 'url' => $panel], ['text' => '🗑 İptal', 'callback_data' => 'cancel:' . $id]],
        ];
    }
    $text = implode("\n", $lines);
    $cover = $it['photos'][0]['large'] ?? null;
    $r = null;
    if ($cover && !str_contains($cover, '://localhost') && mb_strlen($text) <= 1000) {
        $r = ec_tg_api('sendPhoto', ['chat_id' => $d['chat_id'], 'photo' => $cover, 'caption' => $text, 'parse_mode' => 'HTML', 'reply_markup' => ['inline_keyboard' => $kb]]);
    }
    if (!$r || is_wp_error($r)) {
        $r = ec_tg_send($d['chat_id'], $text, $kb);
    }
    if (!is_wp_error($r) && !empty($r['message_id'])) {
        ec_tg_draft_save($id, ['preview_msg_id' => (int) $r['message_id']]);
    }
}

function ec_tg_correct(int $id, string $text): void
{
    $d = ec_tg_draft_get($id);
    if (!$d) {
        return;
    }
    $data = ec_tg_j($d['data']);
    $orig = implode("\n\n", ec_tg_j($d['texts']));
    if (!empty($data['existing']) && $d['listing_id'] && ($row = ec_listing_row((int) $d['listing_id']))) {
        $data['ai'] = ec_tg_listing_ai($row); // sitede ya da başka yerde değişmiş olabilir: güncel hâlinden başla
        $orig = $orig !== '' ? $orig : ($data['ai']['i18n']['tr']['description'] ?? '');
    }
    $ai = ec_ai_extract($orig, $data['ai'] ?? null, $text);
    if (is_wp_error($ai)) {
        ec_tg_send($d['chat_id'], '⚠️ ' . ec_tg_esc($ai->get_error_message()));
        return;
    }
    $texts = ec_tg_j($d['texts']);
    $texts[] = 'Düzeltme: ' . $text;
    if (!empty($data['existing']) && !empty($row)) {
        // Var olan ilan: değişiklik hemen kaydedilmez, ✅ Onayla ile kaydedilir
        $in = ec_tg_ai_to_listing($ai);
        $list = ec_la_changes($data['ai'], $in, 'tr');
        unset($data['pending'], $data['pending_list'], $data['pending_sel'], $data['pending_tok']);
        if (!$list) {
            ec_tg_draft_save($id, ['state' => 'editing', 'data' => $data, 'texts' => array_slice($texts, -20)]);
            ec_tg_send($d['chat_id'], '🤔 Mesajınızda ilanda değişecek bir şey bulamadım. Ne değişsin? Ör. <i>fiyat 270.000 sterlin</i>, <i>eşyalı</i>, <i>otopark var</i>.');
            return;
        }
        $data['pending'] = array_intersect_key($in, array_flip(array_column($list, 'k')));
        $data['pending_list'] = $list;
        $data['pending_sel'] = array_column($list, 'k');
        $data['pending_tok'] = substr(md5(uniqid('', true)), 0, 6);
        ec_tg_draft_save($id, ['state' => 'editing', 'data' => $data, 'texts' => array_slice($texts, -20)]);
        ec_tg_send($d['chat_id'], ec_tg_proposal_text((int) $d['listing_id'], $list), ec_tg_proposal_kb($id, $data));
        return;
    }
    $data['ai'] = $ai;
    $in = ec_tg_ai_to_listing($ai);
    if ($d['listing_id']) {
        $r = ec_listing_update((int) $d['listing_id'], $in);
        $lid = (int) $d['listing_id'];
    } else {
        $in['status'] = 'draft';
        $r = $lid = ec_listing_create($in, (int) $d['agent_id'], 'telegram');
    }
    if (is_wp_error($r)) {
        ec_tg_draft_save($id, ['state' => 'editing', 'data' => $data, 'texts' => $texts]);
        $f = array_keys((array) ($r->get_error_data()['fields'] ?? []));
        ec_tg_send($d['chat_id'], '🤔 Hâlâ eksik: <b>' . ec_tg_esc(implode(', ', array_map('ec_tg_field_name', $f))) . '</b>');
        return;
    }
    ec_tg_draft_save($id, ['state' => 'preview', 'listing_id' => $lid, 'data' => $data, 'texts' => $texts]);
    ec_tg_sync_photos(ec_tg_draft_get($id));
    ec_tg_preview($id);
    ec_tg_fee_ask($id);
}

/** Türkçe baş harf büyütme (i → İ) */
function ec_tg_ucfirst(string $s): string
{
    $f = mb_substr($s, 0, 1);
    return ($f === 'i' ? 'İ' : mb_strtoupper($f)) . mb_substr($s, 1);
}

/** Var olan ilan için önerilen değişikliklerin metni (eski → yeni) */
function ec_tg_proposal_text(int $lid, array $list): string
{
    $lines = [];
    foreach ($list as $c) {
        if ($c['k'] === 'i18n') {
            $lines[] = '• <b>' . ec_tg_esc(ec_tg_ucfirst($c['label'])) . ':</b> yeni metin' . (!empty($c['new_desc']) ? "\n<i>" . ec_tg_esc(mb_substr($c['new_desc'], 0, 300)) . (mb_strlen($c['new_desc']) > 300 ? '…' : '') . '</i>' : '');
            continue;
        }
        $lines[] = '• <b>' . ec_tg_esc(ec_tg_ucfirst($c['label'])) . ':</b> <s>' . ec_tg_esc((string) $c['old']) . '</s> → <b>' . ec_tg_esc((string) $c['new']) . '</b>';
    }
    return "📝 <b>#$lid için önerilen değişiklik</b>\nHenüz kaydedilmedi, kontrol edin:\n\n" . implode("\n", $lines)
        . "\n\nDoğruysa <b>✅ Onayla</b>'ya basın." . (count($list) > 1 ? ' İstemediğiniz değişikliğin üzerine basıp işaretini kaldırabilirsiniz.' : '');
}

function ec_tg_proposal_kb(int $id, array $data): array
{
    $kb = [];
    $tok = (string) ($data['pending_tok'] ?? '');
    $list = (array) ($data['pending_list'] ?? []);
    if (count($list) > 1) {
        foreach ($list as $i => $c) {
            $on = in_array($c['k'], (array) ($data['pending_sel'] ?? []), true);
            $kb[] = [['text' => ($on ? '☑️ ' : '⬜ ') . ec_tg_ucfirst($c['label']), 'callback_data' => "tq:$id:$tok:$i"]];
        }
    }
    $kb[] = [['text' => '✅ Onayla', 'callback_data' => "tq:$id:$tok:ok"], ['text' => '❌ Vazgeç', 'callback_data' => "tq:$id:$tok:no"]];
    return $kb;
}

/** Öneri düğmeleri: işaret aç/kapa, ✅ Onayla (seçilenleri kaydet), ❌ Vazgeç */
function ec_tg_proposal_callback(array $d, string $sub, callable $ack, array $q): void
{
    $chat = $d['chat_id'];
    $id = (int) $d['id'];
    $lid = (int) $d['listing_id'];
    $data = ec_tg_j($d['data']);
    $agent = ec_tg_agent_by_chat($chat);
    $row = ec_listing_row($lid);
    $msgId = (int) ($q['message']['message_id'] ?? 0);
    $closeKb = function () use ($chat, $msgId) {
        if ($msgId) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $msgId, 'reply_markup' => ['inline_keyboard' => []]], false);
        }
    };
    [$tok, $x] = array_pad(explode(':', $sub, 2), 2, '');
    if (empty($data['existing']) || empty($data['pending']) || !in_array($d['state'], ['preview', 'editing'], true) || $tok === '' || $tok !== (string) ($data['pending_tok'] ?? '')) {
        $ack('Bu öneri artık geçerli değil');
        $closeKb();
        return;
    }
    if (!$agent || !ec_tg_can_edit($chat, $agent, $row)) {
        $ack('Bu ilan size ait değil');
        return;
    }
    $list = (array) $data['pending_list'];
    if (ctype_digit($x)) {
        $k = $list[(int) $x]['k'] ?? null;
        if ($k === null) {
            $ack();
            return;
        }
        $sel = (array) ($data['pending_sel'] ?? []);
        $sel = in_array($k, $sel, true) ? array_values(array_diff($sel, [$k])) : array_merge($sel, [$k]);
        $data['pending_sel'] = $sel;
        ec_tg_draft_save($id, ['data' => $data]);
        $ack();
        if ($msgId) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $msgId, 'reply_markup' => ['inline_keyboard' => ec_tg_proposal_kb($id, $data)]], false);
        }
        return;
    }
    $keys = $x === 'ok' ? array_values(array_intersect((array) ($data['pending_sel'] ?? []), array_keys($data['pending']))) : [];
    $upd = array_intersect_key($data['pending'], array_flip($keys));
    $labels = array_map('ec_tg_ucfirst', array_column(array_filter($list, fn($c) => in_array($c['k'], $keys, true)), 'label'));
    unset($data['pending'], $data['pending_list'], $data['pending_sel'], $data['pending_tok']);
    if (!$keys) {
        ec_tg_draft_save($id, ['data' => $data]);
        $ack('Uygulanmadı');
        $closeKb();
        ec_tg_send($chat, "↩️ Değişiklik uygulanmadı, #$lid olduğu gibi kaldı. Başka bir değişiklik yazabilir ya da <b>✅ Bitti</b> diyebilirsiniz.");
        return;
    }
    $r = ec_listing_update($lid, $upd);
    if (is_wp_error($r)) {
        $f = array_keys((array) ($r->get_error_data()['fields'] ?? []));
        ec_tg_draft_save($id, ['data' => $data]);
        $ack('Kaydedilemedi');
        $closeKb();
        ec_tg_send($chat, '⚠️ Kaydedilemedi' . ($f ? ': eksik <b>' . ec_tg_esc(implode(', ', array_map('ec_tg_field_name', $f))) . '</b>' : ': ' . ec_tg_esc($r->get_error_message())));
        return;
    }
    $data['ai'] = ec_tg_listing_ai(ec_listing_row($lid));
    ec_tg_draft_save($id, ['state' => 'preview', 'data' => $data]);
    $ack('Kaydedildi');
    $closeKb();
    ec_tg_send($chat, "✅ #$lid kaydedildi: <b>" . ec_tg_esc(implode(', ', $labels)) . '</b>');
    ec_tg_preview($id);
}

/**
 * Aidat zorunlu değil; ama metinde belirtilmemişse (satılık/kiralık, arsa hariç) bir kez sorulur.
 * Yanıt vermeden de yayınlanabilir.
 */
function ec_tg_fee_ask(int $id): void
{
    $d = ec_tg_draft_get($id);
    $row = $d && $d['listing_id'] ? ec_listing_row((int) $d['listing_id']) : null;
    $data = $d ? ec_tg_j($d['data']) : [];
    // Mevcut ilanı düzenlerken ve daha önce sorulduysa yeniden sorma
    if (!$row || !empty($data['existing']) || !empty($data['fee_asked']) || !in_array($row['mode'], ['sale', 'rent'], true) || $row['ptype'] === 'arsa' || !empty($row['fee_type'])) {
        return;
    }
    $data['fee_asked'] = 1;
    ec_tg_draft_save($id, ['data' => $data]);
    $kb = [[['text' => '🚫 Aidat yok', 'callback_data' => 'fee:' . $id . ':none']]];
    if ($row['mode'] === 'rent') {
        $kb[0][] = ['text' => '🏠 Kiraya dahil', 'callback_data' => 'fee:' . $id . ':included'];
    }
    $kb[] = [['text' => '💷 Var, tutarı yazacağım', 'callback_data' => 'fee:' . $id . ':amount']];
    ec_tg_send($d['chat_id'], "🏢 Bu ilanda <b>aidat (site/bina gideri)</b> var mı? Metinde belirtilmemiş.\n\nİsterseniz boş bırakıp yayınlayabilirsiniz.", $kb);
}

function ec_tg_publish(int $id): void
{
    $d = ec_tg_draft_get($id);
    if (!$d || !$d['listing_id']) {
        return;
    }
    $agent = ec_agent((int) $d['agent_id']);
    $target = ec_listing_target_status($agent, 'published');
    $r = ec_listing_update((int) $d['listing_id'], ['status' => $target]);
    if (is_wp_error($r) && $r->get_error_code() === 'ec_no_package') {
        ec_tg_draft_save($id, ['state' => 'done']);
        ec_tg_send($d['chat_id'], '💳 ' . ec_tg_esc($r->get_error_message()) . "
" . ($r->get_error_data()['panel'] ?? '') . "

Paket tanımlanınca <i>/duzenle {$d['listing_id']}</i> → ▶️ Yayınla ile yayına alabilirsiniz.");
        return;
    }
    if (is_wp_error($r)) {
        $f = array_keys((array) ($r->get_error_data()['fields'] ?? []));
        ec_tg_draft_save($id, ['state' => 'editing']);
        ec_tg_send($d['chat_id'], '⛔ Yayınlamadan önce gerekli: <b>' . ec_tg_esc(implode(', ', array_map('ec_tg_field_name', $f))) . "</b>\nLütfen yazın (ör. \"tapu Türk koçan\").");
        return;
    }
    ec_tg_draft_save($id, ['state' => 'done']);
    $it = ec_listings_present([ec_listing_row((int) $d['listing_id'])], ec_member_lang((int) $agent['wp_user_id']))[0];
    if ($target === 'pending') {
        ec_notify_pending_listing((int) $d['listing_id']);
        ec_tg_send($d['chat_id'], "🕓 İlanınız onaya gönderildi (#{$it['id']}). Onaylanınca haber vereceğim.\n\nYeni ilan için fotoğrafları göndermeniz yeterli.");
    } else {
        ec_tg_send($d['chat_id'], "🎉 İlanınız yayında: <b>" . ec_tg_esc($it['title']) . "</b>\n" . $it['url'] . "\n\nYeni ilan için fotoğrafları göndermeniz yeterli.");
    }
    do_action('ec_listing_published_via_telegram', (int) $d['listing_id'], $agent);
}

/* ---------------- Düğmeler ---------------- */

function ec_tg_handle_callback(array $q): void
{
    $chat = (string) ($q['message']['chat']['id'] ?? $q['from']['id'] ?? '');
    $data = (string) ($q['data'] ?? '');
    [$act, $arg] = array_pad(explode(':', $data, 2), 2, '');
    $GLOBALS['ec_tg_cur_chat'] = $chat;
    $ack = fn(string $t = '') => ec_tg_api('answerCallbackQuery', ['callback_query_id' => $q['id'], 'text' => $t], false);
    if ($act === 'lg' && function_exists('ec_tg_lang_callback')) {
        ec_tg_lang_callback($chat, $arg, $ack);
        return;
    }
    if (($cbAgent = ec_tg_agent_by_chat($chat)) && $cbAgent['status'] !== 'suspended') {
        ec_tg_daily_hello($chat, $cbAgent);
    }

    if ($act === 'mls' && function_exists('ec_mls_tg_callback')) {
        ec_mls_tg_callback($chat, $arg, $ack, $q);
        return;
    }
    if ($act === 'sy' && function_exists('ec_stay_tg_callback')) {
        ec_stay_tg_callback($chat, $arg, $ack, $q);
        return;
    }
    if ($act === 'tm' && function_exists('ec_team_tg_callback')) {
        ec_team_tg_callback($chat, $arg, $ack);
        return;
    }
    if ($act === 'pa' && function_exists('ec_pa_tg_callback')) {
        ec_pa_tg_callback($chat, $arg, $ack);
        return;
    }
    if ($act === 'pm' && function_exists('ec_pm_tg_callback')) {
        ec_pm_tg_callback($chat, $arg, $ack, $q);
        return;
    }
    if (in_array($act, ['cm', 'ct'], true) && function_exists('ec_crm_tg_callback')) {
        ec_crm_tg_callback($chat, $act, $arg, $ack);
        return;
    }
    if ($act === 'ax' && function_exists('ec_tga_callback')) {
        ec_tga_callback($chat, $arg, $ack, $q);
        return;
    }

    // Yönetici onayı
    if (in_array($act, ['ap', 'rj'], true)) {
        if (!ec_tg_is_admin($chat)) {
            $ack('Yetkiniz yok');
            return;
        }
        $row = ec_listing_row((int) $arg);
        if (!$row || $row['status'] !== 'pending') {
            $ack('Bu ilan artık onay beklemiyor');
            return;
        }
        if ($act === 'ap') {
            ec_review_listing((int) $arg, 'approve');
            $ack('Onaylandı');
            ec_tg_send($chat, "✅ #$arg onaylandı ve yayına alındı.");
            if (!empty($q['message']['message_id'])) {
                ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
            }
        } else {
            set_transient('ec_tg_reject_' . $chat, (int) $arg, 10 * MINUTE_IN_SECONDS);
            $ack();
            ec_tg_send($chat, "#$arg için red sebebini yazın (üyeye iletilir). Sebepsiz reddetmek için /atla yazın.");
        }
        return;
    }

    if (in_array($act, ['vok', 'vrj'], true) && function_exists('ec_verify_decide')) {
        if (!ec_tg_is_admin($chat)) {
            $ack('Yetkiniz yok');
            return;
        }
        $ok = ec_verify_decide((int) $arg, $act === 'vok' ? 'approve' : 'reject', $act === 'vrj' ? 'Belge okunamadı ya da ilan bilgileriyle eşleşmedi.' : '');
        $ack($ok ? ($act === 'vok' ? 'Onaylandı' : 'Reddedildi') : 'Bu belge artık beklemiyor');
        if (!empty($q['message']['message_id'])) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
        }
        return;
    }
    if (in_array($act, ['cfy', 'cfs', 'cfo'], true) && function_exists('ec_confirm_apply')) {
        $agent = ec_tg_agent_by_chat($chat);
        $row = ec_listing_row((int) $arg);
        if (!$agent || !$row || (int) $row['agent_id'] !== (int) $agent['id'] || !empty($row['hold_office_id'])) {
            $ack('Bu ilan size ait değil');
            return;
        }
        $ack('Kaydedildi');
        if (!empty($q['message']['message_id'])) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
        }
        ec_tg_send($chat, ec_confirm_apply((int) $arg, ['cfy' => 'yes', 'cfs' => 'sold', 'cfo' => 'off'][$act]));
        return;
    }
    if ($act === 'el') {
        $agent = ec_tg_agent_by_chat($chat);
        $ack();
        if ($agent) {
            ec_tg_edit_start($chat, $agent, (int) $arg);
        }
        return;
    }

    [$arg, $sub] = array_pad(explode(':', $arg, 2), 2, '');
    $d = ec_tg_draft_get((int) $arg);
    $agent = ec_tg_agent_by_chat($chat);
    if (!$d || $d['chat_id'] !== $chat || !$agent) {
        $ack('Bu taslak bulunamadı');
        return;
    }
    if ($act === 'tq') {
        ec_tg_proposal_callback($d, $sub, $ack, $q);
        return;
    }
    if (in_array($act, ['stg', 'stn', 'sta', 'stx'], true) && function_exists('ec_stage_make')) {
        if ($act === 'stg') {
            $ack('Hazırlanıyor…');
            ec_tg_send($chat, '⏳ Eşyalı görünüm hazırlanıyor (1–2 dakika)…');
            ec_tg_defer(fn() => ec_stage_make((int) $d['id']));
        } elseif ($act === 'stn') {
            $ack('Tamam');
        } else {
            $ack();
            ec_tg_send($chat, ec_stage_apply((int) $d['id'], $act === 'sta'));
        }
        if (!empty($q['message']['message_id'])) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
        }
        return;
    }
    switch ($act) {
        case 'prep':
            if ($d['state'] !== 'collecting') {
                $ack('Zaten hazırlanıyor');
                return;
            }
            $ack('Hazırlanıyor…');
            wp_clear_scheduled_hook('ec_tg_auto', [(int) $d['id']]);
            ec_tg_send($chat, '⏳ İlanınız hazırlanıyor: bilgiler çıkarılıyor ve 5 dile çevriliyor…');
            ec_tg_defer(fn() => ec_tg_prepare((int) $d['id']));
            return;
        case 'pub':
            $ack();
            ec_tg_publish((int) $d['id']);
            return;
        case 'edit':
            ec_tg_draft_save((int) $d['id'], ['state' => 'editing']);
            $ack();
            ec_tg_send($chat, "✏️ Neyi değiştirelim? Doğal dille yazın, ör.:\n• <i>fiyat 165.000 sterlin</i>\n• <i>tapu eşdeğer, KDV ödendi</i>\n• <i>başlığa 'deniz manzaralı' ekle</i>\n\nFotoğraf eklemek için fotoğrafı göndermeniz yeterli.");
            return;
        case 'fee':
            if (!$d['listing_id'] || !in_array($sub, ['none', 'included', 'amount'], true)) {
                $ack();
                return;
            }
            if (!empty($q['message']['message_id'])) {
                ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
            }
            if ($sub === 'amount') {
                ec_tg_draft_save((int) $d['id'], ['state' => 'editing']);
                $ack();
                ec_tg_send($chat, '💷 Aylık aidat tutarını yazın, ör. <i>aidat aylık 40 sterlin</i>');
                return;
            }
            $r = ec_listing_update((int) $d['listing_id'], ['fee_type' => $sub, 'fee_amount' => null]);
            $ack(is_wp_error($r) ? 'Kaydedilemedi' : 'Kaydedildi');
            if (!is_wp_error($r)) {
                ec_tg_send($chat, '🏢 Aidat: <b>' . ec_tg_esc(ec_fee_options()[$sub]['tr']) . '</b> olarak kaydedildi. Yayınlamak için önizlemedeki <b>✅ Yayınla</b>\'ya basın.');
            }
            return;
        case 'cancel':
            $existing = !empty(ec_tg_j($d['data'])['existing']);
            ec_tg_cancel($d);
            $ack($existing ? 'Düzenleme kapatıldı' : 'İptal edildi');
            ec_tg_send($chat, $existing ? '👌 Düzenleme kapatıldı. Yaptığınız değişiklikler kayıtlı.' : '🗑 Taslak silindi. Yeni ilan için fotoğrafları ve metni gönderin.');
            return;
    }
    if (!empty(ec_tg_j($d['data'])['existing']) && in_array($d['state'], ['preview', 'editing'], true)) {
        ec_tg_edit_callback($d, $act, $sub, $ack);
        return;
    }
    $ack();
}

/* ---------------- Mevcut ilanı düzenleme ---------------- */

/**
 * Telegram'dan yalnızca kendi portföyündeki ilan düzenlenir (yönetici dahil; başkasının ilanı için site paneli).
 * Ekip (ofis) danışmanının ilanı danışmanın kendisine aittir.
 */
function ec_tg_can_edit(string $chat, array $agent, ?array $row): bool
{
    if ($row && ec_tg_is_admin($chat)) {
        return true; // yönetici her ilanı düzenleyebilir
    }
    return $row && (int) $row['agent_id'] === (int) $agent['id'] && $agent['status'] !== 'suspended' && empty($row['hold_office_id']);
}

/** İlanın güncel hâli, yapay zekâ şemasıyla aynı biçimde (düzeltmede "CURRENT LISTING JSON") */
function ec_tg_listing_ai(array $row): array
{
    global $wpdb;
    $ai = [];
    foreach (['mode', 'ptype', 'subtype', 'city', 'district', 'currency', 'rooms', 'deed_type', 'floor', 'payment_plan'] as $k) {
        $ai[$k] = isset($row[$k]) && $row[$k] !== '' ? (string) $row[$k] : null;
    }
    foreach (['area_m2', 'baths', 'total_floors', 'year_built', 'sea_distance_m'] as $k) {
        $ai[$k] = isset($row[$k]) && $row[$k] !== null && $row[$k] !== '' ? (int) $row[$k] : null;
    }
    $ai['price'] = isset($row['price']) ? (float) $row['price'] : null;
    $ai['rent_term'] = (int) ($row['rent_term'] ?? 0);
    $ai['deposit_months'] = isset($row['deposit_months']) && $row['deposit_months'] !== null ? (float) $row['deposit_months'] : -1;
    $ai['commission'] = (string) ($row['commission'] ?? '');
    $ai['commission_amount'] = (float) ($row['commission_amount'] ?? 0);
    $ai['min_nights'] = (int) ($row['min_nights'] ?? 0);
    $ai['zoning_ratio'] = (float) ($row['zoning_ratio'] ?? 0);
    $ai['floor_permit'] = (int) ($row['floor_permit'] ?? 0);
    $ai['fee_type'] = (string) ($row['fee_type'] ?? '');
    $ai['fee_amount'] = (float) ($row['fee_amount'] ?? 0);
    foreach (['furnished', 'vat_paid', 'transformer_paid'] as $k) {
        $ai[$k] = isset($row[$k]) && $row[$k] !== null && $row[$k] !== '' ? (bool) (int) $row[$k] : null;
    }
    $ai['features'] = !empty($row['features']) ? array_values((array) json_decode($row['features'], true)) : [];
    $ai['i18n'] = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT lang, title, description FROM ' . ec_table('listing_i18n') . ' WHERE listing_id = %d', $row['id']), ARRAY_A) as $t) {
        $ai['i18n'][$t['lang']] = ['title' => (string) $t['title'], 'description' => (string) $t['description']];
    }
    $ai['missing'] = [];
    return $ai;
}

/** /duzenle 123 ya da ✏️ düğmesi: ilan için düzenleme oturumu açar ve kartı gönderir */
/** @param bool $quiet true: önizleme ve uzun açıklama gönderilmez (mesajdaki değişiklik hemen uygulanacak) */
function ec_tg_edit_start(string $chat, array $agent, int $lid, bool $quiet = false): void
{
    global $wpdb;
    $row = ec_listing_row($lid);
    if ($row && (int) $row['agent_id'] === (int) $agent['id'] && !empty($row['hold_office_id'])) {
        ec_tg_send($chat, "🔒 #$lid ayrıldığınız ofisin portföyünde. Ofis aktarımı tamamlanana kadar değiştirilemez.");
        return;
    }
    if (!ec_tg_can_edit($chat, $agent, $row)) {
        ec_tg_send($chat, "⛔ #$lid numaralı ilan bulunamadı ya da size ait değil. Son ilanlarınız için /ilanlarim yazın.");
        return;
    }
    $t = ec_table('tg_drafts');
    $open = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing') ORDER BY id DESC LIMIT 1", $chat), ARRAY_A);
    if ($open) {
        $isEdit = !empty(ec_tg_j($open['data'])['existing']);
        if (!$isEdit && $open['state'] === 'processing') {
            ec_tg_send($chat, '⏳ Yeni ilanınız hazırlanıyor. Bitince tekrar deneyin.');
            return;
        }
        if (!$isEdit && ($open['listing_id'] || ec_tg_j($open['texts']) || ec_tg_j($open['photos']))) {
            ec_tg_send($chat, "📝 Yarım kalmış yeni bir ilan taslağınız var. Önce onu yayınlayın ya da /iptal yazın, sonra düzenlemeye geçin.");
            return;
        }
        ec_tg_draft_save((int) $open['id'], ['state' => 'cancelled']); // boş taslak ya da başka bir düzenleme: kapat
        wp_clear_scheduled_hook('ec_tg_auto', [(int) $open['id']]);
    }
    $wpdb->insert($t, ['chat_id' => $chat, 'agent_id' => (int) $agent['id'], 'listing_id' => $lid, 'state' => 'editing', 'texts' => '[]', 'photos' => '[]',
        'data' => wp_json_encode(['existing' => 1, 'ai' => ec_tg_listing_ai($row)], JSON_UNESCAPED_UNICODE), 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    $id = (int) $wpdb->insert_id;
    if ($quiet) {
        return;
    }
    ec_tg_preview($id);
    ec_tg_send($chat, "✏️ <b>#$lid düzenleniyor.</b> Değiştirmek ya da eklemek istediğinizi yazmanız yeterli, ör.:\n• <i>fiyat 175.000 sterlin</i>\n• <i>eşyalı, ortak havuz ve otopark var</i>\n• <i>asansör yok, açıklamadan çıkar</i>\n\nDeğişikliği önce size gösteririm; <b>✅ Onayla</b> dediğinizde kaydedilir.\n📷 Fotoğraf eklemek için fotoğrafı gönderin. Bitince <b>✅ Bitti</b>'ye basın.");
}

function ec_tg_edit_keyboard(int $id, array $it, string $panel): array
{
    $kb = [[['text' => '✅ Bitti', 'callback_data' => 'done:' . $id], ['text' => '📷 Fotoğraflar', 'callback_data' => 'ph:' . $id]]];
    if (empty($it['verified']) && function_exists('ec_verify_submit')) {
        $kb[] = [['text' => '📄 Doğrulama belgesi gönder', 'callback_data' => 'vdoc:' . $id]];
    }
    $row2 = [];
    if ($it['status'] === 'published') {
        $row2[] = ['text' => $it['mode'] === 'sale' ? '🏷 Satıldı' : '🏷 Kiralandı', 'callback_data' => 'sold:' . $id];
    } elseif (in_array($it['status'], ['passive', 'sold', 'draft', 'rejected'], true)) {
        $row2[] = ['text' => '▶️ Yayınla', 'callback_data' => 'repub:' . $id];
    }
    if ($it['status'] !== 'passive') {
        $row2[] = ['text' => '⏸ İlanı kaldır', 'callback_data' => 'del:' . $id];
    }
    if ($row2) {
        $kb[] = $row2;
    }
    $kb[] = [['text' => '🗑 Tamamen sil', 'callback_data' => 'sil:' . $id]];
    $kb[] = [['text' => '🖥 Panelde aç', 'url' => $panel]];
    return $kb;
}

function ec_tg_edit_callback(array $d, string $act, string $sub, callable $ack): void
{
    $chat = $d['chat_id'];
    $id = (int) $d['id'];
    $lid = (int) $d['listing_id'];
    $row = ec_listing_row($lid);
    $agent = ec_tg_agent_by_chat($chat);
    if (!$agent || !ec_tg_can_edit($chat, $agent, $row)) {
        $ack('Bu ilan size ait değil');
        return;
    }
    $close = function () use ($id) {
        ec_tg_draft_save($id, ['state' => 'done']);
    };
    switch ($act) {
        case 'done':
            $ack('Kaydedildi');
            $close();
            $it = ec_listings_present([ec_listing_row($lid)], 'tr')[0];
            ec_tg_send($chat, "👌 Değişiklikler kayıtlı: <b>" . ec_tg_esc($it['title']) . "</b>\n" . $it['url']);
            return;
        case 'ph':
            $ack();
            ec_tg_photo_menu($d);
            return;
        case 'phd':
            $ok = ec_photo_delete($lid, (int) $sub);
            $ack($ok ? 'Fotoğraf silindi' : 'Fotoğraf bulunamadı');
            if ($ok) {
                do_action('ec_listing_changed', $lid);
            }
            ec_tg_photo_menu($d);
            return;
        case 'phc':
            $ids = array_column(ec_listings_present([$row], 'tr', true)[0]['photos'], 'id');
            if (in_array((int) $sub, $ids, true)) {
                ec_photo_reorder($lid, array_merge([(int) $sub], array_values(array_diff($ids, [(int) $sub]))));
                do_action('ec_listing_changed', $lid);
                $ack('Kapak fotoğrafı değişti');
            } else {
                $ack('Fotoğraf bulunamadı');
            }
            ec_tg_photo_menu($d);
            return;
        case 'sold':
            $r = ec_listing_update($lid, ['status' => 'sold']);
            $ack(is_wp_error($r) ? 'Olmadı' : 'İşaretlendi');
            $close();
            ec_tg_send($chat, is_wp_error($r) ? '⚠️ ' . ec_tg_esc($r->get_error_message()) : "🏷 #$lid " . ($row['mode'] === 'sale' ? 'satıldı' : 'kiralandı') . " olarak işaretlendi. Sitede bu etiketle görünür.");
            return;
        case 'del':
            $ack();
            ec_tg_send($chat, "⏸ #$lid ilanı yayından kaldırılsın mı?\nİlan sitede görünmez olur. Fotoğraflar ve bilgiler saklanır; istediğinizde buradan ya da panelden yeniden yayınlayabilirsiniz.", [[['text' => '⏸ Evet, kaldır', 'callback_data' => 'delok:' . $id], ['text' => '↩️ Vazgeç', 'callback_data' => 'delno:' . $id]]]);
            return;
        case 'delok':
            $r = ec_listing_update($lid, ['status' => 'passive']);
            $ack(is_wp_error($r) ? 'Olmadı' : 'Kaldırıldı');
            $close();
            ec_tg_send($chat, is_wp_error($r) ? '⚠️ ' . ec_tg_esc($r->get_error_message()) : "⏸ #$lid yayından kaldırıldı. Geri açmak için: <i>/duzenle $lid</i> → ▶️ Yayınla.");
            return;
        case 'sil':
            $ack();
            $it = ec_listings_present([$row], 'tr')[0];
            ec_tg_send($chat, "🗑 <b>#$lid tamamen silinsin mi?</b>\n" . ec_tg_esc((string) $it['title']) . "\n\nBilgiler, fotoğraflar ve varsa kalan vitrin süresi kalıcı olarak silinir. <b>Geri alınamaz.</b>\nYalnız siteden gizlemek için <b>⏸ İlanı kaldır</b> yeterlidir.",
                [[['text' => '🗑 Evet, tamamen sil', 'callback_data' => 'silok:' . $id], ['text' => '↩️ Vazgeç', 'callback_data' => 'delno:' . $id]]]);
            return;
        case 'silok':
            $r = ec_listing_member_delete($lid, 'tr');
            $ack(is_wp_error($r) ? 'Silinemedi' : 'Silindi');
            if (!is_wp_error($r)) {
                $close();
            }
            ec_tg_send($chat, is_wp_error($r) ? '⚠️ ' . ec_tg_esc($r->get_error_message()) : "🗑 #$lid tamamen silindi.");
            return;
        case 'delno':
            $ack('Vazgeçildi');
            return;
        case 'repub':
            $target = ec_tg_is_admin($chat) ? 'published' : ec_listing_target_status($agent, 'published');
            $GLOBALS['ec_gate_bypass'] = ec_tg_is_admin($chat);
            $r = ec_listing_update($lid, ['status' => $target]);
            $GLOBALS['ec_gate_bypass'] = false;
            if (is_wp_error($r) && $r->get_error_code() === 'ec_no_package') {
                $ack();
                ec_tg_send($chat, '💳 ' . ec_tg_esc($r->get_error_message()) . "
" . ($r->get_error_data()['panel'] ?? ''));
                return;
            }
            if (is_wp_error($r)) {
                $ack();
                $f = array_keys((array) ($r->get_error_data()['fields'] ?? []));
                ec_tg_send($chat, '⛔ Yayınlamadan önce gerekli: <b>' . ec_tg_esc(implode(', ', array_map('ec_tg_field_name', $f))) . "</b>\nLütfen yazın (ör. \"tapu Türk koçan\").");
                return;
            }
            $ack($target === 'pending' ? 'Onaya gönderildi' : 'Yayında');
            $close();
            if ($target === 'pending') {
                ec_notify_pending_listing($lid);
            }
            $it = ec_listings_present([ec_listing_row($lid)], 'tr')[0];
            ec_tg_send($chat, $target === 'pending' ? "🕓 #$lid onaya gönderildi." : "🎉 #$lid yeniden yayında: " . $it['url']);
            return;
        case 'edit':
            $ack();
            ec_tg_send($chat, '✏️ Değiştirmek ya da eklemek istediğinizi yazın.');
            return;
        case 'vdoc':
            $data = ec_tg_j($d['data']);
            $data['awaiting_doc'] = 1;
            ec_tg_draft_save($id, ['data' => $data]);
            $ack();
            ec_tg_send($chat, "📄 #$lid için <b>tapu (koçan) fotokopisinin</b> ya da <b>mal sahibi yetki belgesinin</b> fotoğrafını veya PDF'ini şimdi gönderin.\n\nBelge yalnızca AdaCasa yönetimi tarafından görülür, sitede yayınlanmaz ve inceleme bitince silinir. Onaylanınca ilanınızda “✔ Doğrulanmış ilan” rozeti çıkar.");
            return;
    }
    $ack();
}

/** Fotoğraf listesi: her biri için [🗑 sil] [⭐ kapak] */
function ec_tg_photo_menu(array $d): void
{
    $row = ec_listing_row((int) $d['listing_id']);
    $photos = $row ? ec_listings_present([$row], 'tr', true)[0]['photos'] : [];
    if (!$photos) {
        ec_tg_send($d['chat_id'], '📷 Bu ilanda fotoğraf yok. Eklemek için fotoğrafları buraya gönderin.');
        return;
    }
    $media = [];
    foreach (array_slice($photos, 0, 10) as $i => $p) {
        if (!str_contains($p['large'], '://localhost')) {
            $media[] = ['type' => 'photo', 'media' => $p['large'], 'caption' => (string) ($i + 1)];
        }
    }
    if ($media) {
        ec_tg_api('sendMediaGroup', ['chat_id' => $d['chat_id'], 'media' => $media]);
    }
    $kb = [];
    foreach ($photos as $i => $p) {
        $n = $i + 1;
        $kb[] = $i === 0
            ? [['text' => "⭐ $n (kapak)", 'callback_data' => 'noop:' . $d['id']], ['text' => "🗑 $n. fotoğrafı sil", 'callback_data' => 'phd:' . $d['id'] . ':' . $p['id']]]
            : [['text' => "⭐ $n. kapak olsun", 'callback_data' => 'phc:' . $d['id'] . ':' . $p['id']], ['text' => "🗑 $n. fotoğrafı sil", 'callback_data' => 'phd:' . $d['id'] . ':' . $p['id']]];
    }
    $kb[] = [['text' => '✅ Bitti', 'callback_data' => 'done:' . $d['id']]];
    ec_tg_send($d['chat_id'], '📷 <b>' . count($photos) . " fotoğraf.</b> Silmek ya da kapak yapmak istediğinizi seçin. Yeni fotoğraf eklemek için göndermeniz yeterli.", $kb);
}

function ec_tg_my_listings(string $chat, array $agent): void
{
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('listings') . ' WHERE agent_id = %d ORDER BY id DESC LIMIT 8', $agent['id']), ARRAY_A);
    if (!$rows) {
        ec_tg_send($chat, 'Henüz ilanınız yok. Fotoğrafları ve metni göndererek başlayın.');
        return;
    }
    $st = ['draft' => '📝', 'pending' => '🕓', 'published' => '✅', 'rejected' => '❌', 'sold' => '🏷', 'passive' => '⏸'];
    $out = ["<b>Son ilanlarınız</b>"];
    $kb = [];
    foreach (ec_listings_present($rows, 'tr') as $it) {
        $out[] = ($st[$it['status']] ?? '') . ' #' . $it['id'] . ' <a href="' . esc_url($it['url']) . '">' . ec_tg_esc(mb_substr($it['title'], 0, 60)) . '</a>';
        if (empty(array_column($rows, 'hold_office_id', 'id')[$it['id']])) {
            $kb[] = [['text' => '✏️ #' . $it['id'] . ' ' . mb_substr($it['title'], 0, 40), 'callback_data' => 'el:' . $it['id']]];
        } else {
            $out[count($out) - 1] = '🔒' . $out[count($out) - 1];
        }
    }
    $out[] = '';
    $out[] = 'Düzenlemek, bilgi eklemek, fotoğraf silmek ya da ilanı kaldırmak için ilanın düğmesine basın.';
    ec_tg_send($chat, implode("\n", $out), $kb);
}

function ec_tg_admin_pending(string $chat): void
{
    global $wpdb;
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('listings') . " WHERE status = 'pending' ORDER BY id ASC LIMIT 10", ARRAY_A);
    if (!$rows) {
        ec_tg_send($chat, '👌 Onay bekleyen ilan yok.');
        return;
    }
    foreach ($rows as $row) {
        ec_tg_admin_listing_card((int) $row['id']);
    }
}

/** Yöneticiye onay kartı: [Onayla] [Reddet] [Sitede gör] */
function ec_tg_admin_listing_card(int $id): void
{
    $s = ec_tg_settings();
    $row = ec_listing_row($id);
    if (!$s['admin_chat'] || !$row) {
        return;
    }
    $it = ec_listings_present([$row], 'tr', true)[0];
    $a = $row['agent_id'] ? ec_agent((int) $row['agent_id']) : null;
    $kind = $a ? (ec_member_kinds()[$a['kind']]['name']['tr'] ?? $a['kind']) : '-';
    $text = sprintf("🕓 <b>Onay bekleyen ilan #%d</b>\n%s\n%s · %s · £%s\nTapu: %s · 📷 %d\nİlan sahibi: %s (%s) %s",
        $id, ec_tg_esc($it['title']), ec_tg_esc($it['subtype_name']), ec_tg_esc($it['city_name']), number_format($it['price_gbp'], 0, ',', '.'),
        ec_tg_esc($it['deed_name'] ?: '—'), count($it['photos']), ec_tg_esc($a['name'] ?? '-'), ec_tg_esc($kind), ec_tg_esc((string) ($a['phone'] ?? '')));
    $kb = [[['text' => '✅ Onayla', 'callback_data' => 'ap:' . $id], ['text' => '❌ Reddet', 'callback_data' => 'rj:' . $id]], [['text' => '👁 Önizle', 'url' => ec_url_section('review', 'tr')]]];
    $cover = $it['photos'][0]['large'] ?? null;
    $r = $cover && !str_contains($cover, '://localhost') ? ec_tg_api('sendPhoto', ['chat_id' => $s['admin_chat'], 'photo' => $cover, 'caption' => mb_substr($text, 0, 1000), 'parse_mode' => 'HTML', 'reply_markup' => ['inline_keyboard' => $kb]]) : null;
    if (!$r || is_wp_error($r)) {
        ec_tg_send($s['admin_chat'], $text, $kb);
    }
}

/** Onay sonucu üyeye Telegram'dan da bildirilsin */
add_action('ec_listing_reviewed', function (int $id, string $action, string $reason) {
    $row = ec_listing_row($id);
    $a = $row && $row['agent_id'] ? ec_agent((int) $row['agent_id']) : null;
    if (!$a || empty($a['telegram_chat_id']) || !ec_tg_ready()) {
        return;
    }
    $it = ec_listings_present([$row], ec_member_lang((int) $a['wp_user_id']))[0];
    ec_tg_send($a['telegram_chat_id'], $action === 'approve'
        ? "✅ İlanınız onaylandı ve yayında: <b>" . ec_tg_esc($it['title']) . "</b>\n" . $it['url']
        : "❌ #$id ilanınız yayına alınamadı." . ($reason ? "\nSebep: " . ec_tg_esc($reason) : '') . "\nDüzeltmek için: " . add_query_arg(['bolum' => 'ilan', 'id' => $id], ec_url_section('panel', 'tr')));
}, 10, 3);

/** Webhook'u Telegram'a kaydeder. @return true|WP_Error */
function ec_tg_set_webhook()
{
    $s = ec_tg_settings();
    if (!$s['secret']) {
        $s['secret'] = wp_generate_password(32, false, false);
        update_option('ec_telegram', $s);
    }
    $r = ec_tg_api('setWebhook', [
        'url' => home_url('/api/v1/telegram/webhook'),
        'secret_token' => $s['secret'],
        'allowed_updates' => ['message', 'edited_message', 'callback_query'],
        'drop_pending_updates' => false,
    ]);
    if (is_wp_error($r)) {
        return $r;
    }
    ec_tg_api('setMyCommands', ['commands' => [
        ['command' => 'yeni', 'description' => 'Yeni ilana başla'],
        ['command' => 'ilanlarim', 'description' => 'Son ilanlarım'],
        ['command' => 'iptal', 'description' => 'Açık taslağı sil'],
        ['command' => 'yardim', 'description' => 'Nasıl çalışır?'],
    ]]);
    return true;
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/telegram/webhook', [
        'methods' => 'POST',
        'permission_callback' => function (WP_REST_Request $r) {
            $s = ec_tg_settings();
            return $s['secret'] !== '' && hash_equals($s['secret'], (string) $r->get_header('x_telegram_bot_api_secret_token'));
        },
        'callback' => function (WP_REST_Request $r) {
            $u = $r->get_json_params();
            if (is_array($u) && isset($u['update_id'])) {
                // Aynı güncelleme iki kez gelirse (Telegram yeniden dener) bir kez işle
                $k = 'ec_tg_u_' . (int) $u['update_id'];
                if (!get_transient($k)) {
                    set_transient($k, 1, HOUR_IN_SECONDS);
                    ec_tg_handle_update($u);
                }
            }
            return ['ok' => true];
        },
    ]);
});
