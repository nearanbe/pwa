<?php
/**
 * Ofis ekibi (1.1): emlak ofisi / inşaat firması, danışman hesaplarını kendi ekibine ekler ya da çıkarır.
 *
 * - Ofis, danışmanı e-postası, üye numarası ya da profilindeki düğmeyle davet eder (agents.team_invite = ofis no).
 *   Danışman Panelim'de kabul/ret eder.
 * - 1.57.0 Katılma isteği (ters yön): danışman ofisin profilinden ya da ofisin ekip bağlantısından
 *   (/kayit/?ekip=KOD) istek gönderir (agents.team_request = ofis no); ofis panelden ya da Telegram'dan onaylar.
 *   Bağlantıyla kaydolan danışmanda team_via = ofis no (kurucu kontenjanına sayılmaz, founding.php).
 * - Bir ofise bağlı danışmana başka ofis davet gönderemez; bağlı danışman başka ofise istek gönderemez
 *   (önce ayrılması gerekir). Danışman istediği zaman ayrılır, ofis istediği zaman çıkarır.
 * - Kabul edince agents.parent_id = ofis no:
 *     · ofisin paketleri (otomasyon kotası, vitrin kredileri) danışmana da geçerlidir (kullanım ortak sayılır),
 *     · onaylı ofisin ekibindeki danışmanın ilanları onay beklemeden yayına girer,
 *     · ilan sayfasında danışman kartında "X ekibi" yazar.
 * - Ofis istediği zaman danışmanı çıkarır; danışman istediği zaman ayrılır.
 * - 1.3 Ofis portföyü: ekipteyken açılan ilanlar (listings.office_id) ofise aittir. Danışman ayrılınca (ya da başka
 *   ofise geçmek için ayrılınca) bu ilanlar taslağa alınır ve kilitlenir (hold_office_id, önceki durum hold_prev_status).
 *   Danışman kilitli ilanı değiştiremez/yayınlayamaz. Ofisin başvurusu üzerine yönetici Emlak → Portföy aktarımı
 *   ekranından ilanları ofisin bildirdiği kullanıcıya taşır (önceki durumuna döner) ya da danışmana bırakır.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Ekip kurabilen hesap türleri */
function ec_team_can_lead(?array $agent): bool
{
    return $agent && in_array($agent['kind'], ['ofis', 'insaat'], true) && $agent['status'] === 'active';
}

/** Danışmanın bağlı olduğu (etkin) ofis */
function ec_team_parent(?array $agent): ?array
{
    if (!$agent || empty($agent['parent_id'])) {
        return null;
    }
    $p = ec_agent((int) $agent['parent_id']);
    return $p && $p['status'] === 'active' ? $p : null;
}

function ec_team_members(int $office_id): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare(
        'SELECT a.*, (SELECT COUNT(*) FROM ' . ec_table('listings') . " l WHERE l.agent_id = a.id AND l.status = 'published') AS live
         FROM " . ec_table('agents') . ' a WHERE a.parent_id = %d ORDER BY a.name',
        $office_id
    ), ARRAY_A) ?: [];
}

function ec_team_pending(int $office_id): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare('SELECT id, name, email FROM ' . ec_table('agents') . ' WHERE team_invite = %d', $office_id), ARRAY_A) ?: [];
}

/** Davet edilecek üyeyi e-posta ya da üye numarasıyla bulur */
function ec_team_find_member(string $who, int $office_id): ?array
{
    global $wpdb;
    $who = trim($who);
    if (preg_match('/^(?:#|no\s*|üye\s*no\s*:?\s*)?(\d{1,9})$/iu', $who, $m)) {
        $row = ec_agent((int) $m[1]);
        return $row && (int) $row['id'] !== $office_id ? $row : null;
    }
    $email = sanitize_email($who);
    return $email ? ($wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('agents') . ' WHERE email = %s AND id <> %d', $email, $office_id), ARRAY_A) ?: null) : null;
}

/** Ekip işlemine uygun danışman mı? (ortak kurallar) @return true|WP_Error */
function ec_team_member_ok(array $office, array $m)
{
    if ((int) $m['id'] === (int) $office['id']) {
        return new WP_Error('ec_invalid', 'Kendi hesabınızı ekibe ekleyemezsiniz.', ['status' => 400]);
    }
    if ($m['kind'] !== 'danisman') {
        return new WP_Error('ec_invalid', in_array($m['kind'], ['ofis', 'insaat'], true) ? 'Ofis ya da firma hesapları başka bir ekibe eklenemez.' : 'Yalnızca “Emlak Danışmanı” hesapları ekibe eklenebilir.', ['status' => 400]);
    }
    if (in_array($m['status'], ['suspended', 'rejected'], true)) {
        return new WP_Error('ec_invalid', 'Bu hesap şu an etkin değil.', ['status' => 400]);
    }
    if ((int) $m['parent_id'] === (int) $office['id']) {
        return new WP_Error('ec_invalid', 'Bu danışman zaten ekibinizde.', ['status' => 400]);
    }
    if ($m['parent_id']) {
        return new WP_Error('ec_taken', 'Bu danışman başka bir ofisin ekibinde. Ancak oradan ayrıldıktan sonra davet gönderebilirsiniz.', ['status' => 409]);
    }
    return true;
}

/** @return array|WP_Error davet edilen danışman. $who: e-posta ya da üye numarası */
function ec_team_invite(array $office, string $who)
{
    if (!ec_team_can_lead($office)) {
        return new WP_Error('ec_forbidden', 'Sadece onaylı emlak ofisi ve inşaat firması hesapları ekip kurabilir.', ['status' => 403]);
    }
    $m = ec_team_find_member($who, (int) $office['id']);
    if (!$m) {
        return new WP_Error('ec_not_found', 'Bu e-posta ya da üye numarasıyla kayıtlı üye yok. Danışmanın önce siteye “Emlak Danışmanı” olarak kayıt olması gerekir (kayıt ücretsizdir). En kolayı: Ekibim bölümündeki davet bağlantınızı gönderin.', ['status' => 404]);
    }
    return ec_team_invite_member($office, $m);
}

/** @return array|WP_Error */
function ec_team_invite_member(array $office, array $m)
{
    global $wpdb;
    if (!ec_team_can_lead($office)) {
        return new WP_Error('ec_forbidden', 'Sadece onaylı emlak ofisi ve inşaat firması hesapları ekip kurabilir.', ['status' => 403]);
    }
    $ok = ec_team_member_ok($office, $m);
    if (is_wp_error($ok)) {
        return $ok;
    }
    // Danışman zaten bu ofise katılma isteği gönderdiyse davet = onay
    if ((int) $m['team_request'] === (int) $office['id']) {
        $r = ec_team_request_accept($office, (int) $m['id']);
        return is_wp_error($r) ? $r : $m;
    }
    $wpdb->update(ec_table('agents'), ['team_invite' => (int) $office['id']], ['id' => $m['id']]);
    $lang = ec_member_lang((int) $m['wp_user_id']);
    ec_notify_member($m, 'Ekip daveti: ' . $office['name'], "Merhaba {$m['name']},\n\n{$office['name']} sizi ekibine eklemek istiyor. Kabul ederseniz ilanlarınız onay beklemeden yayına girer; ofis isterse paketlerini (diğer sitelere aktarım, sosyal medya, vitrin) sizinle paylaşır.\n\nÖnemli: Ekipteyken açtığınız ilanlar ofisin portföyüne aittir. Ekipten ayrılırsanız ya da çıkarılırsanız bu ilanlar taslağa alınıp kilitlenir ve ofisin başvurusuyla ofisin bildirdiği kişiye aktarılır. Ofise katılmadan önce açtığınız ilanlar etkilenmez.\n\nPanelim'den kabul ya da ret edebilirsiniz:\n" . ec_url_section('panel', $lang));
    if (!empty($m['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($m['telegram_chat_id'], "👥 {$office['name']} sizi ekibine davet etti. Panelim'den kabul edebilirsiniz.\n\nNot: ekipteyken açtığınız ilanlar ofisin portföyüne aittir; ayrılırsanız taslağa alınıp kilitlenir.");
    }
    return $m;
}

/* ---------------- 1.57.0 Katılma isteği + ekip bağlantısı ---------------- */

/** Ofisin ekip davet kodu (değişmez; gizli anahtarla imzalı) */
function ec_team_link_code(int $office_id): string
{
    return base_convert((string) $office_id, 10, 36) . '-' . substr(hash_hmac('sha256', 'ekip|' . $office_id, wp_salt('auth')), 0, 8);
}

function ec_team_office_by_code(string $code): ?array
{
    if (!preg_match('/^([0-9a-z]{1,8})-([0-9a-f]{8})$/', strtolower(trim($code)), $m)) {
        return null;
    }
    $id = (int) base_convert($m[1], 36, 10);
    if (!$id || !hash_equals(ec_team_link_code($id), strtolower(trim($code)))) {
        return null;
    }
    $o = ec_agent($id);
    return $o && ec_team_can_lead($o) ? $o : null;
}

function ec_team_link_url(int $office_id, ?string $lang = null): string
{
    return add_query_arg('ekip', ec_team_link_code($office_id), ec_url_section('register', $lang));
}

/** Danışman ofise katılma isteği gönderir. @return array|WP_Error ofis */
function ec_team_request(array $member, int $office_id, bool $via_link = false)
{
    global $wpdb;
    $office = ec_agent($office_id);
    if (!$office || !ec_team_can_lead($office)) {
        return new WP_Error('ec_not_found', 'Bu ofis ekip kabul etmiyor.', ['status' => 404]);
    }
    if ($member['kind'] !== 'danisman') {
        return new WP_Error('ec_invalid', 'Yalnızca “Emlak Danışmanı” hesapları bir ofisin ekibine katılabilir.', ['status' => 400]);
    }
    if ($member['parent_id']) {
        $p = ec_agent((int) $member['parent_id']);
        return new WP_Error('ec_taken', ((int) $member['parent_id'] === $office_id ? 'Zaten bu ofisin ekibindesiniz.' : 'Şu an ' . ($p['name'] ?? 'başka bir ofisin') . ' ekibindesiniz. Başka bir ofise katılmak için önce mevcut ofisinizden ayrılmanız gerekir.'), ['status' => 409]);
    }
    $ok = ec_team_member_ok($office, $member);
    if (is_wp_error($ok)) {
        return $ok;
    }
    // Ofis zaten davet ettiyse istek = kabul
    if ((int) $member['team_invite'] === $office_id) {
        $r = ec_team_accept($member);
        return is_wp_error($r) ? $r : $office;
    }
    $wpdb->update(ec_table('agents'), ['team_request' => $office_id] + ($via_link ? ['team_via' => $office_id] : []), ['id' => $member['id']]);
    $panel = add_query_arg('bolum', 'ekip', ec_url_section('panel', ec_member_lang((int) $office['wp_user_id'])));
    ec_notify_member($office, 'Ekibinize katılmak istiyor: ' . $member['name'], "{$member['name']} ({$member['email']}, üye no {$member['id']}) ekibinize katılmak istiyor.\n\nOnaylarsanız ekipte açtığı ilanlar ofisinizin portföyüne sayılır ve onay beklemeden yayına girer.\n\nOnaylamak ya da reddetmek için: $panel");
    if (!empty($office['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($office['telegram_chat_id'], "👥 <b>" . esc_html($member['name']) . "</b> ekibinize katılmak istiyor (üye no {$member['id']}).", [[
            ['text' => '✅ Ekibe al', 'callback_data' => 'tm:ok:' . $member['id']],
            ['text' => '✖ Reddet', 'callback_data' => 'tm:no:' . $member['id']],
        ]]);
    }
    return $office;
}

/** Ofis isteği onaylar. @return array|WP_Error danışman */
function ec_team_request_accept(array $office, int $member_id)
{
    global $wpdb;
    $m = ec_agent($member_id);
    if (!$m || (int) $m['team_request'] !== (int) $office['id']) {
        return new WP_Error('ec_not_found', 'Bekleyen istek bulunamadı.', ['status' => 404]);
    }
    if ($m['parent_id']) {
        $wpdb->update(ec_table('agents'), ['team_request' => null], ['id' => $member_id]);
        return new WP_Error('ec_taken', 'Bu danışman bu arada başka bir ofisin ekibine katıldı.', ['status' => 409]);
    }
    if (!ec_team_can_lead($office)) {
        return new WP_Error('ec_forbidden', 'Sadece onaylı emlak ofisi ve inşaat firması hesapları ekip kurabilir.', ['status' => 403]);
    }
    $wpdb->update(ec_table('agents'), ['parent_id' => (int) $office['id'], 'team_request' => null, 'team_invite' => null, 'updated_at' => ec_now()], ['id' => $member_id]);
    ec_notify_member($m, 'Ekibe katıldınız: ' . $office['name'], "{$office['name']} katılma isteğinizi onayladı. Artık ekiptesiniz; ilanlarınız onay beklemeden yayına girer.\n\nNot: ekipteyken açtığınız ilanlar ofisin portföyüne aittir. Ekipten istediğiniz zaman Panelim'den ayrılabilirsiniz.");
    if (!empty($m['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($m['telegram_chat_id'], "👥 {$office['name']} katılma isteğinizi onayladı; artık ekiptesiniz.");
    }
    return $m;
}

function ec_team_request_decline(array $office, int $member_id): bool
{
    global $wpdb;
    $m = ec_agent($member_id);
    if (!$m || (int) $m['team_request'] !== (int) $office['id']) {
        return false;
    }
    $wpdb->update(ec_table('agents'), ['team_request' => null, 'team_via' => null], ['id' => $member_id]);
    ec_notify_member($m, 'Ekip isteğiniz onaylanmadı', "{$office['name']} ekibine katılma isteğiniz onaylanmadı. Hesabınız bağımsız Emlak Danışmanı olarak çalışmaya devam ediyor.");
    return true;
}

function ec_team_requests(int $office_id): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare('SELECT id, name, email, phone, team_via FROM ' . ec_table('agents') . ' WHERE team_request = %d AND (parent_id IS NULL OR parent_id = 0) ORDER BY id DESC', $office_id), ARRAY_A) ?: [];
}

/** Telegram düğmeleri: tm:ok:ÜYE / tm:no:ÜYE (yalnız o ofisin sohbetinden) */
function ec_team_tg_callback(string $chat, string $arg, callable $ack): void
{
    [$op, $mid] = array_pad(explode(':', $arg, 2), 2, '0');
    $office = function_exists('ec_tg_agent_by_chat') ? ec_tg_agent_by_chat($chat) : null;
    if (!$office || !ec_team_can_lead($office)) {
        $ack('Yetkisiz');
        return;
    }
    $m = ec_agent((int) $mid);
    if ($op === 'ok') {
        $r = ec_team_request_accept($office, (int) $mid);
        $ack(is_wp_error($r) ? $r->get_error_message() : '✅');
        ec_tg_send($chat, is_wp_error($r) ? '⚠️ ' . $r->get_error_message() : '✅ ' . ($m['name'] ?? '') . ' ekibinize katıldı.');
    } else {
        $ok = ec_team_request_decline($office, (int) $mid);
        $ack($ok ? '✖' : 'İstek bulunamadı');
        ec_tg_send($chat, $ok ? '✖ ' . ($m['name'] ?? '') . ' adlı danışmanın isteği reddedildi.' : 'Bu istek artık geçerli değil.');
    }
}

/** Kayıt formunda ?ekip=KOD ile gelen danışman: kayıt biter bitmez ofise istek gider */
add_action('ec_member_registered', function (int $id, array $in) {
    $code = (string) ($in['ekip'] ?? '');
    if ($code === '' || !($o = ec_team_office_by_code($code)) || !($m = ec_agent($id)) || $m['kind'] !== 'danisman') {
        return;
    }
    ec_team_request($m, (int) $o['id'], true);
}, 10, 2);

/**
 * Profil sayfalarındaki "Ofisinize davet edin / Ekibine katılın" düğmeleri için ipucu çerezi (alt alan adlarında da okunur).
 * Değer yalnız arayüz ipucudur: o.ID = ekip kurabilir, d.ID = bağımsız danışman, m.ID = bir ofise bağlı danışman.
 * Asıl izin denetimi sunucuda (panel ve REST) yapılır.
 */
function ec_team_hint_cookie_domain(): string
{
    $h = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    return ($h && strpos($h, '.') !== false && !filter_var($h, FILTER_VALIDATE_IP)) ? '.' . preg_replace('/^www\./', '', $h) : '';
}

add_action('init', function () {
    if (headers_sent() || (defined('REST_REQUEST') && REST_REQUEST) || wp_doing_cron()) {
        return;
    }
    $want = '';
    if (is_user_logged_in() && ($a = ec_current_agent()) && $a['status'] !== 'suspended') {
        $want = ec_team_can_lead($a) ? 'o.' . $a['id'] : ($a['kind'] === 'danisman' ? ($a['parent_id'] ? 'm.' : 'd.') . $a['id'] : '');
    }
    $have = (string) ($_COOKIE['ec_rel'] ?? '');
    if ($want !== $have) {
        setcookie('ec_rel', $want, ['expires' => $want ? time() + 30 * DAY_IN_SECONDS : time() - 3600, 'path' => '/', 'domain' => ec_team_hint_cookie_domain(), 'secure' => is_ssl(), 'httponly' => false, 'samesite' => 'Lax']);
    }
}, 20);
add_action('wp_logout', function () {
    setcookie('ec_rel', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => ec_team_hint_cookie_domain(), 'secure' => is_ssl(), 'httponly' => false, 'samesite' => 'Lax']);
});

function ec_team_accept(array $member)
{
    global $wpdb;
    $office = $member['team_invite'] ? ec_agent((int) $member['team_invite']) : null;
    if (!$office || !ec_team_can_lead($office)) {
        $wpdb->update(ec_table('agents'), ['team_invite' => null], ['id' => $member['id']]);
        return new WP_Error('ec_not_found', 'Davet geçerli değil.', ['status' => 404]);
    }
    if ($member['parent_id']) {
        $wpdb->update(ec_table('agents'), ['team_invite' => null], ['id' => $member['id']]);
        return new WP_Error('ec_taken', 'Zaten bir ofisin ekibindesiniz. Bu daveti kabul etmek için önce mevcut ofisinizden ayrılmanız gerekir.', ['status' => 409]);
    }
    $wpdb->update(ec_table('agents'), ['parent_id' => (int) $office['id'], 'team_invite' => null, 'team_request' => null, 'updated_at' => ec_now()], ['id' => $member['id']]);
    ec_notify_member($office, 'Ekibinize katıldı: ' . $member['name'], "{$member['name']} ekip davetinizi kabul etti. Paketleriniz artık bu danışman için de geçerli.");
    return $office;
}

function ec_team_decline(array $member): void
{
    global $wpdb;
    $wpdb->update(ec_table('agents'), ['team_invite' => null], ['id' => $member['id']]);
}

/** Ofis danışmanı çıkarır ya da danışman ayrılır */
function ec_team_remove(int $member_id, ?int $office_id = null): bool
{
    global $wpdb;
    $m = ec_agent($member_id);
    if (!$m || !$m['parent_id'] || ($office_id && (int) $m['parent_id'] !== $office_id)) {
        return false;
    }
    $wpdb->update(ec_table('agents'), ['parent_id' => null, 'team_via' => null, 'team_share' => 0, 'team_lim_listings' => 0, 'team_lim_promos' => 0, 'updated_at' => ec_now()], ['id' => $member_id]);
    $office = ec_agent((int) $m['parent_id']);
    $held = ec_team_hold_portfolio($m, (int) $m['parent_id']);
    $oname = $office['name'] ?? 'Ofis';
    $heldNote = $held
        ? "\n\nEkipteyken açtığınız $held ilan ofisin portföyü sayıldığı için taslağa alındı ve kilitlendi. Bu ilanlar, ofisin başvurusu üzerine site yönetimi tarafından ofisin bildirdiği kişiye aktarılır. Ofise katılmadan önce açtığınız ilanlar etkilenmez."
        : '';
    if ($office_id) {
        ec_notify_member($m, 'Ofis ekibinden çıkarıldınız', $oname . ' sizi ekibinden çıkardı. Ofisin paketleri artık sizin için geçerli değil.' . $heldNote);
    } else {
        ec_notify_member($m, 'Ofis ekibinden ayrıldınız', $oname . ' ekibinden ayrıldınız. Ofisin paketleri artık sizin için geçerli değil.' . $heldNote);
    }
    if ($office) {
        ec_notify_member($office, ($office_id ? 'Ekibinizden çıkarıldı: ' : 'Ekibinizden ayrıldı: ') . $m['name'],
            "{$m['name']} artık ekibinizde değil." . ($held ? "\n\nEkibinizdeyken açtığı $held ilan taslağa alındı ve kilitlendi; sitede görünmüyor. Bu ilanların ekibinizden birine (ya da ofis hesabınıza) aktarılmasını istiyorsanız, aktarılacak kişinin adını ve e-postasını yazarak bize başvurun: " . get_option('admin_email') : ''));
    }
    if ($held) {
        wp_mail(get_option('admin_email'), '[' . get_bloginfo('name') . '] Portföy aktarımı bekliyor: ' . $oname,
            "{$m['name']} (#{$m['id']}) {$oname} (#{$m['parent_id']}) ekibinden " . ($office_id ? 'çıkarıldı' : 'ayrıldı') . ". $held ilan kilitlendi.\nOfis başvurunca: WP Admin → Emlak → Portföy aktarımı\n" . admin_url('admin.php?page=ec-transfer'));
    }
    return true;
}

/**
 * Danışmanın o ofisteyken açtığı ilanları taslağa alıp kilitler. @return int kilitlenen ilan sayısı
 */
function ec_team_hold_portfolio(array $member, int $office_id): int
{
    global $wpdb;
    $t = ec_table('listings');
    $ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t WHERE agent_id = %d AND office_id = %d AND hold_office_id IS NULL", $member['id'], $office_id));
    foreach ($ids as $id) {
        $row = ec_listing_row((int) $id);
        $wpdb->update($t, ['hold_office_id' => $office_id, 'hold_prev_status' => $row['status'], 'status' => 'draft', 'updated_at' => ec_now()], ['id' => $id]);
        if (in_array($row['status'], ['published', 'sold'], true)) {
            do_action('ec_listing_changed', (int) $id);
        }
    }
    return count($ids);
}

/**
 * Kilitli ilanları ofisin bildirdiği kullanıcıya taşır ($to_agent) ya da danışmana bırakır ($to_agent = 0).
 * Taşınan ilan önceki durumuna döner; danışmana bırakılan taslak kalır ve ofis bağı silinir.
 * @return int işlenen ilan sayısı
 */
function ec_team_transfer_portfolio(int $office_id, int $from_agent, int $to_agent, array $only_ids = []): int
{
    global $wpdb;
    $t = ec_table('listings');
    $ids = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT id FROM $t WHERE hold_office_id = %d AND agent_id = %d", $office_id, $from_agent)));
    if ($only_ids) {
        $ids = array_values(array_intersect($ids, array_map('intval', $only_ids)));
    }
    foreach ($ids as $id) {
        $row = ec_listing_row($id);
        if ($to_agent) {
            $prev = $row['hold_prev_status'] ?: 'draft';
            $wpdb->update($t, ['agent_id' => $to_agent, 'office_id' => $office_id, 'hold_office_id' => null, 'hold_prev_status' => null, 'status' => $prev, 'updated_at' => ec_now()], ['id' => $id]);
            // Telegram'daki açık düzenleme oturumları eski sahibinde kalmasın
            $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('tg_drafts') . " SET state = 'cancelled' WHERE listing_id = %d AND state IN ('preview','editing')", $id));
            if (in_array($prev, ['published', 'sold'], true)) {
                do_action('ec_listing_changed', $id);
            }
        } else {
            $wpdb->update($t, ['office_id' => null, 'hold_office_id' => null, 'hold_prev_status' => null, 'updated_at' => ec_now()], ['id' => $id]);
        }
    }
    return count($ids);
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/me/team', [
        'methods' => 'GET',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            $a = ec_rest_agent($r);
            if (!$a) {
                return ['members' => []];
            }
            $inv = $a['team_invite'] ? ec_agent((int) $a['team_invite']) : null;
            $par = ec_team_parent($a);
            return [
                'can_lead' => ec_team_can_lead($a),
                'members' => array_map(fn($m) => ['id' => (int) $m['id'], 'name' => $m['name'], 'email' => $m['email'], 'live' => (int) $m['live']], ec_team_can_lead($a) ? ec_team_members((int) $a['id']) : []),
                'pending' => ec_team_can_lead($a) ? ec_team_pending((int) $a['id']) : [],
                'requests' => ec_team_can_lead($a) ? ec_team_requests((int) $a['id']) : [],
                'link' => ec_team_can_lead($a) ? ec_team_link_url((int) $a['id']) : null,
                'my_request' => $a['team_request'] ? ['id' => (int) $a['team_request'], 'name' => (ec_agent((int) $a['team_request'])['name'] ?? '')] : null,
                'invite' => $inv ? ['id' => (int) $inv['id'], 'name' => $inv['name']] : null,
                'office' => $par ? ['id' => (int) $par['id'], 'name' => $par['name']] : null,
            ];
        },
    ]);
    register_rest_route(EC_NS, '/me/team/(?P<action>invite|accept|decline|leave|remove|cancel|request|reqaccept|reqdecline|reqcancel)', [
        'methods' => 'POST',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            global $wpdb;
            $a = ec_rest_agent($r);
            if (!$a) {
                return new WP_Error('ec_no_agent', 'Üye hesabı gerekli', ['status' => 400]);
            }
            switch ($r['action']) {
                case 'invite':
                    $m = $r->get_param('member') ? (($x = ec_agent((int) $r->get_param('member'))) ? ec_team_invite_member($a, $x) : new WP_Error('ec_not_found', 'Üye bulunamadı', ['status' => 404])) : ec_team_invite($a, (string) ($r->get_param('email') ?? $r->get_param('who')));
                    return is_wp_error($m) ? $m : ['ok' => true, 'name' => $m['name']];
                case 'accept':
                    $o = ec_team_accept($a);
                    return is_wp_error($o) ? $o : ['ok' => true, 'office' => $o['name']];
                case 'decline':
                    ec_team_decline($a);
                    return ['ok' => true];
                case 'leave':
                    return ['ok' => ec_team_remove((int) $a['id'])];
                case 'remove':
                    return ec_team_remove((int) $r->get_param('member'), (int) $a['id']) ? ['ok' => true] : new WP_Error('ec_not_found', 'Ekip üyesi bulunamadı', ['status' => 404]);
                case 'request': // danışman → ofis (member = ofis no)
                    $o = ec_team_request($a, (int) $r->get_param('member'));
                    return is_wp_error($o) ? $o : ['ok' => true, 'office' => $o['name']];
                case 'reqaccept':
                    $m = ec_team_request_accept($a, (int) $r->get_param('member'));
                    return is_wp_error($m) ? $m : ['ok' => true];
                case 'reqdecline':
                    return ec_team_request_decline($a, (int) $r->get_param('member')) ? ['ok' => true] : new WP_Error('ec_not_found', 'Bekleyen istek bulunamadı', ['status' => 404]);
                case 'reqcancel':
                    $wpdb->update(ec_table('agents'), ['team_request' => null, 'team_via' => null], ['id' => (int) $a['id']]);
                    return ['ok' => true];
                case 'cancel':
                    $wpdb->update(ec_table('agents'), ['team_invite' => null], ['id' => (int) $r->get_param('member'), 'team_invite' => (int) $a['id']]);
                    return ['ok' => true];
            }
            return new WP_Error('ec_invalid', 'Geçersiz işlem', ['status' => 400]);
        },
    ]);
});


/* ---------------- Paket paylaşımı (1.1.2) ---------------- */

/**
 * Bu ay danışmanın OFİS paketinden kullandığı: ['listings' => n, 'promos' => n]
 * (kendi paketinden kullandıkları sayılmaz)
 */
function ec_team_month_usage(int $member_id): array
{
    global $wpdb;
    $since = gmdate('Y-m-01 00:00:00');
    $l = (int) $wpdb->get_var($wpdb->prepare(
        'SELECT COUNT(*) FROM ' . ec_table('usage') . ' u JOIN ' . ec_table('subscriptions') . ' s ON s.id = u.subscription_id WHERE u.agent_id = %d AND s.agent_id <> %d AND u.created_at >= %s',
        $member_id, $member_id, $since
    ));
    $p = (int) $wpdb->get_var($wpdb->prepare(
        'SELECT COUNT(*) FROM ' . ec_table('promo_usage') . ' u JOIN ' . ec_table('subscriptions') . ' s ON s.id = u.subscription_id WHERE u.agent_id = %d AND s.agent_id <> %d AND u.created_at >= %s',
        $member_id, $member_id, $since
    ));
    return ['listings' => $l, 'promos' => $p];
}

/** Ofis paketinden bu ay kalan hak. null = sınırsız, 0 = bitti / paylaşım kapalı */
function ec_team_left(int $member_id, string $what): ?int
{
    $m = ec_agent($member_id);
    if (!$m || empty($m['parent_id'])) {
        return null;
    }
    if (empty($m['team_share'])) {
        return 0;
    }
    $lim = (int) ($what === 'listings' ? $m['team_lim_listings'] : $m['team_lim_promos']);
    if (!$lim) {
        return null;
    }
    return max(0, $lim - ec_team_month_usage($member_id)[$what]);
}

/** Ofis, ekip üyesinin paylaşım ayarını değiştirir */
function ec_team_set_share(int $office_id, int $member_id, bool $share, int $limListings, int $limPromos): bool
{
    global $wpdb;
    $m = ec_agent($member_id);
    if (!$m || (int) $m['parent_id'] !== $office_id) {
        return false;
    }
    $wpdb->update(ec_table('agents'), [
        'team_share' => $share ? 1 : 0, 'team_lim_listings' => max(0, $limListings), 'team_lim_promos' => max(0, $limPromos), 'updated_at' => ec_now(),
    ], ['id' => $member_id]);
    return true;
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/me/team/share', [
        'methods' => 'POST',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            $a = ec_rest_agent($r);
            if (!$a || !ec_team_can_lead($a)) {
                return new WP_Error('ec_forbidden', 'Yetkisiz', ['status' => 403]);
            }
            $ok = ec_team_set_share((int) $a['id'], (int) $r->get_param('member'), (bool) $r->get_param('share'), (int) $r->get_param('lim_listings'), (int) $r->get_param('lim_promos'));
            return $ok ? ['ok' => true] : new WP_Error('ec_not_found', 'Ekip üyesi bulunamadı', ['status' => 404]);
        },
    ]);
});
