<?php
/**
 * Ev sahibine ücretsiz kiralık ilan (1.45.0, kullanıcı kararı 09.12.2026)
 * - Yalnız bireysel mülk sahibi (agents.kind = 'sahibi'), yalnız kiralık ve günlük kiralık (mode rent|daily).
 * - Aynı anda en çok EC_FREE_RENT_MAX (2) ilan; her biri EC_FREE_RENT_DAYS (180) gün yayında.
 * - Süre bitince ilan pasife alınır (silinmez); ev sahibi yeniden yayına alabilir (yer varsa yine ücretsiz).
 * - Satılık ilan için Tek İlan paketi gerekir (değişmedi). Kampanya kapatma: seçenek ec_free_rent_on = 0
 *   (yalnız yeni ücretsiz ilanlar durur; yayındakiler süresini doldurur).
 * Kayıt: seçenek ec_free_rent [ilan_no => ['a' => üye, 't' => başlangıç zaman damgası]]
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('EC_FREE_RENT_MAX')) {
    define('EC_FREE_RENT_MAX', 2);
}
if (!defined('EC_FREE_RENT_DAYS')) {
    define('EC_FREE_RENT_DAYS', 180);
}

function ec_free_rent_on(): bool
{
    return (bool) get_option('ec_free_rent_on', 1);
}

function ec_free_rent_map(): array
{
    return (array) get_option('ec_free_rent', []);
}

function ec_free_rent_save(array $m): void
{
    update_option('ec_free_rent', $m, false);
}

function ec_free_rent_mode_ok(string $mode): bool
{
    return in_array($mode, ['rent', 'daily'], true);
}

/** Bu ilan ücretsiz kiralık hakkıyla yayında olabilir mi (kayıtlı, süresi dolmamış, hâlâ kiralık)? */
function ec_free_rent_covers(int $lid, string $mode = ''): bool
{
    $e = ec_free_rent_map()[$lid] ?? null;
    if (!$e || (int) $e['t'] + EC_FREE_RENT_DAYS * DAY_IN_SECONDS < time()) {
        return false;
    }
    if ($mode === '') {
        $row = ec_listing_row($lid);
        $mode = (string) ($row['mode'] ?? '');
    }
    return ec_free_rent_mode_ok($mode);
}

/** Üyenin şu an yayında / onayda olan ücretsiz kiralık ilan sayısı */
function ec_free_rent_live(int $aid, int $except = 0): array
{
    global $wpdb;
    $ids = [];
    foreach (ec_free_rent_map() as $lid => $e) {
        if ((int) $e['a'] === $aid && (int) $lid !== $except && (int) $e['t'] + EC_FREE_RENT_DAYS * DAY_IN_SECONDS >= time()) {
            $ids[] = (int) $lid;
        }
    }
    if (!$ids) {
        return [];
    }
    $in = implode(',', $ids);
    return array_map('intval', $wpdb->get_col('SELECT id FROM ' . ec_table('listings') . " WHERE id IN ($in) AND status IN ('published','pending','mls')") ?: []);
}

/** Ücretsiz hak kullanılabilir mi? (kayıtlı ilan ya da boş yer) */
function ec_free_rent_ok(?array $agent, string $mode, int $lid = 0): bool
{
    if (!$agent || ($agent['kind'] ?? '') !== 'sahibi' || !ec_free_rent_mode_ok($mode)) {
        return false;
    }
    // Kayıtlı ilan (süresi dolmamış) kampanya kapansa da kapsanır; yine de aynı anda en çok 2 ücretsiz ilan yayında olabilir
    if (!($lid && ec_free_rent_covers($lid, $mode)) && !ec_free_rent_on()) {
        return false;
    }
    return count(ec_free_rent_live((int) $agent['id'], $lid)) < EC_FREE_RENT_MAX;
}

/** Yayına çıkan ilanı ücretsiz hakka yaz. @return bool yazıldı mı */
function ec_free_rent_record(?array $agent, int $lid): bool
{
    $row = ec_listing_row($lid);
    if (!$row || !ec_free_rent_ok($agent, (string) $row['mode'], $lid)) {
        return false;
    }
    $m = ec_free_rent_map();
    if (empty($m[$lid]) || (int) $m[$lid]['t'] + EC_FREE_RENT_DAYS * DAY_IN_SECONDS < time()) {
        $m[$lid] = ['a' => (int) $agent['id'], 't' => time()];
        ec_free_rent_save($m);
    }
    return true;
}

/** Üyenin durum özeti (panel için) */
function ec_free_rent_state(?array $agent): ?array
{
    if (!$agent || ($agent['kind'] ?? '') !== 'sahibi') {
        return null;
    }
    $live = ec_free_rent_live((int) $agent['id']);
    $m = ec_free_rent_map();
    $items = [];
    foreach ($live as $lid) {
        $items[] = ['id' => $lid, 'ends' => wp_date('d.m.Y', (int) $m[$lid]['t'] + EC_FREE_RENT_DAYS * DAY_IN_SECONDS)];
    }
    return ['on' => ec_free_rent_on(), 'max' => EC_FREE_RENT_MAX, 'days' => EC_FREE_RENT_DAYS, 'used' => count($live), 'left' => max(0, EC_FREE_RENT_MAX - count($live)), 'items' => $items];
}

/** Günlük: süresi dolan ya da satılığa çevrilen ücretsiz ilanı pasife al (silinmez) */
function ec_free_rent_expire(): void
{
    $m = ec_free_rent_map();
    if (!$m) {
        return;
    }
    $changed = false;
    foreach ($m as $lid => $e) {
        $row = ec_listing_row((int) $lid);
        if (!$row) {
            unset($m[$lid]);
            $changed = true;
            continue;
        }
        $expired = (int) $e['t'] + EC_FREE_RENT_DAYS * DAY_IN_SECONDS < time();
        $sale = !ec_free_rent_mode_ok((string) $row['mode']);
        if (!$expired && !$sale) {
            continue;
        }
        unset($m[$lid]);
        $changed = true;
        if (!in_array($row['status'], ['published', 'pending', 'mls'], true)) {
            continue;
        }
        $a = ec_agent((int) $row['agent_id']);
        if (!$a || ec_package_exempt($a) || ec_subscription_for((int) $a['id'], 'listing', (int) $lid)) {
            continue; // paketle kapsanıyor
        }
        if (is_wp_error(ec_listing_update((int) $lid, ['status' => 'passive']))) {
            continue;
        }
        $lang = function_exists('ec_member_lang') && !empty($a['wp_user_id']) ? ec_member_lang((int) $a['wp_user_id']) : 'tr';
        $panel = ec_url_section('panel', $lang);
        $msg = $sale
            ? sprintf(ec_free_rent_t('sale', $lang), $lid)
            : sprintf(ec_free_rent_t('expired', $lang), $lid, EC_FREE_RENT_DAYS);
        $msg .= ' ' . $panel;
        ec_notify_member($a, ec_free_rent_t('subject', $lang), $msg);
        if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($a['telegram_chat_id'], '⏸ ' . $msg);
        }
    }
    if ($changed) {
        ec_free_rent_save($m);
    }
}
add_action('ec_daily', 'ec_free_rent_expire', 32);

function ec_free_rent_t(string $k, string $lang = 'tr'): string
{
    $t = [
        'subject' => ['tr' => 'Ücretsiz kiralık ilanınızın süresi doldu', 'en' => 'Your free rental listing has ended', 'ru' => 'Срок бесплатного объявления об аренде истёк', 'de' => 'Ihr kostenloses Mietinserat ist abgelaufen', 'ar' => 'انتهت مدة إعلان الإيجار المجاني'],
        'expired' => [
            'tr' => '#%1$d nolu kiralık ilanınızın %2$d günlük ücretsiz yayın süresi doldu ve ilan pasife alındı (silinmedi). Ev hâlâ kiralıksa Panelim → İlanlarım bölümünden yeniden yayına alabilirsiniz; yine ücretsizdir.',
            'en' => 'The %2$d-day free period of your rental listing #%1$d has ended and it has been set to passive (not deleted). If the property is still for rent, republish it under My panel → Listings; it is free again.',
            'ru' => 'Бесплатный срок (%2$d дней) объявления об аренде №%1$d истёк, объявление снято с публикации (не удалено). Если объект ещё сдаётся, опубликуйте его снова в Кабинет → Объявления — снова бесплатно.',
            'de' => 'Die %2$d-tägige kostenlose Laufzeit Ihres Mietinserats Nr. %1$d ist abgelaufen; es wurde deaktiviert (nicht gelöscht). Ist die Immobilie noch zu vermieten, veröffentlichen Sie es unter Mein Bereich → Inserate erneut – wieder kostenlos.',
            'ar' => 'انتهت فترة النشر المجاني (%2$d يوماً) لإعلان الإيجار رقم %1$d وتم إيقافه (لم يُحذف). إذا كان العقار ما زال للإيجار فأعد نشره من لوحتي ← إعلاناتي، مجاناً مرة أخرى.',
        ],
        'sale' => [
            'tr' => '#%1$d nolu ilanınız satılığa çevrildiği için ücretsiz kiralık hakkı kapsamından çıktı ve pasife alındı (silinmedi). Satılık ilan için Panelim → Paketim bölümünden Tek İlan alabilirsiniz.',
            'en' => 'Listing #%1$d was changed to “for sale”, so it is no longer covered by the free rental offer and has been set to passive (not deleted). Get a Single Listing under My panel → Package to publish it for sale.',
            'ru' => 'Объявление №%1$d переведено в «продажу», поэтому бесплатное размещение для аренды больше не действует; объявление снято (не удалено). Для продажи оформите «Одно объявление» в Кабинет → Пакет.',
            'de' => 'Inserat Nr. %1$d wurde auf „Verkauf“ umgestellt und fällt daher nicht mehr unter das kostenlose Mietangebot; es wurde deaktiviert (nicht gelöscht). Für den Verkauf buchen Sie unter Mein Bereich → Paket ein Einzelinserat.',
            'ar' => 'تم تحويل الإعلان رقم %1$d إلى «للبيع» لذا لم يعد مشمولاً بعرض الإيجار المجاني وتم إيقافه (لم يُحذف). للبيع احصل على «إعلان واحد» من لوحتي ← الباقة.',
        ],
        'full' => [
            'tr' => 'Kiralık ve günlük kiralık ilanlarınızdan aynı anda %1$d tanesi ücretsiz yayında kalabilir ve bu hakkınız dolu. Birini yayından kaldırırsanız yer açılır ya da ek ilan için Tek İlan alabilirsiniz.',
            'en' => 'Up to %1$d rental or holiday-rental listings can be live for free at the same time, and that limit is reached. Take one offline to free a slot, or get a Single Listing for an extra one.',
            'ru' => 'Бесплатно одновременно можно публиковать до %1$d объявлений об аренде (долгосрочной или посуточной), и лимит исчерпан. Снимите одно объявление или оформите «Одно объявление» для дополнительного.',
            'de' => 'Bis zu %1$d Miet- oder Ferienmietinserate können gleichzeitig kostenlos online sein, und dieses Limit ist erreicht. Nehmen Sie eines offline oder buchen Sie ein Einzelinserat für ein weiteres.',
            'ar' => 'يمكن نشر ما يصل إلى %1$d من إعلانات الإيجار (الطويل أو اليومي) مجاناً في الوقت نفسه، وقد بلغت الحد. أوقف أحدها لتفريغ مكان أو احصل على «إعلان واحد» لإعلان إضافي.',
        ],
        'note' => [
            'tr' => 'Kiralık ve günlük kiralık ilanlarınızdan aynı anda %1$d tanesi %2$d gün ücretsizdir; satılık ilan için paket gerekir.',
            'en' => 'Up to %1$d rental or holiday-rental listings are free for %2$d days at a time; listings for sale need a package.',
            'ru' => 'До %1$d объявлений об аренде (долгосрочной или посуточной) одновременно бесплатны на %2$d дней; для продажи нужен пакет.',
            'de' => 'Bis zu %1$d Miet- oder Ferienmietinserate sind gleichzeitig %2$d Tage kostenlos; Verkaufsinserate brauchen ein Paket.',
            'ar' => 'حتى %1$d من إعلانات الإيجار (الطويل أو اليومي) مجانية في الوقت نفسه لمدة %2$d يوماً؛ إعلانات البيع تحتاج إلى باقة.',
        ],
    ];
    return $t[$k][$lang] ?? $t[$k]['tr'];
}
