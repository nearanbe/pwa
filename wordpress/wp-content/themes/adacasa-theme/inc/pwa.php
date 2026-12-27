<?php
/**
 * PWA (1.0.3): uygulama olarak yüklenebilme ve çevrimdışı çalışma.
 *  /?ec_pwa=manifest&lang=tr  → dile göre ad, simgeler, kısayollar (Satılık, Kiralık, İlan Ver)
 *  /?ec_pwa=sw                 → service worker (kök kapsam "/")
 * Kök adres + sorgu kullanılır: uzantılı adresler (/sw.js) bazı sunucularda (Plesk nginx statik dosya ayarı)
 * WordPress'e hiç ulaşmadan 404 verebilir. /sw.js ve /manifest.webmanifest de desteklenir.
 * Önbellek kuralları (sw.js):
 *  - Sayfalar: önce ağ; ağ yoksa daha önce açılmış sayfa, o da yoksa çevrimdışı sayfası.
 *    Yalnız bu tema sürümünün etiketini taşıyan HTML saklanır (CDN'de kalan eski sayfa saklanmaz).
 *    Sadece herkese açık sayfalar saklanır (Cache-Control'da private/no-store olanlar saklanmaz: panel, giriş, favoriler).
 *  - Tema dosyaları, yüklenen fotoğraflar: önbellekten hemen, arka planda tazelenir.
 *  - Yönetim, giriş, REST/API, POST istekleri: hiç dokunulmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** İstenen yol (site alt klasördeyse onu düşerek): "sw.js", "manifest.webmanifest" … */
function ae_pwa_path(): string
{
    $base = rtrim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return ltrim($path, '/');
}

add_action('init', function () {
    $p = ae_pwa_path();
    $q = isset($_GET['ec_pwa']) ? (string) $_GET['ec_pwa'] : '';
    if ($p === '' && $q === 'sw') {
        $p = 'sw.js';
    } elseif ($p === '' && $q === 'manifest') {
        $p = 'manifest.webmanifest';
    }
    if ($p === 'sw.js') {
        ae_pwa_sw();
        exit;
    }
    if ($p === 'manifest.webmanifest') {
        ae_pwa_manifest();
        exit;
    }
}, 1);

function ae_pwa_texts(string $lang): array
{
    $t = [
        'tr' => ['name' => 'Kıbrıs Emlak İlanları', 'desc' => 'Kuzey Kıbrıs’ta satılık, kiralık ve günlük kiralık evler, projeler ve fiyat endeksi.', 'sale' => 'Satılık', 'rent' => 'Kiralık', 'add' => 'İlan Ver',
                 'off_t' => 'Çevrimdışısınız', 'off_p' => 'İnternet bağlantınız yok gibi görünüyor. Daha önce açtığınız ilanlar bağlantı olmadan da görüntülenebilir.', 'off_b' => 'Tekrar dene'],
        'en' => ['name' => 'North Cyprus Property', 'desc' => 'Homes for sale, long-term and holiday rental, new projects and price index in North Cyprus.', 'sale' => 'For sale', 'rent' => 'For rent', 'add' => 'List property',
                 'off_t' => 'You are offline', 'off_p' => 'There seems to be no internet connection. Properties you have already opened can still be viewed.', 'off_b' => 'Try again'],
        'ru' => ['name' => 'Недвижимость Северного Кипра', 'desc' => 'Продажа, аренда и посуточная аренда, новые проекты и индекс цен на Северном Кипре.', 'sale' => 'Продажа', 'rent' => 'Аренда', 'add' => 'Разместить',
                 'off_t' => 'Нет подключения', 'off_p' => 'Похоже, нет интернета. Ранее открытые объявления можно смотреть без подключения.', 'off_b' => 'Повторить'],
        'de' => ['name' => 'Immobilien in Nordzypern', 'desc' => 'Kauf, Miete und Ferienvermietung, neue Projekte und Preisindex in Nordzypern.', 'sale' => 'Kaufen', 'rent' => 'Mieten', 'add' => 'Inserieren',
                 'off_t' => 'Sie sind offline', 'off_p' => 'Es besteht offenbar keine Internetverbindung. Bereits geöffnete Inserate können weiterhin angesehen werden.', 'off_b' => 'Erneut versuchen'],
        'ar' => ['name' => 'عقارات شمال قبرص', 'desc' => 'عقارات للبيع والإيجار والإيجار اليومي ومشاريع جديدة ومؤشر الأسعار في شمال قبرص.', 'sale' => 'للبيع', 'rent' => 'للإيجار', 'add' => 'أضف إعلاناً',
                 'off_t' => 'أنت غير متصل بالإنترنت', 'off_p' => 'يبدو أنه لا يوجد اتصال بالإنترنت. لا يزال بإمكانك عرض الإعلانات التي فتحتها سابقاً.', 'off_b' => 'أعد المحاولة'],
    ];
    return $t[$lang] ?? $t['tr'];
}

function ae_pwa_manifest(): void
{
    $lang = in_array($_GET['lang'] ?? '', EC_LANGS, true) ? $_GET['lang'] : 'tr';
    $t = ae_pwa_texts($lang);
    $brand = ae_brand();
    $img = fn($f) => get_theme_file_uri('assets/img/' . $f);
    $rel = fn($u) => wp_make_link_relative($u);
    $icon192 = ['src' => $img('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'];
    $m = [
        'id' => '/',
        'name' => $brand . ' – ' . $t['name'],
        'short_name' => $brand,
        'description' => $t['desc'],
        'lang' => $lang,
        'dir' => 'ltr',
        'start_url' => $rel(ec_url_home($lang)) . '?utm_source=pwa',
        'scope' => '/',
        'display' => 'standalone',
        'display_override' => ['standalone', 'minimal-ui'],
        'orientation' => 'any',
        'background_color' => '#f8f9fb',
        'theme_color' => '#14284b',
        'categories' => ['business', 'lifestyle', 'travel'],
        'icons' => [
            $icon192,
            ['src' => $img('icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
            ['src' => $img('icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => $t['sale'], 'url' => $rel(ec_url_section('sale', $lang)) . '?utm_source=pwa', 'icons' => [$icon192]],
            ['name' => $t['rent'], 'url' => $rel(ec_url_section('rent', $lang)) . '?utm_source=pwa', 'icons' => [$icon192]],
            ['name' => $t['add'], 'url' => $rel(ec_url_section('add', $lang)) . '?utm_source=pwa', 'icons' => [$icon192]],
        ],
    ];
    $shots = [['screen-narrow.webp', '780x1688', 'narrow'], ['screen-wide.webp', '1280x800', 'wide']];
    foreach ($shots as [$f, $size, $ff]) {
        if (file_exists(get_theme_file_path('assets/img/' . $f))) {
            $m['screenshots'][] = ['src' => $img($f), 'sizes' => $size, 'type' => 'image/webp', 'form_factor' => $ff, 'label' => $brand];
        }
    }
    status_header(200);
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');
    echo wp_json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

/** Sayfanın hangi tema sürümüyle üretildiği. Service worker yalnız kendi sürümünün sayfasını saklar (CDN'de kalan eski HTML saklanmaz). */
function ae_surum_etiketi(): string
{
    return '<meta name="ac-surum" content="' . esc_attr(AE_VER) . '">';
}

function ae_pwa_sw(): void
{
    // Sayfalardaki adreslerle aynı olmalı (/tema/…), yoksa saklanan dosyalar hiç kullanılmaz
    $sade = function_exists('ec_gizle_acik') && ec_gizle_acik();
    $u = fn($f) => $sade ? ec_gizle_metin(wp_make_link_relative(get_theme_file_uri($f))) : wp_make_link_relative(get_theme_file_uri($f));
    $ver = AE_VER . '-' . substr(md5((string) @filemtime(get_theme_file_path('assets/css/main.css')) . (string) @filemtime(get_theme_file_path('assets/js/main.js'))), 0, 8);
    $pre = [
        $u('assets/css/main.css') . '?ver=' . AE_VER,
        $u('assets/js/main.js') . '?ver=' . AE_VER,
        $u('assets/img/favicon.svg'),
        $u('assets/img/icon-192.png'),
    ];
    $off = [];
    foreach (EC_LANGS as $l) {
        $off[$l] = ae_pwa_texts($l);
    }
    $cfg = [
        'v' => $ver,
        'mark' => ae_surum_etiketi(),
        'pre' => $pre,
        'off' => $off,
        'brand' => ae_brand(),
        'icon' => $u('assets/img/favicon.svg'),
        'icon192' => $u('assets/img/icon-192.png'),
        'skip' => ['/wp-admin', '/wp-login.php', '/wp-json', '/api/', '/wp-cron.php', '/xmlrpc.php', '/sw.js', '/manifest.webmanifest', '/feed'],
        'skipq' => 'ec_pwa',
    ];
    status_header(200);
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-cache, max-age=0');
    header('Service-Worker-Allowed: /');
    header('X-Robots-Tag: noindex');
    echo '/* ' . esc_html(ae_brand()) . ' service worker */' . "\n" . 'const CFG = ' . wp_json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ";\n";
    echo <<<'JS'
const STATIC = 'ac-static-' + CFG.v, PAGES = 'ac-pages-' + CFG.v;
const MAX_PAGES = 40, MAX_STATIC = 160;

self.addEventListener('install', e => {
  e.waitUntil(caches.open(STATIC).then(c => Promise.all(CFG.pre.map(u => fetch(u).then(res => storable(res) ? c.put(u, res) : null).catch(() => {})))).catch(() => {}).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('ac-') && k !== STATIC && k !== PAGES).map(k => caches.delete(k))))
    .then(() => self.clients.claim()));
});

async function trim(name, max) {
  const c = await caches.open(name), ks = await c.keys();
  for (let i = 0; i < ks.length - max; i++) await c.delete(ks[i]);
}
function storable(res) {
  if (!res || !res.ok || res.type !== 'basic') return false;
  const cc = (res.headers.get('Cache-Control') || '').toLowerCase();
  return !/no-store|private/.test(cc);
}
// Sayfayı yalnız bu sürümün etiketi varsa sakla: önbellek sunucusunda kalmış eski HTML çevrimdışı geri dönmesin
async function savePage(req, res) {
  const html = await res.clone().text();
  if (!html.includes(CFG.mark)) return;
  await (await caches.open(PAGES)).put(req, res);
  await trim(PAGES, MAX_PAGES);
}
const langOf = url => (url.pathname.match(/^\/(tr|en|ru|de|ar)(\/|$)/) || [, 'tr'])[1];
function offlinePage(url) {
  const lang = langOf(url), t = CFG.off[lang] || CFG.off.tr;
  const html = '<!doctype html><html lang="' + lang + '"' + (lang === 'ar' ? ' dir="rtl"' : '') + '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    + '<meta name="theme-color" content="#14284b"><title>' + t.off_t + ' · ' + CFG.brand + '</title><style>'
    + 'body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f8f9fb;color:#142036;font:16px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;text-align:center;padding:24px}'
    + '@media(prefers-color-scheme:dark){body{background:#0b1526;color:#eef2f7}}'
    + 'img{width:64px;height:64px;border-radius:14px}h1{font:600 30px/1.2 Georgia,serif;margin:18px 0 8px}p{max-width:420px;margin:0 auto 22px;opacity:.8}'
    + 'button{border:0;background:#14284b;color:#fff;font:600 16px system-ui;padding:12px 22px;border-radius:12px;cursor:pointer}</style></head>'
    + '<body><div><img src="' + CFG.icon + '" alt=""><h1>' + t.off_t + '</h1><p>' + t.off_p + '</p><button onclick="location.reload()">' + t.off_b + '</button></div></body></html>';
  return new Response(html, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } });
}

self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  if (CFG.skip.some(p => url.pathname.startsWith(p)) || url.searchParams.has(CFG.skipq) || url.searchParams.has('preview') || url.searchParams.has('ec_preview')) return;

  // Sayfalar: önce ağ, sonra saklanan sayfa, sonra çevrimdışı sayfası
  if (req.mode === 'navigate') {
    e.respondWith((async () => {
      try {
        const res = await fetch(req);
        if (storable(res)) e.waitUntil(savePage(req, res.clone()).catch(() => {}));
        return res;
      } catch (err) {
        const pages = await caches.open(PAGES); // yalnız bu sürümün kasası
        const hit = await pages.match(req, { ignoreSearch: true });
        if (hit) return hit;
        const home = await pages.match('/' + langOf(url) + '/');
        return url.pathname === '/' && home ? home : offlinePage(url);
      }
    })());
    return;
  }

  // Tema dosyaları, yazı tipleri, yüklenen fotoğraflar: önbellekten hemen, arka planda tazele
  if (/^\/(wp-content|wp-includes|tema|ek|medya)\//.test(url.pathname) && /\.(css|js|woff2?|png|jpe?g|webp|avif|svg|gif)$/i.test(url.pathname)
    && [...url.searchParams.keys()].every(k => k === 'ver' || k === 'v')) { // imzalı/jetonlu adres saklanmaz
    e.respondWith((async () => {
      const c = await caches.open(STATIC);
      const hit = await c.match(req);
      const net = fetch(req).then(async res => {
        // Yalnız herkese açık yanıt saklanır; private/no-store ya da silinmiş dosyanın eski kopyası da atılır
        if (storable(res) && res.status === 200) { const kopya = res.clone(); e.waitUntil(c.put(req, kopya).then(() => trim(STATIC, MAX_STATIC)).catch(() => {})); }
        else if (res.ok || [401, 403, 404, 410].includes(res.status)) await c.delete(req);
        return res;
      }).catch(() => hit);
      if (hit) e.waitUntil(net.catch(() => {}));
      return hit || net;
    })());
  }
});

// Anlık bildirimler (fiyat düştü, kayıtlı arama, hatırlatma)
self.addEventListener('push', e => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (err) { d = { title: CFG.brand, body: e.data ? e.data.text() : '' }; }
  e.waitUntil(self.registration.showNotification(d.title || CFG.brand, {
    body: d.body || '', icon: CFG.icon192, badge: CFG.icon192, tag: d.tag || 'ec', renotify: true, data: { url: d.url || '/' }
  }));
});
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const url = (e.notification.data && e.notification.data.url) || '/';
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(cs => {
    for (const c of cs) { if (c.url === url && 'focus' in c) return c.focus(); }
    return self.clients.openWindow(url);
  }));
});
JS;
}

/** <head>: manifest (sayfa diline göre), iPhone ana ekran etiketleri */
add_action('wp_head', function () {
    $lang = function_exists('ec_lang') ? ec_lang() : 'tr';
    echo ae_surum_etiketi() . "\n";
    echo '<link rel="manifest" href="' . esc_url(home_url('/?ec_pwa=manifest&lang=' . $lang)) . '">' . "\n";
    echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
    echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
    echo '<meta name="apple-mobile-web-app-status-bar-style" content="default">' . "\n";
    echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr(ae_brand()) . '">' . "\n";
}, 2);

/**
 * Kişisel sayfalar (panel, giriş, favoriler) ve giriş yapmış kullanıcıların sayfaları service worker'da saklanmasın:
 * sayfa önbelleği kapalıyken de "private" işaretlenir (açıkken bunu Emlak Core yapar).
 */
add_action('template_redirect', function () {
    if (headers_sent() || !function_exists('ec_page_cache_on') || ec_page_cache_on() || !function_exists('ec_request_cacheable')) {
        return;
    }
    if (!ec_request_cacheable()) {
        header('Cache-Control: private, no-store, max-age=0');
    }
}, 100);
