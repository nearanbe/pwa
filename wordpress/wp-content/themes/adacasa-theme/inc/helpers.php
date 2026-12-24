<?php
/**
 * Tema yardımcıları: fiyat biçimi, ilan kartı, arama kutusu, reklam alanı, SEO etiketleri.
 */

if (!defined('ABSPATH')) {
    exit;
}

const AE_ICON = '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 22 24 7l18 15"/><path d="M10 20v21h28V20"/><path d="M20 41V29h8v12"/></svg>';
const AE_SYM = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'];

function ae_brand(): string
{
    return get_bloginfo('name') ?: 'AdaCasa';
}

/** Ziyaretçinin seçtiği para birimi (çerezde saklanır) */
function ae_currency(): string
{
    // Sayfa önbelleği açıkken sayfa herkese aynı gider: para birimi tarayıcıda (main.js) uygulanır
    $c = function_exists('ec_page_cache_on') && ec_page_cache_on() ? '' : strtoupper((string) ($_COOKIE['ec_cur'] ?? ''));
    if (in_array($c, EC_CURRENCIES, true)) {
        return $c;
    }
    return ec_lang() === 'ru' ? 'EUR' : 'GBP';
}

function ae_format_money(float $gbp, ?string $cur = null): string
{
    $cur = $cur ?? ae_currency();
    $v = $gbp * (ec_rates()[$cur] ?? 1);
    return AE_SYM[$cur] . number_format($v, 0, ',', '.');
}

/** Fiyat: data-gbp sayesinde para birimi değişince JS tarafından yeniden hesaplanır */
function ae_money(float $gbp): string
{
    return '<span class="money" data-gbp="' . esc_attr((string) $gbp) . '">' . esc_html(ae_format_money($gbp)) . '</span>';
}

/** İkinci para birimi: seçili birim TL değilse TL, TL ise sterlin */
function ae_second_currency(?string $cur = null): string
{
    return ($cur ?? ae_currency()) === 'TRY' ? 'GBP' : 'TRY';
}

/** "1.234.567,89" biçiminde (kuruşlu) */
function ae_format_money2(float $gbp, string $cur): string
{
    $v = $gbp * (ec_rates()[$cur] ?? 1);
    return AE_SYM[$cur] . number_format($v, $v >= 1000 ? 0 : 2, ',', '.'); // 1.39: büyük tutarda kuruş gösterilmez (₺10.825.254)
}

/** Ana fiyat + ek + parantez içinde ikinci para birimi: £1.800 / ay (₺119.038,39) */
function ae_price(float $gbp, string $mode = 'sale', bool $second = true): string
{
    $h = ae_money($gbp) . esc_html(ae_price_suffix($mode));
    if ($second && $gbp > 0) {
        $c2 = ae_second_currency();
        $h .= ' <small class="money2" role="button" tabindex="0" aria-haspopup="dialog" title="' . esc_attr(ae_t('conv_open')) . '" data-gbp="' . esc_attr((string) $gbp) . '">(' . esc_html(ae_format_money2($gbp, $c2)) . ')</small>';
    }
    return $h;
}

/** Sosyal medya ikonları (sadece linki girilmiş olanlar) */
function ae_social_icons(array $links, string $class = 'socials'): string
{
    $paths = [
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
        'facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8a0 0 0 0 1 0 0z"/>',
        'tiktok' => '<path d="M15 3c.5 2.5 2 4 5 4v3.5c-2 0-3.6-.6-5-1.6V15a6 6 0 1 1-6-6v3.6A2.4 2.4 0 1 0 11.4 15V3z"/>',
        'youtube' => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z" fill="currentColor"/>',
        'x' => '<path d="M4 4l16 16M20 4L4 20"/>',
        'linkedin' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4M12 10v7"/>',
        'telegram' => '<path d="M21 4L3 11l6 2 2 6 3-4 5 4z"/><path d="M9 13l8-6"/>',
        'whatsapp' => '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 9c0 3 3 6 6 6l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2z" fill="currentColor" stroke="none"/>',
        'website' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
    ];
    $h = '';
    foreach ($links as $k => $u) {
        if (!$u || !isset($paths[$k])) {
            continue;
        }
        $name = $k === 'website' ? 'Web' : (ec_social_networks()[$k][0] ?? $k);
        $h .= '<a href="' . esc_url($u) . '" target="_blank" rel="noopener nofollow" aria-label="' . esc_attr($name) . '" title="' . esc_attr($name) . '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$k] . '</svg></a>';
    }
    return $h ? '<div class="' . esc_attr($class) . '">' . $h . '</div>' : '';
}

/** Arapça (sağdan sola) sayfada "2+1" gibi değerler ters ("1+2") görünmesin: soldan sağa yalıtım (1.39) */
function ae_ltr(string $v): string
{
    return $v !== '' && function_exists('ec_lang') && ec_lang() === 'ar' ? "\u{2066}" . $v . "\u{2069}" : $v;
}

/** Turnstile kutusu (anahtar girilmişse) */
function ae_turnstile(): string
{
    $k = function_exists('ec_turnstile_keys') ? ec_turnstile_keys() : ['site' => ''];
    if (!$k['site']) {
        return '';
    }
    // 1.39: Turnstile sayfa açılışında yüklenmez (~2,9 MB, ilan sayfasında LCP'yi geciktiriyordu); form görünür
    // alana yaklaşınca ya da forma dokunulunca bir kez yüklenip her kutu ayrı ayrı çizilir.
    if (empty($GLOBALS['ae_ts_js'])) {
        $GLOBALS['ae_ts_js'] = true;
        add_action('wp_footer', 'ae_turnstile_js', 30);
    }
    return '<div class="ae-ts" data-sitekey="' . esc_attr($k['site']) . '" data-language="' . esc_attr(ec_lang()) . '"></div>';
}

function ae_turnstile_js(): void
{
    ?>
<script>(function(){var q=[],st=0;function draw(){while(q.length){var el=q.shift();if(el.dataset.done)continue;el.dataset.done=1;try{turnstile.render(el,{sitekey:el.dataset.sitekey,language:el.dataset.language});}catch(e){}}}
function need(el){if(el.dataset.done||el.dataset.q)return;el.dataset.q=1;q.push(el);if(window.turnstile&&turnstile.render)return draw();if(st)return;st=1;window.aeTsReady=draw;var s=document.createElement('script');s.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=aeTsReady';s.async=true;document.head.appendChild(s);}
var els=[].slice.call(document.querySelectorAll('.ae-ts'));els.forEach(function(el){var f=el.closest('form')||el.parentNode;['focusin','pointerdown'].forEach(function(ev){f.addEventListener(ev,function(){need(el);},{once:true});});});
function obs(){if(!('IntersectionObserver'in window))return;var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){io.unobserve(e.target);need(e.target);}});},{rootMargin:'300px'});els.forEach(function(el){io.observe(el.closest('form')||el);});}
if(document.readyState==='complete')setTimeout(obs,2500);else addEventListener('load',function(){setTimeout(obs,2500);});})();</script>
<?php
}

/** Form hata mesajı */
function ae_field_error(array $errors, string $field): string
{
    if (empty($errors[$field])) {
        return '';
    }
    $code = $errors[$field];
    $key = 'err_' . (in_array($code, ['email_exists'], true) ? $code : $field);
    return '<p class="ferr" role="alert">' . esc_html(ae_t($key)) . '</p>';
}

function ae_price_suffix(string $mode): string
{
    return $mode === 'rent' ? ae_t('per_month') : ($mode === 'daily' ? ae_t('per_night') : '');
}

function ae_favs(): array
{
    if (function_exists('ec_page_cache_on') && ec_page_cache_on() && ec_page() !== 'favs') {
        return []; // önbellekli sayfada kalpler tarayıcıda işaretlenir
    }
    $raw = (string) ($_COOKIE['ec_favs'] ?? '');
    return array_values(array_filter(array_map('intval', explode(',', $raw))));
}

function ae_pfavs(): array
{
    if (function_exists('ec_page_cache_on') && ec_page_cache_on() && ec_page() !== 'favs') {
        return [];
    }
    return array_values(array_filter(array_map('intval', explode(',', (string) ($_COOKIE['ec_pfavs'] ?? '')))));
}

function ae_card(array $a): string
{
    $fav = in_array($a['id'], ae_favs(), true);
    $img = $a['cover']
        ? '<img src="' . esc_url($a['cover']['small']) . '" alt="' . esc_attr($a['title']) . '" ' . (!empty($GLOBALS['ae_eager_cards']) && $GLOBALS['ae_eager_cards']-- > 0 ? 'fetchpriority="high"' : 'loading="lazy"') . ' decoding="async" width="640" height="400">'
        : AE_ICON;
    // Simgeli bilgi satırı: oda · banyo · m² (101evler kartlarındaki gibi)
    $specs = array_filter([
        $a['rooms'] ? ['bed', ae_ltr((string) $a['rooms']), ae_t('bedrooms')] : null,
        $a['baths'] ? ['bath', (string) $a['baths'], ae_t('baths')] : null,
        $a['area_m2'] ? ['area', ae_ltr($a['area_m2'] . ' m²'), ae_t('area')] : null,
    ]);
    ob_start(); ?>
<article class="card<?php echo $a['featured'] ? ' fcard' : ''; ?><?php echo !empty($a['demo']) ? ' dcard' : ''; ?>">
  <a class="cardlink" href="<?php echo esc_url($a['url']); ?>" aria-label="<?php echo esc_attr($a['title']); ?>"></a>
  <div class="img">
    <?php echo $img; ?>
    <span class="tag"><?php echo esc_html($a['subtype_name']); ?></span>
    <?php $mt = in_array($a['mode'] ?? '', ['sale', 'rent', 'daily'], true) ? $a['mode'] : ''; if ($mt) : ?><span class="mtag mtag-<?php echo $mt === 'sale' ? 'sale' : 'rent'; ?>"><?php ae_e('mt_' . $mt); ?></span><?php endif; ?>
    <?php if ($a['featured']) : ?><span class="fbadge"><?php ae_e('featured_badge'); ?></span><?php endif; ?>
    <?php if (!empty($a['urgent'])) : ?><span class="ubadge"><?php ae_e('urgent_badge'); ?></span><?php endif; ?>
    <?php if ($a['status'] === 'sold') : ?><span class="sbadge"><?php ae_e('sold'); ?></span><?php elseif (!empty($a['price_drop'])) : ?><span class="dbadge"><?php ae_e('ph_drop_badge'); ?></span><?php endif; ?>
    <?php if (!empty($a['bookable'])) : ?><span class="stcard-badge">⚡ <?php ae_e('sy_badge'); ?></span><?php endif; ?>
    <span class="cbadges"><?php if (!empty($a['photo_count'])) : ?><span class="phbadge" title="<?php ae_e('all_photos', (int) $a['photo_count']); ?>"><?php echo ae_icon('grid', 13); ?> <?php echo (int) $a['photo_count']; ?></span><?php endif; ?><?php if (!empty($a['pano_count'])) : ?><span class="pbadge" title="<?php ae_e('pano_tour'); ?>">360°</span><?php endif; ?></span>
    <button class="heart<?php echo $fav ? ' on' : ''; ?>" type="button" data-fav="<?php echo (int) $a['id']; ?>" aria-pressed="<?php echo $fav ? 'true' : 'false'; ?>" aria-label="<?php ae_e('favourites'); ?>">♥</button>
    <button class="cmpb" type="button" data-cmp="<?php echo (int) $a['id']; ?>" aria-pressed="false" title="<?php ae_e('cmp_add'); ?>" aria-label="<?php ae_e('cmp_add'); ?>">⇄</button>
  </div>
  <div class="body">
    <div class="price"><span class="cpv"><?php echo ae_price($a['price_gbp'], $a['mode']); ?><?php if (!empty($a['verified'])) : ?> <span class="vfmini" title="<?php ae_e('vf_badge'); ?>">✔</span><?php endif; ?></span><?php if (!empty($a['demo'])) : ?><span class="xdemo" title="<?php ae_e('demo_lnote'); ?>"><?php ae_e('demo_badge'); ?></span><?php endif; ?></div>
    <h3 class="ttl"><?php echo esc_html($a['title']); ?></h3>
    <div class="sub"><?php echo esc_html(trim(($a['district'] ? $a['district'] . ', ' : '') . $a['city_name'])); ?></div>
    <?php if ($specs) : ?><ul class="cspecs"><?php foreach ($specs as [$ic, $v, $lb]) : ?><li title="<?php echo esc_attr($lb); ?>"><?php echo ae_icon($ic, 16); ?><span><?php echo esc_html($v); ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    <?php if ($a['deed_name']) : ?><div class="cdeed"><?php echo ae_icon('deed', 14); ?> <?php echo esc_html($a['deed_name']); ?></div><?php endif; ?>
    <?php if (!empty($a['agent'])) : $ag = $a['agent']; ?>
      <div class="cagent"><?php echo $ag['logo'] ? '<img src="' . esc_url($ag['logo']['small']) . '" alt="" loading="lazy" width="28" height="28">' : '<span class="av xs">' . esc_html(mb_substr($ag['name'], 0, 1)) . '</span>'; ?><span><?php echo esc_html($ag['name']); ?></span><?php if ($ag['verified']) : ?> <span class="vbadge sm" title="<?php ae_e('of_verified_t'); ?>">✔</span><?php endif; ?><?php if (!empty($ag['kurucu'])) : ?> <span class="kbadge sm" title="<?php ae_e('kurucu_badge'); ?>">🏅</span><?php endif; ?></div>
    <?php endif; ?>
  </div>
</article>
<?php
    return ob_get_clean();
}

function ae_ad(string $slot, string $extra_class = ''): string
{
    if (!function_exists('ec_ad_resolve')) {
        return '';
    }
    $r = ec_ad_resolve($slot);
    $sz = ec_ad_slots()[$slot] ?? ['d' => [728, 90], 'm' => [320, 100]];
    $label = '<span class="adl">' . esc_html(ae_t('ad')) . '</span>';
    $pic = function (string $d, string $m, string $alt) use ($sz): string {
        return '<picture>' . ($m !== $d ? '<source media="(max-width: 640px)" srcset="' . esc_url($m) . '" width="' . $sz['m'][0] . '" height="' . $sz['m'][1] . '">' : '')
            . '<img src="' . esc_url($d) . '" alt="' . esc_attr($alt) . '" width="' . $sz['d'][0] . '" height="' . $sz['d'][1] . '" loading="lazy" decoding="async"></picture>';
    };
    switch ($r['type']) {
        case 'direct':
            $inner = $label . '<a href="' . esc_url($r['href']) . '" rel="sponsored nofollow noopener" target="_blank">' . $pic($r['img'], $r['img_m'], $r['alt'] ?: ae_t('ad')) . '</a>';
            $cls = 'ad-img';
            break;
        case 'adsense':
            // İzin yoksa (ya da AdSense doldurmazsa) yerine kendi "reklam verebilirsiniz" kutumuz görünür; ec-ads-on sınıfı izinle eklenir
            $inner = $label . '<ins class="adsbygoogle" style="display:block" data-ad-client="' . esc_attr($r['client']) . '" data-ad-slot="' . esc_attr($r['id']) . '" data-ad-format="auto" data-full-width-responsive="true"></ins>'
                . ae_ad_house_box(function_exists('ec_ad_house_url') ? ec_ad_house_url() : '#', 'ad-yedek');
            $cls = 'ad-img ad-g';
            break;
        case 'house':
            return ''; // 1.38.4: "Bu alana reklam verebilirsiniz" kutuları kaldırıldı (kullanıcı kararı); yalnız gerçek reklam gösterilir
        default:
            return '';
    }
    return '<aside class="ad ' . esc_attr(trim($cls . ' ad-s-' . $slot . ' ' . $extra_class)) . '" aria-label="' . esc_attr(ae_t('ad')) . '">' . $inner . '</aside>';
}

/** "Bu alana reklam verebilirsiniz" kutusu: resim dosyası yok */
function ae_ad_house_box(string $href, string $class = ''): string
{
    return '<a class="ad-ev' . ($class ? ' ' . esc_attr($class) : '') . '" href="' . esc_url($href, ['https', 'http', 'mailto', 'tel']) . '" rel="nofollow">'
        . '<span class="ad-ev-x"><span class="ad-ev-t">' . esc_html(ae_t('ad_here')) . '</span><span class="ad-ev-s">' . esc_html(ae_t('ad_here_sub')) . '</span></span>'
        . '<span class="ad-ev-b">' . esc_html(ae_t('ad_here_btn')) . ' <span aria-hidden="true">→</span></span></a>';
}

function ae_ad_card(): string
{
    $ad = ae_ad('feed');
    return $ad ? '<div class="card ad-feed">' . $ad . '</div>' : '';
}

/** Ana sayfa giriş görseli: Emlak → Ayarlar'dan seçilen (medya no ya da adres), yoksa temanın görseli. [src, srcset, mobil] */
function ae_hero_photo(): array
{
    $v = trim((string) get_option('ec_hero_photo', ''));
    if ($v !== '') {
        if (ctype_digit($v)) {
            $src = (string) wp_get_attachment_image_url((int) $v, 'full');
            $set = (string) wp_get_attachment_image_srcset((int) $v, 'full');
            if ($src) {
                $cap = (string) wp_get_attachment_caption((int) $v);
                return ['src' => $src, 'srcset' => $set, 'mobile' => '', 'credit' => str_starts_with($cap, 'Foto:') ? esc_html($cap) : ''];
            }
        } else {
            return ['src' => $v, 'srcset' => '', 'mobile' => '', 'credit' => ''];
        }
    }
    $u = fn($f) => get_theme_file_uri('assets/img/' . $f);
    // Temanın Girne limanı fotoğrafı (Wikimedia Commons, özgür lisans: atıf zorunlu)
    $c = json_decode((string) @file_get_contents(get_theme_file_path('assets/hero-credit.json')), true) ?: [];
    $credit = $c ? '<a href="' . esc_url($c['page']) . '" rel="noopener" target="_blank">' . esc_html('Foto: ' . $c['artist'] . ' · ' . $c['lic'] . ' · Wikimedia Commons') . '</a>' : '';
    // -v3: sade Girne limanı fotoğrafı (21.12, daha küçük dosya); yeni ad → 30 günlük tarayıcı önbelleği eskiyi göstermez
    return ['src' => $u('hero-1920-v3.webp'), 'srcset' => $u('hero-1280-v3.webp') . ' 1280w, ' . $u('hero-1600-v3.webp') . ' 1600w, ' . $u('hero-1920-v3.webp') . ' 1920w', 'mobile' => $u('hero-m-v3.webp'), 'credit' => $credit];
}

/** Tarih, sayfanın diline göre: 17 Kasım 2026 / 17 November 2026 / 17 ноября 2026 */
function ae_date(int $ts): string
{
    $m = [
        'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'ru' => ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'],
    'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
    'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
    ][ec_lang()] ?? null;
    return $m ? wp_date('j', $ts) . ' ' . $m[(int) wp_date('n', $ts) - 1] . ' ' . wp_date('Y', $ts) : wp_date('j.m.Y', $ts);
}

/** Arama kutusu. $s = geçerli filtreler */
/** Doğal dille arama kutusu ("Akıllı arama") */
function ae_ai_search_box(string $extra = ''): string
{
    if (!function_exists('ec_ai_search') || !function_exists('ec_ai_settings') || !ec_ai_settings()['key']) {
        return '';
    }
    return '<form class="aisearch ' . esc_attr($extra) . '" role="search" data-ai-search><label class="vh" for="ais-' . esc_attr($extra) . '">' . esc_html(ae_t('ai_label')) . '</label>'
        . '<span class="aiic" aria-hidden="true">🪄</span><input id="ais-' . esc_attr($extra) . '" name="q" maxlength="300" autocomplete="off" placeholder="' . esc_attr(ae_t('ai_ph')) . '">'
        . '<button class="aimic" type="button" hidden aria-label="' . esc_attr(ae_t('ai_mic')) . '" title="' . esc_attr(ae_t('ai_mic')) . '"><span aria-hidden="true">🎤</span></button>'
        . '<button class="btn sm" type="submit">' . esc_html(ae_t('ai_go')) . '</button><p class="aimsg sub" role="status"></p></form>';
}

function ae_search_box(array $s = []): void
{
    $lang = ec_lang();
    $mode = $s['mode'] ?? 'sale';
    $types = ec_property_types();
    $ptype = isset($types[$s['ptype'] ?? '']) ? $s['ptype'] : 'konut';
    $cities = ec_cities();
    $actions = [];
    foreach (ec_modes() as $m) {
        $actions[$m] = ec_url_section($m, $lang);
    }
    $actions['project'] = ec_url_section('project', $lang);
    $subs = [];
    foreach ($types as $k => $t) {
        foreach ($t['sub'] as $sk => $sn) {
            $subs[$k][] = [$sk, $sn[$lang]];
        }
    }
    $dists = array_map(fn($c) => $c['districts'], $cities);
    $more = (bool) array_filter(array_intersect_key($s, array_flip(['subtype', 'rooms', 'deed_type', 'min', 'max', 'pano'])));
    ?>
<form class="sbox<?php echo $more ? ' more' : ''; ?>" id="sbox" method="get" action="<?php echo esc_url($actions[$mode]); ?>" role="search"
      data-actions="<?php echo esc_attr(wp_json_encode($actions)); ?>"
      data-subs="<?php echo esc_attr(wp_json_encode($subs)); ?>"
      data-dists="<?php echo esc_attr(wp_json_encode($dists)); ?>">
  <div class="tabs" role="tablist">
    <?php foreach (['sale', 'rent', 'daily', 'project'] as $m) : ?>
      <button type="button" role="tab" data-m="<?php echo $m; ?>" class="<?php echo $m === $mode ? 'on' : ''; ?>" aria-selected="<?php echo $m === $mode ? 'true' : 'false'; ?>"><?php ae_e($m === 'project' ? 'projects' : $m); ?></button>
    <?php endforeach; ?>
  </div>
  <div class="sf">
    <div class="sf-main">
      <label class="vh" for="f-ptype"><?php ae_e('property_type'); ?></label>
      <select id="f-ptype" name="ptype">
        <?php foreach ($types as $k => $t) : ?>
          <option value="<?php echo esc_attr($k); ?>" <?php selected($ptype, $k); ?>><?php echo esc_html($t['name'][$lang]); ?></option>
        <?php endforeach; ?>
      </select>
      <label class="vh" for="f-city"><?php ae_e('city'); ?></label>
      <select id="f-city" name="city">
        <option value=""><?php ae_e('city'); ?></option>
        <?php foreach ($cities as $k => $c) : ?>
          <option value="<?php echo esc_attr($k); ?>" <?php selected($s['city'] ?? '', $k); ?>><?php echo esc_html($c['name'][$lang]); ?></option>
        <?php endforeach; ?>
      </select>
      <label class="vh" for="f-dist"><?php ae_e('district'); ?></label>
      <select id="f-dist" name="district">
        <option value=""><?php ae_e('district'); ?></option>
        <?php foreach (($cities[$s['city'] ?? '']['districts'] ?? []) as $d) : ?>
          <option <?php selected($s['district'] ?? '', $d); ?>><?php echo esc_html($d); ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn sbtn" type="submit"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><?php ae_e('search'); ?></button>
    </div>
    <button class="sf-tog" type="button" aria-controls="sf-more" aria-expanded="false"><?php ae_e('more_filters'); ?></button>
    <div class="sf-more" id="sf-more">
      <label class="vh" for="f-sub"><?php ae_e('property_type'); ?></label>
      <select id="f-sub" name="subtype">
        <option value=""><?php ae_e('property_type'); ?></option>
        <?php foreach ($types[$ptype]['sub'] as $sk => $sn) : ?>
          <option value="<?php echo esc_attr($sk); ?>" <?php selected($s['subtype'] ?? '', $sk); ?>><?php echo esc_html($sn[$lang]); ?></option>
        <?php endforeach; ?>
      </select>
      <label class="vh" for="f-rooms"><?php ae_e('rooms'); ?></label>
      <select id="f-rooms" name="rooms">
        <option value=""><?php ae_e('rooms'); ?></option>
        <?php foreach (ec_room_options() as $r) : ?>
          <option <?php selected($s['rooms'] ?? '', $r); ?>><?php echo esc_html(ae_ltr($r)); ?></option>
        <?php endforeach; ?>
      </select>
      <label class="vh" for="f-deed"><?php ae_e('deed_filter'); ?></label>
      <select id="f-deed" name="deed_type" class="sale-only" <?php echo $mode === 'sale' ? '' : 'hidden disabled'; ?>>
        <option value=""><?php ae_e('deed_filter'); ?></option>
        <?php foreach (ec_deed_types() as $dk => $dn) : if ($dk === 'diger') { continue; } ?>
          <option value="<?php echo esc_attr($dk); ?>" <?php selected($s['deed_type'] ?? '', $dk); ?>><?php echo esc_html($dn[$lang]); ?></option>
        <?php endforeach; ?>
      </select>
      <label class="vh" for="f-min"><?php ae_e('min_price'); ?></label>
      <input id="f-min" name="min" inputmode="numeric" placeholder="<?php ae_e('min_price'); ?>" value="<?php echo esc_attr($s['min'] ?? ''); ?>">
      <label class="vh" for="f-max"><?php ae_e('max_price'); ?></label>
      <input id="f-max" name="max" inputmode="numeric" placeholder="<?php ae_e('max_price'); ?>" value="<?php echo esc_attr($s['max'] ?? ''); ?>">
      <label class="vh" for="f-cur"><?php ae_e('currency'); ?></label>
      <select id="f-cur" name="currency" class="fcur" title="<?php ae_e('currency'); ?>">
        <?php foreach (EC_CURRENCIES as $c) : ?><option value="<?php echo esc_attr($c); ?>" <?php selected($s['currency'] ?? ae_currency(), $c); ?>><?php echo esc_html(AE_SYM[$c] . ' ' . $c); ?></option><?php endforeach; ?>
      </select>
      <label class="pano-chk" title="<?php ae_e('pano_filter'); ?>"><input type="checkbox" name="pano" value="1" <?php checked(!empty($s['pano'])); ?>> 🌐 <?php ae_e('pano_only'); ?></label>
    </div>
  </div>
  <div class="recent" id="recent" data-label="<?php ae_e('recent_search'); ?>"></div>
</form>
<?php
}

/** Sayfa başlığı ve açıklaması: şablonlar $GLOBALS['ae_seo'] doldurur */
function ae_seo(array $s): void
{
    $GLOBALS['ae_seo'] = $s;
}

add_filter('pre_get_document_title', function ($t) {
    $s = $GLOBALS['ae_seo'] ?? null;
    if (!$s || empty($s['title'])) {
        return $t;
    }
    // Başlıkta marka zaten geçiyorsa ("… | AdaCasa", "AdaCasa – Girne Emlak Ofisi") ikinci kez eklenmez
    return stripos($s['title'], ae_brand()) !== false ? $s['title'] : $s['title'] . ' | ' . ae_brand();
});

/* Tema kendi canonical etiketini basıyorsa WordPress'in ikinci etiketi çıkmasın (1.25.2) */
add_action('get_header', function () {
    if (!empty($GLOBALS['ae_seo']['canonical'])) {
        remove_action('wp_head', 'rel_canonical');
    }
});

add_action('wp_head', function () {
    if (!empty($GLOBALS['ec_preview'])) {
        echo '<meta name="robots" content="noindex, nofollow">' . "\n";
    }
    $s = $GLOBALS['ae_seo'] ?? null;
    if (!$s) {
        return;
    }
    if (!empty($s['description'])) {
        echo '<meta name="description" content="' . esc_attr(wp_trim_words($s['description'], 30, '…')) . "\">\n";
    }
    if (!empty($s['noindex'])) {
        echo '<meta name="robots" content="noindex, follow">' . "\n";
    }
    if (!empty($s['canonical'])) {
        echo '<link rel="canonical" href="' . esc_url($s['canonical']) . "\">\n";
    }
    // hreflang yalnız asıl (canonical) adreste: ?sehir=, ?tur= gibi ekli adresler asıl sayfaya işaret ettiği için
    // dil listesini orada basmak "kendine işaret eden hreflang yok" uyarısı doğurur (1.36.0)
    $here = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '#');
    $isCanon = empty($s['canonical']) || untrailingslashit((string) wp_parse_url($s['canonical'], PHP_URL_PATH)) . (wp_parse_url($s['canonical'], PHP_URL_QUERY) ? '?' . wp_parse_url($s['canonical'], PHP_URL_QUERY) : '') === untrailingslashit((string) strtok($here, '?')) . (strpos($here, '?') !== false ? '?' . substr($here, strpos($here, '?') + 1) : '');
    if (!empty($s['noindex'])) {
        $isCanon = false;
    }
    // AC-002: 'hreflang' verilmişse yalnız dizine açık dil eşdeğerleri basılır ('alternates' dil düğmeleri içindir).
    $hl = $s['hreflang'] ?? ($s['alternates'] ?? []);
    if (isset($s['hreflang']) && count($hl) < 2) {
        $hl = []; // karşılıklı eşdeğeri yok
    }
    foreach ($isCanon ? $hl : [] as $l => $u) {
        echo '<link rel="alternate" hreflang="' . esc_attr($l) . '" href="' . esc_url($u) . "\">\n";
    }
    if ($isCanon && !empty($hl['tr'])) {
        echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($hl['tr']) . "\">\n";
    }
    echo '<meta property="og:site_name" content="' . esc_attr(ae_brand()) . "\">\n";
    echo '<meta property="og:title" content="' . esc_attr($s['title'] ?? ae_brand()) . "\">\n";
    if (!empty($s['canonical'])) {
        echo '<meta property="og:url" content="' . esc_url($s['canonical']) . "\">\n";
    }
    // 1.39: paylaşım önizlemesi için açıklama, dil, yazı türü (blog = article + tarih)
    if (!empty($s['description'])) {
        echo '<meta property="og:description" content="' . esc_attr(wp_trim_words($s['description'], 30, '…')) . "\">\n";
    }
    $ogl = ['tr' => 'tr_TR', 'en' => 'en_GB', 'ru' => 'ru_RU', 'de' => 'de_DE', 'ar' => 'ar_AR'];
    $cur = function_exists('ec_lang') ? ec_lang() : 'tr';
    echo '<meta property="og:locale" content="' . esc_attr($ogl[$cur] ?? 'tr_TR') . "\">\n";
    echo '<meta property="og:image" content="' . esc_url(!empty($s['image']) ? $s['image'] : get_theme_file_uri('assets/img/og-default.jpg')) . "\">\n";
    if (empty($s['image'])) {
        echo '<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">' . "\n";
    }
    if (!empty($s['article'])) {
        echo '<meta property="og:type" content="article"><meta property="article:published_time" content="' . esc_attr($s['article']['published']) . '"><meta property="article:modified_time" content="' . esc_attr($s['article']['modified']) . "\">\n";
    } else {
        echo '<meta property="og:type" content="website">';
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    if (!empty($s['jsonld'])) {
        echo '<script type="application/ld+json">' . wp_json_encode($s['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}, 1);

/** SEO: yapılandırılmış veride kullanılacak kurum bilgisi (logo: site simgesi ya da tema simgesi) */
function ae_org_ld(): array
{
    $logo = has_site_icon() ? get_site_icon_url(512) : get_theme_file_uri('assets/img/icon-512.png');
    // 1.39: kurum bilgileri (Emlak → Ayarlar → Şirket) ve sosyal hesaplar: Google bilgi paneli ve yapay zekâ aramaları için
    $c = function_exists('ec_company') ? ec_company() : [];
    $same = array_values(array_filter((array) get_option('ec_social', []), fn($u, $k) => $k !== 'whatsapp' && is_string($u) && preg_match('~^https?://~', $u), ARRAY_FILTER_USE_BOTH));
    $tel = !empty($c['phone']) ? ae_tel_intl((string) $c['phone']) : '';
    return array_filter([
        '@type' => 'Organization', '@id' => home_url('/#org'), 'name' => ae_brand(), 'alternateName' => ['Ada Casa', 'AdaCasa Kıbrıs'], 'url' => home_url('/'), 'logo' => $logo,
        'email' => $c['email'] ?? '' ?: null,
        'telephone' => $tel ?: null,
        'address' => !empty($c['address']) ? ['@type' => 'PostalAddress', 'streetAddress' => (string) $c['address'], 'addressCountry' => 'CY'] : null,
        'contactPoint' => ($tel || !empty($c['email'])) ? array_filter(['@type' => 'ContactPoint', 'contactType' => 'customer service', 'telephone' => $tel ?: null, 'email' => $c['email'] ?? '' ?: null, 'availableLanguage' => ['Turkish', 'English', 'Russian', 'German', 'Arabic']]) : null,
        'sameAs' => $same ?: null,
    ]);
}

/** Telefonu uluslararası biçime çevirir: 05488570107 / 5488570107 → +905488570107 (KKTC/TR); + ile başlayan dokunulmaz */
function ae_tel_intl(string $t): string
{
    $d = preg_replace('/[^\d+]/', '', $t);
    if ($d === '' || $d[0] === '+') {
        return $d;
    }
    if (strpos($d, '00') === 0) {
        return '+' . substr($d, 2);
    }
    $d = ltrim($d, '0');
    return strlen($d) === 10 ? '+90' . $d : ($d ? '+' . $d : '');
}

/** SEO: içerik haritası (BreadcrumbList); $items = [[ad, adres], ...] */
function ae_breadcrumb_ld(array $items): array
{
    $out = [];
    foreach (array_values($items) as $i => $it) {
        $out[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags((string) $it[0]), 'item' => $it[1]];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $out];
}

/** Dil değiştiricide aynı sayfanın diğer dillerdeki adresleri */
function ae_lang_links(): array
{
    $s = $GLOBALS['ae_seo']['alternates'] ?? [];
    $out = [];
    foreach (EC_LANGS as $l) {
        $out[$l] = $s[$l] ?? ec_url_home($l);
    }
    return $out;
}

/**
 * AdaCasa sembolü (çatı, dalgalar, altın kıvrım) satır içi SVG. Lacivert kısımlar CSS değişkeni --lgn ile
 * renklenir; koyu temada ve koyu alt bilgide açık renge döner. $k: aynı sayfada birden çok kullanımda gradyan kimliği.
 */
function ae_logo_mark(string $k = 'h', int $w = 52): string
{
    $h = (int) round($w * 200 / 330);
    return '<svg class="lgm" width="' . $w . '" height="' . $h . '" viewBox="0 0 330 200" aria-hidden="true">'
        . '<defs><linearGradient id="lsw' . $k . '" x1="0" x2="1"><stop offset="0" stop-color="#7db3df"/><stop offset=".55" stop-color="#4a8fc7"/><stop class="lgs" offset="1"/></linearGradient>'
        . '<linearGradient id="lau' . $k . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#d9b77a"/><stop offset=".5" stop-color="#b8893f"/><stop offset="1" stop-color="#8f6427"/></linearGradient></defs>'
        . '<path class="lgl" d="M128 122 180 14l44 78" stroke-width="14"/>'
        . '<path class="lgl" d="M218 86 262 30l60 66" stroke-width="11"/>'
        . '<path class="lgf" d="M284 30h10v34h-10zM289 62h9v88h-9z"/>'
        . '<path d="M262 46 232 82" stroke="url(#lau' . $k . ')" stroke-width="4" stroke-linecap="round"/>'
        . '<path d="M212 94c42 6 52 40 30 70 8-32-4-54-30-70z" fill="url(#lau' . $k . ')"/>'
        . '<path d="M50 106c50-36 110-6 162-22l28-32 10 8-22 34c-60 24-120-4-178 12z" fill="url(#lsw' . $k . ')"/>'
        . '<path d="M4 152c56-40 146-36 196-16 46 18 96 14 126-32-20 56-82 68-136 52C130 138 64 134 4 152z" fill="#7db3df"/>'
        . '<path d="M4 152c36-20 72-26 106-24-40 4-70 14-106 24z" fill="#4a8fc7"/>'
        . '<path class="lgf" d="M22 168c54-32 134-26 182-10 46 16 96 8 122-42-14 62-80 74-130 60-60-18-116-22-174-8z"/>'
        . '<path d="M56 178c54-18 114-8 158 4 40 10 76 4 98-18-20 30-62 36-102 26-50-12-102-20-154-12z" fill="url(#lau' . $k . ')"/>'
        . '</svg>';
}

/** Marka yazısı: site adı "AdaCasa" ise logodaki gibi "Ada" lacivert + "Casa" altın ve alt yazı, değilse düz site adı */
function ae_logo_word(): string
{
    $b = ae_brand();
    if (strcasecmp(str_replace(' ', '', $b), 'AdaCasa') !== 0) {
        return '<span class="lgw">' . esc_html($b) . '</span>';
    }
    // 1.50.9: marka adı çizim (yazı tipi beklemez, sonradan değişip kaymaz); alt yazı net kalsın diye metin.
    // Harf aralığı/boyu dile göre CSS'te (.lg-xx) → alt yazı "AdaCasa" ile aynı genişlikte biter.
    $l = ec_lang();
    $tag = ec_i18n_pick(['tr' => 'EMLAK · İLAN · YÖNETİM', 'en' => 'LISTINGS · MANAGEMENT', 'ru' => 'ЖИЛЬЁ · УПРАВЛЕНИЕ', 'de' => 'INSERATE · VERWALTUNG', 'ar' => 'عقارات · إعلانات · إدارة'], $l);
    return '<span class="lgt"><svg class="lgw" viewBox="0 0 3568 1000" role="img" aria-label="' . esc_attr($b) . '"><path d="M179 574 192 548H472L479 574ZM711 806Q715 806 715 812Q715 818 711 818Q681 818 650 816Q618 814 589 814Q556 814 532 816Q507 818 477 818Q473 818 473 812Q473 806 477 806Q522 806 531 790Q540 774 516 728L307 302L348 236L150 682Q124 742 148 774Q173 806 232 806Q237 806 237 812Q237 818 232 818Q202 818 177 816Q152 814 114 814Q76 814 54 816Q31 818 -2 818Q-6 818 -6 812Q-6 806 -2 806Q25 806 44 796Q64 784 83 755Q102 726 125 672L340 188Q342 184 349 184Q356 184 357 188L602 682Q625 730 643 757Q661 784 677 796Q693 806 711 806ZM910 832Q868 832 832 808Q796 784 775 742Q753 698 753 638Q753 578 775 537Q797 496 832 470Q866 444 906 432Q946 420 982 420Q1018 420 1049 430Q1080 440 1105 456L1086 532Q1064 488 1036 466Q1007 444 963 444Q908 444 876 482Q843 520 843 606Q843 664 858 704Q873 744 900 766Q927 788 960 788Q1001 788 1033 764Q1065 742 1094 710L1103 718Q1082 742 1054 768Q1025 794 990 813Q954 832 910 832ZM1147 104V704Q1147 740 1154 754Q1161 768 1178 768Q1186 768 1198 766Q1209 762 1223 756Q1226 754 1229 760Q1232 766 1229 768L1101 830Q1098 830 1095 830Q1084 830 1075 806Q1066 782 1066 736V226Q1066 192 1060 176Q1054 160 1036 160Q1028 160 1018 164Q1008 168 996 172Q992 174 989 168Q986 162 989 162L1129 94Q1131 94 1133 94Q1137 94 1142 98Q1147 102 1147 104ZM1558 824Q1554 826 1549 826Q1533 826 1517 804Q1501 780 1501 736V560Q1501 498 1488 470Q1476 442 1449 442Q1424 442 1410 456Q1397 470 1391 489Q1385 508 1384 520Q1381 546 1368 558Q1356 572 1333 572Q1310 572 1300 561Q1290 550 1290 536Q1290 514 1310 494Q1331 474 1362 458Q1394 442 1428 432Q1462 422 1488 422Q1529 422 1555 448Q1582 474 1582 530V710Q1582 742 1592 758Q1602 774 1621 774Q1637 774 1657 764Q1662 762 1664 768Q1666 774 1661 776ZM1370 826Q1328 826 1307 806Q1287 786 1287 754Q1287 726 1302 709Q1317 692 1344 680Q1371 668 1404 656L1511 616L1514 632L1441 662Q1429 666 1415 674Q1401 682 1391 694Q1382 706 1382 726Q1382 750 1398 764Q1414 778 1434 778Q1443 778 1452 776Q1461 774 1473 766L1527 730L1528 744L1457 794Q1434 810 1414 818Q1395 826 1370 826Z"/><path class="lgc" d="M2091 182Q2126 182 2159 186Q2191 190 2220 196Q2248 202 2271 214Q2279 218 2282 222Q2284 226 2285 236L2297 368Q2297 372 2292 372Q2287 374 2285 370Q2259 288 2208 245Q2157 202 2080 202Q2006 202 1949 238Q1892 274 1860 342Q1828 410 1828 502Q1828 570 1848 628Q1867 684 1903 726Q1938 766 1985 789Q2032 812 2088 812Q2163 812 2211 772Q2259 734 2295 650Q2296 648 2301 648Q2306 650 2306 652L2293 770Q2292 782 2290 786Q2287 790 2279 794Q2230 814 2183 822Q2136 830 2087 830Q1980 830 1897 790Q1814 750 1767 676Q1719 602 1719 508Q1719 436 1747 376Q1775 316 1826 272Q1876 230 1944 206Q2012 182 2091 182ZM2680 824Q2676 826 2670 826Q2654 826 2638 804Q2622 780 2622 736V560Q2622 498 2610 470Q2598 442 2570 442Q2546 442 2532 456Q2518 470 2512 489Q2506 508 2506 520Q2502 546 2490 558Q2478 572 2454 572Q2432 572 2422 561Q2412 550 2412 536Q2412 514 2432 494Q2452 474 2484 458Q2516 442 2550 432Q2584 422 2610 422Q2650 422 2677 448Q2704 474 2704 530V710Q2704 742 2714 758Q2724 774 2742 774Q2758 774 2778 764Q2784 762 2786 768Q2788 774 2782 776ZM2492 826Q2450 826 2429 806Q2408 786 2408 754Q2408 726 2424 709Q2438 692 2466 680Q2492 668 2526 656L2632 616L2636 632L2562 662Q2550 666 2536 674Q2522 682 2513 694Q2504 706 2504 726Q2504 750 2520 764Q2536 778 2556 778Q2564 778 2574 776Q2582 774 2594 766L2648 730L2650 744L2578 794Q2556 810 2536 818Q2516 826 2492 826ZM2904 484Q2904 508 2916 524Q2928 542 2947 555Q2966 568 2988 580Q3013 594 3036 610Q3060 624 3076 646Q3092 668 3092 702Q3092 734 3075 763Q3059 792 3026 811Q2994 830 2945 830Q2920 830 2896 824Q2872 818 2844 802Q2842 800 2840 796Q2838 794 2838 790L2836 698Q2836 694 2841 694Q2847 694 2848 696Q2859 728 2878 754Q2898 780 2922 795Q2947 810 2973 810Q2998 810 3012 796Q3027 782 3026 754Q3026 726 3013 708Q3000 690 2980 676Q2961 664 2940 652Q2916 640 2893 626Q2871 612 2856 591Q2841 570 2841 534Q2841 494 2861 469Q2882 444 2915 433Q2948 422 2983 422Q3004 422 3022 424Q3041 428 3063 436Q3072 440 3072 448Q3072 466 3071 486Q3070 506 3070 532Q3070 534 3064 534Q3058 534 3058 532Q3058 512 3042 490Q3026 470 3001 455Q2977 440 2950 440Q2932 440 2918 450Q2904 458 2904 484ZM3455 824Q3451 826 3446 826Q3430 826 3414 804Q3398 780 3398 736V560Q3398 498 3386 470Q3373 442 3346 442Q3321 442 3308 456Q3294 470 3288 489Q3282 508 3281 520Q3278 546 3266 558Q3253 572 3230 572Q3207 572 3197 561Q3187 550 3187 536Q3187 514 3208 494Q3228 474 3260 458Q3291 442 3325 432Q3359 422 3385 422Q3426 422 3453 448Q3479 474 3479 530V710Q3479 742 3489 758Q3499 774 3518 774Q3534 774 3554 764Q3559 762 3561 768Q3563 774 3558 776ZM3267 826Q3225 826 3205 806Q3184 786 3184 754Q3184 726 3199 709Q3214 692 3241 680Q3268 668 3301 656L3408 616L3411 632L3338 662Q3326 666 3312 674Q3298 682 3289 694Q3279 706 3279 726Q3279 750 3295 764Q3311 778 3331 778Q3340 778 3349 776Q3358 774 3370 766L3424 730L3425 744L3354 794Q3331 810 3312 818Q3292 826 3267 826Z"/></svg><small class="lg-' . esc_attr($l) . '">' . esc_html($tag) . '</small></span>';
}

/** Logo: Özelleştir → Site kimliği'nden logo yüklendiyse o, yoksa AdaCasa sembolü + marka yazısı */
function ae_logo(): void
{
    $home = ec_url_home();
    if (has_custom_logo()) {
        $id = (int) get_theme_mod('custom_logo');
        echo '<a class="logo custom" href="' . esc_url($home) . '">' . wp_get_attachment_image($id, 'medium', false, ['alt' => ae_brand(), 'class' => 'logo-img']) . '</a>';
        return;
    }
    echo '<a class="logo" href="' . esc_url($home) . '" aria-label="' . esc_attr(ae_brand()) . '">' . ae_logo_mark('h') . ae_logo_word() . '</a>';
}

function ae_blog_url(): string
{
    if (function_exists('ec_blog_url')) {
        return ec_blog_url();
    }
    $id = (int) get_option('page_for_posts');
    return $id ? get_permalink($id) : home_url('/blog/');
}

/** Üst menü: [adres, etiket, seçili mi] */
function ae_nav_items(): array
{
    $page = ec_page();
    $mode = get_query_var('ec_mode');
    $isBlog = is_home() || is_singular('post') || is_category() || is_tag();
    return [
        [ec_url_section('sale'), ae_t('sale'), $page === 'search' && $mode === 'sale'],
        [ec_url_section('rent'), ae_t('rent'), $page === 'search' && $mode === 'rent'],
        [ec_url_section('daily'), ae_t('daily'), $page === 'search' && $mode === 'daily'],
        [ec_url_section('project'), ae_t('projects'), in_array($page, ['project', 'projectd'], true)],
        ...(function_exists('ec_index_live') && ec_index_live() ? [[ec_url_section('index'), ae_t('price_index'), $page === 'index']] : []), // endeks yalnız yayındayken
        [ec_url_section('offices'), ae_t('firms'), in_array($page, ['offices', 'office'], true)],
        [ec_url_section('pm'), ae_t('pm_menu'), $page === 'pm'],
        [ec_url_section('stay'), 'AdaBook', $page === 'stay'],
        [ae_blog_url(), ae_t('blog'), $isBlog && !$page],
    ];
}

/** Site ikonu: WordPress'te Site Simgesi seçilmediyse temanın ikonları kullanılır */
add_action('wp_head', function () {
    if (!has_site_icon()) {
        $u = fn($f) => esc_url(get_theme_file_uri('assets/img/' . $f));
        echo '<link rel="icon" href="' . $u('favicon.svg') . '" type="image/svg+xml">' . "\n";
        echo '<link rel="icon" href="' . $u('icon-32.png') . '" sizes="32x32" type="image/png">' . "\n";
        echo '<link rel="apple-touch-icon" href="' . $u('apple-touch-icon.png') . '">' . "\n";
    }
    // manifest: inc/pwa.php (/manifest.webmanifest?lang=..)
}, 2);

/** Proje kartı */
function ae_project_card(array $p): string
{
    $img = $p['cover']
        ? '<img src="' . esc_url($p['cover']['small']) . '" alt="' . esc_attr($p['name']) . '" loading="lazy" decoding="async" width="640" height="400">'
        : AE_ICON;
    ob_start(); ?>
<article class="card proj<?php echo !empty($p['sold_out']) ? ' pjsold' : ''; ?>">
  <a class="cardlink" href="<?php echo esc_url($p['url']); ?>" aria-label="<?php echo esc_attr($p['name']); ?>"></a>
  <div class="img"><?php echo $img; ?><span class="tag"><?php echo esc_html($p['city_name'] . ($p['district'] ? ' · ' . $p['district'] : '')); ?></span><?php if (!empty($p['cover_ai'])) : ?><span class="aitag"><?php ae_e('temsili'); ?></span><?php endif; ?><?php if (!empty($p['featured'])) : ?><span class="pjfeat">★ <?php ae_e('pj_featured'); ?></span><?php endif; ?><?php if (!empty($p['sold_out'])) : ?><span class="soldstamp"><?php ae_e('pj_sold_out'); ?></span><?php endif; ?>
    <button class="heart<?php echo in_array((int) $p['id'], ae_pfavs(), true) ? ' on' : ''; ?>" type="button" data-pfav="<?php echo (int) $p['id']; ?>" aria-pressed="<?php echo in_array((int) $p['id'], ae_pfavs(), true) ? 'true' : 'false'; ?>" aria-label="<?php ae_e('favourites'); ?>">♥</button></div>
  <div class="body">
    <h3 class="ttl"><?php echo esc_html($p['name']); ?></h3>
    <div class="sub"><?php echo esc_html((string) $p['developer']); ?></div>
    <div class="pills">
      <?php if (!empty($p['build_status_name'])) : ?><span class="pjst pjst-<?php echo esc_attr($p['build_status']); ?>"><?php echo esc_html($p['build_status_name']); ?></span><?php endif; ?>
      <?php if ($p['units']) : ?><span><?php ae_e('units', $p['units']); ?></span><?php endif; ?>
      <?php if ($p['delivery_date']) : ?><span><?php ae_e('delivery', ae_month_label($p['delivery_date'])); ?></span><?php endif; ?>
      <?php if ($p['price_min_gbp']) : ?><span><?php echo ae_money($p['price_min_gbp']); ?><?php if ($p['price_max_gbp'] && $p['price_max_gbp'] > $p['price_min_gbp']) : ?> – <?php echo ae_money((float) $p['price_max_gbp']); ?><?php endif; ?></span><?php endif; ?>
    </div>
  </div>
</article>
<?php
    return ob_get_clean();
}

/** "2027-12-01" ya da "2027-12" → "Ara 2027" (dile göre) */
function ae_month_label(string $date, bool $short = false): string
{
    $months = [
        'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'ru' => ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'],
    'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
    'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
    ];
    $ts = strtotime(strlen($date) === 7 ? $date . '-01' : $date);
    if (!$ts) {
        return $date;
    }
    $m = $months[ec_lang()][(int) gmdate('n', $ts) - 1];
    if ($short) {
        $m = mb_substr($m, 0, 3);
        return $m . ' ' . gmdate('y', $ts);
    }
    return $m . ' ' . gmdate('Y', $ts);
}

function ae_pct(?float $v): string
{
    if ($v === null) {
        return '—';
    }
    $cls = $v > 0.05 ? 'up' : ($v < -0.05 ? 'down' : 'flat');
    $n = number_format(abs($v), 1, ',', '.');
    $sign = $v > 0.05 ? '+' : ($v < -0.05 ? '−' : '');
    return '<span class="chg ' . $cls . '">' . esc_html(ec_lang() === 'tr' ? $sign . '%' . $n : $sign . $n . '%') . '</span>';
}

/**
 * Basit çizgi grafik (SVG). $s = [['period' => '2026-01', 'm2' => 1500.0], ...]
 * Değerler GBP; etiketler seçili para biriminde çizilir.
 */
function ae_chart(array $s, string $label): string
{
    if (count($s) < 2) {
        return '';
    }
    $W = 640;
    $H = 220;
    $pl = 8;
    $pr = 8;
    $pt = 16;
    $pb = 6;
    $vals = array_column($s, 'm2');
    $min = min($vals);
    $max = max($vals);
    $pad = ($max - $min) * 0.15 ?: $max * 0.05;
    $min -= $pad;
    $max += $pad;
    $n = count($s);
    $x = fn($i) => $pl + $i * ($W - $pl - $pr) / ($n - 1);
    $y = fn($v) => $pt + ($H - $pt - $pb) * (1 - ($v - $min) / ($max - $min));
    $pts = [];
    foreach ($s as $i => $p) {
        $pts[] = round($x($i), 1) . ',' . round($y($p['m2']), 1);
    }
    $area = 'M' . $pl . ',' . ($H - $pb) . ' L' . implode(' L', $pts) . ' L' . ($W - $pr) . ',' . ($H - $pb) . ' Z';
    $last = end($s);
    $lx = round($x($n - 1), 1);
    $ly = round($y($last['m2']), 1);
    $xl = '';
    foreach ([0, intdiv($n - 1, 2), $n - 1] as $i) {
        $xl .= '<span>' . esc_html(ae_month_label($s[$i]['period'], true)) . '</span>';
    }
    $grid = '';
    foreach ([0.25, 0.5, 0.75] as $g) {
        $gy = round($pt + ($H - $pt - $pb) * $g, 1);
        $grid .= '<line x1="' . $pl . '" x2="' . ($W - $pr) . '" y1="' . $gy . '" y2="' . $gy . '"/>';
    }
    return '<figure class="chart"><svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . esc_attr($label) . '" preserveAspectRatio="none">'
        . '<g class="cg">' . $grid . '</g>'
        . '<path class="ca" d="' . $area . '"/>'
        . '<polyline class="cl" points="' . implode(' ', $pts) . '"/>'
        . '<circle class="cd" cx="' . $lx . '" cy="' . $ly . '" r="4.5"/>'
        . '</svg>'
        . '<div class="cxl">' . $xl . '</div>'
        . '<figcaption><span>' . ae_money($min + $pad) . '</span><span>' . ae_money($max - $pad) . '</span></figcaption></figure>';
}

/** Yüzde biçimi: Türkçede "%28", diğer dillerde "28%" */
function ae_pct_label(float $v): string
{
    $n = number_format(abs($v), 0, ',', '.');
    return ec_lang() === 'tr' ? '%' . $n : $n . '%';
}

/** "Kur: TCMB · 20.11.2026" satırı */
function ae_rate_line(): string
{
    if (!function_exists('ec_rates_info')) {
        return '';
    }
    $i = ec_rates_info();
    if (!$i['date']) {
        return '';
    }
    if (!empty($i['live'])) {
        return ae_t('conv_live', $i['live']['time']);
    }
    $src = ['tcmb' => 'TCMB', 'kktcmb' => 'KKTC Merkez Bankası', 'frankfurter' => 'ECB', 'er-api' => 'open.er-api.com'][$i['source_key']] ?? $i['source'];
    return ae_t('conv_rates_line', $src, wp_date('d.m.Y', strtotime($i['date'] . ' 12:00')));
}

/** Google / Facebook ile giriş düğmeleri (adacasa-core 1.2.0; anahtarlar girilmemişse boş) */
function ae_social_buttons(string $intent): string
{
    if (!function_exists('ec_social_login_providers') || !($on = ec_social_login_providers())) {
        return '';
    }
    $icon = [
        'google' => '<svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.6 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.2-.1-2.3-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.2-.1-2.3-.4-3.5z"/></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="#fff" d="M24 12a12 12 0 1 0-13.9 11.9v-8.4H7.1V12h3V9.4c0-3 1.8-4.7 4.5-4.7 1.3 0 2.7.2 2.7.2v3h-1.5c-1.5 0-2 .9-2 1.9V12h3.4l-.5 3.5h-2.9v8.4A12 12 0 0 0 24 12z"/></svg>',
    ];
    $h = '<div class="sociallogin">';
    foreach ($on as $k => $ad) {
        $h .= '<a class="sl-btn sl-' . esc_attr($k) . '" rel="nofollow" href="' . esc_url(ec_sl_start_url($k, $intent)) . '">' . $icon[$k] . '<span>' . esc_html(ae_t('social_' . $k)) . '</span></a>';
    }
    return $h . '<div class="sl-or"><span>' . esc_html(ae_t('social_or')) . '</span></div></div>';
}

/** ?sosyal=<kod> hata mesajı */
function ae_social_error(): string
{
    $c = sanitize_key((string) ($_GET['sosyal'] ?? ''));
    return in_array($c, ['iptal', 'hata', 'eposta', 'yonetici', 'askida', 'dogrulama'], true) ? '<p class="errmsg" role="alert">' . esc_html(ae_t('social_err_' . $c)) . '</p>' : '';
}

