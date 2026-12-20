<?php
/**
 * İlan puanı (1.33). Üye ilan girdikçe puan kazanır; puanla vitrin (doping) ve paket alabilir.
 *
 * Kurallar (site sahibinin 06.12.2026 kararı; Emlak → Puanlar ekranından değiştirilebilir, seçenek ec_puan):
 *  - Puan ilan yüklenince değil, ilan EN AZ 14 GÜN yayında kalınca verilir (günlük tarama, ec_daily).
 *    Yalnız sistem açıldıktan (ec_puan[start]) SONRA oluşturulup yayına giren ilanlar sayılır.
 *  - İlan başına 10 puan; kaliteli ilana +5 (en az 8 fotoğraf ve video/360° ya da en az 400 karakterlik açıklama).
 *    XML ile toplu gelen ilan 3 puan (bonus yok). Demo ve kopya (dup_of) ilanlar puan almaz; sonradan kopya
 *    çıkan ilanın puanı geri alınır. Site sahibinin kendi hesapları (ec_paket_muaf) ve demo hesaplar kazanmaz.
 *  - Bir hesap ayda en fazla 30 ilandan puan kazanır.
 *  - Ofis cüzdanı: ofis ekibindeki danışmanın ilanı ofise aitse (listings.office_id) puan OFİSİN hesabına yazılır;
 *    katkı eden danışman member_id olarak saklanır. Puanı yalnız cüzdan sahibi (ofis) harcar. Danışman ayrılınca puan ofiste kalır.
 *  - 1 puan = £0,10. Vitrin paketleri tamamen, diğer paketler en fazla %50 puanla ödenir.
 *  - Kullanılmayan puan 12 ay sonra silinir (önce kazanılan önce harcanmış sayılır).
 *  - Siparişte puan sipariş açılınca düşülür; sipariş iptal edilir ya da başarısız olursa puan iade edilir.
 *
 * Defter: ec_points (wallet_id, member_id, listing_id, order_id, delta, kind, note, by_user, created_at)
 *   kind: earn | bonus | revoke | spend | refund | admin | expire | referral (tavsiye, referral.php)
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_points_settings(): array
{
    $s = (array) get_option('ec_puan', []);
    if (empty($s['start'])) {
        $s['start'] = ec_now();
        update_option('ec_puan', $s, false);
    }
    return array_merge([
        'on' => 1, 'earn' => 10, 'bonus' => 5, 'xml' => 3, 'days' => 14, 'cap' => 30,
        'value' => 0.10, 'pkg_pct' => 50, 'expire_days' => 365,
    ], $s);
}

function ec_points_on(): bool
{
    return (bool) ec_points_settings()['on'];
}

function ec_points_balance(int $wallet): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(delta),0) FROM ' . ec_table('points') . ' WHERE wallet_id = %d', $wallet));
}

/** £ karşılığı */
function ec_points_gbp(int $pts): float
{
    return round($pts * (float) ec_points_settings()['value'], 2);
}

/** Üyenin puanının yazıldığı hesap: ofis ekibindeyse ofis, değilse kendisi */
function ec_points_wallet(array $agent): int
{
    $p = function_exists('ec_team_parent') ? ec_team_parent($agent) : null;
    return $p ? (int) $p['id'] : (int) $agent['id'];
}

/**
 * Bu üye puan harcayabilir mi. Ofise bağlı danışmanın kazandığı puan ofis cüzdanına gider; ama yöneticinin
 * danışmana gönderdiği hediye puanlar (1.58.2, kullanıcı kararı 20.12) danışmanın KENDİ cüzdanına yazılır ve
 * onları kendisi harcar (harcama ve teklif her zaman üyenin kendi cüzdanından: ec_points_spend/quote).
 */
function ec_points_can_spend(array $agent): bool
{
    return ec_points_wallet($agent) === (int) $agent['id'] || ec_points_gift_balance($agent) > 0;
}

/** Ofise bağlı danışmanın kendi cüzdanındaki (hediye) puan; bağımsız üyede 0 */
function ec_points_gift_balance(array $agent): int
{
    return ec_points_wallet($agent) === (int) $agent['id'] ? 0 : max(0, ec_points_balance((int) $agent['id']));
}

function ec_points_add(int $wallet, int $delta, string $kind, array $f = []): int
{
    global $wpdb;
    if (!$delta) {
        return 0;
    }
    $ok = $wpdb->insert(ec_table('points'), [
        'wallet_id' => $wallet, 'member_id' => $f['member_id'] ?? null, 'listing_id' => $f['listing_id'] ?? null, 'order_id' => $f['order_id'] ?? null,
        'delta' => $delta, 'kind' => $kind, 'note' => isset($f['note']) ? mb_substr((string) $f['note'], 0, 250) : null,
        'by_user' => $f['by_user'] ?? null, 'created_at' => $f['at'] ?? ec_now(),
    ]);
    return $ok ? (int) $wpdb->insert_id : 0;
}

/** Puan harcar (bakiye yetmezse false). Aynı hesapta eşzamanlı iki harcama olmasın diye kilitli. */
function ec_points_spend(int $wallet, int $pts, int $order_id, string $note): bool
{
    global $wpdb;
    if ($pts <= 0) {
        return false;
    }
    $lock = 'ec_pts_' . $wallet;
    $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock));
    $ok = ec_points_balance($wallet) >= $pts && ec_points_add($wallet, -$pts, 'spend', ['order_id' => $order_id, 'note' => $note]);
    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    return (bool) $ok;
}

/** İptal / başarısız siparişin puanını bir kez iade eder */
function ec_points_order_refund(int $order_id): void
{
    global $wpdb;
    $T = ec_table('points');
    $spent = $wpdb->get_row($wpdb->prepare("SELECT wallet_id, SUM(delta) d FROM $T WHERE order_id = %d AND kind IN ('spend','refund') GROUP BY wallet_id", $order_id), ARRAY_A);
    if ($spent && (int) $spent['d'] < 0) {
        $o = ec_order_row($order_id);
        ec_points_add((int) $spent['wallet_id'], -(int) $spent['d'], 'refund', ['order_id' => $order_id, 'note' => 'Sipariş ' . ($o['ref'] ?? $order_id) . ' iptal / başarısız']);
    }
}

/** Siparişte puanla ne kadar ödenebilir: [puan, £ karşılığı, tamamı puanla mı] */
function ec_points_quote(array $agent, array $pkg): array
{
    $s = ec_points_settings();
    if (!$s['on'] || !ec_points_can_spend($agent)) {
        return [0, 0.0, false];
    }
    $cur = $pkg['currency'] ?: 'GBP';
    $gbp = $cur === 'GBP' ? (float) $pkg['amount'] : ec_to_gbp((float) $pkg['amount'], $cur);
    $isPromo = trim((string) ($pkg['promos'] ?? '')) !== '' && trim((string) ($pkg['features'] ?? '')) === '';
    $max = $isPromo ? $gbp : $gbp * max(0, min(100, (int) $s['pkg_pct'])) / 100;
    $val = max(0.01, (float) $s['value']);
    $need = (int) ceil(round($max / $val, 6));
    if ($isPromo) {
        // Vitrin: ya tamamı puanla ya hiç (yarım vitrin ödemesi anlamsız küçük havale doğurur)
        $bal = ec_points_balance((int) $agent['id']);
        return $bal >= $need ? [$need, $gbp, true] : [0, 0.0, false];
    }
    // Tavsiye puanı (referral.php) yalnız vitrinde kullanılır: paket ödemesinde o kısım düşülür
    $usable = ec_points_balance((int) $agent['id']) - (function_exists('ec_ref_locked') ? ec_ref_locked((int) $agent['id']) : 0);
    $pts = max(0, min($usable, (int) floor(round($max / $val, 6))));
    return [$pts, round($pts * $val, 2), false];
}

/* ---------------- Kazanç (günlük) ---------------- */

/** İlan kaliteli mi (bonus) */
function ec_points_quality(array $l): bool
{
    global $wpdb;
    $photos = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('photos') . ' WHERE listing_id = %d AND staged = 0', $l['id']));
    if ($photos < 8) {
        return false;
    }
    if (!empty($l['video_url']) || !empty($l['tour_url'])) {
        return true;
    }
    $d = (string) $wpdb->get_var($wpdb->prepare('SELECT description FROM ' . ec_table('listing_i18n') . " WHERE listing_id = %d AND lang = 'tr'", $l['id']));
    return mb_strlen(trim(wp_strip_all_tags($d))) >= 400;
}

/** Ay başı (KKTC saati) UTC olarak */
function ec_points_month_start(): string
{
    $tz = new DateTimeZone('Asia/Famagusta');
    $d = new DateTime('first day of this month 00:00', $tz);
    $d->setTimezone(new DateTimeZone('UTC'));
    return $d->format('Y-m-d H:i:s');
}

/** @return array [wallet_id => [ilan no => puan]] bu çalıştırmada kazanılanlar */
function ec_points_award(): array
{
    global $wpdb;
    $s = ec_points_settings();
    if (!$s['on']) {
        return [];
    }
    $L = ec_table('listings');
    $T = ec_table('points');
    $cut = gmdate('Y-m-d H:i:s', time() - (int) $s['days'] * DAY_IN_SECONDS);
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT l.* FROM $L l WHERE l.status = 'published' AND l.source <> 'demo' AND l.dup_of IS NULL
           AND l.created_at >= %s AND l.published_at >= %s AND l.published_at <= %s
           AND NOT EXISTS (SELECT 1 FROM $T p WHERE p.listing_id = l.id AND p.kind = 'earn')
         ORDER BY l.published_at ASC LIMIT 500",
        $s['start'], $s['start'], $cut
    ), ARRAY_A) ?: [];
    $skip = array_map('intval', array_merge((array) get_option('ec_paket_muaf', []), (array) get_option('ec_demo_agents', [])));
    $month = ec_points_month_start();
    $count = [];
    $out = [];
    foreach ($rows as $l) {
        $member = ec_agent((int) $l['agent_id']);
        if (!$member || $member['status'] !== 'active' || in_array((int) $member['id'], $skip, true)) {
            continue;
        }
        $owner = !empty($l['office_id']) ? ec_agent((int) $l['office_id']) : null;
        $wallet = $owner && $owner['status'] === 'active' ? (int) $owner['id'] : ec_points_wallet($member);
        if (in_array($wallet, $skip, true)) {
            continue;
        }
        if (!isset($count[$wallet])) {
            $count[$wallet] = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $T WHERE wallet_id = %d AND kind = 'earn' AND created_at >= %s", $wallet, $month));
        }
        if ($count[$wallet] >= (int) $s['cap']) {
            continue; // aylık sınır doldu; ilan gelecek ay sıraya girer
        }
        $xml = $l['source'] === 'xml';
        $pts = (int) ($xml ? $s['xml'] : $s['earn']);
        $f = ['member_id' => (int) $member['id'], 'listing_id' => (int) $l['id'], 'note' => '#' . $l['id'] . ' ilanı ' . (int) $s['days'] . ' gün yayında kaldı' . ($xml ? ' (XML)' : '')];
        if (!ec_points_add($wallet, $pts, 'earn', $f)) {
            continue; // aynı anda başka tarama yazdıysa (benzersiz anahtar)
        }
        $count[$wallet]++;
        $got = $pts;
        if (!$xml && (int) $s['bonus'] > 0 && ec_points_quality($l)) {
            if (ec_points_add($wallet, (int) $s['bonus'], 'bonus', ['member_id' => (int) $member['id'], 'listing_id' => (int) $l['id'], 'note' => '#' . $l['id'] . ' kaliteli ilan bonusu'])) {
                $got += (int) $s['bonus'];
            }
        }
        $out[$wallet][(int) $l['id']] = $got;
    }
    return $out;
}

/** Sonradan kopya çıkan ilanın puanını geri alır */
function ec_points_revoke_dups(): int
{
    global $wpdb;
    $T = ec_table('points');
    $L = ec_table('listings');
    $rows = $wpdb->get_results("SELECT p.listing_id, p.wallet_id, SUM(p.delta) d FROM $T p JOIN $L l ON l.id = p.listing_id
        WHERE p.kind IN ('earn','bonus') AND l.dup_of IS NOT NULL
          AND NOT EXISTS (SELECT 1 FROM $T r WHERE r.listing_id = p.listing_id AND r.kind = 'revoke')
        GROUP BY p.listing_id, p.wallet_id", ARRAY_A) ?: [];
    foreach ($rows as $r) {
        ec_points_add((int) $r['wallet_id'], -(int) $r['d'], 'revoke', ['listing_id' => (int) $r['listing_id'], 'note' => '#' . $r['listing_id'] . ' kopya ilan çıktı; puan geri alındı']);
    }
    return count($rows);
}

/** 12 aydan eski, harcanmamış puanları siler (önce kazanılan önce harcanmış sayılır) */
function ec_points_expire(): void
{
    global $wpdb;
    $s = ec_points_settings();
    $T = ec_table('points');
    $old = gmdate('Y-m-d H:i:s', time() - (int) $s['expire_days'] * DAY_IN_SECONDS);
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT wallet_id, SUM(CASE WHEN delta > 0 AND kind <> 'refund' AND created_at < %s THEN delta ELSE 0 END) old_in,
                SUM(CASE WHEN delta < 0 THEN -delta ELSE 0 END) - SUM(CASE WHEN kind = 'refund' THEN delta ELSE 0 END) used
           FROM $T GROUP BY wallet_id HAVING old_in > used", $old), ARRAY_A) ?: [];
    foreach ($rows as $r) {
        $n = min((int) $r['old_in'] - (int) $r['used'], ec_points_balance((int) $r['wallet_id']));
        if ($n > 0) {
            ec_points_add((int) $r['wallet_id'], -$n, 'expire', ['note' => '12 ay kullanılmayan puan']);
        }
    }
}

/** Kazanç bildirimi (hesap başına günde tek mesaj) */
function ec_points_notify(array $won): void
{
    foreach ($won as $wallet => $items) {
        $a = ec_agent((int) $wallet);
        if (!$a) {
            continue;
        }
        $sum = array_sum($items);
        $bal = ec_points_balance((int) $wallet);
        $panel = add_query_arg('bolum', 'paket', ec_url_section('panel', ec_member_lang((int) ($a['wp_user_id'] ?? 0))));
        $txt = '⭐ +' . $sum . ' puan: ' . count($items) . ' ilanınız ' . (int) ec_points_settings()['days'] . " gün yayında kaldı (#" . implode(', #', array_keys($items)) . ").\n"
            . 'Bakiye: ' . $bal . ' puan (≈ £' . number_format(ec_points_gbp($bal), 2, '.', '') . "). Puanla vitrin ve paket alabilirsiniz.";
        if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($a['telegram_chat_id'], ec_tg_esc($txt), [[['text' => '⭐ Puanlarım', 'url' => $panel]]]);
        }
    }
}

add_action('ec_daily', function () {
    if (!ec_points_on()) {
        return;
    }
    ec_points_revoke_dups();
    ec_points_notify(ec_points_award());
    ec_points_expire();
}, 40);

/* ---------------- Sipariş ile bağlantı ---------------- */

/** Sipariş iptal / başarısız olunca puan iadesi (durum değişikliğini yakalamak için güncelleme sorgusu dinlenir) */
add_action('ec_order_status_changed', function ($order_id, $status) {
    if (in_array($status, ['cancelled', 'failed'], true)) {
        ec_points_order_refund((int) $order_id);
    }
}, 10, 2);

/** Üyenin hareketleri */
function ec_points_history(int $wallet, int $limit = 30): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare('SELECT p.*, m.name member_name FROM ' . ec_table('points') . ' p LEFT JOIN ' . ec_table('agents') . ' m ON m.id = p.member_id WHERE p.wallet_id = %d ORDER BY p.id DESC LIMIT %d', $wallet, $limit), ARRAY_A) ?: [];
}

/** Ofis: danışman başına katkı (son 12 ay) */
function ec_points_contrib(int $wallet): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare('SELECT p.member_id, m.name, SUM(p.delta) pts, COUNT(DISTINCT p.listing_id) n FROM ' . ec_table('points') . ' p LEFT JOIN ' . ec_table('agents') . " m ON m.id = p.member_id
        WHERE p.wallet_id = %d AND p.kind IN ('earn','bonus','revoke') AND p.created_at >= %s GROUP BY p.member_id, m.name ORDER BY pts DESC", $wallet, gmdate('Y-m-d H:i:s', time() - YEAR_IN_SECONDS)), ARRAY_A) ?: [];
}

/* ---------------- REST: /me/points ---------------- */

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/me/points', [
        'methods' => 'GET',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            $a = ec_rest_agent($r);
            if (!$a) {
                return new WP_Error('ec_no_agent', 'Üye hesabı gerekli', ['status' => 400]);
            }
            $w = ec_points_wallet($a);
            $bal = ec_points_balance($w);
            return ['on' => ec_points_on(), 'wallet_id' => $w, 'can_spend' => ec_points_can_spend($a), 'gift' => ec_points_gift_balance($a), 'balance' => $bal, 'value_gbp' => ec_points_gbp($bal),
                'history' => array_map(fn($h) => ['delta' => (int) $h['delta'], 'kind' => $h['kind'], 'note' => $h['note'], 'listing_id' => $h['listing_id'] ? (int) $h['listing_id'] : null, 'member' => $h['member_name'], 'at' => $h['created_at']], ec_points_history($w))];
        },
    ]);
});

/* ---------------- Kullanım şartlarına puan maddesi (5 dil) ---------------- */

add_filter('ec_legal_docs', function (array $docs): array {
    if (empty($docs['terms']['html'])) {
        return $docs;
    }
    $t = [
        'tr' => '<h3>6a. İlan puanı</h3><p>Üyeler, yayına aldıkları ilan en az 14 gün yayında kaldığında ilan puanı kazanabilir. Puan miktarı, kaliteli ilan bonusu ve aylık sınır sitede duyurulur ve {brand} tarafından değiştirilebilir. Ofis ekibindeki danışmanların ofise ait ilanlarından kazanılan puan ofisin hesabına yazılır ve yalnızca ofis tarafından kullanılır. {brand}’ın bir danışmana kişisel olarak verdiği hediye puanlar ise danışmanın kendi hesabına yazılır ve danışman tarafından kullanılır. Puan; vitrin hizmetlerinde tamamen, paketlerde sitede belirtilen orana kadar ödeme yerine kullanılabilir. Puanın nakit karşılığı yoktur; paraya çevrilemez, başka hesaba devredilemez. Kazanıldığı tarihten itibaren 12 ay içinde kullanılmayan puan silinir. İptal edilen ya da başarısız olan siparişte kullanılan puan hesaba iade edilir; puanla ödenen kısım nakit olarak iade edilmez. Kopya, sahte ya da kurallara aykırı ilanla kazanılan puan geri alınır; kötüye kullanımda puan hesabı kapatılabilir. {brand} puan programını önceden duyurarak değiştirebilir ya da sona erdirebilir.</p>',
        'en' => '<h3>6a. Listing points</h3><p>Members may earn listing points when a listing they publish stays live for at least 14 days. The number of points, the quality bonus and the monthly limit are shown on the site and may be changed by {brand}. Points earned from office-owned listings of agents in an office team are credited to the office account and can only be used by the office. Gift points that {brand} gives to an agent personally are credited to the agent’s own account and can be used by the agent. Points can replace payment in full for showcase (promotion) services and, for packages, up to the share stated on the site. Points have no cash value, cannot be exchanged for money and cannot be transferred to another account. Points not used within 12 months of being earned expire. Points used on a cancelled or failed order are returned to the account; the part paid with points is not refunded in cash. Points earned with duplicate, fake or non-compliant listings are withdrawn, and the points account may be closed in case of abuse. {brand} may change or end the points programme with prior notice.</p>',
        'ru' => '<h3>6а. Баллы за объявления</h3><p>Участники могут получать баллы, когда опубликованное ими объявление находится на сайте не менее 14 дней. Количество баллов, бонус за качество и месячный лимит указаны на сайте и могут быть изменены {brand}. Баллы за объявления агентства, размещённые агентами из его команды, начисляются на счёт агентства и используются только агентством. Подарочные баллы, которые {brand} лично начисляет агенту, поступают на его собственный счёт, и агент использует их сам. Баллами можно полностью оплатить услуги продвижения, а пакеты — в пределах доли, указанной на сайте. Баллы не имеют денежной стоимости, не обмениваются на деньги и не передаются на другой счёт. Баллы, не использованные в течение 12 месяцев с даты начисления, сгорают. Баллы, списанные за отменённый или неуспешный заказ, возвращаются на счёт; часть, оплаченная баллами, деньгами не возвращается. Баллы, полученные за дубликаты, фиктивные или нарушающие правила объявления, списываются; при злоупотреблении счёт баллов может быть закрыт. {brand} может изменить или завершить программу баллов, заранее уведомив об этом.</p>',
        'de' => '<h3>6a. Inseratspunkte</h3><p>Mitglieder können Inseratspunkte sammeln, wenn ein von ihnen veröffentlichtes Inserat mindestens 14 Tage online bleibt. Punktzahl, Qualitätsbonus und Monatsgrenze werden auf der Website angegeben und können von {brand} geändert werden. Punkte aus büroeigenen Inseraten von Maklern eines Büroteams werden dem Bürokonto gutgeschrieben und können nur vom Büro eingelöst werden. Geschenkpunkte, die {brand} einem Makler persönlich gewährt, werden seinem eigenen Konto gutgeschrieben und können von ihm selbst eingelöst werden. Punkte können Showcase-Leistungen vollständig und Pakete bis zu dem auf der Website genannten Anteil bezahlen. Punkte haben keinen Geldwert, können nicht ausgezahlt und nicht auf ein anderes Konto übertragen werden. Punkte, die nicht innerhalb von 12 Monaten nach Gutschrift eingelöst werden, verfallen. Für eine stornierte oder fehlgeschlagene Bestellung eingesetzte Punkte werden dem Konto zurückgebucht; der mit Punkten bezahlte Teil wird nicht in Geld erstattet. Mit doppelten, gefälschten oder regelwidrigen Inseraten erzielte Punkte werden zurückgenommen; bei Missbrauch kann das Punktekonto geschlossen werden. {brand} kann das Punkteprogramm nach vorheriger Ankündigung ändern oder beenden.</p>',
        'ar' => '<h3>6أ. نقاط الإعلانات</h3><p>يمكن للأعضاء كسب نقاط عندما يبقى الإعلان الذي ينشرونه منشوراً 14 يوماً على الأقل. يُعلن عدد النقاط ومكافأة الجودة والحد الشهري على الموقع، ويحق لـ {brand} تعديلها. النقاط المكتسبة من إعلانات المكتب التي ينشرها وكلاء فريقه تُضاف إلى حساب المكتب ولا يستخدمها إلا المكتب. أما نقاط الهدية التي تمنحها {brand} لوسيط بشكل شخصي فتُضاف إلى حسابه الخاص ويستخدمها بنفسه. يمكن استخدام النقاط لدفع خدمات الإبراز كاملةً، وللباقات حتى النسبة المحددة على الموقع. ليس للنقاط قيمة نقدية، ولا تُستبدل بالمال، ولا تُنقل إلى حساب آخر. تنتهي صلاحية النقاط غير المستخدمة خلال 12 شهراً من تاريخ كسبها. تُعاد النقاط المستخدمة في طلب ملغى أو فاشل إلى الحساب، ولا يُسترد الجزء المدفوع بالنقاط نقداً. تُسحب النقاط المكتسبة من إعلانات مكررة أو وهمية أو مخالفة للقواعد، وقد يُغلق حساب النقاط عند إساءة الاستخدام. يجوز لـ {brand} تعديل برنامج النقاط أو إنهاؤه بعد إشعار مسبق.</p>',
    ];
    foreach ($t as $l => $html) {
        if (!empty($docs['terms']['html'][$l]) && !str_contains($docs['terms']['html'][$l], 'ec-pts')) {
            $docs['terms']['html'][$l] = preg_replace('/<h2>7\./u', str_replace('<h3>', '<h3 id="ec-pts">', $html) . "\n\n<h2>7.", $docs['terms']['html'][$l], 1);
        }
    }
    return $docs;
});

/* ---------------- Yönetim: Emlak → Puanlar ---------------- */

function ec_points_kind_name(string $k): string
{
    return ['earn' => 'İlan', 'bonus' => 'Kalite bonusu', 'revoke' => 'Geri alındı', 'spend' => 'Harcandı', 'refund' => 'İade', 'admin' => 'Yönetici', 'expire' => 'Süresi doldu', 'referral' => 'Tavsiye'][$k] ?? $k;
}

/** Yönetici düzeltmesi (ekran ve Telegram ortak) */
function ec_points_admin_adjust(int $wallet, int $delta, string $note, int $by = 0): bool
{
    $a = ec_agent($wallet);
    if (!$a || !$delta || trim($note) === '') {
        return false;
    }
    if ($delta < 0) {
        $delta = -min(-$delta, max(0, ec_points_balance($wallet))); // bakiye eksiye düşmez
        if (!$delta) {
            return false;
        }
    }
    ec_points_add($wallet, $delta, 'admin', ['note' => $note, 'by_user' => $by ?: get_current_user_id()]);
    $bal = ec_points_balance($wallet);
    $own = ec_points_wallet($a) !== (int) $a['id'] ? ' Bu puanlar size özeldir (ofis hesabından ayrı); Panelim → Paketim\'de vitrin ve paket ödemesinde kullanabilirsiniz.' : '';
    $msg = ($delta > 0 ? '⭐ Hesabınıza ' . $delta . ' puan eklendi' : '⭐ Hesabınızdan ' . (-$delta) . ' puan düşüldü') . ' (' . $note . ').' . $own . "\nBakiye: " . $bal . ' puan (≈ £' . number_format(ec_points_gbp($bal), 2, '.', '') . ').';
    if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($a['telegram_chat_id'], ec_tg_esc($msg));
    }
    ec_notify_member($a, 'Puan hareketi', $msg);
    return true;
}

add_action('admin_menu', function () {
    add_submenu_page('ec-listings', 'Puanlar', 'Puanlar', 'manage_options', 'ec-points', 'ec_admin_points');
}, 30);

function ec_admin_points(): void
{
    global $wpdb;
    $s = ec_points_settings();
    $T = ec_table('points');
    $A = ec_table('agents');
    $uye = (int) ($_GET['uye'] ?? 0);
    $ara = sanitize_text_field(wp_unslash($_GET['ara'] ?? ''));
    echo '<div class="wrap"><h1>İlan puanları</h1>';
    ec_admin_notice();
    echo '<p>Üyeler, ilanları <b>' . (int) $s['days'] . ' gün</b> yayında kalınca puan kazanır (ilan başına ' . (int) $s['earn'] . ', kaliteli ilana +' . (int) $s['bonus'] . ', XML ile gelen ' . (int) $s['xml'] . '; ayda en çok ' . (int) $s['cap'] . ' ilan). 1 puan = £' . number_format((float) $s['value'], 2) . '. Vitrin tamamen, paketler en fazla %' . (int) $s['pkg_pct'] . ' puanla ödenir. Ofis ekibinin ofise ait ilanlarından gelen puan ofisin hesabına yazılır. Kullanılmayan puan ' . round((int) $s['expire_days'] / 30) . ' ay sonra silinir. Sistem başlangıcı: ' . esc_html(get_date_from_gmt($s['start'], 'd.m.Y H:i')) . ' (öncesindeki ilanlar puan almaz). Tarama her gün yapılır.</p>';

    if ($uye && ($a = ec_agent($uye))) {
        $bal = ec_points_balance($uye);
        echo '<h2>' . esc_html($a['name']) . ' — ' . $bal . ' puan (≈ £' . number_format(ec_points_gbp($bal), 2) . ')</h2><p><a href="' . esc_url(admin_url('admin.php?page=ec-points')) . '">← Tüm hesaplar</a></p>';
        echo '<h3>Puan ekle / düş</h3>' . ec_admin_form('ec_points_adjust', '<input type="hidden" name="uye" value="' . $uye . '"><input type="number" name="delta" step="1" style="width:170px" placeholder="ör. 50 ya da -20" required> <input name="note" class="regular-text" placeholder="Gerekçe (üyeye de gösterilir)" required maxlength="200">', 'Uygula');
        if ($c = ec_points_contrib($uye)) {
            echo '<h3>Danışman katkısı (son 12 ay)</h3><table class="widefat striped" style="max-width:600px"><thead><tr><th>Danışman</th><th>İlan</th><th>Puan</th></tr></thead><tbody>';
            foreach ($c as $r) {
                echo '<tr><td>' . esc_html((string) ($r['name'] ?: '#' . $r['member_id'])) . '</td><td>' . (int) $r['n'] . '</td><td>' . (int) $r['pts'] . '</td></tr>';
            }
            echo '</tbody></table>';
        }
        echo '<h3>Hareketler</h3><table class="widefat striped"><thead><tr><th>Tarih</th><th>Tür</th><th>Puan</th><th>Açıklama</th><th>Danışman</th></tr></thead><tbody>';
        foreach (ec_points_history($uye, 300) as $h) {
            echo '<tr><td>' . esc_html(get_date_from_gmt($h['created_at'], 'd.m.Y H:i')) . '</td><td>' . esc_html(ec_points_kind_name($h['kind'])) . '</td><td><b style="color:' . ((int) $h['delta'] > 0 ? '#1a7f37' : '#b32d2e') . '">' . ((int) $h['delta'] > 0 ? '+' : '') . (int) $h['delta'] . '</b></td><td>' . esc_html((string) $h['note']) . '</td><td>' . esc_html((string) $h['member_name']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
        return;
    }

    echo '<form method="get" style="margin:10px 0"><input type="hidden" name="page" value="ec-points"><input name="ara" value="' . esc_attr($ara) . '" class="regular-text" placeholder="Üye adı, e-posta ya da no"> <button class="button">Bul</button></form>';
    if ($ara !== '') {
        $like = '%' . $wpdb->esc_like($ara) . '%';
        $rows = $wpdb->get_results($wpdb->prepare("SELECT a.id, a.name, a.kind, COALESCE(SUM(p.delta),0) bal, MAX(p.created_at) last FROM $A a LEFT JOIN $T p ON p.wallet_id = a.id WHERE a.name LIKE %s OR a.email LIKE %s OR a.id = %d GROUP BY a.id, a.name, a.kind ORDER BY a.name LIMIT 50", $like, $like, (int) $ara), ARRAY_A);
    } else {
        $rows = $wpdb->get_results("SELECT a.id, a.name, a.kind, SUM(p.delta) bal, MAX(p.created_at) last FROM $T p JOIN $A a ON a.id = p.wallet_id GROUP BY a.id, a.name, a.kind ORDER BY bal DESC LIMIT 200", ARRAY_A);
    }
    $kinds = ec_member_kinds();
    echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Üye</th><th>Tür</th><th>Bakiye</th><th>≈ £</th><th>Son hareket</th><th></th></tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="6">' . ($ara !== '' ? 'Üye bulunamadı.' : 'Henüz puan hareketi yok. İlk puanlar, sistem açıldıktan sonra yayına giren ilanlar ' . (int) $s['days'] . ' günü doldurunca verilir. Bir üyeye elle puan vermek için yukarıdan arayın.') . '</td></tr>';
    }
    foreach ($rows as $r) {
        echo '<tr><td>' . esc_html($r['name']) . ' <small>#' . (int) $r['id'] . '</small></td><td>' . esc_html($kinds[$r['kind']]['name']['tr'] ?? $r['kind']) . '</td><td><b>' . (int) $r['bal'] . '</b></td><td>' . number_format(ec_points_gbp((int) $r['bal']), 2) . '</td><td>' . ($r['last'] ? esc_html(get_date_from_gmt($r['last'], 'd.m.Y')) : '—') . '</td><td><a class="button" href="' . esc_url(admin_url('admin.php?page=ec-points&uye=' . (int) $r['id'])) . '">Aç / düzenle</a></td></tr>';
    }
    echo '</tbody></table>';

    if (function_exists('ec_ref_admin_section')) {
        ec_ref_admin_section();
    }
    echo '<h2>Ayarlar</h2>' . ec_admin_form('ec_points_save', '<table class="form-table">'
        . '<tr><th>Puan sistemi</th><td><label><input type="checkbox" name="on" value="1"' . checked((int) $s['on'], 1, false) . '> Açık</label><p class="description">Kapatınca yeni puan verilmez ve puanla ödeme gizlenir; mevcut bakiyeler korunur.</p></td></tr>'
        . '<tr><th>İlan başına puan</th><td><input type="number" min="0" name="earn" value="' . (int) $s['earn'] . '" style="width:80px"> · kalite bonusu <input type="number" min="0" name="bonus" value="' . (int) $s['bonus'] . '" style="width:80px"> · XML ilan <input type="number" min="0" name="xml" value="' . (int) $s['xml'] . '" style="width:80px"><p class="description">Kalite: en az 8 fotoğraf ve video/360° ya da en az 400 karakter açıklama.</p></td></tr>'
        . '<tr><th>Yayında kalma şartı</th><td><input type="number" min="1" name="days" value="' . (int) $s['days'] . '" style="width:80px"> gün</td></tr>'
        . '<tr><th>Aylık sınır</th><td><input type="number" min="0" name="cap" value="' . (int) $s['cap'] . '" style="width:80px"> ilan / hesap</td></tr>'
        . '<tr><th>1 puanın değeri</th><td>£ <input type="number" min="0.01" step="0.01" name="value" value="' . esc_attr((string) $s['value']) . '" style="width:90px"></td></tr>'
        . '<tr><th>Pakette puanla ödeme</th><td>en fazla % <input type="number" min="0" max="100" name="pkg_pct" value="' . (int) $s['pkg_pct'] . '" style="width:80px"> (vitrin her zaman tamamen)</td></tr>'
        . '<tr><th>Puan ömrü</th><td><input type="number" min="30" name="expire_days" value="' . (int) $s['expire_days'] . '" style="width:90px"> gün</td></tr>'
        . '</table>') . '</div>';
}

add_action('admin_post_ec_points_save', function () {
    $p = ec_admin_check('ec_points_save');
    $s = ec_points_settings();
    foreach (['earn', 'bonus', 'xml', 'days', 'cap', 'pkg_pct', 'expire_days'] as $k) {
        $s[$k] = max(0, (int) ($p[$k] ?? $s[$k]));
    }
    $s['days'] = max(1, $s['days']);
    $s['pkg_pct'] = min(100, $s['pkg_pct']);
    $s['expire_days'] = max(30, $s['expire_days']);
    $s['value'] = max(0.01, round((float) ($p['value'] ?? $s['value']), 2));
    $s['on'] = empty($p['on']) ? 0 : 1;
    update_option('ec_puan', $s, false);
    ec_admin_back('ec-points', 'Puan ayarları kaydedildi.');
});

add_action('admin_post_ec_points_adjust', function () {
    $p = ec_admin_check('ec_points_adjust');
    $uye = (int) ($p['uye'] ?? 0);
    $ok = ec_points_admin_adjust($uye, (int) ($p['delta'] ?? 0), sanitize_text_field((string) ($p['note'] ?? '')));
    set_transient('ec_admin_msg_' . get_current_user_id(), $ok ? 'Puan hareketi kaydedildi; üyeye bildirildi.' : 'Uygulanmadı (puan ve gerekçe gerekli; bakiye eksiye düşemez).', 60);
    wp_safe_redirect(admin_url('admin.php?page=ec-points&uye=' . $uye));
    exit;
});

/* ---------------- Telegram yönetici: /puan ---------------- */

add_filter('ec_tga_command_extra', function ($done, string $chat, string $cmd, string $arg) {
    if ($done || $cmd !== '/puan') {
        return $done;
    }
    global $wpdb;
    if (!preg_match('/^#?(\d+)\s*(?:([+-]\d+)\s+(.+))?$/u', trim($arg), $m)) {
        if (mb_strlen(trim($arg)) >= 2) {
            $like = '%' . $wpdb->esc_like(trim($arg)) . '%';
            $rows = $wpdb->get_results($wpdb->prepare('SELECT id, name FROM ' . ec_table('agents') . ' WHERE name LIKE %s OR email LIKE %s ORDER BY id DESC LIMIT 10', $like, $like), ARRAY_A);
            $lines = array_map(fn($r) => '#' . $r['id'] . ' ' . ec_tg_esc($r['name']) . ' — ' . ec_points_balance((int) $r['id']) . ' puan', $rows);
            ec_tg_send($chat, $lines ? "<b>Bulunan üyeler</b>\n" . implode("\n", $lines) . "\n\nAyrıntı: <i>/puan 12</i>" : 'Üye bulunamadı.');
            return true;
        }
        ec_tg_send($chat, "Kullanım:\n<i>/puan 12</i> – bakiye ve son hareketler\n<i>/puan 12 +50 kampanya hediyesi</i> – puan ekle\n<i>/puan 12 -20 kopya ilan</i> – puan düş\n<i>/puan ad</i> – üye ara");
        return true;
    }
    $id = (int) $m[1];
    $a = ec_agent($id);
    if (!$a) {
        ec_tg_send($chat, 'Üye bulunamadı.');
        return true;
    }
    if (!empty($m[2])) {
        $ok = ec_points_admin_adjust($id, (int) $m[2], trim($m[3]), 0);
        if (!$ok) {
            ec_tg_send($chat, 'Uygulanmadı (bakiye eksiye düşemez).');
            return true;
        }
    }
    $bal = ec_points_balance($id);
    $lines = array_map(fn($h) => wp_date('d.m', strtotime($h['created_at'] . ' UTC')) . ' ' . ((int) $h['delta'] > 0 ? '+' : '') . (int) $h['delta'] . ' ' . ec_tg_esc((string) $h['note']), ec_points_history($id, 8));
    ec_tg_send($chat, '⭐ <b>' . ec_tg_esc($a['name']) . '</b> #' . $id . "\nBakiye: <b>" . $bal . '</b> puan (≈ £' . number_format(ec_points_gbp($bal), 2) . ")\n\n" . ($lines ? implode("\n", $lines) : 'Hareket yok.'), [[['text' => 'Yönetim ekranında aç', 'url' => admin_url('admin.php?page=ec-points&uye=' . $id)]]]);
    return true;
}, 10, 4);
