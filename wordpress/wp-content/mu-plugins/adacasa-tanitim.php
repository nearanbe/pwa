<?php
/**
 * Plugin Name: AdaCasa tanıtım e-postaları
 * Description: Emlak ofislerine ve inşaat firmalarına tek tek, yavaş tempoda (iş günü 09:30–17:00, 20 dakikada en fazla bir) kibar tanıtım e-postası gönderir. Ret listesi tutulur, aynı adrese ikinci kez yazılmaz.
 * Version: 1.0.0
 *
 * Seçenekler:
 *   ec_tn_aktif    (bool)  gönderim açık mı
 *   ec_tn_gunluk   (int)   günlük üst sınır (varsayılan 20)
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

add_filter('cron_schedules', function ($s) {
    $s['ec_tn_20dk'] = ['interval' => 1200, 'display' => 'Her 20 dakika'];
    return $s;
});
add_action('init', function () {
    if (!wp_next_scheduled('ec_tn_gonder')) {
        wp_schedule_event(time() + 300, 'ec_tn_20dk', 'ec_tn_gonder');
    }
});
add_action('ec_tn_gonder', 'ec_tn_calis');

function ec_tn_metin(array $k): array
{
    $firma = trim((string) ($k['firma'] ?? ''));
    if (($k['dil'] ?? 'tr') === 'en') {
        $konu = 'AdaCasa: a free, 5-language property listing site for North Cyprus';
        $govde = "Dear " . ($firma !== '' ? "$firma team" : 'Sir or Madam') . ",\n\n"
            . "My name is Umut Demir Özdemir, founder of AdaCasa (adacasa.com), a new property listing site for North Cyprus published in Turkish, English, Russian, German and Arabic. Listing is free and unlimited.\n\n"
            . "Why AdaCasa? We take over the tasks that cost estate agents the most time:\n"
            . "- No more typing listings into forms at a computer. Send the photos on Telegram and write a few sentences or simply record a voice message; your listing is ready in five languages within minutes.\n"
            . "- No more entering the same listing on every portal. Our browser extension transfers your listing to other well-known Cyprus property portals in one click: it fills in the form and uploads the photos; you still press \"publish\" yourself.\n"
            . "- Price changes, removing photos or marking a property as sold are done on Telegram in one sentence; the listing updates in all five languages.\n"
            . "- New clients come to you: buyers who can't find what they need leave a property request that goes to every registered agency at once.\n"
            . "- Foreign buyers see your listing in their own language and currency, with an estimated total cost, so the enquiries you get are better prepared and more serious.\n\n"
            . "Our site is now live; however, the listings you currently see are demo listings we published to showcase the system. Before we take on the first real listings, the views of experienced agents and agencies in the field are very valuable to us. After hearing your views, as a launch offer, every agency's first 50 listings will get all features free of charge, including those normally in paid packages (transfer to other listing portals, automatic Facebook and Instagram posting, featured placement).\n\n"
            . "Our short introduction guide (4-page PDF, in Turkish): " . EC_TN_PDF . "\n\n"
            . "I would be very glad to pay you a short visit at a time convenient for you.\n\n"
            . "Kind regards,\n"
            . "Umut Demir Özdemir\n"
            . "Founder, AdaCasa\n"
            . "WhatsApp: +90 548 857 01 07\n"
            . "bilgi@adacasa.com · https://adacasa.com\n\n"
            . "--\n"
            . "We are sending this once to the contact address published on your company website. If you'd rather not hear from us again, simply reply \"no\" and we will remove you right away.";
    } else {
        $konu = 'AdaCasa: KKTC için ücretsiz, 5 dilde yayın yapan emlak ilan sitesi';
        $govde = ($firma !== '' ? "Merhaba $firma ekibi" : 'Merhaba') . ",\n\n"
            . "Ben Umut Demir Özdemir, AdaCasa'nın kurucusuyum. adacasa.com, Kuzey Kıbrıs için kurduğumuz; Türkçe, İngilizce, Rusça, Almanca ve Arapça yayın yapan bir emlak ilan sitesi. İlan vermek ücretsiz ve sınırsız.\n\n"
            . "Neden AdaCasa? Emlakçının en çok vaktini alan işleri sizin yerinize yapıyoruz:\n"
            . "- İlanı bilgisayar başında form form girmenize gerek yok. Telegram'dan fotoğrafları gönderip birkaç cümle yazmanız ya da sesli mesajla anlatmanız yeterli; ilanınız birkaç dakikada beş dilde hazır olur.\n"
            . "- Aynı ilanı her siteye tek tek girmekle uğraşmazsınız. Tarayıcı eklentimiz ilanınızı Kıbrıs'ta bilinen diğer ilan sitelerine tek tıkla aktarır: formu doldurur, fotoğrafları yükler; \"Yayınla\"ya yine siz basarsınız.\n"
            . "- Fiyat değişikliği, fotoğraf silme ya da \"satıldı\" bilgisi de Telegram'dan tek cümleyle yapılır; ilan beş dilde birlikte güncellenir.\n"
            . "- Yeni müşteri size gelir: sitede aradığını bulamayan alıcının emlak talebi tüm kayıtlı ofislere aynı anda iletilir.\n"
            . "- Yabancı alıcı ilanı kendi dilinde, kendi para biriminde ve yaklaşık toplam maliyetiyle görür; size daha hazırlıklı ve ciddi müşteri gelir.\n\n"
            . "Sitemiz yayına girdi; ancak şu an gördüğünüz ilanlar, sistemi tanıtmak için yayına aldığımız demo ilanlardır. İlk gerçek ilanları almadan önce sahada deneyimli emlakçıların ve emlak ofislerinin görüşleri bizim için çok değerlidir. Görüşlerinizi aldıktan sonra, tanıtıma özel olarak her ofisin ilk 50 ilanında, normalde paketli olanlar dahil tüm özellikler (diğer ilan sitelerine aktarım, Facebook ve Instagram'da otomatik paylaşım, vitrin seçenekleri) ücretsiz olacaktır.\n\n"
            . "Kısa tanıtım rehberimiz (4 sayfa PDF): " . EC_TN_PDF . "\n\n"
            . "Uygun bir zamanınızda kısa bir ziyaret için gelmek beni çok memnun eder.\n\n"
            . "Saygılarımla,\n"
            . "Umut Demir Özdemir\n"
            . "AdaCasa · Kurucu\n"
            . "WhatsApp: +90 548 857 01 07\n"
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
function ec_tn_gonder_bir(array $k)
{
    [$konu, $govde] = ec_tn_metin($k);
    $ayar = function ($m) {
        $m->Sender = EC_TN_GONDEREN; // zarf göndereni (SPF) alan adıyla aynı
        $m->CharSet = 'UTF-8';
    };
    add_action('phpmailer_init', $ayar);
    $ok = wp_mail($k['email'], $konu, $govde, [
        'From: ' . EC_TN_AD . ' <' . EC_TN_GONDEREN . '>',
        'Reply-To: ' . EC_TN_GONDEREN,
        'Content-Type: text/plain; charset=UTF-8',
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
        $s = new DateTime('now', new DateTimeZone('Europe/Istanbul'));
        $dk = (int) $s->format('G') * 60 + (int) $s->format('i');
        if ((int) $s->format('N') > 5 || $dk < 570 || $dk > 1020) {
            return 'mesai dışı';
        }
    }
    $gonderim = (array) get_option('ec_tn_gonderim', []);
    $bugun = wp_date('Y-m-d', null, new DateTimeZone('Europe/Istanbul'));
    $bugunku = count(array_filter($gonderim, fn($g) => wp_date('Y-m-d', $g[0], new DateTimeZone('Europe/Istanbul')) === $bugun));
    if ($bugunku >= (int) get_option('ec_tn_gunluk', 20)) {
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
        return $e . ' → ' . ($sonuc === true ? 'gönderildi' : $sonuc);
    }
    update_option('ec_tn_kuyruk', [], false);
    return 'kuyruk boş';
}
