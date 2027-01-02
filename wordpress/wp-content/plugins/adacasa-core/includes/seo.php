<?php
/**
 * Arama motoru (SEO) yardımcıları (1.1.6):
 *  - WordPress site haritasına (/wp-sitemap.xml) AdaCasa sağlayıcısı: sabit sayfalar (ana sayfa, şehir bazlı
 *    satılık/kiralık/günlük arama sayfaları, projeler, firmalar, fiyat endeksi, SSS, yasal sayfalar), ilanlar,
 *    projeler ve firma vitrinleri; her dil için ayrı adres.
 *  - Örnek kayıtlar (source = 'demo', ec_demo_agents, "(Deneme)" başlıklı): 1.72.0'dan beri kullanıcı kararıyla dizine açık ve haritada;
 *    sayfalarında "Örnek" yazısı durur, satış teklifi yapısal verisi basılmaz. Yeniden kapatmak: update_option('ec_ornek_dizin', 0).
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Demo firma kimlikleri */
function ec_seo_demo_agents(): array
{
    return array_map('intval', (array) get_option('ec_demo_agents', []));
}

/** Örnek/deneme kayıtları arama motorlarına açık mı (kullanıcı kararı 28.12.2026; 0 = kapalı) — 1.72 */
function ec_seo_sample_open(): bool
{
    return (bool) (int) get_option('ec_ornek_dizin', 1);
}

/** Dizine girebilecek ilanlar için SQL koşulu: örnekler açıkken yalnız üyelerin kopya ilanları dışarıda kalır — 1.72 */
function ec_seo_index_where(string $a = 'l'): string
{
    return ec_seo_sample_open() ? " AND ($a.source = 'demo' OR $a.dup_of IS NULL)" : ec_index_real_where($a);
}

/** Verilen ilanlardan arama motoruna açık olanlar — 1.72 */
function ec_seo_index_listing_ids(array $ids): array
{
    global $wpdb;
    $ids = array_values(array_filter(array_map('intval', $ids)));
    return $ids ? array_map('intval', $wpdb->get_col('SELECT l.id FROM ' . ec_table('listings') . ' l WHERE l.id IN (' . implode(',', $ids) . ')' . ec_seo_index_where('l'))) : [];
}

/** Kayıt demo mu? $type: listing | project | office */
function ec_seo_is_demo(string $type, int $id): bool
{
    global $wpdb;
    if ($id <= 0) {
        return false;
    }
    if ($type === 'office') {
        return in_array($id, ec_seo_demo_agents(), true);
    }
    $table = $type === 'project' ? ec_table('projects') : ec_table('listings');
    if ($type === 'listing') { // 1.53: deneme/test başlıklı ve kopya ilanlar da (kayda dokunulmaz, yalnız arama motoruna kapalı)
        return !ec_seo_real_listing_ids([$id]);
    }
    return $wpdb->get_var($wpdb->prepare("SELECT source FROM $table WHERE id = %d", $id)) === 'demo';
}

/** Verilen ilanlardan "gerçek" olanlar (demo, demo firma, kopya, "(Deneme)/(Test)/(Тест)" başlıklı hariç) — 1.53 */
function ec_seo_real_listing_ids(array $ids): array
{
    global $wpdb;
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    static $memo = [];
    $key = implode(',', $ids);
    if (!isset($memo[$key])) {
        $memo[$key] = array_map('intval', $wpdb->get_col('SELECT l.id FROM ' . ec_table('listings') . " l WHERE l.id IN ($key)" . ec_index_real_where('l')));
    }
    return $memo[$key];
}

/** Firmanın yayında dizine açık ilanı var mı (vitrini dizine girsin mi) — 1.53 */
function ec_seo_office_has_real(int $agentId): bool
{
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . ec_table('listings') . " l WHERE l.status = 'published' AND (l.agent_id = %d OR l.office_id = %d)" . ec_seo_index_where('l') . ' LIMIT 1', $agentId, $agentId));
}

/** Arama motoruna kapalı kayıt sayfaları: kopya ilanlar, ilansız vitrinler; örnekler kapatılmışsa onlar da */
add_filter('wp_robots', function (array $robots) {
    $checks = [
        'listing' => $GLOBALS['ec_current_listing']['id'] ?? 0,
        'project' => $GLOBALS['ec_current_project']['id'] ?? 0,
        'office' => $GLOBALS['ec_current_office']['id'] ?? 0,
    ];
    foreach ($checks as $type => $id) {
        $kapali = $type === 'listing' ? !ec_seo_index_listing_ids([(int) $id]) : (!ec_seo_sample_open() && ec_seo_is_demo($type, (int) $id));
        if ($id && ($kapali || ($type === 'office' && !ec_seo_office_has_real((int) $id)))) {
            $robots['noindex'] = true;
            $robots['follow'] = true;
            unset($robots['max-image-preview']);
            break;
        }
    }
    return $robots;
});

if (class_exists('WP_Sitemaps_Provider')) {
    class EC_Sitemaps_Provider extends WP_Sitemaps_Provider
    {
        const PER_PAGE = 1500;

        public function __construct()
        {
            $this->name = 'adacasa';
            $this->object_type = 'adacasa';
        }

        public function get_object_subtypes()
        {
            return [
                'sayfalar' => (object) ['name' => 'sayfalar'],
                'ilanlar' => (object) ['name' => 'ilanlar'],
                'projeler' => (object) ['name' => 'projeler'],
                'firmalar' => (object) ['name' => 'firmalar'],
            ];
        }

        private function total(string $sub): int
        {
            global $wpdb;
            switch ($sub) {
                case 'ilanlar':
                    return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('listings') . ' l JOIN ' . ec_table('listing_i18n') . " i ON i.listing_id = l.id WHERE l.status = 'published'" . ec_seo_index_where('l'));
                case 'projeler':
                    return count(EC_LANGS) * (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('projects') . " WHERE status = 'published'" . (ec_seo_sample_open() ? '' : " AND source <> 'demo'"));
                case 'firmalar':
                    return count(EC_LANGS) * count($this->offices());
                default:
                    return count($this->pages());
            }
        }

        public function get_max_num_pages($object_subtype = '')
        {
            return (int) ceil($this->total((string) $object_subtype) / self::PER_PAGE);
        }

        public function get_url_list($page_num, $object_subtype = '')
        {
            global $wpdb;
            $sub = (string) $object_subtype;
            $off = max(0, ((int) $page_num - 1) * self::PER_PAGE);
            $out = [];
            if ($sub === 'ilanlar') {
                $rows = $wpdb->get_results($wpdb->prepare(
                    'SELECT l.id, i.lang, i.slug, l.updated_at FROM ' . ec_table('listings') . ' l JOIN ' . ec_table('listing_i18n') .
                    " i ON i.listing_id = l.id WHERE l.status = 'published'" . ec_seo_index_where('l') . " ORDER BY l.id DESC, i.lang ASC LIMIT %d OFFSET %d",
                    self::PER_PAGE,
                    $off
                ), ARRAY_A);
                foreach ($rows as $r) {
                    if (in_array($r['lang'], EC_LANGS, true)) {
                        $out[] = ['loc' => ec_url_listing((int) $r['id'], $r['slug'], $r['lang']), 'lastmod' => gmdate('c', strtotime($r['updated_at'] . ' UTC'))];
                    }
                }
                return $out;
            }
            if ($sub === 'projeler') {
                $rows = $wpdb->get_results('SELECT id, name, slug, updated_at FROM ' . ec_table('projects') . " WHERE status = 'published'" . (ec_seo_sample_open() ? '' : " AND source <> 'demo'") . ' ORDER BY id DESC', ARRAY_A);
                foreach ($rows as $r) {
                    foreach (EC_LANGS as $l) {
                        $out[] = ['loc' => ec_url_project((int) $r['id'], $r['slug'] ?: ec_slugify($r['name']), $l), 'lastmod' => gmdate('c', strtotime($r['updated_at'] . ' UTC'))];
                    }
                }
                return array_slice($out, $off, self::PER_PAGE);
            }
            if ($sub === 'firmalar') {
                foreach ($this->offices() as $slug) {
                    foreach (EC_LANGS as $l) {
                        $out[] = ['loc' => ec_url_office($slug, $l)];
                    }
                }
                return array_slice($out, $off, self::PER_PAGE);
            }
            return array_slice($this->pages(), $off, self::PER_PAGE);
        }

        /** Vitrini olan, demo olmayan, etkin firmalar */
        private function offices(): array
        {
            global $wpdb;
            // 1.53: yalnız yayında gerçek ilanı olan vitrinler (ilansız deneme hesapları dizine girmez; ilanı olan mülk sahibi girer)
            $rows = $wpdb->get_results('SELECT id, slug FROM ' . ec_table('agents') . " WHERE status = 'active' AND slug IS NOT NULL AND slug <> '' ORDER BY id ASC", ARRAY_A);
            $demo = ec_seo_sample_open() ? [] : ec_seo_demo_agents();
            return array_values(array_map(fn($r) => $r['slug'], array_filter($rows, fn($r) => !in_array((int) $r['id'], $demo, true) && ec_seo_office_has_real((int) $r['id']))));
        }

        /**
         * Dizine açık ilanı olan tür sayfaları (ülke geneli ve şehir) — 1.72.1.
         * Konutta alt tür (daire, villa…), arsa ve ticaride yalnız ana tür; ?ptype=konut şehir sayfasının tekrarı olduğu için girmez.
         */
        private function kinds(): array
        {
            global $wpdb;
            $types = ec_property_types();
            $out = [];
            foreach ($wpdb->get_results('SELECT mode, city, ptype, subtype, MAX(updated_at) AS m FROM ' . ec_table('listings') . " l WHERE l.status = 'published'" . ec_seo_index_where('l') . ' GROUP BY mode, city, ptype, subtype ORDER BY mode, city, ptype, subtype', ARRAY_A) as $r) {
                if (!in_array($r['mode'], ec_modes(), true) || !isset($types[$r['ptype']])) {
                    continue;
                }
                $q = ['ptype' => $r['ptype']];
                if ($r['ptype'] === 'konut') {
                    if (!isset($types['konut']['sub'][$r['subtype']])) {
                        continue;
                    }
                    $q['subtype'] = $r['subtype'];
                }
                foreach (array_unique(['', isset(ec_cities()[$r['city']]) ? $r['city'] : '']) as $city) {
                    $key = $r['mode'] . '|' . $city . '|' . implode('|', $q);
                    $out[$key] = ['mode' => $r['mode'], 'city' => $city, 'q' => $q, 'm' => max($out[$key]['m'] ?? '', $r['m'])];
                }
            }
            return array_values($out);
        }

        /** Sabit sayfalar ve ilan bulunan şehir arama sayfaları */
        private function pages(): array
        {
            global $wpdb;
            $out = [];
            // İlan bulunan (demo hariç) mod + şehir çiftleri; boş arama sayfası haritaya girmez
            $pairs = $wpdb->get_results('SELECT mode, city, MAX(updated_at) AS m FROM ' . ec_table('listings') . " l WHERE l.status = 'published'" . ec_seo_index_where('l') . ' GROUP BY mode, city', ARRAY_A);
            $modes = [];
            foreach ($pairs as $p) {
                $modes[$p['mode']] = max($modes[$p['mode']] ?? '', $p['m']);
            }
            $kinds = $this->kinds();
            foreach (EC_LANGS as $l) {
                if ($l !== 'tr') { // /tr/ zaten sayfalar haritasında (ön sayfa girişi)
                    $out[] = ['loc' => ec_url_home($l)];
                }
                foreach (ec_modes() as $m) {
                    $out[] = ['loc' => ec_url_section($m, $l)] + (!empty($modes[$m]) ? ['lastmod' => gmdate('c', strtotime($modes[$m] . ' UTC'))] : []);
                }
                foreach ($pairs as $p) {
                    if (isset(ec_cities()[$p['city']]) && in_array($p['mode'], ec_modes(), true)) {
                        $out[] = ['loc' => ec_url_section($p['mode'], $l, $p['city']), 'lastmod' => gmdate('c', strtotime($p['m'] . ' UTC'))];
                    }
                }
                foreach ($kinds as $k) { // 1.72.1: tür sayfaları ("Girne satılık daire", "İskele satılık arsa")
                    $out[] = ['loc' => ec_url_section($k['mode'], $l, $k['city'] ?: null, $k['q']), 'lastmod' => gmdate('c', strtotime($k['m'] . ' UTC'))];
                }
                foreach (array_diff(['project', 'offices', 'index', 'faq', 'guide', 'pm', 'stay'], ec_index_live() ? [] : ['index']) as $s) { // endeks yalnız yayındayken
                    $out[] = ['loc' => ec_url_section($s, $l)];
                }
                if ($l !== EC_DEFAULT_LANG && function_exists('ec_blog_lang_has_posts') && ec_blog_lang_has_posts($l)) {
                    $out[] = ['loc' => ec_blog_url($l)]; // dil blog listesi (yalnız yazı varsa)
                }
                $out[] = ['loc' => ec_url_section('agents', $l)]; // Emlakçılar İçin: beş dilde de özgün metin var (1.71.1)
                if (function_exists('ec_areas_all') && ($areas = ec_areas_all())) {
                    $out[] = ['loc' => ec_url_area(null, $l)];
                    foreach ($areas as $slug => $t) {
                        if (isset(ec_area_list()[$slug])) {
                            $out[] = ['loc' => ec_url_area($slug, $l), 'lastmod' => gmdate('c', strtotime(($t['reviewed'] ?? $t['generated_at'] ?? ec_now()) . ' UTC'))];
                        }
                    }
                }
                if (function_exists('ec_legal_docs')) {
                    foreach (array_keys(ec_legal_docs()) as $doc) {
                        $out[] = ['loc' => ec_url_legal($doc, $l)];
                    }
                }
            }
            return $out;
        }
    }

    add_action('init', function () {
        wp_register_sitemap_provider('adacasa', new EC_Sitemaps_Provider());
    });
}

/** WordPress'in kullanıcı (yazar) site haritası gereksiz: yazarlar ayrı sayfa olarak yayınlanmıyor */
add_filter('wp_sitemaps_add_provider', fn($provider, $name) => $name === 'users' ? false : $provider, 10, 2);
// Kök adres (/) /tr/'ye yönlendirdiği için haritada yönlendiren adres olmasın: dil ana sayfası kullanılır (1.2.4)
add_filter('wp_sitemaps_posts_show_on_front_entry', fn($e) => array_merge((array) $e, ['loc' => ec_url_home('tr')]));
add_filter('wp_sitemaps_posts_entry', fn($e) => (isset($e['loc']) && untrailingslashit($e['loc']) === untrailingslashit(home_url('/'))) ? array_merge($e, ['loc' => ec_url_home('tr')]) : $e);

/**
 * /llms.txt (1.19.0): yapay zekâ arama motorları (ChatGPT, Perplexity, Claude vb.) için sitenin kısa tanıtımı
 * ve önemli bölümleri (llmstxt.org biçimi). Sayı/iddia içermez; içerik dinamik adreslerden üretilir.
 */
add_action('init', function () {
    if (trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/') !== 'llms.txt') {
        return;
    }
    $u = fn(string $s, string $l = 'en') => ec_url_section($s, $l);
    $cities = [];
    foreach (ec_cities() as $k => $c) {
        $cities[] = '- [' . ($c['name']['en'] ?? $k) . ' property for sale](' . ec_url_section('sale', 'en', $k) . ')';
    }
    $out = "# AdaCasa\n\n> AdaCasa (adacasa.com) is a multilingual real estate listing platform for North Cyprus (TRNC): homes for sale, long-term rentals, holiday rentals and new development projects in Kyrenia (Girne), Nicosia (Lefkoşa), Famagusta (Gazimağusa), Iskele, Güzelyurt and Lefke. The site is available in Turkish, English, Russian, German and Arabic; listing texts are shown in each of these languages.\n\n"
        . "Listings are posted by real estate agencies, developers and property owners. Each listing shows price (GBP/EUR/USD/TRY), title deed type (e.g. Turkish title, exchange title, allocation), size, rooms and location. Buyers can save searches, get price-drop alerts, request a video viewing and contact the advertiser directly by phone, WhatsApp or message. Listings are re-confirmed with the advertiser every 2 months; duplicate photos and texts are detected automatically.\n\n"
        . "## Main sections\n\n"
        . '- [Property for sale](' . $u('sale') . ")\n- [Long-term rentals](" . $u('rent') . ")\n- [Holiday rentals](" . $u('daily') . ")\n- [New projects](" . $u('project') . ")\n" . (ec_index_live() ? "- [Price index by city](" . $u('index') . ")\n" : '') . "- [Area guides](" . $u('area') . ")\n- [Buying guide for North Cyprus](" . $u('guide') . ")\n- [FAQ](" . $u('faq') . ")\n- [Agencies directory](" . $u('offices') . ")\n\n"
        . "## Services\n\n- [AdaBook: direct holiday-rental bookings](" . $u('stay') . ") — guests request dates online, the host confirms and the deposit is paid directly to the host; calendars sync with other booking sites via iCal. No booking commission.\n- [Property management](" . $u('pm') . ") — rent and service-charge tracking, holiday-let calendar, cleaning and repair jobs, monthly owner reports.\n- [Photography, drone and 360° tours](" . $u('services') . ")\n\n"
        . "## Blog\n\n- [Blog (Turkish)](" . (function_exists('ec_blog_url') ? ec_blog_url('tr') : home_url('/blog/')) . ")" . (function_exists('ec_blog_lang_has_posts') && ec_blog_lang_has_posts('en') ? "\n- [Blog (English)](" . ec_blog_url('en') . ")" : '') . "\n\n"
        . "## By city\n\n" . implode("\n", $cities) . "\n\n"
        . "## For real estate agents\n\n- [How agencies list on AdaCasa](" . $u('agents') . ") — listings can be sent via a Telegram bot (photos + a few lines) and are translated into 5 languages automatically.\n- [Türkçe: Emlakçılar için](" . $u('agents', 'tr') . ")\n\n"
        . "## Contact\n\n- [Legal information and contact](" . (function_exists('ec_url_legal') ? ec_url_legal('about', 'en') : home_url('/en/')) . ")\n\n"
        . "## Other languages\n\n- [Türkçe](" . home_url('/tr/') . ")\n- [Русский](" . home_url('/ru/') . ")\n- [Deutsch](" . home_url('/de/') . ")\n- [العربية](" . home_url('/ar/') . ")\n\n"
        . "## Notes\n\n- Prices are asking prices set by advertisers, not sale prices. The price index is calculated from asking prices of live listings.\n- Buyers should always have a lawyer check the title deed before paying any deposit.\n";
    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    header('X-Robots-Tag: noindex');
    echo $out;
    exit;
}, 1);

/* 1.53: blog kategori/etiket arşivleri dizine kapalı olduğu için site haritasında da yok */
add_filter('wp_sitemaps_taxonomies', fn($t) => array_diff_key((array) $t, ['category' => 1, 'post_tag' => 1, 'post_format' => 1]));
