<?php
/**
 * Plugin Name: AdaCasa tanıtım e-postaları
 * Description: Emlak ofislerine ve inşaat firmalarına firma adıyla kişisel tanıtım e-postası gönderir. Hafta içi (KKTC saati) 07:30'da günün listesi Telegram'a gider, 08:00'den itibaren 5 dakika arayla günde 10 e-posta. Kişi başı en çok bir ilk e-posta ve bir hatırlatma; tek tıkla "bir daha yazmayın" bağlantısı ve ret listesi.
 * Version: 1.11.3
 *
 * Seçenekler:
 *   ec_tn_aktif      (bool)  gönderim açık mı
 *   ec_tn_gunluk     (int)   günlük e-posta sayısı (varsayılan 10)
 *   ec_tn_kuyruk     (array) [{email, firma, dil(tr|en), grup(emlak|insaat), tur(ilk|hatirlatma), kisi?}]
 *   ec_tn_gonderim   (array) email => [zaman, sonuç, firma]   (ilk e-postalar)
 *   ec_tn_hatirlatma (array) email => [zaman, sonuç, firma]   (hatırlatmalar)
 *   ec_tn_ret        (array) email ya da @alan adı => zaman (bir daha yazılmaz)
 *   ec_tn_plan       (array) ['gun' => Y-m-d, 'liste' => [kayıt + 'saat' + 'durum']]
 *
 * Telegram (yönetici): /mail · /mailcikar 3 | e-posta | @alanadi · /maildurdur · /mailbaslat
 */
if (!defined('ABSPATH')) {
    exit;
}

const EC_TN_GONDEREN = 'bilgi@adacasa.com';
const EC_TN_AD = 'Umut Demir Özdemir · AdaCasa';
const EC_TN_TZ = 'Asia/Famagusta';          // KKTC saati
const EC_TN_LISTE_SAATI = '07:30';          // günün listesi Telegram'a
const EC_TN_BASLA = '08:00';                // ilk e-posta
const EC_TN_ARA_DK = 5;                     // e-postalar arası dakika
const EC_TN_GUNLER = [1, 2, 3, 4, 5];       // Pazartesi–Cuma
const EC_TN_AKSAM = '18:00';                // akşam özeti (Telegram) + örnek mail

function ec_tn_tz(): DateTimeZone
{
    return new DateTimeZone(EC_TN_TZ);
}

/* ---------------- Zamanlama: 5 dakikada bir tik ---------------- */

add_filter('cron_schedules', function ($s) {
    $s['ec_tn_5dk'] = ['interval' => 300, 'display' => 'AdaCasa tanıtım (5 dk)'];
    return $s;
});
add_action('init', function () {
    if (!wp_next_scheduled('ec_tn_tik')) {
        wp_schedule_event(time() + 60, 'ec_tn_5dk', 'ec_tn_tik');
    }
    if (wp_next_scheduled('ec_tn_gonder')) {
        wp_clear_scheduled_hook('ec_tn_gonder'); // 1.6 düzeni
    }
});
add_action('ec_tn_tik', 'ec_tn_tik');

/* Bugünkü gönderim bitti mi? Yalnız evet/hayır (adres ya da ad vermez); Stetosgop davetleri bunu bekler. */
add_action('rest_api_init', function () {
    register_rest_route('ec-tn/v1', '/bitti', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
        $plan = (array) get_option('ec_tn_plan', []);
        $gun = (new DateTime('now', ec_tn_tz()))->format('Y-m-d');
        $bitti = !get_option('ec_tn_aktif') || (($plan['gun'] ?? '') === $gun
            && !array_filter((array) ($plan['liste'] ?? []), fn($k) => ($k['durum'] ?? '') === 'bekliyor'));
        $r = new WP_REST_Response(['gun' => $gun, 'bitti' => $bitti]);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }]);
});

function ec_tn_tik(): string
{
    if (!get_option('ec_tn_aktif')) {
        return 'kapalı';
    }
    $simdi = new DateTime('now', ec_tn_tz());
    if (!in_array((int) $simdi->format('N'), EC_TN_GUNLER, true)) {
        return 'gönderim günü değil';
    }
    $bugun = $simdi->format('Y-m-d');
    $hm = $simdi->format('H:i');
    $plan = (array) get_option('ec_tn_plan', []);
    if ($hm >= EC_TN_AKSAM && ($plan['gun'] ?? '') === $bugun && get_option('ec_tn_aksam_son') !== $bugun) {
        update_option('ec_tn_aksam_son', $bugun, false);
        ec_tn_aksam_ozeti($plan);
        return 'akşam özeti';
    }
    if (($plan['gun'] ?? '') !== $bugun) {
        if ($hm < EC_TN_LISTE_SAATI || $hm > '12:00') {
            return 'liste saati değil';
        }
        $plan = ec_tn_plan_kur($bugun);
        ec_tn_plan_bildir($plan);
        return 'plan kuruldu: ' . count($plan['liste']);
    }
    return ec_tn_sirada_gonder($plan, $simdi);
}

/** Kuyruktan günün listesini çıkarır, saatleri atar */
function ec_tn_plan_kur(string $gun): array
{
    $n = max(1, (int) (get_option('ec_tn_gunluk') ?: 10));
    $kuyruk = (array) get_option('ec_tn_kuyruk', []);
    $liste = [];
    $t = new DateTime($gun . ' ' . EC_TN_BASLA, ec_tn_tz());
    while ($kuyruk && count($liste) < $n) {
        $k = array_shift($kuyruk);
        $k['email'] = strtolower(trim((string) ($k['email'] ?? '')));
        if (!ec_tn_gonderilebilir($k)) {
            continue;
        }
        $k['saat'] = $t->format('H:i');
        $k['durum'] = 'bekliyor';
        $liste[] = $k;
        $t->modify('+' . EC_TN_ARA_DK . ' minutes');
    }
    update_option('ec_tn_kuyruk', $kuyruk, false);
    $plan = ['gun' => $gun, 'liste' => $liste];
    update_option('ec_tn_plan', $plan, false);
    return $plan;
}

function ec_tn_gonderilebilir(array $k): bool
{
    $e = $k['email'] ?? '';
    if (!is_email($e) || ec_tn_reddedildi($e)) {
        return false;
    }
    $tur = $k['tur'] ?? 'ilk';
    if ($tur === 'hatirlatma') {
        $ilk = (array) get_option('ec_tn_gonderim', []);
        $hat = (array) get_option('ec_tn_hatirlatma', []);
        return isset($ilk[$e]) && !isset($hat[$e]) && $ilk[$e][0] < time() - 7 * DAY_IN_SECONDS;
    }
    return !isset(((array) get_option('ec_tn_gonderim', []))[$e]);
}

/** Saati gelmiş ilk bekleyen e-postayı gönderir (tik başına en çok bir tane) */
function ec_tn_sirada_gonder(array $plan, DateTime $simdi): string
{
    $hm = $simdi->format('H:i');
    $son = (int) get_option('ec_tn_son_gonderim', 0);
    if ($son > time() - (EC_TN_ARA_DK * 60 - 30)) {
        return 'ara bekleniyor';
    }
    foreach ($plan['liste'] as $i => $k) {
        if ($k['durum'] !== 'bekliyor') {
            continue;
        }
        if ($k['saat'] > $hm) {
            return 'sıradaki ' . $k['saat'];
        }
        if (!ec_tn_gonderilebilir($k)) {
            $plan['liste'][$i]['durum'] = 'atlandı';
            update_option('ec_tn_plan', $plan, false);
            continue;
        }
        $sonuc = ec_tn_gonder_bir($k);
        $kayit = [time(), $sonuc === true ? 'ok' : $sonuc, $k['firma'] ?? ''];
        $anahtar = ($k['tur'] ?? 'ilk') === 'hatirlatma' ? 'ec_tn_hatirlatma' : 'ec_tn_gonderim';
        $g = (array) get_option($anahtar, []);
        $g[$k['email']] = $kayit;
        update_option($anahtar, $g, false);
        update_option('ec_tn_son_gonderim', time(), false);
        $plan['liste'][$i]['durum'] = $sonuc === true ? 'gönderildi ' . $simdi->format('H:i') : 'hata';
        update_option('ec_tn_plan', $plan, false);
        if ($sonuc !== true) {
            ec_tn_tg("⚠️ Tanıtım maili gönderilemedi\n" . esc_html($k['firma'] ?? '') . ' · ' . esc_html($k['email']) . "\n" . esc_html((string) $sonuc));
        }
        if (!array_filter($plan['liste'], fn($x) => $x['durum'] === 'bekliyor')) {
            ec_tn_gun_ozeti($plan);
        }
        return $k['email'] . ' → ' . ($sonuc === true ? 'gönderildi' : $sonuc);
    }
    return 'bugün bitti';
}

/* ---------------- Telegram ---------------- */

function ec_tn_tg(string $txt): void
{
    if (function_exists('ec_tg_send') && function_exists('ec_tg_settings') && ($c = ec_tg_settings()['admin_chat'] ?? '')) {
        $GLOBALS['ec_tg_no_translate'] = true;
        ec_tg_send($c, $txt);
        unset($GLOBALS['ec_tg_no_translate']);
    }
}

function ec_tn_satir(int $no, array $k): string
{
    $tur = ($k['tur'] ?? 'ilk') === 'hatirlatma' ? 'hatırlatma' : 'ilk mail';
    $grup = ($k['grup'] ?? 'emlak') === 'insaat' ? 'inşaat' : 'emlak';
    return $no . '. ' . ($k['saat'] ?? '') . ' <b>' . esc_html($k['firma'] ?? '') . '</b>' . "\n    " . esc_html($k['email']) . ' · ' . $grup . ' · ' . $tur . ' · ' . strtoupper($k['dil'] ?? 'tr');
}

function ec_tn_plan_bildir(array $plan): void
{
    $kalan = count((array) get_option('ec_tn_kuyruk', []));
    if (!$plan['liste']) {
        ec_tn_tg("📧 Bugün gönderilecek tanıtım maili yok (kuyruk boş). Gönderim kapatıldı.");
        update_option('ec_tn_aktif', 0, false);
        return;
    }
    $s = [];
    foreach ($plan['liste'] as $i => $k) {
        $s[] = ec_tn_satir($i + 1, $k);
    }
    ec_tn_tg("📧 <b>Bugünkü tanıtım mailleri</b> (" . EC_TN_BASLA . "'den itibaren " . EC_TN_ARA_DK . " dk arayla)\n\n" . implode("\n", $s)
        . "\n\nKuyrukta kalan: $kalan\nBirini çıkarmak için: <i>/mailcikar 3</i> (bir daha yazılmaz)\nHepsini durdur: <i>/maildurdur</i> · Durum: <i>/mail</i>");
}

function ec_tn_gun_ozeti(array $plan): void
{
    $ok = count(array_filter($plan['liste'], fn($k) => str_starts_with($k['durum'], 'gönderildi')));
    $kalan = count((array) get_option('ec_tn_kuyruk', []));
    ec_tn_tg("📧 Bugünkü tanıtım mailleri tamamlandı: $ok gönderildi. Kuyrukta $kalan kaldı.\nCevaplar " . EC_TN_GONDEREN . " kutusuna gelir; \"hayır\" diyen olursa <i>/mailcikar e-posta</i> yazın.");
}

/** Akşam: günün gönderimlerinin Telegram özeti + bir örneğin yöneticinin adresine kopyası */
function ec_tn_aksam_ozeti(array $plan): void
{
    $liste = (array) ($plan['liste'] ?? []);
    $ok = $digerleri = [];
    foreach ($liste as $i => $k) {
        $satir = ec_tn_satir($i + 1, $k) . ' — ' . esc_html($k['durum']);
        if (str_starts_with($k['durum'], 'gönderildi')) {
            $ok[] = $satir;
        } else {
            $digerleri[] = $satir;
        }
    }
    $ilk = count(array_filter($liste, fn($k) => str_starts_with($k['durum'], 'gönderildi') && ($k['tur'] ?? 'ilk') !== 'hatirlatma'));
    $gun = $plan['gun'] ?? '';
    $ret = array_filter((array) get_option('ec_tn_ret', []), fn($t) => is_numeric($t) && wp_date('Y-m-d', (int) $t, ec_tn_tz()) === $gun);
    $ornek = ec_tn_ornek_gonder($liste);
    ec_tn_tg('🌙 <b>Bugünkü tanıtım mailleri — özet</b> (' . esc_html($gun) . ")\n"
        . count($ok) . ' gönderildi (' . $ilk . ' ilk mail, ' . (count($ok) - $ilk) . " hatırlatma)\n\n"
        . ($ok ? implode("\n", $ok) : 'Bugün gönderim olmadı.')
        . ($digerleri ? "\n\n<b>Gönderilmeyenler</b>\n" . implode("\n", $digerleri) : '')
        . ($ret ? "\n\n🚫 Bugün listeden çıkan: " . esc_html(implode(', ', array_keys($ret))) : '')
        . "\n\nKuyrukta kalan: " . count((array) get_option('ec_tn_kuyruk', []))
        . ($ornek ? "\n📨 Bir örneği " . esc_html($ornek) . ' adresine gönderildi.' : '')
        . "\nCevaplar " . EC_TN_GONDEREN . ' kutusuna gelir.');
}

/** Günün ilk gönderilen mailinin aynısını (konu başında [Örnek]) yöneticiye yollar; gönderim kaydına yazılmaz. */
function ec_tn_ornek_gonder(array $liste, string $adres = ''): string
{
    $adres = $adres ?: (string) get_option('ec_tn_ornek_adres', '');
    if (!is_email($adres)) {
        return '';
    }
    // Kullanıcı kararı (21.12): günde en fazla BİR örnek (Telegram talimatıyla gönderilen de sayılır)
    $bugun = (new DateTime('now', ec_tn_tz()))->format('Y-m-d');
    if (get_option('ec_tn_ornek_son') === $bugun) {
        return '';
    }
    foreach ($liste as $k) {
        if (!str_starts_with((string) ($k['durum'] ?? ''), 'gönderildi')) {
            continue;
        }
        $filtre = fn($a) => array_merge($a, ['subject' => '[Örnek · ' . ($k['firma'] ?? '') . '] ' . $a['subject']]);
        add_filter('wp_mail', $filtre);
        $k['email'] = $adres; // çıkış bağlantısı firmaya değil örnek adrese bağlansın
        $s = ec_tn_gonder_bir($k);
        remove_filter('wp_mail', $filtre);
        if ($s === true) {
            update_option('ec_tn_ornek_son', $bugun, false);
        }
        return $s === true ? $adres : '';
    }
    return '';
}

add_filter('ec_tga_command_extra', function ($done, string $chat, string $cmd, string $arg) {
    if ($done || !in_array($cmd, ['/mail', '/mailcikar', '/maildurdur', '/mailbaslat'], true)) {
        return $done;
    }
    $plan = (array) get_option('ec_tn_plan', []);
    switch ($cmd) {
        case '/maildurdur':
            update_option('ec_tn_aktif', 0, false);
            ec_tg_send($chat, '⏸ Tanıtım mailleri durduruldu. Yeniden başlatmak için <i>/mailbaslat</i>');
            return true;
        case '/mailbaslat':
            update_option('ec_tn_aktif', 1, false);
            ec_tg_send($chat, '▶️ Tanıtım mailleri açık: hafta içi ' . EC_TN_LISTE_SAATI . "'da liste, " . EC_TN_BASLA . "'den itibaren gönderim.");
            return true;
        case '/mailcikar':
            $a = strtolower(trim($arg));
            if ($a === '') {
                ec_tg_send($chat, 'Kullanım: <i>/mailcikar 3</i> (bugünkü listedeki sıra), <i>/mailcikar info@firma.com</i> ya da <i>/mailcikar @firma.com</i>');
                return true;
            }
            if (ctype_digit($a) && ($plan['gun'] ?? '') && isset($plan['liste'][(int) $a - 1])) {
                $a = $plan['liste'][(int) $a - 1]['email'];
            }
            if (!str_contains($a, '@')) {
                ec_tg_send($chat, 'Bulunamadı. Sıra numarası, e-posta ya da @alanadi yazın.');
                return true;
            }
            ec_tn_ret_ekle($a);
            ec_tg_send($chat, '🚫 ' . esc_html($a) . ' ret listesine eklendi; bu adrese bir daha yazılmayacak.');
            return true;
        default:
            $s = [];
            foreach ((array) ($plan['liste'] ?? []) as $i => $k) {
                $s[] = ec_tn_satir($i + 1, $k) . ' — ' . esc_html($k['durum']);
            }
            $ilk = count((array) get_option('ec_tn_gonderim', []));
            $hat = count((array) get_option('ec_tn_hatirlatma', []));
            ec_tg_send($chat, '📧 <b>Tanıtım mailleri</b> ' . (get_option('ec_tn_aktif') ? 'AÇIK' : 'KAPALI')
                . "\nToplam ilk mail: $ilk · hatırlatma: $hat · ret: " . count((array) get_option('ec_tn_ret', []))
                . ' · kuyrukta: ' . count((array) get_option('ec_tn_kuyruk', []))
                . ($s ? "\n\n<b>" . esc_html($plan['gun']) . "</b>\n" . implode("\n", $s) : ''));
            return true;
    }
}, 10, 4);

/* ---------------- Telegram'dan düz yazı / sesli talimat ---------------- */

/** Yönetici düz yazıyla (ya da sesle) tanıtım maili talimatı verirse yapay zekâ ile anlaşılıp uygulanır. */
add_filter('ec_tga_text_extra', function ($done, string $chat, string $text) {
    if ($done || !preg_match('/\b(mail|maili|mailler|e-?posta|tanıtım|gönderim|kuyru|ret listesi)/iu', $text)) {
        return $done;
    }
    ec_tg_api('sendChatAction', ['chat_id' => $chat, 'action' => 'typing'], false);
    ec_tg_defer(function () use ($chat, $text) {
        ec_tn_talimat_isle($chat, $text);
    });
    return true;
}, 10, 3);

function ec_tn_talimat_isle(string $chat, string $text): void
{
    $plan = (array) get_option('ec_tn_plan', []);
    $bugun = [];
    foreach ((array) ($plan['liste'] ?? []) as $i => $k) {
        $bugun[] = ($i + 1) . '. ' . $k['saat'] . ' ' . ($k['firma'] ?? '') . ' <' . $k['email'] . '> ' . $k['durum'];
    }
    $sistem = "Sen AdaCasa'nın emlak ofislerine giden tanıtım e-postası sisteminin asistanısın. Yöneticinin Türkçe talimatını işlemlere çevir.\n"
        . "İşlemler: durdur (tüm gönderimi durdur), baslat (yeniden başlat), cikar (hedef: e-posta, @alanadi, bugünkü listedeki sıra numarası ya da firma adı; bir daha yazılmaz), "
        . "gunluk (sayi: günde kaç mail, 1-30), ekle (firma, email, dil tr|en, grup emlak|insaat: kuyruğun başına yeni firma), "
        . "bugunu_atla (bugün kalan gönderimleri yarına bırak), durum (durumu göster), not (bu sistemle yapılamayan ya da belirsiz istek: metni aynen hedefe yaz).\n"
        . "Emin olmadığın şeyi uydurma; belirsizse not kullan. yanit: yöneticiye kısa, sade Türkçe özet.";
    $sema = [
        'type' => 'object', 'additionalProperties' => false, 'required' => ['islemler', 'yanit'],
        'properties' => [
            'yanit' => ['type' => 'string'],
            'islemler' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false,
                'required' => ['tur', 'hedef', 'sayi', 'firma', 'email', 'dil', 'grup'],
                'properties' => [
                    'tur' => ['type' => 'string', 'enum' => ['durdur', 'baslat', 'cikar', 'gunluk', 'ekle', 'bugunu_atla', 'durum', 'not']],
                    'hedef' => ['type' => 'string'], 'sayi' => ['type' => 'integer'], 'firma' => ['type' => 'string'],
                    'email' => ['type' => 'string'], 'dil' => ['type' => 'string'], 'grup' => ['type' => 'string'],
                ],
            ]],
        ],
    ];
    $r = function_exists('ec_crm_ai_call')
        ? ec_crm_ai_call($sistem, "Bugünkü liste:\n" . implode("\n", $bugun) . "\n\nTalimat: " . $text, $sema, 800)
        : new WP_Error('yok', 'Yapay zekâ yok');
    if (is_wp_error($r) || !is_array($r)) {
        ec_tn_talimat_kaydet($text);
        ec_tg_send($chat, "📝 Talimatınızı not aldım (yapay zekâ şu an yanıt vermedi). Kısa komutlar her zaman çalışır: /mail, /mailcikar 3, /maildurdur, /mailbaslat");
        return;
    }
    $sonuc = [];
    foreach ((array) ($r['islemler'] ?? []) as $is) {
        $sonuc[] = ec_tn_islem_uygula($chat, (array) $is, $text);
    }
    $sonuc = array_filter($sonuc);
    ec_tg_send($chat, '🤖 ' . esc_html((string) ($r['yanit'] ?? '')) . ($sonuc ? "\n\n" . implode("\n", $sonuc) : ''));
}

/** Yapay zekânın çıkardığı tek işlemi uygular; Telegram için kısa sonuç satırı döndürür. */
function ec_tn_islem_uygula(string $chat, array $is, string $metin): string
{
    $plan = (array) get_option('ec_tn_plan', []);
    switch ($is['tur'] ?? '') {
        case 'durdur':
            update_option('ec_tn_aktif', 0, false);
            return '⏸ Gönderim durduruldu.';
        case 'baslat':
            update_option('ec_tn_aktif', 1, false);
            return '▶️ Gönderim açık.';
        case 'gunluk':
            $n = max(1, min(30, (int) ($is['sayi'] ?? 0)));
            update_option('ec_tn_gunluk', $n, false);
            return "🔢 Günlük sayı: $n (yarınki listeden itibaren).";
        case 'durum':
            return '📧 ' . (get_option('ec_tn_aktif') ? 'AÇIK' : 'KAPALI') . ' · kuyruk ' . count((array) get_option('ec_tn_kuyruk', [])) . ' · ret ' . count((array) get_option('ec_tn_ret', []));
        case 'cikar':
            $h = strtolower(trim((string) ($is['hedef'] ?? '')));
            $adresler = [];
            if (ctype_digit($h) && isset($plan['liste'][(int) $h - 1])) {
                $adresler[] = $plan['liste'][(int) $h - 1]['email'];
            } elseif (str_contains($h, '@')) {
                $adresler[] = $h;
            } elseif (mb_strlen($h) >= 3) {
                $hepsi = array_merge((array) ($plan['liste'] ?? []), (array) get_option('ec_tn_kuyruk', []));
                foreach ($hepsi as $k) {
                    if (str_contains(mb_strtolower((string) ($k['firma'] ?? '')), mb_strtolower($h))) {
                        $adresler[] = strtolower($k['email']);
                    }
                }
            }
            $adresler = array_unique($adresler);
            if (!$adresler) {
                return '❓ "' . esc_html($h) . '" bulunamadı; /mailcikar e-posta ile yazabilirsiniz.';
            }
            foreach ($adresler as $a) {
                ec_tn_ret_ekle($a);
            }
            return '🚫 Çıkarıldı (bir daha yazılmaz): ' . esc_html(implode(', ', $adresler));
        case 'ekle':
            $e = strtolower(trim((string) ($is['email'] ?? '')));
            if (!is_email($e)) {
                return '❓ Eklenecek firmanın e-postası anlaşılamadı.';
            }
            if (ec_tn_reddedildi($e) || isset(((array) get_option('ec_tn_gonderim', []))[$e])) {
                return '⚠️ ' . esc_html($e) . ' daha önce yazılmış ya da ret listesinde; eklenmedi.';
            }
            $kuyruk = (array) get_option('ec_tn_kuyruk', []);
            array_unshift($kuyruk, [
                'email' => $e, 'firma' => sanitize_text_field((string) ($is['firma'] ?? '')) ?: $e,
                'dil' => ($is['dil'] ?? '') === 'en' ? 'en' : 'tr', 'grup' => ($is['grup'] ?? '') === 'insaat' ? 'insaat' : 'emlak', 'tur' => 'ilk',
            ]);
            update_option('ec_tn_kuyruk', $kuyruk, false);
            return '➕ Kuyruğun başına eklendi: ' . esc_html(($is['firma'] ?? '') . ' <' . $e . '>');
        case 'bugunu_atla':
            $geri = [];
            foreach ((array) ($plan['liste'] ?? []) as $i => $k) {
                if ($k['durum'] === 'bekliyor') {
                    $plan['liste'][$i]['durum'] = 'yarına kaldı';
                    unset($k['saat'], $k['durum']);
                    $geri[] = $k;
                }
            }
            if ($geri) {
                update_option('ec_tn_kuyruk', array_merge($geri, (array) get_option('ec_tn_kuyruk', [])), false);
                update_option('ec_tn_plan', $plan, false);
            }
            return '⏭ Bugün kalan ' . count($geri) . ' mail yarına bırakıldı.';
        case 'not':
            ec_tn_talimat_kaydet((string) ($is['hedef'] ?? '') ?: $metin);
            return '📝 Not alındı; bu isteği sistem kendisi yapamıyor, Claude bir sonraki çalışmada uygulayacak.';
    }
    return '';
}

function ec_tn_talimat_kaydet(string $t): void
{
    $l = (array) get_option('ec_tn_talimat', []);
    $l[] = ['zaman' => time(), 'metin' => mb_substr($t, 0, 1000), 'durum' => 'yeni'];
    update_option('ec_tn_talimat', array_slice($l, -50), false);
}

/* ---------------- Ret listesi ve tek tıkla çıkış ---------------- */

function ec_tn_reddedildi(string $email): bool
{
    $ret = (array) get_option('ec_tn_ret', []);
    $email = strtolower($email);
    $alan = substr((string) strrchr($email, '@'), 1);
    return isset($ret[$email]) || isset($ret['@' . $alan]);
}

function ec_tn_ret_ekle(string $a): void
{
    $ret = (array) get_option('ec_tn_ret', []);
    $ret[strtolower($a)] = time();
    update_option('ec_tn_ret', $ret, false);
}

function ec_tn_cikis_adresi(string $email): string
{
    $e = rtrim(strtr(base64_encode(strtolower($email)), '+/', '-_'), '=');
    return home_url('/?ec_tn_cik=' . $e . '&t=' . substr(hash_hmac('sha256', strtolower($email), wp_salt('auth') . 'ec_tn'), 0, 12));
}

add_action('init', function () {
    if (empty($_GET['ec_tn_cik']) || empty($_GET['t'])) {
        return;
    }
    $email = strtolower((string) base64_decode(strtr((string) $_GET['ec_tn_cik'], '-_', '+/')));
    $ok = is_email($email) && hash_equals(substr(hash_hmac('sha256', $email, wp_salt('auth') . 'ec_tn'), 0, 12), (string) $_GET['t']);
    nocache_headers();
    header('X-Robots-Tag: noindex');
    if ($ok && !ec_tn_reddedildi($email)) {
        ec_tn_ret_ekle($email);
        ec_tn_tg('🚫 Tanıtım maili: ' . esc_html($email) . ' "bir daha yazmayın" bağlantısına tıkladı; ret listesine eklendi.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { // List-Unsubscribe-Post (tek tıkla)
        status_header(200);
        exit;
    }
    status_header($ok ? 200 : 400);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>AdaCasa</title>'
        . '<body style="font-family:Arial,sans-serif;max-width:560px;margin:60px auto;padding:0 16px;color:#1c2633;line-height:1.6">'
        . ($ok ? '<h1 style="font-size:22px">Listeden çıkarıldınız</h1><p>Bu adrese bir daha tanıtım e-postası göndermeyeceğiz. Rahatsızlık için özür dileriz.</p><p lang="en"><i>You have been removed. We will not email this address again.</i></p>'
            : '<h1 style="font-size:22px">Bağlantı geçersiz</h1><p>Lütfen ' . EC_TN_GONDEREN . ' adresine "hayır" yazın, sizi elle çıkaralım.</p>')
        . '<p><a href="https://adacasa.com/">adacasa.com</a></p></body>';
    exit;
}, 1);

/* ---------------- Metinler ---------------- */

/** Hitap: parantez içi açıklamaları atar ("Tricon (Noyan & Dörter)" → "Tricon") */
function ec_tn_hitap(array $k): string
{
    if (!empty($k['kisi'])) {
        return trim($k['kisi']);
    }
    $f = trim(preg_replace('/\s*\([^)]*\)/u', '', (string) ($k['firma'] ?? '')));
    return trim(preg_replace('/\s+/u', ' ', $f));
}

function ec_tn_metin(array $k): array
{
    $firma = ec_tn_hitap($k);
    $kisi = !empty($k['kisi']);
    $insaat = ($k['grup'] ?? 'emlak') === 'insaat';
    $hat = ($k['tur'] ?? 'ilk') === 'hatirlatma';
    $cik = ec_tn_cikis_adresi($k['email']);

    if (($k['dil'] ?? 'tr') === 'en') {
        $selam = 'Dear ' . ($firma === '' ? 'Sir or Madam' : ($kisi ? $firma : "$firma team")) . ",\n\n";
        $imza = "Kind regards,\nUmut Demir Özdemir\nFounder, AdaCasa\nWhatsApp: +90 548 857 01 07\n" . EC_TN_GONDEREN . " · https://adacasa.com\n\n--\n"
            . "We sent this message to the contact address published on your company website. To stop receiving our introduction emails: $cik";
        if ($hat) {
            $konu = "$firma – a short follow-up about AdaCasa";
            $govde = $selam
                . "In early December I sent you a short introduction to AdaCasa; in case it got lost, here is a brief reminder.\n\n"
                . "AdaCasa (adacasa.com) is a new property platform for North Cyprus in Turkish, English, Russian, German and Arabic. You send photos and a few lines (or a voice message) on Telegram; the listing is prepared in five languages and posted automatically to Facebook and Instagram.\n"
                . ($insaat ? "For developers there are five-language project pages with a live unit/stock table, payment plan and construction updates; the first 10 projects get 3 months free.\n" : '')
                . "Our first 100 firms use the Premium package free for 12 months: no contract, no card.\n\n"
                . "More: https://adacasa.com/en/for-agents/\n\n"
                . "If you'd like a 15-minute demo, just reply or message me on WhatsApp. If now isn't the right time, that's completely fine; we'll be glad to help whenever it suits you.\n\n"
                . $imza;
            return [$konu, $govde];
        }
        $konu = $insaat ? "$firma – five-language project pages on AdaCasa (North Cyprus)" : "$firma – AdaCasa, a new five-language property platform for North Cyprus";
        $govde = $selam
            . "AdaCasa is an AI-powered, full-featured property platform we built for North Cyprus, published in Turkish, English, Russian, German and Arabic, and designed to greatly reduce the work of adding listings. In short:\n\n"
            . ($insaat
                ? "- Project page: each project gets its own five-language page with a live unit/stock table (paste from Excel), payment plan, construction updates, nearby places and developer details.\n"
                . "- Foreign buyers read it in their own language and currency; their questions reach you summarised in Turkish, and buyer requests that match your projects are sent to you.\n"
                . "- Listings for resale units are posted from Telegram (photos + a few lines or a voice note) and shared automatically to Facebook and Instagram.\n\n"
                . "Prices are public: Project Standard £119/month, Project Premium £199/month (top placement). Launch offer: the first 10 projects get 3 months free, and the first 100 firms (agencies and developers) use our Premium package free for 12 months. No contract, no card; we notify you 30 days before any paid period.\n\n"
                : "- Listing in minutes: send photos and a few lines (or a voice message) on Telegram; the listing is ready in five languages. You can also use the web panel.\n"
                . "- Reach: every listing is posted automatically to Facebook and Instagram, and our browser extension copies it to other portals in one click.\n"
                . "- Clients: foreign buyers see your listing in their language and currency; their questions reach you summarised. Buyer requests are sent to member agencies.\n"
                . "- Office tools: client follow-up (CRM), a shared listing pool between agencies, rent and property management, and commission-free online booking for holiday rentals (AdaBook).\n\n"
                . "Prices are public: Basic £19, Standard £39, Premium £59 per month. Our first 100 firms use Premium free for 12 months: no contract, no card; we notify you 30 days before it ends.\n\n")
            . "For our first 100 members, everything is free for one year (showcase and featured placements excluded). After that, we will do our best to support any friends who are not satisfied with the results, and of course members can end their membership at any time without any obligation to pay.\n\n"
            . "Please take a look at the guides we prepared for you:\n"
            . "For agents: https://adacasa.com/en/for-agents/\n"
            . "Guide (PDF): https://adacasa.com/dosya/AdaCasa-Agents-Guide-EN-v16.pdf\n\n"
            . "I'd be glad to show you in a 15-minute visit at a time that suits you.\n\n"
            . $imza;
        return [$konu, $govde];
    }

    $selam = ($firma === '' ? 'Merhaba' : ($kisi ? "Merhaba $firma" : "Merhaba $firma ekibi")) . ",\n\n";
    $imza = "Saygılarımla,\nUmut Demir Özdemir\nAdaCasa · Kurucu\nWhatsApp: +90 548 857 01 07\n" . EC_TN_GONDEREN . " · https://adacasa.com\n\n--\n"
        . "Bu e-postayı firmanızın web sitesinde yayımlanan iletişim adresine gönderdik. Tanıtım e-postalarımızı almak istemezseniz: $cik";
    if ($hat) {
        $konu = "$firma – AdaCasa hakkında kısa bir hatırlatma";
        $govde = $selam
            . "Aralık başında AdaCasa'yı tanıtan kısa bir e-posta göndermiştim; gözden kaçmış olabilir diye kısaca hatırlatıyorum.\n\n"
            . "AdaCasa (adacasa.com), Kuzey Kıbrıs için Türkçe, İngilizce, Rusça, Almanca ve Arapça yayın yapan yeni bir emlak platformu. Telegram'dan fotoğraf gönderip birkaç cümle yazmanız ya da sesli anlatmanız yeterli; ilan beş dilde hazırlanır, Facebook ve Instagram'da otomatik paylaşılır.\n"
            . ($insaat ? "Projeleriniz için stok tablosu, ödeme planı ve inşaat günlüğü olan beş dilli proje sayfası açabilirsiniz; ilk 10 proje 3 ay ücretsiz.\n" : '')
            . "İlk 100 firma Premium paketi 12 ay ücretsiz kullanıyor; taahhüt yok, kart istenmez.\n\n"
            . "Kısa bilgi: https://adacasa.com/tr/emlakcilar-icin/\n\n"
            . "15 dakikalık bir tanıtım isterseniz bu e-postayı yanıtlamanız ya da WhatsApp'tan yazmanız yeterli. Şu an önceliğiniz değilse hiç sorun değil; ileride ne zaman isterseniz memnuniyetle yardımcı oluruz.\n\n"
            . $imza;
        return [$konu, $govde];
    }
    $konu = $insaat ? "$firma – projeleriniz için 5 dilli proje sayfası: AdaCasa" : "$firma – KKTC'nin 5 dilli yeni emlak platformu: AdaCasa";
    $govde = $selam
        . "AdaCasa, Kuzey Kıbrıs için kurduğumuz ve Türkçe, İngilizce, Rusça, Almanca, Arapça yayın yapan, ilan ekleme yükünüzü ciddi oranda düşürecek yapay zeka destekli tam anlamıyla ve her yönüyle bir emlak platformu. Kısaca:\n\n"
        . ($insaat
            ? "- Proje sayfası: her projeniz için beş dilde ayrı sayfa; canlı stok tablosu (Excel'den yapıştırılır), ödeme planı, inşaat günlüğü, yakın yerler ve firma bilgileri.\n"
            . "- Yabancı alıcı projeyi kendi dilinde ve para biriminde görür; soruları size Türkçe özetle gelir, projenize uyan alıcı talepleri size iletilir.\n"
            . "- Tekil daire ilanları Telegram'dan (fotoğraf + birkaç cümle ya da sesli mesaj) girilir, Facebook ve Instagram'da otomatik paylaşılır.\n\n"
            . "Fiyatlar sitede açık: Proje Standart aylık £119, Proje Premium aylık £199 (ana sayfa ve liste başı). Lansmana özel ilk 10 proje 3 ay ücretsiz; ayrıca ilk 100 firma (emlak ofisi ve inşaat firması) Premium paketi 12 ay ücretsiz kullanır. Taahhüt yok, kart istenmez; ücretli döneme geçmeden 30 gün önce haber veririz.\n\n"
            : "- İlan girmek: Telegram'dan fotoğrafları gönderip birkaç cümle yazmanız ya da sesli anlatmanız yeterli; ilan birkaç dakikada beş dilde hazır olur. İsterseniz sitedeki panelden de girebilirsiniz.\n"
            . "- Paylaşım: her ilan Facebook ve Instagram'da otomatik paylaşılır; tarayıcı eklentimiz aynı ilanı diğer ilan sitelerine tek tıkla aktarır.\n"
            . "- Müşteri: yabancı alıcı ilanı kendi dilinde ve para biriminde görür, soruları size özetle gelir. Aradığını bulamayan alıcının talebi üye ofislere iletilir.\n"
            . "- Ofis araçları: müşteri takibi (CRM), ofisler arası ortak ilan havuzu, kira ve mülk yönetimi, günlük kiralıklar için komisyonsuz online rezervasyon (AdaBook).\n\n"
            . "Fiyatlar sitede açık: Basic aylık £19, Standart £39, Premium £59. İlk 100 firma Premium paketi 12 ay ücretsiz kullanır; taahhüt yok, kart istenmez, süre bitmeden 30 gün önce haber veririz.\n\n")
        . "İlk 100 üyemize 1 yıl tüm kullanım (vitrin ve öne çıkarma hariç) ücretsizdir ve sonrasında geri dönüşlerden memnun kalmayan dostlarımız için elimizden gelen desteği vereceğiz ancak tabi ki dileyen üyelerimiz hiçbir ücret ödeme zorunluluğu olmadan üyeliklerini sonlandırabileceklerdir.\n\n"
        . "Lütfen sizler için hazırladığımız rehberlerimize göz atın,\n"
        . "Emlakçılar için: https://adacasa.com/tr/emlakcilar-icin/\n"
        . "Emlakçı rehberi (PDF): https://adacasa.com/dosya/AdaCasa-Emlakci-Rehberi-v26.pdf\n\n"
        . "Uygun bir zamanınızda 15 dakikalık kısa bir ziyaretle göstermek isterim.\n\n"
        . $imza;
    return [$konu, $govde];
}

/** Düz metinden sade HTML: adresler bağlantıya döner, çıkış bağlantısı kısa yazıyla */
function ec_tn_html(string $metin): string
{
    $h = esc_html($metin);
    $h = preg_replace('~(To stop receiving our introduction emails|Tanıtım e-postalarımızı almak istemezseniz): (https://\S+)~u', '$1: <a href="$2" style="color:#6b7785">' . '&#8594;</a>', $h);
    $h = preg_replace('~(?<!href=")(https://[^\s<]+)~u', '<a href="$1" style="color:#0a5c8f">$1</a>', $h);
    $h = preg_replace('~(&#8594;)</a>~u', 'tıklayın / click</a>', $h);
    return '<!doctype html><html><body style="margin:0;padding:16px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#1c2633">'
        . '<div style="max-width:640px">' . nl2br($h) . '</div></body></html>';
}

/** Tek e-posta gönderir; sonuç: true | hata metni */
function ec_tn_gonder_bir(array $k)
{
    [$konu, $govde] = ec_tn_metin($k);
    $ayar = function ($m) use ($govde) {
        $m->AltBody = $govde;
        $m->Sender = EC_TN_GONDEREN; // zarf göndereni (SPF) alan adıyla aynı
        $m->CharSet = 'UTF-8';
        if (is_executable('/usr/sbin/sendmail')) { // teslim bildirimi (DSN)
            $m->isSendmail();
            $m->Sendmail = '/usr/sbin/sendmail -N failure,delay';
        }
    };
    add_action('phpmailer_init', $ayar);
    $ok = wp_mail($k['email'], $konu, ec_tn_html($govde), [
        'From: ' . EC_TN_AD . ' <' . EC_TN_GONDEREN . '>',
        'Reply-To: ' . EC_TN_GONDEREN,
        'Content-Type: text/html; charset=UTF-8',
        'List-Unsubscribe: <' . ec_tn_cikis_adresi($k['email']) . '>, <mailto:' . EC_TN_GONDEREN . '?subject=Listeden%20cikar>',
        'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
    ]);
    remove_action('phpmailer_init', $ayar);
    if ($ok) {
        return true;
    }
    global $phpmailer;
    return 'hata: ' . (is_object($phpmailer) ? $phpmailer->ErrorInfo : 'wp_mail false');
}
