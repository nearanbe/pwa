<?php
/**
 * Plugin Name: AdaCasa tanıtım e-postaları
 * Description: Emlak ofislerine ve inşaat firmalarına tek tek, insan temposunda (hafta içi mesai, rastgele aralıklar, öğle arası ve kısa molalar) kibar tanıtım e-postası gönderir. Ret listesi tutulur, aynı adrese ikinci kez yazılmaz. Teslim (DSN) ve okundu bilgisi istenir; bildirimler bilgi@adacasa.com kutusuna gelir.
 * Version: 1.6.0
 *
 * Seçenekler:
 *   ec_tn_aktif    (bool)  gönderim açık mı
 *   ec_tn_gunluk   (int)   isteğe bağlı günlük üst sınır (0 = yok, varsayılan)
 *   ec_tn_kuyruk   (array) [{email, firma, dil(tr|en), oncelik}]
 *   ec_tn_gonderim (array) email => [zaman, sonuç]
 *   ec_tn_ret      (array) email/alan adı => zaman (bir daha yazılmaz)
 */
if (!defined('ABSPATH')) {
    exit;
}

const EC_TN_GONDEREN = 'bilgi@adacasa.com';
const EC_TN_AD = 'Umut Demir Özdemir · AdaCasa';
const EC_TN_PDF = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Emlakci-Rehberi.pdf';

add_action('init', function () {
    if (wp_get_scheduled_event('ec_tn_gonder') && wp_get_schedule('ec_tn_gonder')) {
        wp_clear_scheduled_hook('ec_tn_gonder'); // eski 20 dakikalık tekrarlı olay
    }
    if (get_option('ec_tn_aktif') && !wp_next_scheduled('ec_tn_gonder')) {
        wp_schedule_single_event(time() + 60, 'ec_tn_gonder');
    }
});
add_action('ec_tn_gonder', function () {
    $r = ec_tn_calis();
    if (get_option('ec_tn_aktif')) {
        wp_schedule_single_event(time() + ec_tn_sonraki($r), 'ec_tn_gonder');
    }
});

/** Bir sonraki denemeye kadar beklenecek saniye: insan temposu */
function ec_tn_sonraki(string $sonuc): int
{
    if (in_array($sonuc, ['mesai dışı', 'mola', 'günlük sınır'], true)) {
        return wp_rand(240, 600);
    }
    $b = wp_rand(2 * 60, 5 * 60);             // iki mail arası 2–5 dakika
    if (wp_rand(1, 100) <= 4) {
        $b += wp_rand(4 * 60, 8 * 60);        // ara sıra kısa mola
    }
    return $b;
}

/** Mesai: hafta içi; başlangıç ve bitiş her gün birkaç dakika oynar, öğle arası 12:35–13:40 civarı */
function ec_tn_mesai(DateTime $s): string
{
    if ((int) $s->format('N') > 5) {
        return 'mesai dışı';
    }
    $dk = (int) $s->format('G') * 60 + (int) $s->format('i');
    $gun = (int) $s->format('z');
    $sap = fn($n) => (crc32($gun . $n) % 21) - 10; // gün başına sabit ±10 dk
    if ($dk < 9 * 60 + 15 + $sap('b') || $dk > 17 * 60 + 40 + $sap('s')) {
        return 'mesai dışı';
    }
    return '';
}

/** Hitap: parantez içi açıklamaları atar ("Tricon (Noyan & Dörter)" → "Tricon"); kişi adı verildiyse "Aysel Hanım" */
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
    if (($k['dil'] ?? 'tr') === 'en') {
        $konu = 'AdaCasa: a 5-language property listing site for North Cyprus, Premium free for 12 months';
        $govde = "Dear " . ($firma === '' ? 'Sir or Madam' : ($kisi ? $firma : "$firma team")) . ",\n\n"
            . "My name is Umut Demir Özdemir, founder of AdaCasa (adacasa.com), a new property listing site for North Cyprus published in Turkish, English, Russian, German and Arabic.\n\n"
            . "Why AdaCasa? We take over the tasks that cost estate agents the most time:\n"
            . "- No more typing listings into forms at a computer. Send the photos on Telegram and write a few sentences or simply record a voice message; your listing is ready in five languages within minutes.\n"
            . "- No more entering the same listing on every portal. Our browser extension transfers your listing to other well-known Cyprus property portals in one click: it fills in the form and uploads the photos; you still press \"publish\" yourself.\n"
            . "- Price changes, removing photos or marking a property as sold are done on Telegram in one sentence; the listing updates in all five languages.\n"
            . "- New clients come to you: buyers who can't find what they need leave a property request that goes to every registered agency at once.\n"
            . "- Foreign buyers see your listing in their own language and currency, with an estimated total cost, so the enquiries you get are better prepared and more serious.\n\n"
            . "Our site is now live; however, the listings you currently see are demo listings we published to showcase the system. Before we take on the first real listings, the views of experienced agents and agencies in the field are very valuable to us. Our prices are public and affordable: a single listing is £10, unlimited listings with the Standard package are £100 a month, and Premium (adding transfer to other portals and automatic Facebook/Instagram posting) is £150 a month. As a launch offer, our first 100 member agencies will use Premium free of charge for 12 months, with no contract and no card required; we will remind you 30 days before it ends, and if you don't continue your listings are not deleted.\n\n"
            . "Our page for estate agents: https://adacasa.com/en/for-agents/\n"
            . "Our short introduction guide (4-page PDF, in Turkish): " . EC_TN_PDF . "\n\n"
            . "I would be very glad to pay you a short visit at a time convenient for you.\n\n"
            . "Kind regards,\n"
            . "Umut Demir Özdemir\n"
            . "Founder, AdaCasa\n"
            . "WhatsApp: +90 548 857 01 07 · Reach me here: https://wa.me/905488570107\n"
            . "bilgi@adacasa.com · https://adacasa.com\n\n"
            . "--\n"
            . "We are sending this once to the contact address published on your company website. If you'd rather not hear from us again, simply reply \"no\" and we will remove you right away.";
    } else {
        $konu = 'AdaCasa: KKTC için 5 dilde yayın yapan emlak ilan sitesi, ilk 100 ofise 12 ay ücretsiz';
        $govde = ($firma === '' ? 'Merhaba' : ($kisi ? "Merhaba $firma" : "Merhaba $firma ekibi")) . ",\n\n"
            . "Ben Umut Demir Özdemir, AdaCasa'nın kurucusuyum. adacasa.com, Kuzey Kıbrıs için kurduğumuz; Türkçe, İngilizce, Rusça, Almanca ve Arapça yayın yapan bir emlak ilan sitesi.\n\n"
            . "Neden AdaCasa? Emlakçının en çok vaktini alan işleri sizin yerinize yapıyoruz:\n"
            . "- İlanı bilgisayar başında form form girmenize gerek yok. Telegram'dan fotoğrafları gönderip birkaç cümle yazmanız ya da sesli mesajla anlatmanız yeterli; ilanınız birkaç dakikada beş dilde hazır olur.\n"
            . "- Aynı ilanı her siteye tek tek girmekle uğraşmazsınız. Tarayıcı eklentimiz ilanınızı Kıbrıs'ta bilinen diğer ilan sitelerine tek tıkla aktarır: formu doldurur, fotoğrafları yükler; \"Yayınla\"ya yine siz basarsınız.\n"
            . "- Fiyat değişikliği, fotoğraf silme ya da \"satıldı\" bilgisi de Telegram'dan tek cümleyle yapılır; ilan beş dilde birlikte güncellenir.\n"
            . "- Yeni müşteri size gelir: sitede aradığını bulamayan alıcının emlak talebi tüm kayıtlı ofislere aynı anda iletilir.\n"
            . "- Yabancı alıcı ilanı kendi dilinde, kendi para biriminde ve yaklaşık toplam maliyetiyle görür; size daha hazırlıklı ve ciddi müşteri gelir.\n\n"
            . "Sitemiz yayına girdi; ancak şu an gördüğünüz ilanlar, sistemi tanıtmak için yayına aldığımız demo ilanlardır. İlk gerçek ilanları almadan önce sahada deneyimli emlakçıların ve emlak ofislerinin görüşleri bizim için çok değerlidir. Fiyatlarımız açık ve uygun: tek ilan 10 sterlin, Standart paketle sınırsız ilan aylık 100 sterlin, diğer ilan sitelerine aktarım ve Facebook/Instagram paylaşımını da içeren Premium aylık 150 sterlin. Tanıtıma özel olarak ilk 100 üye ofisimiz Premium paketi 12 ay boyunca ücretsiz kullanacaktır; taahhüt yok, kart istenmez. Süre bitmeden 30 gün önce haber veririz; devam etmezseniz ilanlarınız silinmez.\n\n"
            . "Emlakçılar için tanıtım sayfamız: https://adacasa.com/tr/emlakcilar-icin/\n"
            . "Kısa tanıtım rehberimiz (4 sayfa PDF): " . EC_TN_PDF . "\n\n"
            . "Uygun bir zamanınızda kısa bir ziyaret için gelmek beni çok memnun eder.\n\n"
            . "Saygılarımla,\n"
            . "Umut Demir Özdemir\n"
            . "AdaCasa · Kurucu\n"
            . "WhatsApp: +90 548 857 01 07 · Buradan ulaşabilirsiniz: https://wa.me/905488570107\n"
            . "bilgi@adacasa.com · https://adacasa.com\n\n"
            . "--\n"
            . "Bu e-postayı firmanızın web sitesinde yayımlanan iletişim adresine bir kez gönderiyoruz. Bir daha yazmamızı istemezseniz \"hayır\" diye yanıtlamanız yeterli; adresinizi hemen listemizden çıkarırız.";
    }
    return [$konu, $govde];
}

function ec_tn_reddedildi(string $email): bool
{
    $ret = (array) get_option('ec_tn_ret', []);
    $email = strtolower($email);
    $alan = substr(strrchr($email, '@'), 1);
    return isset($ret[$email]) || isset($ret['@' . $alan]);
}

/** Tek e-posta gönderir; sonuç: true | hata metni */
/** Düz metinden sade HTML: "Etiket: adres" satırları tıklanabilir yazıya, diğer adresler bağlantıya döner */
function ec_tn_html(string $metin): string
{
    $h = esc_html($metin);
    $etiketli = [
        'Buradan ulaşabilirsiniz', 'Reach me here',
        'Emlakçılar için tanıtım sayfamız', 'Our page for estate agents',
        'Kısa tanıtım rehberimiz (4 sayfa PDF)', 'Our short introduction guide (4-page PDF, in Turkish)',
    ];
    foreach ($etiketli as $e) {
        $ee = preg_quote(esc_html($e), '~');
        $h = preg_replace('~' . $ee . ': (https://\S+)~u', '<a href="$1" style="color:#0a5c8f;font-weight:bold">' . esc_html($e) . '</a>', $h);
    }
    $h = preg_replace('~(?<!href=")(https://[^\s<]+)~u', '<a href="$1" style="color:#0a5c8f">$1</a>', $h);
    return '<!doctype html><html><body style="margin:0;padding:16px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#1c2633">'
        . '<div style="max-width:640px">' . nl2br($h) . '</div></body></html>';
}

function ec_tn_gonder_bir(array $k)
{
    [$konu, $govde] = ec_tn_metin($k);
    $ayar = function ($m) use ($govde) {
        $m->AltBody = $govde; // HTML göstermeyen programlar için düz metin
        $m->Sender = EC_TN_GONDEREN; // zarf göndereni (SPF) alan adıyla aynı
        $m->CharSet = 'UTF-8';
        // Teslim bildirimi (DSN): sunucunun sendmail programına -N ile istenir (şifresiz SMTP aktarımı kapalı)
        if (is_executable('/usr/sbin/sendmail')) {
            $m->isSendmail();
            $m->Sendmail = '/usr/sbin/sendmail -N success,delay,failure';
        }
        $m->ConfirmReadingTo = EC_TN_GONDEREN; // okundu bilgisi isteği (alıcının programı sorar)
    };
    add_action('phpmailer_init', $ayar);
    $ok = wp_mail($k['email'], $konu, ec_tn_html($govde), [
        'From: ' . EC_TN_AD . ' <' . EC_TN_GONDEREN . '>',
        'Reply-To: ' . EC_TN_GONDEREN,
        'Content-Type: text/html; charset=UTF-8',
        'List-Unsubscribe: <mailto:' . EC_TN_GONDEREN . '?subject=Listeden%20cikar>',
    ]);
    remove_action('phpmailer_init', $ayar);
    if ($ok) {
        return true;
    }
    global $phpmailer;
    return 'hata: ' . (is_object($phpmailer) ? $phpmailer->ErrorInfo : 'wp_mail false');
}

function ec_tn_calis(bool $zorla = false): string
{
    if (!$zorla) {
        if (!get_option('ec_tn_aktif')) {
            return 'kapalı';
        }
        $m = ec_tn_mesai(new DateTime('now', new DateTimeZone('Europe/Istanbul')));
        if ($m !== '') {
            return $m;
        }
    }
    $gonderim = (array) get_option('ec_tn_gonderim', []);
    $bugun = wp_date('Y-m-d', null, new DateTimeZone('Europe/Istanbul'));
    $bugunku = count(array_filter($gonderim, fn($g) => wp_date('Y-m-d', $g[0], new DateTimeZone('Europe/Istanbul')) === $bugun));
    $sinir = (int) get_option('ec_tn_gunluk', 0);
    if ($sinir > 0 && $bugunku >= $sinir) {
        return 'günlük sınır';
    }
    $kuyruk = (array) get_option('ec_tn_kuyruk', []);
    while ($kuyruk) {
        $k = array_shift($kuyruk);
        $e = strtolower(trim((string) ($k['email'] ?? '')));
        if (!is_email($e) || isset($gonderim[$e]) || ec_tn_reddedildi($e)) {
            continue;
        }
        $k['email'] = $e;
        $sonuc = ec_tn_gonder_bir($k);
        $gonderim[$e] = [time(), $sonuc === true ? 'ok' : $sonuc, $k['firma'] ?? ''];
        update_option('ec_tn_kuyruk', $kuyruk, false);
        update_option('ec_tn_gonderim', $gonderim, false);
        if (!$kuyruk) {
            ec_tn_ozet($gonderim); // liste bitti: tek toplu bildirim, gönderim kapanır
        }
        return $e . ' → ' . ($sonuc === true ? 'gönderildi' : $sonuc);
    }
    update_option('ec_tn_kuyruk', [], false);
    return 'kuyruk boş';
}

/** Her gönderimden sonra yöneticiye Telegram bildirimi (AdaCasa botu) */
function ec_tn_bildir(array $k, $sonuc, int $kalan, int $toplam): void
{
    if (!function_exists('ec_tg_send') || !function_exists('ec_tg_settings')) {
        return;
    }
    $chat = ec_tg_settings()['admin_chat'] ?? '';
    if (!$chat) {
        return;
    }
    $saat = wp_date('H:i', null, new DateTimeZone('Europe/Istanbul'));
    $durum = $sonuc === true ? '✅ gönderildi' : '⚠️ ' . $sonuc;
    ec_tg_send($chat, "📧 Tanıtım maili $saat\n" . esc_html($k['firma'] ?? '') . "\n" . esc_html($k['email']) . " · " . (($k['dil'] ?? 'tr') === 'en' ? 'İngilizce' : 'Türkçe') . "\n$durum\nToplam $toplam gönderim · kuyrukta $kalan");
}

/** Liste bitince yöneticiye tek toplu Telegram bildirimi; gönderim kapatılır */
function ec_tn_ozet(array $gonderim): void
{
    update_option('ec_tn_aktif', 0, false);
    if (!function_exists('ec_tg_send') || !function_exists('ec_tg_settings') || !($chat = ec_tg_settings()['admin_chat'] ?? '')) {
        return;
    }
    $ok = count(array_filter($gonderim, fn($g) => ($g[1] ?? '') === 'ok'));
    $hata = array_filter($gonderim, fn($g) => ($g[1] ?? '') !== 'ok');
    $tz = new DateTimeZone('Europe/Istanbul');
    $ilk = $gonderim ? wp_date('d.m H:i', min(array_column($gonderim, 0)), $tz) : '-';
    $son = $gonderim ? wp_date('d.m H:i', max(array_column($gonderim, 0)), $tz) : '-';
    $txt = "📧 <b>Tanıtım mailleri tamamlandı</b>\n$ilk – $son\n✅ Gönderilen: $ok\n" . ($hata ? '⚠️ Hata: ' . count($hata) . "\n" : '') . "Cevaplar bilgi@adacasa.com kutusuna gelir.";
    ec_tg_send($chat, $txt);
}
