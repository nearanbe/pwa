<?php
/**
 * Ölçüm, doğrulama ve çerez onayı (1.1 / 1.1.5)
 *  - Search Console ve Bing doğrulama etiketleri her zaman eklenir (çerez kullanmaz).
 *  - Google Analytics 4 (analiz) ve Meta Pixel (pazarlama) SADECE ziyaretçi izin verirse yüklenir.
 *  - Tercih "ac_consent" çerezinde (6 ay): "a1m0" = analiz açık, pazarlama kapalı.
 *  - Sayfalar önbellekten gelse de çalışır: karar tarayıcıda verilir.
 *  - Yöneticiler ve editörler sayılmaz.
 *  - window.ecTrack('view_item'|'lead', {...}) temanın olayları; izin yoksa hiçbir şey göndermez.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_tracking(): array
{
    return array_merge(['ga4' => '', 'gsc' => '', 'pixel' => '', 'bing' => ''], (array) get_option('ec_tracking', []));
}

function ec_consent_texts(string $lang): array
{
    $t = [
        'tr' => ['title' => 'Çerez tercihleriniz', 'text' => 'Siteyi çalıştırmak için zorunlu çerezler kullanıyoruz. İzin verirseniz ziyaretleri ölçmek (analiz) ve reklamlarımızın etkisini görmek (pazarlama) için ek çerezler de kullanırız.', 'more' => 'Çerez Politikası', 'accept' => 'Tümünü kabul et', 'reject' => 'Sadece zorunlu', 'settings' => 'Ayarlar', 'save' => 'Seçimi kaydet', 'nec' => 'Zorunlu (her zaman açık)', 'an' => 'Analiz (Google Analytics)', 'mk' => 'Pazarlama ve reklam (Meta Pixel, Google AdSense)', 'open' => 'Çerez ayarları'],
        'en' => ['title' => 'Your cookie choices', 'text' => 'We use essential cookies to run the site. With your consent we also use cookies to measure visits (analytics) and the effect of our ads (marketing).', 'more' => 'Cookie Policy', 'accept' => 'Accept all', 'reject' => 'Essential only', 'settings' => 'Settings', 'save' => 'Save choices', 'nec' => 'Essential (always on)', 'an' => 'Analytics (Google Analytics)', 'mk' => 'Marketing and ads (Meta Pixel, Google AdSense)', 'open' => 'Cookie settings'],
        'ru' => ['title' => 'Настройки cookie', 'text' => 'Мы используем необходимые cookie для работы сайта. С вашего согласия мы также используем cookie для статистики посещений (аналитика) и оценки рекламы (маркетинг).', 'more' => 'Политика cookie', 'accept' => 'Принять все', 'reject' => 'Только необходимые', 'settings' => 'Настройки', 'save' => 'Сохранить', 'nec' => 'Необходимые (всегда включены)', 'an' => 'Аналитика (Google Analytics)', 'mk' => 'Маркетинг и реклама (Meta Pixel, Google AdSense)', 'open' => 'Настройки cookie'],
        'de' => ['title' => 'Ihre Cookie-Einstellungen', 'text' => 'Wir verwenden notwendige Cookies, damit die Website funktioniert. Mit Ihrer Zustimmung nutzen wir zusätzlich Cookies, um Besuche zu messen (Analyse) und die Wirkung unserer Werbung zu sehen (Marketing).', 'more' => 'Cookie-Richtlinie', 'accept' => 'Alle akzeptieren', 'reject' => 'Nur notwendige', 'settings' => 'Einstellungen', 'save' => 'Auswahl speichern', 'nec' => 'Notwendig (immer aktiv)', 'an' => 'Analyse (Google Analytics)', 'mk' => 'Marketing und Werbung (Meta Pixel, Google AdSense)', 'open' => 'Cookie-Einstellungen'],
        'ar' => ['title' => 'تفضيلات ملفات تعريف الارتباط', 'text' => 'نستخدم ملفات تعريف الارتباط الضرورية لتشغيل الموقع. وبموافقتك نستخدم أيضاً ملفات إضافية لقياس الزيارات (التحليلات) ومعرفة أثر إعلاناتنا (التسويق).', 'more' => 'سياسة ملفات تعريف الارتباط', 'accept' => 'قبول الكل', 'reject' => 'الضرورية فقط', 'settings' => 'الإعدادات', 'save' => 'حفظ الاختيار', 'nec' => 'ضرورية (مفعّلة دائماً)', 'an' => 'التحليلات (Google Analytics)', 'mk' => 'التسويق والإعلانات (Meta Pixel، Google AdSense)', 'open' => 'إعدادات ملفات تعريف الارتباط'],
    ];
    return $t[$lang] ?? $t['tr'];
}

add_action('wp_head', function () {
    $t = ec_tracking();
    if ($t['gsc']) {
        echo '<meta name="google-site-verification" content="' . esc_attr($t['gsc']) . '">' . "\n";
    }
    if ($t['bing']) {
        echo '<meta name="msvalidate.01" content="' . esc_attr($t['bing']) . '">' . "\n";
    }
    $pg = (string) get_query_var('ec_page');
    // Panelde (müşteri adı/telefonu olan ekranlar) üçüncü taraf ölçümü hiç yüklenmez
    $skip = current_user_can('edit_posts') || !empty($GLOBALS['ec_preview']) || $pg === 'panel';
    $ads = (array) get_option('ec_ads', []);
    $cfg = ['ga4' => $skip ? '' : $t['ga4'], 'pixel' => $skip ? '' : $t['pixel'], 'ads' => $skip ? '' : (string) ($ads['client'] ?? '')];
    // AC-003: ekip tarayıcısı ölçülmez. Yönetici girişi bu tarayıcıyı işaretler (çıkış yapsa da geçerli);
    // elle: herhangi bir sayfanın sonuna ?olcum=kapat / ?olcum=ac
    $cfg['ekip'] = current_user_can('edit_posts') ? 1 : 0;
    // İlan/proje sahibinin kendi sayfası: otomatik sayfa görüntüleme dahil hiçbir ölçüm yüklenmez
    $sid = in_array($pg, ['listing', 'projectd'], true) ? (int) get_query_var('ec_id') + ($pg === 'projectd' ? EC_PROJECT_STAT_BASE : 0) : 0;
    $cfg['panel'] = $pg === 'panel' ? 1 : 0;
    $cfg['own'] = $sid && is_user_logged_in() && function_exists('ec_stats_is_insider') && ec_stats_is_insider($sid) ? 1 : 0;
    // Onay okuyucu ve yükleyici (izin gelince GA4 / Pixel yüklenir)
    echo '<script>window.EC_TRK=' . wp_json_encode($cfg) . ";(function(){var T0=window.EC_TRK;"
        . "function c(){var m=document.cookie.match(/(?:^|; )ac_consent=([^;]+)/);return m?m[1]:'';}"
        . "window.ecConsent=function(){var v=c();return{set:!!v,a:v.indexOf('a1')>-1,m:v.indexOf('m1')>-1};};"
        . "var S='ec_olcum_yok';try{var q=(location.search.match(/[?&]olcum=(ac|kapat)\\b/)||[])[1];if(q==='ac')localStorage.removeItem(S);else if(q==='kapat'||EC_TRK.ekip)localStorage.setItem(S,'1');}catch(e){}"
        . "window.ecTeam=function(){try{return !!EC_TRK.ekip||localStorage.getItem(S)==='1';}catch(e){return !!EC_TRK.ekip;}};"
        // Bağlantı koruması: telefon/WhatsApp/e-posta bağlantısına tıklama hiçbir üçüncü taraf dinleyicisine ulaşmaz.
        // Bu betik Google/Meta'dan önce çalışır; window + yakalama aşamasında ilk dinleyici budur. Bağlantı normal açılır,
        // kendi kodumuz 'ec:link' olayıyla haber alır (main.js).
        . "var R=/^(tel|sms|mailto|whatsapp|viber):|^https?:\\/\\/(wa\\.me|(api|web|chat)\\.whatsapp\\.com)(\\/|$)/i;"
        . "window.ecLinkGuard=!T0.panel;if(!T0.panel)['click','auxclick'].forEach(function(n){window.addEventListener(n,function(e){var a=e.target&&e.target.closest&&e.target.closest('a[href]');if(!a||!R.test(a.href))return;e.stopImmediatePropagation();if(n==='click')document.dispatchEvent(new CustomEvent('ec:link',{detail:{a:a}}));},true);});"
        // İzin eşitleme: izin geri alınınca (bu sekmede ya da başka sekmede) yüklü kütüphane de susturulur, çerezleri silinir
        . "var L={};window.ecConsentSync=function(){var k=ecConsent(),T=window.EC_TRK,off=ecTeam()||!!T.own,w=(L.ga&&!k.a)||((L.px||L.ad)&&!k.m);"
        . "if(T.ga4)window['ga-disable-'+T.ga4]=!k.a||off;if(L.px&&window.fbq)fbq('consent',k.m&&!off?'grant':'revoke');"
        . "if(!k.a)rm(/^_g(a|id|at)/);if(!k.m)rm(/^_(fbp|fbc|gcl)/);return !!w;};"
        . "function rm(x){document.cookie.split('; ').forEach(function(p){var n=p.split('=')[0];if(!x.test(n))return;var h=location.hostname.split('.');document.cookie=n+'=;path=/;max-age=0';for(var i=0;i<h.length;i++)document.cookie=n+'=;path=/;max-age=0;domain=.'+h.slice(i).join('.');});}"
        // Başka sekmede izin geri alındıysa bu sekme de temiz yenilenir (izin yokken kütüphane yüklenmediği için döngü olmaz).
        // Ziyaretçi bir forma yazmaya başladıysa yazdığı kaybolmasın: yenileme yerine reklamlar kaldırılır, kütüphaneler susturulmuş kalır.
        . "var D=0,Y=0;window.addEventListener('input',function(){D=1;},true);"
        . "function off(){if(!ecConsentSync()||Y)return;if(!D){Y=1;location.reload();return;}if(L.ad&&!ecConsent().m){document.documentElement.classList.remove('ec-ads-on');document.querySelectorAll('ins.adsbygoogle,iframe[id^=google_ads],iframe[id^=aswift],script[src*=googlesyndication]').forEach(function(x){x.remove();});}}"
        . "['visibilitychange','focus','pageshow','storage'].forEach(function(n){window.addEventListener(n,off,true);});window.addEventListener('pagehide',function(){ecConsentSync();},true);"
        . "window.ecLoadTrackers=function(){ecConsentSync();if(ecTeam()||EC_TRK.own)return;var k=ecConsent(),T=window.EC_TRK;"
        . "if(k.a&&T.ga4&&!L.ga){L.ga=1;var s=document.createElement('script');s.async=1;s.src='https://www.googletagmanager.com/gtag/js?id='+T.ga4;document.head.appendChild(s);window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments);};gtag('js',new Date());gtag('config',T.ga4,{anonymize_ip:true});}"
        . "if(k.m&&T.pixel&&!L.px){L.px=1;!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('set','autoConfig',false,T.pixel);fbq('init',T.pixel);fbq('track','PageView');}"
        // Google AdSense: yalnızca pazarlama izniyle; izin yoksa reklam alanında kendi "reklam verebilirsiniz" görselimiz kalır
        . "if(k.m&&T.ads&&!L.ad){L.ad=1;document.documentElement.classList.add('ec-ads-on');var a=document.createElement('script');a.async=1;a.crossOrigin='anonymous';a.src='https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='+encodeURIComponent(T.ads);document.head.appendChild(a);}};"
        // ecTrack(olay, parametre, yalnızGA): izin o anda da aranır; ilanın sahibi sayılmaz; gerçek/örnek bilgisi eklenir
        . "window.ecTrack=function(ev,p,ga){try{ecConsentSync();if(ecTeam()||EC_TRK.own)return;p=Object.assign({},p||{});var k=ecConsent(),m=document.querySelector('main[data-lk]');if(m){if(m.dataset.own==='1')return;if(p.item_id&&!p.listing_kind)p.listing_kind=m.dataset.lk;}"
        . "if(k.a&&window.gtag&&L.ga)gtag('event',ev==='lead'?'generate_lead':ev,p);if(!ga&&k.m&&window.fbq&&L.px)fbq('track',ev==='lead'?'Lead':(ev==='view_item'?'ViewContent':ev),p);}catch(e){}};"
        . "ecLoadTrackers();})();</script>\n";
}, 3);

/** Çerez onay kutusu (tüm sayfalar) */
add_action('wp_footer', function () {
    if (is_admin()) {
        return;
    }
    $lang = function_exists('ec_lang') ? ec_lang() : 'tr';
    $x = ec_consent_texts($lang);
    $more = function_exists('ec_url_legal') ? ec_url_legal('cookies', $lang) : '#';
    ?>
<div class="cconsent" id="cconsent" hidden role="dialog" aria-live="polite" aria-labelledby="cc-h">
  <b id="cc-h"><?php echo esc_html($x['title']); ?></b>
  <p><?php echo esc_html($x['text']); ?> <a href="<?php echo esc_url($more); ?>"><?php echo esc_html($x['more']); ?></a></p>
  <div class="cc-opts" hidden>
    <label><input type="checkbox" checked disabled> <?php echo esc_html($x['nec']); ?></label>
    <label><input type="checkbox" id="cc-a"> <?php echo esc_html($x['an']); ?></label>
    <label><input type="checkbox" id="cc-m"> <?php echo esc_html($x['mk']); ?></label>
  </div>
  <div class="cc-btns">
    <button type="button" class="ghost sm" data-cc="settings"><?php echo esc_html($x['settings']); ?></button>
    <button type="button" class="ghost sm" data-cc="reject"><?php echo esc_html($x['reject']); ?></button>
    <button type="button" class="btn sm" data-cc="accept"><?php echo esc_html($x['accept']); ?></button>
    <button type="button" class="btn sm" data-cc="save" hidden><?php echo esc_html($x['save']); ?></button>
  </div>
</div>
<script>(function(){var b=document.getElementById('cconsent');if(!b)return;
function save(a,m){var d=new Date();d.setTime(d.getTime()+182*864e5);document.cookie='ac_consent=a'+(a?1:0)+'m'+(m?1:0)+';expires='+d.toUTCString()+';path=/;SameSite=Lax'+(location.protocol==='https:'?';Secure':'');b.hidden=true;document.body.classList.remove('has-cc');try{localStorage.setItem('ec_izin',String(Date.now()));}catch(x){}if(window.ecConsentSync&&ecConsentSync()){location.reload();return;}if(window.ecLoadTrackers)ecLoadTrackers();}
function open(full){var k=window.ecConsent?ecConsent():{a:0,m:0};document.getElementById('cc-a').checked=!!k.a;document.getElementById('cc-m').checked=!!k.m;var o=b.querySelector('.cc-opts');o.hidden=!full;b.querySelector('[data-cc=save]').hidden=!full;b.querySelector('[data-cc=accept]').hidden=!!full;b.querySelector('[data-cc=settings]').hidden=!!full;b.hidden=false;document.body.classList.add('has-cc');}
b.addEventListener('click',function(e){var t=e.target.closest('[data-cc]');if(!t)return;var a=t.dataset.cc;
if(a==='accept')save(1,1);else if(a==='reject')save(0,0);else if(a==='settings')open(true);else if(a==='save')save(document.getElementById('cc-a').checked,document.getElementById('cc-m').checked);});
document.addEventListener('click',function(e){if(e.target.closest('[data-cookie-settings]')){e.preventDefault();open(true);}});
if(!(window.ecConsent&&ecConsent().set))setTimeout(function(){open(false);},600);})();</script>
<?php
}, 5);
