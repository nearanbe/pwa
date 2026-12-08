<?php
/**
 * Tavsiye puanı (1.42). Site sahibinin 08.12.2026 kararı: bir üye yeni bir ofisi / inşaat firmasını / danışmanı
 * getirirse İKİ TARAFA da 500 puan (£50 değerinde) verilir; puan vitrin (doping) için kullanılır.
 *
 * Akış:
 *  - Her üyenin tavsiye kodu vardır (ör. GOLDMARK12; sondaki sayı üye no). Bağlantı: /tr/kayit/?davet=KOD
 *    Kayıt formunda "Tavsiye kodu" alanı bu koddan dolar; elle de yazılabilir. Yönetici sonradan da bağlayabilir.
 *  - Kayıtta ec_referrals satırı 'pending' açılır. Ödül hemen VERİLMEZ (sahte hesapla puan toplanmasın):
 *    yeni üye ofis / inşaat / danışman olmalı, hesabı aktif olmalı, en az ec_puan[ref_days] (14) gündür üye olmalı ve
 *    en az ec_puan[ref_min] (5) GERÇEK ilanı yayında olmalı (demo ve kopya sayılmaz). Günlük tarama (ec_daily) bakar.
 *  - Aynı ofis ekibine (parent_id) kendi danışmanını eklemek tavsiye sayılmaz. Telefon ya da e-posta aynıysa sayılmaz.
 *    Site sahibinin hesapları (ec_paket_muaf) ve demo hesaplar ne verir ne alır. Bir üye yılda en çok ref_cap (20) ödül alır.
 *  - 180 gün içinde şartı tutturamayan tavsiye 'void' olur.
 *  - Tavsiye puanı (kind 'referral') vitrinde tamamen kullanılır; paket ödemesinde KULLANILMAZ (yalnız ilan puanı %50'ye kadar).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_ref_settings(): array
{
    $s = ec_points_settings();
    return [
        'on' => (int) ($s['ref_on'] ?? 1), 'pts' => (int) ($s['ref_pts'] ?? 500), 'min' => (int) ($s['ref_min'] ?? 5),
        'days' => (int) ($s['ref_days'] ?? 14), 'cap' => (int) ($s['ref_cap'] ?? 20), 'void_days' => 180,
    ];
}

function ec_ref_on(): bool
{
    return ec_points_on() && (bool) ec_ref_settings()['on'];
}

/** Tavsiye kodu: adın harfleri (en çok 10) + üye no */
function ec_ref_code(array $agent): string
{
    $base = strtoupper(preg_replace('/[^a-z0-9]/', '', remove_accents(strtolower((string) ($agent['slug'] ?: $agent['name'])))));
    $base = preg_replace('/\d+$/', '', substr($base, 0, 10)) ?: 'AC';
    return $base . (int) $agent['id'];
}

/** Koddan üye (büyük/küçük harf, boşluk önemsiz; kodun harf kısmı da tutmalı) */
function ec_ref_agent_by_code(string $code): ?array
{
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    if (!preg_match('/^([A-Z0-9]*?)(\d+)$/', $code, $m)) {
        return null;
    }
    $a = ec_agent((int) $m[2]);
    return $a && ec_ref_code($a) === $code ? $a : null;
}

function ec_ref_link(array $agent, string $lang = 'tr'): string
{
    return add_query_arg(['tur' => 'ofis', 'davet' => ec_ref_code($agent)], ec_url_section('register', $lang));
}

function ec_ref_skip_ids(): array
{
    return array_map('intval', array_merge((array) get_option('ec_paket_muaf', []), (array) get_option('ec_demo_agents', [])));
}

/**
 * Tavsiye bağı kurar. $by: 'form' | 'admin'
 * @return true|WP_Error
 */
function ec_ref_link_members(int $referrer_id, int $referred_id, string $by = 'form')
{
    global $wpdb;
    $r = ec_agent($referrer_id);
    $n = ec_agent($referred_id);
    if (!$r || !$n || $referrer_id === $referred_id) {
        return new WP_Error('ec_ref', 'Üye bulunamadı ya da kendisi');
    }
    $skip = ec_ref_skip_ids();
    if (in_array($referrer_id, $skip, true) || in_array($referred_id, $skip, true)) {
        return new WP_Error('ec_ref', 'Site / demo hesabı tavsiyeye katılmaz');
    }
    $norm = fn($p) => substr(preg_replace('/\D/', '', (string) $p), -8);
    if (($r['phone'] && $norm($r['phone']) === $norm($n['phone'])) || strcasecmp((string) $r['email'], (string) $n['email']) === 0) {
        return new WP_Error('ec_ref', 'Aynı telefon / e-posta: tavsiye sayılmaz');
    }
    $T = ec_table('referrals');
    if ($wpdb->get_var($wpdb->prepare("SELECT id FROM $T WHERE referred_id = %d", $referred_id))) {
        return new WP_Error('ec_ref', 'Bu üyenin zaten bir tavsiye edeni var');
    }
    $ok = $wpdb->insert($T, ['referrer_id' => $referrer_id, 'referred_id' => $referred_id, 'status' => 'pending', 'source' => $by, 'created_at' => ec_now()]);
    return $ok ? true : new WP_Error('ec_ref', 'Kaydedilemedi');
}

/* Kayıtta kodu yakala (ec_member_register bu kancayı çağırır) */
add_action('ec_member_registered', function (int $id, array $in) {
    $code = trim((string) ($in['davet'] ?? ''));
    if ($code === '' || !ec_ref_on()) {
        return;
    }
    $r = ec_ref_agent_by_code($code);
    if ($r && $r['status'] === 'active') {
        $res = ec_ref_link_members((int) $r['id'], $id, 'form');
        if ($res === true) {
            $n = ec_agent($id);
            ec_notify_admin('🤝 Tavsiye: ' . ($n['name'] ?? '#' . $id) . ' → ' . $r['name'] . ' tarafından getirildi (şart dolunca iki tarafa ' . ec_ref_settings()['pts'] . ' puan).', admin_url('admin.php?page=ec-points#tavsiye'));
        }
    }
}, 10, 2);

/** Yeni üyenin sayılan gerçek yayındaki ilan sayısı */
function ec_ref_live_count(int $agent_id): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('listings') . " WHERE status = 'published' AND source <> 'demo' AND dup_of IS NULL AND (agent_id = %d OR office_id = %d)", $agent_id, $agent_id));
}

/** Şart durumu: [uygun mu, eksik açıklaması] */
function ec_ref_check(array $row): array
{
    $s = ec_ref_settings();
    $r = ec_agent((int) $row['referrer_id']);
    $n = ec_agent((int) $row['referred_id']);
    if (!$r || !$n || $r['status'] !== 'active') {
        return [false, 'tavsiye eden aktif değil'];
    }
    if (!in_array($n['kind'], ['ofis', 'insaat', 'danisman'], true)) {
        return [false, 'yeni üye ofis / inşaat / danışman değil'];
    }
    if ($n['status'] !== 'active') {
        return [false, 'yeni üye henüz onaylanmadı'];
    }
    if ((int) ($n['parent_id'] ?? 0) === (int) $r['id'] || (int) ($r['parent_id'] ?? 0) === (int) $n['id']) {
        return [false, 'aynı ofis ekibi'];
    }
    if (strtotime($n['created_at'] . ' UTC') > time() - $s['days'] * DAY_IN_SECONDS) {
        return [false, $s['days'] . ' gün dolmadı'];
    }
    $c = ec_ref_live_count((int) $n['id']);
    if ($c < $s['min']) {
        return [false, 'yayında ' . $c . '/' . $s['min'] . ' gerçek ilan'];
    }
    return [true, ''];
}

/** Günlük tarama: şartı dolanlara iki tarafa puan. @return int verilen ödül sayısı */
function ec_ref_award(): int
{
    global $wpdb;
    if (!ec_ref_on()) {
        return 0;
    }
    $s = ec_ref_settings();
    $T = ec_table('referrals');
    $P = ec_table('points');
    $done = 0;
    foreach ($wpdb->get_results("SELECT * FROM $T WHERE status = 'pending' ORDER BY id LIMIT 200", ARRAY_A) ?: [] as $row) {
        [$ok, $why] = ec_ref_check($row);
        if (!$ok) {
            if (strtotime($row['created_at'] . ' UTC') < time() - $s['void_days'] * DAY_IN_SECONDS) {
                $wpdb->update($T, ['status' => 'void', 'note' => mb_substr($s['void_days'] . ' günde şart dolmadı: ' . $why, 0, 250)], ['id' => $row['id']]);
            } elseif ((string) $row['note'] !== $why) {
                $wpdb->update($T, ['note' => mb_substr($why, 0, 250)], ['id' => $row['id']]);
            }
            continue;
        }
        $r = ec_agent((int) $row['referrer_id']);
        $n = ec_agent((int) $row['referred_id']);
        $wr = ec_points_wallet($r);
        $wn = ec_points_wallet($n);
        $year = gmdate('Y-m-d H:i:s', time() - YEAR_IN_SECONDS);
        $capHit = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $T WHERE referrer_id = %d AND status = 'paid' AND paid_at >= %s", $r['id'], $year)) >= $s['cap'];
        // Önce satırı 'paid' yap (iki tarama aynı anda çalışırsa çift ödeme olmasın)
        if (!$wpdb->query($wpdb->prepare("UPDATE $T SET status = 'paid', paid_at = %s, note = %s WHERE id = %d AND status = 'pending'", ec_now(), $capHit ? 'tavsiye edenin yıllık sınırı doldu' : '', $row['id']))) {
            continue;
        }
        if (!$capHit) {
            ec_points_add($wr, $s['pts'], 'referral', ['member_id' => (int) $n['id'], 'note' => 'Tavsiye: ' . $n['name'] . ' katıldı']);
            ec_ref_notify($r, $wr, $s['pts'], $n['name'], true);
        }
        ec_points_add($wn, $s['pts'], 'referral', ['member_id' => (int) $r['id'], 'note' => 'Tavsiye ile katılım: ' . $r['name']]);
        ec_ref_notify($n, $wn, $s['pts'], $r['name'], false);
        ec_notify_admin('🤝 Tavsiye puanı verildi: ' . $r['name'] . ($capHit ? ' (sınır doldu, puan yok)' : ' +' . $s['pts']) . ' · ' . $n['name'] . ' +' . $s['pts'], admin_url('admin.php?page=ec-points#tavsiye'));
        $done++;
    }
    return $done;
}

function ec_ref_notify(array $a, int $wallet, int $pts, string $other, bool $isReferrer): void
{
    $bal = ec_points_balance($wallet);
    $txt = '🤝 +' . $pts . ' tavsiye puanı (≈ £' . number_format(ec_points_gbp($pts), 0) . '): '
        . ($isReferrer ? $other . ' sizin tavsiyenizle AdaCasa\'ya katıldı. Teşekkürler!' : $other . ' tavsiyesiyle katıldığınız için hoş geldiniz hediyesi.')
        . "\nBakiye: " . $bal . ' puan. Tavsiye puanını vitrin (öne çıkarma) için kullanabilirsiniz: Panelim → Paketim.';
    $panel = add_query_arg('bolum', 'paket', ec_url_section('panel', ec_member_lang((int) ($a['wp_user_id'] ?? 0)))) . '#puan';
    if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($a['telegram_chat_id'], ec_tg_esc($txt), [[['text' => '⭐ Puanlarım', 'url' => $panel]]]);
    }
    ec_notify_member($a, 'Tavsiye puanı', $txt . "\n\n" . $panel);
}

add_action('ec_daily', function () {
    ec_ref_award();
}, 41);

/**
 * Paket ödemesinde kullanılamayan (yalnız vitrin) tavsiye puanı: tavsiyeyle gelen puan − vitrine harcanan puan.
 * Vitrin harcaması önce tavsiye puanından düşülmüş sayılır.
 */
function ec_ref_locked(int $wallet): int
{
    global $wpdb;
    $P = ec_table('points');
    $in = (int) $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(delta),0) FROM $P WHERE wallet_id = %d AND kind = 'referral'", $wallet));
    if ($in <= 0) {
        return 0;
    }
    $O = ec_table('orders');
    $K = ec_table('packages');
    $promo = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COALESCE(-SUM(p.delta),0) FROM $P p JOIN $O o ON o.id = p.order_id JOIN $K k ON k.id = o.package_id
          WHERE p.wallet_id = %d AND p.kind IN ('spend','refund') AND TRIM(COALESCE(k.promos,'')) <> '' AND TRIM(COALESCE(k.features,'')) = ''", $wallet));
    return max(0, min(ec_points_balance($wallet), $in - max(0, $promo)));
}

/* ---------------- Telegram (üye): /davet ---------------- */

function ec_ref_tg_command(string $chat, array $agent, string $text): bool
{
    if (!preg_match('/^\/(davet|tavsiye|invite|refer)\b/iu', trim($text)) || !ec_ref_on()) {
        return false;
    }
    $s = ec_ref_settings();
    $lang = ec_member_lang((int) ($agent['wp_user_id'] ?? 0));
    ec_tg_send($chat, '🤝 <b>Meslektaşınızı davet edin</b>' . "\n"
        . 'Tavsiye kodunuz: <b>' . ec_tg_esc(ec_ref_code($agent)) . "</b>\n"
        . 'Davet ettiğiniz ofis, inşaat firması ya da danışman ' . $s['min'] . ' gerçek ilanını yayına alınca (üyeliğinin ' . $s['days'] . '. gününden sonra) <b>ikinize de ' . $s['pts'] . ' puan</b> (≈ £' . number_format(ec_points_gbp($s['pts']), 0) . ') verilir. Tavsiye puanı vitrin (öne çıkarma) için kullanılır.' . "\n\n"
        . 'Paylaşacağınız bağlantı:' . "\n" . esc_url(ec_ref_link($agent, $lang)));
    return true;
}

/* ---------------- REST: /me/points içine tavsiye bilgisi ---------------- */

function ec_ref_summary(array $agent, string $lang = 'tr'): array
{
    global $wpdb;
    $T = ec_table('referrals');
    $rows = $wpdb->get_results($wpdb->prepare("SELECT f.*, a.name FROM $T f JOIN " . ec_table('agents') . " a ON a.id = f.referred_id WHERE f.referrer_id = %d ORDER BY f.id DESC LIMIT 50", $agent['id']), ARRAY_A) ?: [];
    return [
        'on' => ec_ref_on(), 'code' => ec_ref_code($agent), 'url' => ec_ref_link($agent, $lang), 'settings' => ec_ref_settings(),
        'list' => array_map(fn($r) => ['name' => $r['name'], 'status' => $r['status'], 'note' => $r['note'], 'at' => $r['created_at']], $rows),
    ];
}

add_filter('rest_post_dispatch', function ($res, $server, $req) {
    if ($req instanceof WP_REST_Request && $req->get_route() === '/' . EC_NS . '/me/points' && $res instanceof WP_REST_Response && is_array($res->get_data()) && ec_ref_on()) {
        $a = ec_rest_agent($req);
        if ($a) {
            $d = $res->get_data();
            $d['referral'] = ec_ref_summary($a, ec_member_lang((int) ($a['wp_user_id'] ?? 0)));
            $d['referral_locked'] = ec_ref_locked((int) ($d['wallet_id'] ?? $a['id']));
            $res->set_data($d);
        }
    }
    return $res;
}, 10, 3);

/* ---------------- Kullanım şartları: 6a maddesine tavsiye cümlesi (5 dil) ---------------- */

add_filter('ec_legal_docs', function (array $docs): array {
    if (empty($docs['terms']['html'])) {
        return $docs;
    }
    $t = [
        'tr' => '<p id="ec-ref"><b>Tavsiye puanı:</b> Bir üyenin tavsiye koduyla katılan emlak ofisi, inşaat firması ya da danışman, sitede belirtilen sayıda gerçek ilanı yayına aldığında hem tavsiye edene hem katılana sitede duyurulan miktarda tavsiye puanı verilir. Tavsiye puanı yalnızca vitrin (öne çıkarma) hizmetlerinde kullanılır, paket ödemesinde kullanılamaz; diğer bakımlardan ilan puanının kurallarına tabidir. Aynı kişi ya da ofis ekibi içindeki hesaplar, sahte ya da kısa sürede kapatılan hesaplar tavsiye sayılmaz; kötüye kullanımda verilen puan geri alınır.</p>',
        'en' => '<p id="ec-ref"><b>Referral points:</b> When an estate agency, developer or agent who joined with a member\'s referral code publishes the number of genuine listings stated on the site, both the referrer and the new member receive the referral points announced on the site. Referral points can only be used for showcase (promotion) services, not for package payments; otherwise the listing points rules apply. Accounts of the same person or of the same office team, and fake or quickly closed accounts, do not count as referrals; points granted through abuse are withdrawn.</p>',
        'ru' => '<p id="ec-ref"><b>Баллы за рекомендацию:</b> когда агентство, застройщик или агент, присоединившийся по коду рекомендации участника, публикует указанное на сайте количество реальных объявлений, и рекомендовавший, и новый участник получают объявленное на сайте количество баллов. Баллы за рекомендацию используются только для услуг продвижения и не принимаются в оплату пакетов; в остальном действуют правила баллов за объявления. Аккаунты одного лица или одной команды агентства, фиктивные и быстро закрытые аккаунты рекомендацией не считаются; баллы, полученные злоупотреблением, списываются.</p>',
        'de' => '<p id="ec-ref"><b>Empfehlungspunkte:</b> Wenn ein Maklerbüro, Bauträger oder Makler, der mit dem Empfehlungscode eines Mitglieds beigetreten ist, die auf der Website genannte Zahl echter Inserate veröffentlicht, erhalten sowohl der Empfehlende als auch das neue Mitglied die auf der Website angekündigten Empfehlungspunkte. Empfehlungspunkte können nur für Showcase-Leistungen (Hervorhebung), nicht für Paketzahlungen eingesetzt werden; im Übrigen gelten die Regeln der Inseratspunkte. Konten derselben Person oder desselben Büroteams sowie gefälschte oder kurzfristig geschlossene Konten gelten nicht als Empfehlung; durch Missbrauch erlangte Punkte werden zurückgenommen.</p>',
        'ar' => '<p id="ec-ref"><b>نقاط الإحالة:</b> عندما ينشر المكتب العقاري أو شركة الإنشاء أو الوكيل الذي انضم برمز إحالة أحد الأعضاء عدد الإعلانات الحقيقية المحدد على الموقع، يحصل كلٌّ من المُحيل والعضو الجديد على نقاط الإحالة المعلنة على الموقع. تُستخدم نقاط الإحالة لخدمات الإبراز فقط ولا تُقبل في دفع الباقات، وفيما عدا ذلك تسري عليها قواعد نقاط الإعلانات. لا تُعد إحالةً حساباتُ الشخص نفسه أو فريق المكتب نفسه، ولا الحسابات الوهمية أو المغلقة بعد فترة قصيرة؛ وتُسحب النقاط الممنوحة نتيجة إساءة الاستخدام.</p>',
    ];
    foreach ($t as $l => $html) {
        $doc = $docs['terms']['html'][$l] ?? '';
        if ($doc !== '' && str_contains($doc, 'ec-pts') && !str_contains($doc, 'ec-ref')) {
            $docs['terms']['html'][$l] = preg_replace('/<h2>7\./u', $html . "\n\n<h2>7.", $doc, 1);
        }
    }
    return $docs;
}, 20);

/* ---------------- Yönetim: Puanlar ekranının altında "Tavsiyeler" ---------------- */

function ec_ref_admin_section(): void
{
    global $wpdb;
    $s = ec_ref_settings();
    $T = ec_table('referrals');
    $A = ec_table('agents');
    echo '<h2 id="tavsiye">Tavsiyeler</h2><p>Tavsiye kodu ile katılan ofis / inşaat / danışman, üyeliğinin ' . $s['days'] . '. gününden sonra en az ' . $s['min'] . ' gerçek ilanı yayındaysa iki tarafa ' . $s['pts'] . ' puan (≈ £' . number_format(ec_points_gbp($s['pts']), 0) . ') verilir. Tavsiye puanı yalnız vitrinde kullanılır. Bir üye yılda en çok ' . $s['cap'] . ' tavsiye ödülü alır. ' . $s['void_days'] . ' günde şartı dolmayan tavsiye düşer.</p>';
    $rows = $wpdb->get_results("SELECT f.*, r.name rn, n.name nn FROM $T f LEFT JOIN $A r ON r.id = f.referrer_id LEFT JOIN $A n ON n.id = f.referred_id ORDER BY f.id DESC LIMIT 100", ARRAY_A) ?: [];
    $st = ['pending' => 'Bekliyor', 'paid' => 'Puan verildi', 'void' => 'Düştü'];
    echo '<table class="widefat striped" style="max-width:1000px"><thead><tr><th>Tarih</th><th>Tavsiye eden</th><th>Katılan</th><th>Durum</th><th>Not</th></tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="5">Henüz tavsiye yok.</td></tr>';
    }
    foreach ($rows as $r) {
        echo '<tr><td>' . esc_html(get_date_from_gmt($r['created_at'], 'd.m.Y')) . '</td><td>' . esc_html((string) $r['rn']) . ' <small>#' . (int) $r['referrer_id'] . '</small></td><td>' . esc_html((string) $r['nn']) . ' <small>#' . (int) $r['referred_id'] . '</small></td><td>' . esc_html($st[$r['status']] ?? $r['status']) . ($r['source'] === 'admin' ? ' <small>(elle)</small>' : '') . '</td><td>' . esc_html((string) $r['note']) . '</td></tr>';
    }
    echo '</tbody></table>';
    echo '<h3>Elle tavsiye bağla</h3><p class="description">Kayıtta kodu yazmayı unutan üye için. Puan yine şart dolunca verilir.</p>'
        . ec_admin_form('ec_ref_admin_link', 'Katılan üye no <input type="number" name="yeni" min="1" style="width:110px" required> · tavsiye eden üye no ya da kod <input name="eden" style="width:160px" required>', 'Bağla');
    echo '<h3>Tavsiye ayarları</h3>' . ec_admin_form('ec_ref_admin_save', '<label><input type="checkbox" name="ref_on" value="1"' . checked($s['on'], 1, false) . '> Açık</label> · iki tarafa <input type="number" min="0" name="ref_pts" value="' . $s['pts'] . '" style="width:80px"> puan · en az <input type="number" min="1" name="ref_min" value="' . $s['min'] . '" style="width:70px"> gerçek ilan · en az <input type="number" min="0" name="ref_days" value="' . $s['days'] . '" style="width:70px"> gün üyelik · yılda en çok <input type="number" min="1" name="ref_cap" value="' . $s['cap'] . '" style="width:70px"> ödül', 'Kaydet');
}

add_action('admin_post_ec_ref_admin_link', function () {
    $p = ec_admin_check('ec_ref_admin_link');
    $eden = trim((string) ($p['eden'] ?? ''));
    $r = ctype_digit($eden) ? ec_agent((int) $eden) : ec_ref_agent_by_code($eden);
    $res = $r ? ec_ref_link_members((int) $r['id'], (int) ($p['yeni'] ?? 0), 'admin') : new WP_Error('ec_ref', 'Tavsiye eden bulunamadı');
    set_transient('ec_admin_msg_' . get_current_user_id(), $res === true ? 'Tavsiye bağlandı; şart dolunca puan verilir.' : 'Bağlanmadı: ' . $res->get_error_message(), 60);
    wp_safe_redirect(admin_url('admin.php?page=ec-points#tavsiye'));
    exit;
});

add_action('admin_post_ec_ref_admin_save', function () {
    $p = ec_admin_check('ec_ref_admin_save');
    $s = (array) get_option('ec_puan', []);
    $s['ref_on'] = empty($p['ref_on']) ? 0 : 1;
    foreach (['ref_pts' => 0, 'ref_min' => 1, 'ref_days' => 0, 'ref_cap' => 1] as $k => $min) {
        $s[$k] = max($min, (int) ($p[$k] ?? 0));
    }
    update_option('ec_puan', $s, false);
    ec_admin_back('ec-points', 'Tavsiye ayarları kaydedildi.');
});
