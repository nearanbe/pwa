<?php
/**
 * Emlak danışmanları / ofisleri ve API anahtarları.
 * Anahtarın kendisi saklanmaz, sadece SHA-256 özeti tutulur; anahtar bir kez gösterilir.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_agents_by_ids(array $ids): array
{
    global $wpdb;
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids) {
        return [];
    }
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('agents') . ' WHERE id IN (' . implode(',', $ids) . ')', ARRAY_A);
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['id']] = $r;
    }
    return $out;
}

function ec_agent(int $id): ?array
{
    return ec_agents_by_ids([$id])[$id] ?? null;
}

/** Herkese açık alanlar (e-posta ve anahtar asla dışarı verilmez) */
function ec_agent_public(array $a): array
{
    return [
        'id' => (int) $a['id'],
        'kind' => $a['kind'],
        'name' => $a['name'],
        'office' => $a['office'],
        'title' => $a['title'] ?? '',
        'created_at' => $a['created_at'] ?? null,
        'slug' => $a['slug'] ?? null,
        'phone' => $a['phone'],
        'whatsapp' => $a['whatsapp'] ?: $a['phone'],
        'city' => $a['city'],
        'website' => $a['website'] ?? null,
        'bio' => $a['bio'] ?? '',
        'verified' => !empty($a['verified']),
        'kurucu' => function_exists('ec_is_kurucu') && ec_is_kurucu((int) $a['id']),
        'logo' => !empty($a['logo_path']) ? ec_image_urls($a['logo_path']) : null,
        'socials' => !empty($a['socials']) ? (array) json_decode($a['socials'], true) : [],
        'url' => !empty($a['slug']) ? ec_url_office($a['slug']) : null,
        'team_of' => !empty($a['parent_id']) && function_exists('ec_team_parent') && ($tp = ec_team_parent($a)) ? ['name' => $tp['name'], 'url' => !empty($tp['slug']) ? ec_url_office($tp['slug']) : null] : null,
    ];
}

function ec_agent_by_user(int $uid): ?array
{
    global $wpdb;
    if (!$uid) {
        return null;
    }
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('agents') . ' WHERE wp_user_id = %d', $uid), ARRAY_A);
    return $r ?: null;
}

function ec_agent_by_slug(string $slug): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('agents') . " WHERE slug = %s AND status = 'active'", $slug), ARRAY_A);
    return $r ?: null;
}

/** Oturum açmış kullanıcının danışman kaydı */
function ec_current_agent(): ?array
{
    static $cache = [];
    $uid = get_current_user_id();
    if (!array_key_exists($uid, $cache)) {
        $cache[$uid] = ec_agent_by_user($uid) ?: false;
    }
    return $cache[$uid] ?: null;
}

/** Alt alan adı olarak kullanılamayacak adlar (sistem adları + marka adı: adacasa.adacasa.com ana siteyle karışmasın) */
function ec_reserved_slugs(): array
{
    $r = ['www', 'mail', 'smtp', 'ftp', 'api', 'admin', 'panel', 'blog', 'cdn', 'static', 'webmail', 'cpanel', 'plesk', 'ns1', 'ns2', 'tr', 'en', 'ru', 'de', 'ar', 'test', 'dev', 'app', 'destek', 'help', 'ipv4', 'ipv6', 'imap', 'pop', 'pop3', 'autodiscover', 'autoconfig', 'n8n', 'status', 'docs', 'assets', 'media', 'img', 'adacasa'];
    $brand = ec_slugify((string) get_bloginfo('name'));
    if ($brand !== '') {
        $r[] = $brand;
    }
    return array_values(array_unique($r));
}

function ec_slug_reserved(string $slug): bool
{
    return in_array(strtolower($slug), ec_reserved_slugs(), true);
}

/** Alt alan adı / vitrin adresi için uygun ve benzersiz kısa ad */
function ec_agent_unique_slug(string $name, int $exclude_id = 0): string
{
    global $wpdb;
    $reserved = ec_reserved_slugs();
    $base = substr(trim(preg_replace('/-+/', '-', ec_slugify($name)), '-'), 0, 40) ?: 'ofis';
    $slug = in_array($base, $reserved, true) ? $base . '-ofis' : $base;
    $i = 2;
    while ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('agents') . ' WHERE slug = %s AND id <> %d', $slug, $exclude_id))) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function ec_agents_active(int $limit = 12): array
{
    global $wpdb;
    $t = ec_table('agents');
    $l = ec_table('listings');
    $rows = $wpdb->get_results(
        // Ana sayfa şeridi: yalnızca yayında ilanı olan firmalar/danışmanlar; mülk sahipleri listelenmez (1.1.8)
        "SELECT a.*, (SELECT COUNT(*) FROM $l x WHERE x.agent_id = a.id AND x.status = 'published') AS listing_count
         FROM $t a WHERE a.status = 'active' AND a.kind <> 'sahibi' HAVING listing_count > 0 ORDER BY listing_count DESC, a.id ASC LIMIT " . (int) $limit,
        ARRAY_A
    );
    return array_map(fn($a) => ec_agent_public($a) + ['listing_count' => (int) $a['listing_count']], $rows);
}

/**
 * 1.55.0 Ana sayfa "Son ilan ekleyen danışmanlar" şeridi: en son GERÇEK ilanı yayına giren başta.
 * Sıra ilanın ilk yayın zamanına (published_at) göre; ilan yeniden yayına alınınca değişmez, kopya ilan sayılmaz.
 * Hariç: mülk sahipleri, demo hesaplar, iç/test hesapları (ec_kurucu_haric), paket muafları (ekip).
 * @return array<int, array> ec_agent_public + last_at, listing_count, kurucu, parent
 */
function ec_agents_recent(int $limit = 12): array
{
    global $wpdb;
    $key = 'ec_agrec_' . $limit;
    $c = get_transient($key);
    if (is_array($c)) {
        return $c;
    }
    $t = ec_table('agents');
    $l = ec_table('listings');
    $skip = array_filter(array_map('intval', array_merge(
        (array) get_option('ec_demo_agents', []),
        (array) get_option('ec_kurucu_haric', []),
        (array) get_option('ec_paket_muaf', [])
    )));
    $not = $skip ? ' AND a.id NOT IN (' . implode(',', $skip) . ')' : '';
    $real = function_exists('ec_index_real_where') ? ec_index_real_where('l') : " AND l.source <> 'demo' AND l.dup_of IS NULL";
    $rows = $wpdb->get_results(
        "SELECT a.*, MAX(l.published_at) AS last_at, COUNT(DISTINCT l.id) AS listing_count
         FROM $t a JOIN $l l ON (l.agent_id = a.id OR l.office_id = a.id)
         WHERE a.status = 'active' AND a.kind <> 'sahibi'$not AND l.status = 'published' AND l.published_at IS NOT NULL$real
         GROUP BY a.id ORDER BY last_at DESC, a.id DESC LIMIT " . max(1, $limit),
        ARRAY_A
    );
    $out = [];
    foreach ((array) $rows as $a) {
        $p = function_exists('ec_team_parent') ? ec_team_parent($a) : null;
        $out[] = ec_agent_public($a) + [
            'last_at' => $a['last_at'],
            'listing_count' => (int) $a['listing_count'],
            'kurucu' => function_exists('ec_is_kurucu') && ec_is_kurucu((int) $a['id']),
            'parent' => $p ? $p['name'] : '',
        ];
    }
    set_transient($key, $out, 5 * MINUTE_IN_SECONDS);
    return $out;
}

/** Üyenin şeritteki sırası (1 = en başta); şeritte yoksa 0 */
function ec_agents_recent_rank(int $agent_id): int
{
    foreach (ec_agents_recent(100) as $i => $a) {
        if ((int) $a['id'] === $agent_id) {
            return $i + 1;
        }
    }
    return 0;
}

/** İlan yayına girince şerit önbelleği hemen yenilensin */
add_action('ec_listing_published', function () {
    foreach ([12, 100] as $n) {
        delete_transient('ec_agrec_' . $n);
    }
    foreach (['new', 'top'] as $m) {
        delete_transient('ec_firmhome_' . $m . '_12');
    }
    delete_transient('ec_kurucuhome_12');
});

/**
 * 1.56.0 Ana sayfa firma şeridi. 1.58.0: yalnız ofis ve inşaat firmaları (kurucu üyelik danışmanlara ait).
 * İlk 100 firma (ec_lansman_firma) dolana kadar: "Aramıza yeni katılan firmalar" (katılım tarihi yeni → eski).
 * Dolduktan sonra: "En çok ilanı olan firmalar" (gerçek yayındaki ilan sayısı, büyük → küçük).
 * Her kartta gerçek ilan sayıları: satılık / kiralık / günlük (ekip danışmanlarının ofise ait ilanları dahil).
 * @return array{mode: string, items: array}
 */
function ec_firms_home(int $limit = 12): array
{
    $mode = function_exists('ec_firma_lansman_left') && ec_firma_lansman_left() > 0 ? 'new' : 'top';
    $key = 'ec_firmhome_' . $mode . '_' . $limit;
    $c = get_transient($key);
    if (is_array($c)) {
        return $c;
    }
    $out = ['mode' => $mode, 'items' => ec_home_members($mode === 'new' ? ec_firma_lansman_list() : null, "'ofis','insaat'", $limit)];
    set_transient($key, $out, 5 * MINUTE_IN_SECONDS);
    return $out;
}

/** 1.58.0 "Kurucu üyelerimiz": kurucu emlak danışmanları, katılım tarihi yeni → eski. */
function ec_kurucu_home(int $limit = 12): array
{
    $key = 'ec_kurucuhome_' . $limit;
    $c = get_transient($key);
    if (is_array($c)) {
        return $c;
    }
    $out = function_exists('ec_kurucu_list') ? ec_home_members(ec_kurucu_list(), "'danisman'", $limit) : [];
    set_transient($key, $out, 5 * MINUTE_IN_SECONDS);
    return $out;
}

/**
 * Ortak sorgu: $joined verilirse o listedeki üyeler (katılım tarihine göre), null ise ilanı olan üyeler (ilan sayısına göre).
 * Demo, iç hesaplar ve paket muafları hariç.
 */
function ec_home_members(?array $joined, string $kinds, int $limit): array
{
    global $wpdb;
    $t = ec_table('agents');
    $l = ec_table('listings');
    $skip = array_filter(array_map('intval', array_merge(
        (array) get_option('ec_demo_agents', []),
        (array) get_option('ec_kurucu_haric', []),
        (array) get_option('ec_paket_muaf', [])
    )));
    $not = $skip ? ' AND a.id NOT IN (' . implode(',', $skip) . ')' : '';
    $real = function_exists('ec_index_real_where') ? ec_index_real_where('l') : " AND l.source <> 'demo' AND l.dup_of IS NULL";
    $cnt = "SELECT COUNT(*) FROM $l l WHERE (l.agent_id = a.id OR l.office_id = a.id) AND l.status = 'published'$real";
    $sel = "SELECT a.*, ($cnt AND l.mode = 'sale') AS n_sale, ($cnt AND l.mode = 'rent') AS n_rent, ($cnt AND l.mode = 'daily') AS n_daily FROM $t a";
    if ($joined !== null) {
        $ids = array_diff(array_map('intval', array_keys($joined)), $skip);
        $rows = [];
        if ($ids) {
            $rows = $wpdb->get_results("$sel WHERE a.status = 'active' AND a.kind IN ($kinds) AND a.id IN (" . implode(',', $ids) . ')', ARRAY_A);
            usort($rows, fn($x, $y) => strcmp((string) ($joined[$y['id']] ?? ''), (string) ($joined[$x['id']] ?? '')) ?: ((int) $y['id'] <=> (int) $x['id']));
            $rows = array_slice($rows, 0, $limit);
        }
    } else {
        $joined = [];
        $rows = $wpdb->get_results(
            "SELECT * FROM ($sel WHERE a.status = 'active' AND a.kind IN ($kinds) AND a.parent_id IS NULL$not) x
             WHERE (n_sale + n_rent + n_daily) > 0 ORDER BY (n_sale + n_rent + n_daily) DESC, id ASC LIMIT " . max(1, $limit),
            ARRAY_A
        );
    }
    $items = [];
    foreach ((array) $rows as $a) {
        $items[] = ec_agent_public($a) + [
            'n_sale' => (int) $a['n_sale'],
            'n_rent' => (int) $a['n_rent'],
            'n_daily' => (int) $a['n_daily'],
            'joined' => $joined[$a['id']] ?? null,
            'kurucu' => function_exists('ec_is_kurucu') && ec_is_kurucu((int) $a['id']),
        ];
    }
    return $items;
}

/**
 * Firmalar dizini: aktif üyeler (mülk sahipleri hariç), ada / bölgeye göre aranabilir.
 * @return array{items: array, total: int, pages: int}
 */
function ec_agents_directory(string $q = '', string $kind = '', string $city = '', int $page = 1, int $per = 24): array
{
    global $wpdb;
    $t = ec_table('agents');
    $l = ec_table('listings');
    $p = ec_table('projects');
    $where = ["a.status = 'active'", "a.kind <> 'sahibi'"];
    $args = [];
    if ($q !== '') {
        $where[] = '(a.name LIKE %s OR a.office LIKE %s OR a.address LIKE %s)';
        $like = '%' . $wpdb->esc_like($q) . '%';
        array_push($args, $like, $like, $like);
    }
    if ($kind !== '' && isset(ec_member_kinds()[$kind])) {
        $where[] = 'a.kind = %s';
        $args[] = $kind;
    }
    if ($city !== '' && isset(ec_cities()[$city])) {
        $where[] = 'a.city = %s';
        $args[] = $city;
    }
    $w = implode(' AND ', $where);
    $page = max(1, $page);
    $off = ($page - 1) * $per;
    $sqlCount = "SELECT COUNT(*) FROM $t a WHERE $w";
    $sql = "SELECT a.*, (SELECT COUNT(*) FROM $l x WHERE x.agent_id = a.id AND x.status = 'published') AS listing_count,
            (SELECT COUNT(*) FROM $p y WHERE y.agent_id = a.id AND y.status = 'published') AS project_count
            FROM $t a WHERE $w ORDER BY a.verified DESC, listing_count DESC, a.name ASC LIMIT $per OFFSET $off";
    $total = (int) ($args ? $wpdb->get_var($wpdb->prepare($sqlCount, $args)) : $wpdb->get_var($sqlCount));
    $rows = $args ? $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A) : $wpdb->get_results($sql, ARRAY_A);
    return [
        'items' => array_map(fn($a) => ec_agent_public($a) + ['listing_count' => (int) $a['listing_count'], 'project_count' => (int) $a['project_count'], 'created_at' => $a['created_at'], 'address' => $a['address']], $rows),
        'total' => $total,
        'pages' => (int) ceil($total / $per),
    ];
}

/** Yeni API anahtarı üretir (eskisini geçersiz kılar) ve anahtarı bir kez döndürür. */
function ec_agent_issue_key(int $id): string
{
    global $wpdb;
    $key = 'ec_' . bin2hex(random_bytes(24));
    $wpdb->update(ec_table('agents'), ['api_key_hash' => hash('sha256', $key), 'updated_at' => ec_now()], ['id' => $id]);
    return $key;
}

function ec_agent_by_key(string $key): ?array
{
    global $wpdb;
    if (!str_starts_with($key, 'ec_') || strlen($key) < 20) {
        return null;
    }
    $row = $wpdb->get_row($wpdb->prepare(
        'SELECT * FROM ' . ec_table('agents') . " WHERE api_key_hash = %s AND status = 'active'",
        hash('sha256', $key)
    ), ARRAY_A);
    return $row ?: null;
}
