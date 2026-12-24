<?php
/**
 * Mülk Yönetimi (1.36): ev sahibi, yatırımcı ve emlakçının tüm mülklerini tek ekrandan takibi.
 * CRM Pro / Premium'dan AYRI bir hizmettir: 5 mülke kadar ücretsiz, fazlası 'pm' özellikli paketle
 * (paket kotası = mülk sınırı; kota 0 = sınırsız). Paket bitince veriler silinmez; sınırın üstündeyse
 * hesap salt okunur olur (görüntüleme, dışa aktarma ve arşivleme serbest).
 *
 * Tablolar: pm_props (mülk), pm_leases (kiracı + sözleşme), pm_charges (kira / aidat / fatura tahsilatları),
 * pm_expenses (gider), pm_people (sahip, temizlikçi, tamirci), pm_tasks (temizlik / tamir / kontrol),
 * pm_checks (giriş-çıkış tutanağı), pm_files (fotoğraf ve belgeler, web kökü dışında).
 * Günlük kiralık mülkler mevcut units/bookings tablolarını kullanır (iCal içe/dışa aktarma ortak).
 * Ekran: tema assets/js/pm.js (Panelim → Mülk Yönetimi). Zamanlanmış işler: pm-cron.php. Bağlantı sayfaları: pm-pages.php.
 */
if (!defined('ABSPATH')) {
    exit;
}

const EC_PM_KINDS = ['long', 'daily', 'empty', 'own'];
const EC_PM_CHARGE_KINDS = ['rent', 'aidat', 'elec', 'water', 'net', 'gas', 'tax', 'other'];
const EC_PM_EXP_CATS = ['repair', 'clean', 'furniture', 'paint', 'bills', 'aidat', 'tax', 'insurance', 'commission', 'other'];
const EC_PM_ROLES = ['owner', 'cleaner', 'repair'];

/* ================= Hesap, sınır, paket ================= */

/** Ücretsiz mülk sayısı */
function ec_pm_free(): int
{
    return (int) apply_filters('ec_pm_free', (int) get_option('ec_pm_free', 5));
}

/** Hesabın mülk sınırı (PHP_INT_MAX = sınırsız) */
function ec_pm_limit(array $agent): int
{
    if (function_exists('ec_package_exempt') && ec_package_exempt($agent)) {
        return PHP_INT_MAX;
    }
    $lim = ec_pm_free();
    foreach (function_exists('ec_subscriptions_active') ? ec_subscriptions_active((int) $agent['id']) : [] as $s) {
        if (!in_array('pm', explode(',', (string) $s['features']), true)) {
            continue;
        }
        if ((int) $s['quota'] === 0) {
            return PHP_INT_MAX;
        }
        $lim = max($lim, (int) $s['quota']);
    }
    return (int) apply_filters('ec_pm_limit', $lim, $agent);
}

function ec_pm_count(int $account_id): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_props') . ' WHERE account_id = %d AND archived = 0', $account_id));
}

/** Etkin 'pm' aboneliği (bitiş tarihi göstermek için) */
function ec_pm_subscription(array $agent): ?array
{
    foreach (function_exists('ec_subscriptions_active') ? ec_subscriptions_active((int) $agent['id']) : [] as $s) {
        if (in_array('pm', explode(',', (string) $s['features']), true)) {
            return $s;
        }
    }
    return null;
}

/** Yazma izni: sınırın üstündeki hesap salt okunur (arşivleme ve silme hariç) */
function ec_pm_can_write(array $agent, bool $adding = false)
{
    $lim = ec_pm_limit($agent);
    $n = ec_pm_count((int) $agent['id']);
    if ($n > $lim || ($adding && $n >= $lim)) {
        $lang = ec_pm_lang($agent);
        return new WP_Error('ec_pm_limit', ec_pm_t($adding && $n < $lim + 1 && $n === $lim ? 'limit_add' : 'limit_over', $lang, $lim === PHP_INT_MAX ? '∞' : $lim), [
            'status' => 402, 'panel' => add_query_arg('bolum', 'mulk', ec_url_section('panel', $lang)) . '#paket']);
    }
    return true;
}

function ec_pm_lang(?array $agent): string
{
    if ($agent && !empty($agent['wp_user_id']) && function_exists('ec_member_lang')) {
        return ec_member_lang((int) $agent['wp_user_id']);
    }
    return 'tr';
}

function ec_pm_panel_url(string $hash = '', string $lang = 'tr'): string
{
    return add_query_arg('bolum', 'mulk', ec_url_section('panel', $lang)) . ($hash ? '#' . $hash : '');
}

/* ================= Metinler (sunucu tarafı, 5 dil) ================= */

function ec_pm_t(string $k, string $lang = 'tr', ...$a): string
{
    static $s = null;
    if ($s === null) {
        $s = [
            'limit_add' => ['Ücretsiz planda %s mülke kadar ekleyebilirsiniz. Daha fazlası için Mülk Yönetimi paketi alın.', 'The free plan covers up to %s properties. Get a Property Management package for more.', 'Бесплатный план — до %s объектов. Для большего оформите пакет «Управление недвижимостью».', 'Der kostenlose Plan umfasst bis zu %s Immobilien. Für mehr buchen Sie ein Immobilienverwaltungs-Paket.', 'تشمل الخطة المجانية حتى %s عقارات. للمزيد احصل على باقة إدارة العقارات.'],
            'limit_over' => ['Mülk sayınız paket sınırını (%s) aşıyor; kayıtlar yalnızca görüntülenebilir. Paketi yenileyin ya da kullanmadığınız mülkleri arşivleyin.', 'Your number of properties is over the package limit (%s); records are read-only. Renew the package or archive properties you no longer use.', 'Число объектов превышает лимит пакета (%s); записи доступны только для просмотра. Продлите пакет или отправьте лишние объекты в архив.', 'Ihre Anzahl an Immobilien übersteigt das Paketlimit (%s); die Daten sind nur lesbar. Verlängern Sie das Paket oder archivieren Sie nicht genutzte Immobilien.', 'عدد عقاراتك يتجاوز حد الباقة (%s)؛ السجلات للعرض فقط. جدّد الباقة أو أرشف العقارات غير المستخدمة.'],
            'not_found' => ['Kayıt bulunamadı', 'Record not found', 'Запись не найдена', 'Eintrag nicht gefunden', 'السجل غير موجود'],
            'tl_city' => ['Önce mülkün şehrini seçin (Genel sekmesi).', 'Choose the property\'s city first (General tab).', 'Сначала выберите город объекта (вкладка «Общее»).', 'Wählen Sie zuerst die Stadt (Reiter „Allgemein“).', 'اختر مدينة العقار أولاً (تبويب عام).'],
            'tl_own' => ['Kendi kullandığınız mülk ilana dönüştürülemez.', 'A property you use yourself cannot be listed.', 'Объект для личного пользования нельзя выставить.', 'Selbst genutzte Objekte können nicht inseriert werden.', 'لا يمكن عرض عقار تستخدمه بنفسك.'],
            'brand_plan' => ['Logolu sayfalar 100 mülk paketinde açılır.', 'Branded pages come with the 100-property plan.', 'Страницы с логотипом доступны в пакете на 100 объектов.', 'Seiten mit Ihrem Logo gibt es ab dem Paket für 100 Objekte.', 'الصفحات بشعارك متاحة في باقة 100 عقار.'],
            'name_req' => ['Mülk adı gerekli', 'Property name is required', 'Укажите название объекта', 'Name der Immobilie erforderlich', 'اسم العقار مطلوب'],
            'rent_wa' => ['Merhaba %1$s, %2$s için %3$s kirası (%4$s) %5$s tarihinde ödenecekti. Ödediyseniz lütfen dekontu bu numaraya iletin. Teşekkürler.', 'Hello %1$s, the %3$s rent for %2$s (%4$s) was due on %5$s. If you have already paid, please send the receipt to this number. Thank you.', 'Здравствуйте, %1$s! Аренда за %3$s по объекту %2$s (%4$s) должна была быть оплачена %5$s. Если вы уже оплатили, пришлите, пожалуйста, квитанцию на этот номер. Спасибо.', 'Hallo %1$s, die Miete für %3$s für %2$s (%4$s) war am %5$s fällig. Falls Sie bereits bezahlt haben, senden Sie bitte den Beleg an diese Nummer. Danke.', 'مرحباً %1$s، كان موعد إيجار %3$s للعقار %2$s (%4$s) في %5$s. إذا كنت قد دفعت بالفعل، يرجى إرسال الإيصال إلى هذا الرقم. شكراً.'],
            'rent_wa_soon' => ['Merhaba %1$s, %2$s için %3$s kirası (%4$s) %5$s tarihinde ödenecek. Şimdiden teşekkürler.', 'Hello %1$s, a friendly reminder that the %3$s rent for %2$s (%4$s) is due on %5$s. Thank you.', 'Здравствуйте, %1$s! Напоминаем: аренда за %3$s по объекту %2$s (%4$s) оплачивается %5$s. Спасибо.', 'Hallo %1$s, eine kurze Erinnerung: Die Miete für %3$s für %2$s (%4$s) ist am %5$s fällig. Danke.', 'مرحباً %1$s، تذكير ودي بأن إيجار %3$s للعقار %2$s (%4$s) مستحق في %5$s. شكراً.'],
            'guest_wa' => ['Merhaba %1$s, %2$s tarihinde %3$s için girişiniz var. Giriş saati: %4$s.%5$s İyi tatiller dileriz!', 'Hello %1$s, your check-in at %3$s is on %2$s. Check-in time: %4$s.%5$s We wish you a lovely stay!', 'Здравствуйте, %1$s! Ваш заезд в %3$s — %2$s. Время заезда: %4$s.%5$s Желаем приятного отдыха!', 'Hallo %1$s, Ihr Check-in in %3$s ist am %2$s. Check-in-Zeit: %4$s.%5$s Wir wünschen Ihnen einen schönen Aufenthalt!', 'مرحباً %1$s، موعد تسجيل وصولك إلى %3$s هو %2$s. وقت الوصول: %4$s.%5$s نتمنى لك إقامة سعيدة!'],
            'tenant' => ['Kiracı', 'Tenant', 'Арендатор', 'Mieter', 'المستأجر'],
            'guest' => ['Misafir', 'Guest', 'Гость', 'Gast', 'الضيف'],
        ];
    }
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    $t = $s[$k][$i === false ? 0 : $i] ?? $s[$k][0] ?? $k;
    return $a ? vsprintf($t, $a) : $t;
}

/** Ay adı + yıl, dile göre */
function ec_pm_period_name(string $period, string $lang = 'tr'): string
{
    $m = [
        'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'ru' => ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'],
        'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
        'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
    ];
    $mi = (int) substr($period, 5, 2) - 1;
    return ($m[$lang][$mi] ?? $m['tr'][$mi] ?? '') . ' ' . substr($period, 0, 4);
}

function ec_pm_money(?float $v, ?string $cur): string
{
    return function_exists('ec_crm_money') ? ec_crm_money($v, $cur) : (string) $v;
}

function ec_pm_date(?string $d): string
{
    return $d ? wp_date('d.m.Y', strtotime($d . ' 12:00:00')) : '';
}

function ec_pm_wa(?string $phone, string $text = ''): string
{
    $d = preg_replace('/\D/', '', (string) $phone);
    if (strlen($d) < 7) {
        return '';
    }
    if (str_starts_with($d, '00')) {
        $d = substr($d, 2);
    } elseif (str_starts_with($d, '05') && strlen($d) === 11) {
        $d = '90' . substr($d, 1); // 0533… → 90533…
    }
    return 'https://wa.me/' . $d . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function ec_pm_token(): string
{
    return wp_generate_password(24, false, false);
}

/* ================= Temizleme ================= */

function ec_pm_cur($v): string
{
    return in_array($v, EC_CURRENCIES, true) ? $v : 'GBP';
}

function ec_pm_num($v): ?float
{
    if ($v === null || $v === '') {
        return null;
    }
    $s = preg_replace('/[^\d.,\-]/', '', (string) $v);
    if (str_contains($s, ',') && str_contains($s, '.')) {
        $s = strrpos($s, ',') > strrpos($s, '.') ? str_replace(['.', ','], ['', '.'], $s) : str_replace(',', '', $s);
    } elseif (str_contains($s, ',')) {
        $s = preg_match('/^\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
        $s = str_replace('.', '', $s);
    }
    return is_numeric($s) ? round((float) $s, 2) : null;
}

function ec_pm_datev($v): ?string
{
    $v = trim((string) $v);
    if ($v === '') {
        return null;
    }
    if (preg_match('~^(\d{1,2})[./-](\d{1,2})[./-](\d{4})$~', $v, $m)) {
        $v = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
}

function ec_pm_str($v, int $len = 190): ?string
{
    $v = trim(sanitize_text_field((string) $v));
    return $v === '' ? null : mb_substr($v, 0, $len);
}

function ec_pm_text($v, int $len = 3000): ?string
{
    $v = trim(sanitize_textarea_field((string) $v));
    return $v === '' ? null : mb_substr($v, 0, $len);
}

function ec_pm_lng($v): string
{
    return in_array($v, ['tr', 'en', 'ru', 'de', 'ar'], true) ? $v : 'tr';
}

/* ================= Okuma ================= */

function ec_pm_row(string $table, int $id, int $account_id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table($table) . ' WHERE id = %d AND account_id = %d', $id, $account_id), ARRAY_A);
    return $r ?: null;
}

function ec_pm_active_lease(int $prop_id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_leases') . " WHERE prop_id = %d AND status = 'active' ORDER BY id DESC LIMIT 1", $prop_id), ARRAY_A);
    return $r ?: null;
}

/* ================= Tahsilat üretimi ================= */

/** Kira dönemleri: başlangıçtan (ya da sisteme girildiği aydan) bugüne, her `every` ayda bir */
function ec_pm_lease_periods(array $l, string $upto): array
{
    $start = $l['start_date'] ?: get_date_from_gmt($l['created_at'], 'Y-m-d');
    $from = $l['track_from'] ?: substr(get_date_from_gmt($l['created_at'], 'Y-m-d'), 0, 7);
    $last = $upto;
    if ($l['end_date'] && substr($l['end_date'], 0, 7) < $last) {
        $last = substr($l['end_date'], 0, 7);
    }
    $every = max(1, min(12, (int) $l['every']));
    $out = [];
    $p = substr($start, 0, 7);
    $guard = 0;
    while ($p <= $last && $guard++ < 400) {
        if ($p >= $from) {
            $out[] = $p;
        }
        $p = wp_date('Y-m', strtotime($p . '-01 12:00:00 +' . $every . ' month'));
    }
    return $out;
}

/** Hesabın kira ve aidat satırlarını bu aya kadar (ödeme günü 10 gün içindeyse gelecek ay da) oluşturur */
function ec_pm_sync(int $account_id): void
{
    global $wpdb;
    $C = ec_table('pm_charges');
    $today = wp_date('Y-m-d');
    $cur = substr($today, 0, 7);
    $next = wp_date('Y-m', strtotime($cur . '-01 12:00:00 +1 month'));
    $have = [];
    foreach ($wpdb->get_results($wpdb->prepare("SELECT prop_id, lease_id, kind, period FROM $C WHERE account_id = %d AND kind IN ('rent','aidat') AND period >= %s", $account_id, wp_date('Y-m', strtotime('-30 months'))), ARRAY_A) as $r) {
        $have[$r['prop_id'] . ':' . $r['lease_id'] . ':' . $r['kind'] . ':' . $r['period']] = 1;
    }
    $now = ec_now();
    foreach ($wpdb->get_results($wpdb->prepare('SELECT l.* FROM ' . ec_table('pm_leases') . ' l JOIN ' . ec_table('pm_props') . " p ON p.id = l.prop_id AND p.archived = 0 WHERE l.account_id = %d AND l.status = 'active'", $account_id), ARRAY_A) as $l) {
        if ((float) $l['rent'] <= 0) {
            continue;
        }
        $upto = ec_rent_due_date($next, (int) $l['due_day']) <= wp_date('Y-m-d', strtotime('+10 days')) ? $next : $cur;
        foreach (ec_pm_lease_periods($l, $upto) as $p) {
            if (isset($have[$l['prop_id'] . ':' . $l['id'] . ':rent:' . $p])) {
                continue;
            }
            $wpdb->insert($C, ['account_id' => $account_id, 'prop_id' => $l['prop_id'], 'lease_id' => $l['id'], 'kind' => 'rent', 'period' => $p,
                'due_date' => ec_rent_due_date($p, (int) $l['due_day']), 'amount' => $l['rent'], 'currency' => $l['currency'], 'created_at' => $now]);
        }
    }
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . ' WHERE account_id = %d AND archived = 0 AND aidat > 0', $account_id), ARRAY_A) as $p) {
        $from = substr(get_date_from_gmt($p['created_at'], 'Y-m-d'), 0, 7);
        $upto = ec_rent_due_date($next, (int) $p['aidat_day']) <= wp_date('Y-m-d', strtotime('+10 days')) ? $next : $cur;
        for ($m = $from, $g = 0; $m <= $upto && $g < 36; $m = wp_date('Y-m', strtotime($m . '-01 12:00:00 +1 month')), $g++) {
            if (isset($have[$p['id'] . ':0:aidat:' . $m])) {
                continue;
            }
            $wpdb->insert($C, ['account_id' => $account_id, 'prop_id' => $p['id'], 'lease_id' => 0, 'kind' => 'aidat', 'period' => $m,
                'due_date' => ec_rent_due_date($m, (int) $p['aidat_day']), 'amount' => $p['aidat'], 'currency' => $p['aidat_cur'], 'created_at' => $now]);
        }
    }
}

/** Satır durumu: paid | partial | late | today | wait */
function ec_pm_charge_state(array $c, string $today): string
{
    if ((float) $c['paid'] + 0.005 >= (float) $c['amount'] && (float) $c['amount'] > 0) {
        return 'paid';
    }
    if ($c['due_date'] < $today) {
        return 'late';
    }
    if ((float) $c['paid'] > 0) {
        return 'partial';
    }
    return $c['due_date'] === $today ? 'today' : 'wait';
}

function ec_pm_charge_present(array $c, string $today): array
{
    $st = ec_pm_charge_state($c, $today);
    return [
        'id' => (int) $c['id'], 'prop_id' => (int) $c['prop_id'], 'lease_id' => (int) $c['lease_id'], 'kind' => $c['kind'], 'period' => $c['period'],
        'due' => $c['due_date'], 'amount' => (float) $c['amount'], 'paid' => (float) $c['paid'], 'cur' => $c['currency'],
        'paid_on' => $c['paid_on'], 'method' => $c['method'], 'note' => $c['note'], 'state' => $st,
        'late_days' => $st === 'late' ? (int) floor((strtotime($today) - strtotime($c['due_date'])) / DAY_IN_SECONDS) : 0,
    ];
}

/* ================= Sunum ================= */

function ec_pm_person_present(array $p): array
{
    return [
        'id' => (int) $p['id'], 'role' => $p['role'], 'name' => $p['name'], 'company' => $p['company'], 'phone' => $p['phone'], 'email' => $p['email'],
        'lang' => $p['lang'], 'active' => (int) $p['active'], 'tg' => !empty($p['tg_chat']),
        'link' => add_query_arg('ec_pm', $p['token'], home_url('/')),
        'tg_link' => ec_pm_tg_start_link($p),
    ];
}

function ec_pm_tg_start_link(array $p): string
{
    $bot = function_exists('ec_tg_settings') ? (string) (ec_tg_settings()['bot'] ?? '') : '';
    if (!$bot || empty($p['tg_code'])) {
        return '';
    }
    return 'https://t.me/' . ltrim($bot, '@') . '?start=' . $p['tg_code'];
}

function ec_pm_lease_present(array $l, array $prop, string $lang): array
{
    return [
        'id' => (int) $l['id'], 'prop_id' => (int) $l['prop_id'], 'name' => $l['tenant_name'], 'phone' => $l['tenant_phone'], 'email' => $l['tenant_email'],
        'lang' => $l['tenant_lang'], 'idno' => $l['tenant_idno'], 'nat' => $l['tenant_nat'], 'emergency' => $l['emergency'],
        'rent' => (float) $l['rent'], 'cur' => $l['currency'], 'every' => (int) $l['every'], 'due_day' => (int) $l['due_day'],
        'start' => $l['start_date'], 'end' => $l['end_date'], 'deposit' => $l['deposit'] !== null ? (float) $l['deposit'] : null,
        'deposit_status' => $l['deposit_status'], 'deposit_note' => $l['deposit_note'], 'bills_payer' => $l['bills_payer'],
        'status' => $l['status'], 'notes' => $l['notes'],
        'ends_in' => $l['end_date'] ? (int) floor((strtotime($l['end_date'] . ' 12:00:00') - strtotime(wp_date('Y-m-d') . ' 12:00:00')) / DAY_IN_SECONDS) : null,
        'tenant_link' => add_query_arg('ec_pm_k', $l['token'], home_url('/')),
    ];
}

/** Bir kira satırı için kiracıya WhatsApp hatırlatması (kiracının dilinde) */
function ec_pm_rent_wa(array $lease, array $prop, array $c): string
{
    if (empty($lease['tenant_phone'])) {
        return '';
    }
    $lg = ec_pm_lng($lease['tenant_lang']);
    $key = $c['due_date'] < wp_date('Y-m-d') ? 'rent_wa' : 'rent_wa_soon';
    $owe = (float) $c['amount'] - (float) $c['paid'];
    return ec_pm_wa($lease['tenant_phone'], ec_pm_t($key, $lg, $lease['tenant_name'] ?: ec_pm_t('tenant', $lg), $prop['name'], ec_pm_period_name($c['period'], $lg), ec_pm_money($owe, $c['currency']), ec_pm_date($c['due_date'])));
}

/** Misafire giriş mesajı (misafirin dilinde) */
function ec_pm_guest_wa(array $b, array $prop): string
{
    if (empty($b['guest_phone'])) {
        return '';
    }
    $lg = ec_pm_lng($b['guest_lang'] ?? 'en');
    $info = trim((string) $prop['access_info']);
    return ec_pm_wa($b['guest_phone'], ec_pm_t('guest_wa', $lg, $b['guest_name'] ?: ec_pm_t('guest', $lg), ec_pm_date($b['check_in']), $prop['name'], ($b['checkin_time'] ?? '') ?: ($prop['checkin_time'] ?: '15:00'), $info !== '' ? ' ' . $info : ''));
}

/**
 * Hesabın tüm verisi (ekran için). Tahsilatlar: son 13 ay + ödenmemiş eskiler.
 */
function ec_pm_dataset(array $agent, string $lang): array
{
    global $wpdb;
    $aid = (int) $agent['id'];
    ec_pm_sync($aid);
    $today = wp_date('Y-m-d');
    $cur = substr($today, 0, 7);
    $props = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . ' WHERE account_id = %d ORDER BY archived, group_name, code, name LIMIT 2000', $aid), ARRAY_A);
    $leases = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_leases') . " WHERE account_id = %d AND (status = 'active' OR updated_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 400 DAY)) ORDER BY id", $aid), ARRAY_A) as $l) {
        $leases[(int) $l['id']] = $l;
    }
    $charges = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_charges') . ' WHERE account_id = %d AND (period >= %s OR paid < amount) ORDER BY due_date DESC, id DESC LIMIT 8000', $aid, wp_date('Y-m', strtotime('-13 months'))), ARRAY_A);
    $people = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . ' WHERE account_id = %d ORDER BY role, name', $aid), ARRAY_A);
    $tasks = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE account_id = %d AND (status IN ('new','open') OR updated_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)) ORDER BY due_date IS NULL, due_date, id DESC LIMIT 1000", $aid), ARRAY_A);
    $unitIds = array_filter(array_map(fn($p) => (int) $p['unit_id'], $props));
    $bookings = [];
    if ($unitIds) {
        $bookings = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE unit_id IN (' . implode(',', $unitIds) . ') AND check_out >= %s AND check_in <= %s ORDER BY check_in LIMIT 3000', wp_date('Y-m-d', strtotime('-45 days')), wp_date('Y-m-d', strtotime('+200 days'))), ARRAY_A);
    }
    $units = [];
    if ($unitIds) {
        foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('units') . ' WHERE id IN (' . implode(',', $unitIds) . ')', ARRAY_A) as $u) {
            $units[(int) $u['id']] = $u;
        }
    }
    $byUnit = [];
    foreach ($bookings as $b) {
        $byUnit[(int) $b['unit_id']][] = $b;
    }
    $byPropCh = [];
    $outCh = [];
    foreach ($charges as $c) {
        $pc = ec_pm_charge_present($c, $today);
        $byPropCh[(int) $c['prop_id']][] = $pc;
        $outCh[] = $pc;
    }
    $openTasks = [];
    foreach ($tasks as $t) {
        if (in_array($t['status'], ['new', 'open'], true)) {
            $openTasks[(int) $t['prop_id']][] = $t;
        }
    }
    $propsById = [];
    foreach ($props as $p) {
        $propsById[(int) $p['id']] = $p;
    }
    $sum = ['props' => 0, 'paid' => 0, 'wait' => 0, 'late' => 0, 'empty' => 0, 'daily' => 0, 'own' => 0, 'expected' => 0.0, 'collected' => 0.0, 'arrears' => 0.0,
        'aidat_unpaid' => 0, 'bills_unpaid' => 0, 'ending' => 0, 'in_today' => 0, 'out_today' => 0, 'dirty' => 0, 'tasks' => 0, 'occupied' => 0];
    $outProps = [];
    foreach ($props as $p) {
        $pid = (int) $p['id'];
        $lease = null;
        foreach ($leases as $l) {
            if ((int) $l['prop_id'] === $pid && $l['status'] === 'active') {
                $lease = $l;
            }
        }
        $chs = $byPropCh[$pid] ?? [];
        $rentNow = null;
        $late = 0.0;
        $lateDays = 0;
        $aidatState = null;
        $billsUnpaid = 0;
        foreach ($chs as $c) {
            if ($c['kind'] === 'rent' && $lease && $c['lease_id'] === (int) $lease['id'] && ($rentNow === null || $c['due'] <= $today || $c['period'] === $cur) && $c['period'] <= $cur) {
                if ($rentNow === null || $c['period'] > $rentNow['period']) {
                    $rentNow = $c;
                }
            }
            if ($c['state'] === 'late' && $c['kind'] === 'rent') {
                $late += ec_to_gbp($c['amount'] - $c['paid'], $c['cur']);
                $lateDays = max($lateDays, $c['late_days']);
            }
            if ($c['kind'] === 'aidat' && $c['period'] === $cur) {
                $aidatState = $c['state'];
            }
            if ($c['kind'] === 'aidat' && $c['state'] === 'late' && $aidatState !== 'late') {
                $aidatState = 'late';
            }
            if (!in_array($c['kind'], ['rent', 'aidat'], true) && $c['state'] === 'late') {
                $billsUnpaid++;
            }
        }
        // Günlük kiralık: bugünkü durum
        $occ = null;
        $nextIn = null;
        $inToday = $outToday = false;
        foreach ($byUnit[(int) $p['unit_id']] ?? [] as $b) {
            if ($b['check_in'] <= $today && $b['check_out'] > $today) {
                $occ = $b;
            }
            if ($b['check_in'] === $today) {
                $inToday = true;
            }
            if ($b['check_out'] === $today) {
                $outToday = true;
            }
            if ($b['check_in'] > $today && (!$nextIn || $b['check_in'] < $nextIn['check_in'])) {
                $nextIn = $b;
            }
        }
        $status = 'empty';
        if ($p['kind'] === 'own') {
            $status = 'own';
        } elseif ($p['kind'] === 'daily') {
            $status = $occ ? 'occupied' : 'vacant';
        } elseif ($lease) {
            $status = $late > 0 ? 'late' : ($rentNow ? ($rentNow['state'] === 'paid' ? 'paid' : ($rentNow['state'] === 'partial' ? 'partial' : 'wait')) : 'wait');
        }
        $ln = $lease ? ec_pm_lease_present($lease, $p, $lang) : null;
        if (!$p['archived']) {
            $sum['props']++;
            if ($p['kind'] === 'daily') {
                $sum['daily']++;
                $sum['occupied'] += $occ ? 1 : 0;
                $sum['in_today'] += $inToday ? 1 : 0;
                $sum['out_today'] += $outToday ? 1 : 0;
                $sum['dirty'] += in_array($p['clean_status'], ['dirty', 'cleaning'], true) ? 1 : 0;
            } elseif ($p['kind'] === 'own') {
                $sum['own']++;
            } elseif (!$lease) {
                $sum['empty']++;
            } elseif ($status === 'late') {
                $sum['late']++;
            } elseif ($status === 'paid') {
                $sum['paid']++;
            } else {
                $sum['wait']++;
            }
            $sum['arrears'] += $late;
            $sum['aidat_unpaid'] += $aidatState === 'late' ? 1 : 0;
            $sum['bills_unpaid'] += $billsUnpaid ? 1 : 0;
            if ($ln && $ln['ends_in'] !== null && $ln['ends_in'] >= 0 && $ln['ends_in'] <= 60) {
                $sum['ending']++;
            }
            $sum['tasks'] += count($openTasks[$pid] ?? []);
            foreach ($chs as $c) {
                if ($c['kind'] === 'rent' && $c['period'] === $cur) {
                    $sum['expected'] += ec_to_gbp($c['amount'], $c['cur']);
                    $sum['collected'] += ec_to_gbp($c['paid'], $c['cur']);
                }
            }
        }
        $outProps[] = [
            'id' => $pid, 'code' => $p['code'], 'name' => $p['name'], 'group' => $p['group_name'], 'kind' => $p['kind'], 'city' => $p['city'],
            'address' => $p['address'], 'listing_id' => $p['listing_id'] ? (int) $p['listing_id'] : null,
            'adabook' => $p['listing_id'] && $p['kind'] === 'daily' && function_exists('ec_stay_state') ? ec_stay_state((int) $p['listing_id']) : '', 'owner_id' => $p['owner_id'] ? (int) $p['owner_id'] : null,
            'fee_pct' => $p['fee_pct'] !== null ? (float) $p['fee_pct'] : null, 'aidat' => $p['aidat'] !== null ? (float) $p['aidat'] : null,
            'aidat_cur' => $p['aidat_cur'], 'aidat_payer' => $p['aidat_payer'], 'aidat_day' => (int) $p['aidat_day'], 'aidat_to' => $p['aidat_to'],
            'cleaner_id' => $p['cleaner_id'] ? (int) $p['cleaner_id'] : null, 'clean_status' => $p['clean_status'], 'checkin_time' => $p['checkin_time'],
            'clean_name' => $p['clean_name'], 'clean_phone' => $p['clean_phone'], 'repair_name' => $p['repair_name'], 'repair_phone' => $p['repair_phone'], 'svc_lang' => $p['svc_lang'],
            'access_info' => $p['access_info'], 'meters' => $p['meters'], 'notes' => $p['notes'], 'archived' => (int) $p['archived'],
            'status' => $status, 'arrears' => round($late, 2), 'late_days' => $lateDays, 'aidat_state' => $aidatState, 'bills_unpaid' => $billsUnpaid,
            'rent_now' => $rentNow, 'lease' => $ln,
            'rent_wa' => $lease && $rentNow && $rentNow['state'] !== 'paid' ? ec_pm_rent_wa($lease, $p, ['due_date' => $rentNow['due'], 'period' => $rentNow['period'], 'amount' => $rentNow['amount'], 'paid' => $rentNow['paid'], 'currency' => $rentNow['cur']]) : '',
            'occupied' => $occ ? ['id' => (int) $occ['id'], 'guest' => $occ['guest_name'], 'out' => $occ['check_out']] : null,
            'next_in' => $nextIn ? ['id' => (int) $nextIn['id'], 'guest' => $nextIn['guest_name'], 'in' => $nextIn['check_in']] : null,
            'in_today' => $inToday, 'out_today' => $outToday,
            'ical_in' => $p['unit_id'] && isset($units[(int) $p['unit_id']]) ? (string) $units[(int) $p['unit_id']]['ical_in'] : '',
            'ical_out' => $p['unit_id'] && isset($units[(int) $p['unit_id']]) ? ec_unit_ical_url($units[(int) $p['unit_id']]) : '',
            'ical_err' => $p['unit_id'] && isset($units[(int) $p['unit_id']]) ? (string) $units[(int) $p['unit_id']]['ical_err'] : '',
            'tasks' => count($openTasks[$pid] ?? []),
        ];
    }
    $outB = [];
    foreach ($bookings as $b) {
        $pp = null;
        foreach ($props as $p) {
            if ((int) $p['unit_id'] === (int) $b['unit_id']) {
                $pp = $p;
            }
        }
        if (!$pp) {
            continue;
        }
        $outB[] = ['id' => (int) $b['id'], 'prop_id' => (int) $pp['id'], 'guest' => $b['guest_name'], 'phone' => $b['guest_phone'], 'lang' => $b['guest_lang'],
            'guests' => $b['guests'] !== null ? (int) $b['guests'] : null, 'in' => $b['check_in'], 'out' => $b['check_out'], 'time' => $b['checkin_time'],
            'price' => $b['price'] !== null ? (float) $b['price'] : null, 'cur' => $b['currency'], 'source' => $b['source'], 'note' => $b['note'],
            'ext' => !empty($b['ext_uid']), 'guest_wa' => ec_pm_guest_wa($b, $pp)];
    }
    $outT = [];
    $fileIds = [];
    foreach ($tasks as $t) {
        $fileIds = array_merge($fileIds, array_filter(array_map('intval', explode(',', (string) $t['files']))));
    }
    $files = ec_pm_files_present($aid, $fileIds);
    foreach ($tasks as $t) {
        $outT[] = ec_pm_task_present($t, $files);
    }
    $lim = ec_pm_limit($agent);
    $sub = ec_pm_subscription($agent);
    return [
        'today' => $today, 'period' => $cur,
        'limit' => $lim === PHP_INT_MAX ? null : $lim, 'free' => ec_pm_free(), 'count' => $sum['props'],
        'readonly' => is_wp_error(ec_pm_can_write($agent)),
        'sub' => $sub ? ['name' => $sub['name'], 'ends' => get_date_from_gmt($sub['ends_at'], 'Y-m-d')] : null,
        'summary' => array_map(fn($v) => is_float($v) ? round($v, 2) : $v, $sum),
        'props' => $outProps,
        'leases_old' => array_values(array_map(fn($l) => ec_pm_lease_present($l, $propsById[(int) $l['prop_id']] ?? [], $lang), array_filter($leases, fn($l) => $l['status'] !== 'active'))),
        'charges' => $outCh,
        'people' => array_map('ec_pm_person_present', $people),
        'tasks' => $outT,
        'bookings' => $outB,
        'brand' => function_exists('ec_pm_brand_settings') ? ec_pm_brand_settings($aid) + ['eligible' => ec_pm_brand_eligible($agent), 'logo' => !empty($agent['logo_path'])] : null,
    ];
}

function ec_pm_task_present(array $t, array $files = []): array
{
    $ids = array_filter(array_map('intval', explode(',', (string) $t['files'])));
    return [
        'id' => (int) $t['id'], 'prop_id' => (int) $t['prop_id'], 'kind' => $t['kind'], 'title' => $t['title'], 'body' => $t['body'],
        'due' => $t['due_date'], 'person_id' => $t['person_id'] ? (int) $t['person_id'] : null, 'status' => $t['status'], 'source' => $t['source'],
        'booking_id' => $t['booking_id'] ? (int) $t['booking_id'] : null, 'cost' => $t['cost'] !== null ? (float) $t['cost'] : null, 'cur' => $t['currency'],
        'done_note' => $t['done_note'], 'done_at' => $t['done_at'] ? get_date_from_gmt($t['done_at'], 'Y-m-d H:i') : null,
        'files' => array_values(array_filter(array_map(fn($i) => $files[$i] ?? null, $ids))),
    ];
}

/* ================= Dosyalar (web kökü dışında; imzalı bağlantıyla verilir) ================= */

function ec_pm_dir(): string
{
    $out = dirname(untrailingslashit(ABSPATH)) . '/ec-pm-files';
    if ((is_dir($out) || @wp_mkdir_p($out)) && wp_is_writable($out)) {
        return $out;
    }
    $up = wp_upload_dir();
    $d = $up['basedir'] . '/ec-pm-' . substr(hash_hmac('sha256', 'ec-pm-dir', wp_salt('auth')), 0, 16);
    if (!is_dir($d)) {
        wp_mkdir_p($d);
        @file_put_contents($d . '/index.html', '');
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    return $d;
}

function ec_pm_file_sig(int $id, int $exp): string
{
    return substr(hash_hmac('sha256', 'pmf|' . $id . '|' . $exp, wp_salt('auth')), 0, 20);
}

function ec_pm_file_url(int $id, bool $thumb = false): string
{
    $exp = (int) (ceil(time() / DAY_IN_SECONDS) * DAY_IN_SECONDS + DAY_IN_SECONDS); // gün sınırına yuvarlanır (önbellek dostu)
    return add_query_arg(['ec_pm_f' => $id, 'e' => $exp, 's' => ec_pm_file_sig($id, $exp)] + ($thumb ? ['k' => 1] : []), home_url('/'));
}

function ec_pm_files_present(int $account_id, array $ids): array
{
    global $wpdb;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $out = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . ' WHERE account_id = %d AND id IN (' . implode(',', $ids) . ')', $account_id), ARRAY_A) as $f) {
        $out[(int) $f['id']] = ec_pm_file_present($f);
    }
    return $out;
}

function ec_pm_file_present(array $f): array
{
    $img = str_starts_with($f['mime'], 'image/');
    return ['id' => (int) $f['id'], 'name' => $f['name'], 'mime' => $f['mime'], 'img' => $img, 'url' => ec_pm_file_url((int) $f['id']), 'thumb' => $img ? ec_pm_file_url((int) $f['id'], true) : ''];
}

/**
 * Yüklenen dosyayı kaydeder. Fotoğraflar en çok 1600 px JPEG'e küçültülür (+ 400 px küçük kopya).
 * @return array|WP_Error dosya satırı
 */
function ec_pm_file_store(int $account_id, array $file, ?int $prop_id = null, ?int $person_id = null)
{
    global $wpdb;
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) && empty($GLOBALS['ec_pm_test_upload'])) {
        return new WP_Error('ec_invalid', 'Dosya alınamadı', ['status' => 400]);
    }
    if ((int) $file['size'] > 12 * MB_IN_BYTES) {
        return new WP_Error('ec_invalid', 'Dosya en çok 12 MB olabilir', ['status' => 413]);
    }
    $ft = wp_check_filetype_and_ext($file['tmp_name'], (string) $file['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic', 'pdf' => 'application/pdf']);
    $mime = $ft['type'] ?: '';
    if (!$mime) {
        $fi = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']) : '';
        $mime = in_array($fi, ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'application/pdf'], true) ? $fi : '';
    }
    if (!$mime) {
        return new WP_Error('ec_invalid', 'Yalnızca fotoğraf (JPG, PNG, WEBP) ya da PDF yüklenebilir', ['status' => 415]);
    }
    $dir = ec_pm_dir() . '/' . $account_id;
    wp_mkdir_p($dir);
    $base = wp_generate_password(28, false, false);
    $isImg = str_starts_with($mime, 'image/');
    $path = $dir . '/' . $base . ($isImg ? '.jpg' : '.pdf');
    if ($isImg) {
        $ed = wp_get_image_editor($file['tmp_name']);
        if (is_wp_error($ed)) {
            return new WP_Error('ec_invalid', 'Fotoğraf okunamadı', ['status' => 415]);
        }
        $ed->set_quality(80);
        if (method_exists($ed, 'maybe_exif_rotate')) {
            $ed->maybe_exif_rotate();
        }
        $ed->resize(1600, 1600, false);
        $sv = $ed->save($path, 'image/jpeg');
        if (is_wp_error($sv)) {
            return new WP_Error('ec_invalid', 'Fotoğraf kaydedilemedi', ['status' => 500]);
        }
        $ed->resize(400, 400, false);
        $ed->save($dir . '/' . $base . '-k.jpg', 'image/jpeg');
        $mime = 'image/jpeg';
    } elseif (!@copy($file['tmp_name'], $path)) {
        return new WP_Error('ec_invalid', 'Dosya kaydedilemedi', ['status' => 500]);
    }
    $wpdb->insert(ec_table('pm_files'), ['account_id' => $account_id, 'prop_id' => $prop_id, 'path' => $account_id . '/' . basename($path),
        'name' => mb_substr(sanitize_file_name((string) $file['name']), 0, 190), 'mime' => $mime, 'size' => (int) filesize($path), 'person_id' => $person_id, 'created_at' => ec_now()]);
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . ' WHERE id = %d', $wpdb->insert_id), ARRAY_A);
}

function ec_pm_file_delete(array $f): void
{
    global $wpdb;
    $p = ec_pm_dir() . '/' . $f['path'];
    @unlink($p);
    @unlink(preg_replace('/\.jpg$/', '-k.jpg', $p));
    $wpdb->delete(ec_table('pm_files'), ['id' => $f['id']]);
}

/* ================= Kayıt işlemleri ================= */

/** @return array|WP_Error */
function ec_pm_prop_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $name = ec_pm_str($in['name'] ?? ($row['name'] ?? ''));
    if (!$name) {
        return new WP_Error('ec_invalid', ec_pm_t('name_req', ec_pm_lang($agent)), ['status' => 400]);
    }
    $f = ['name' => $name, 'updated_at' => ec_now()];
    foreach (['code' => 40, 'group_name' => 120, 'address' => 255, 'aidat_to' => 190, 'meters' => 255, 'clean_name' => 120, 'clean_phone' => 40, 'repair_name' => 120, 'repair_phone' => 40] as $k => $len) {
        if (array_key_exists($k, $in)) {
            $f[$k] = ec_pm_str($in[$k], $len);
        }
    }
    if (array_key_exists('group', $in)) {
        $f['group_name'] = ec_pm_str($in['group'], 120);
    }
    foreach (['access_info', 'notes'] as $k) {
        if (array_key_exists($k, $in)) {
            $f[$k] = ec_pm_text($in[$k], 2000);
        }
    }
    if (isset($in['kind'])) {
        $f['kind'] = in_array($in['kind'], EC_PM_KINDS, true) ? $in['kind'] : 'long';
    }
    if (array_key_exists('city', $in)) {
        $f['city'] = isset(ec_cities()[$in['city']]) ? $in['city'] : null;
    }
    foreach (['fee_pct', 'aidat'] as $k) {
        if (array_key_exists($k, $in)) {
            $v = ec_pm_num($in[$k]);
            $f[$k] = $v !== null && $v >= 0 ? ($k === 'fee_pct' ? min(100, $v) : $v) : null;
        }
    }
    if (isset($in['aidat_cur'])) {
        $f['aidat_cur'] = ec_pm_cur($in['aidat_cur']);
    }
    if (isset($in['aidat_payer'])) {
        $f['aidat_payer'] = $in['aidat_payer'] === 'tenant' ? 'tenant' : 'owner';
    }
    if (isset($in['aidat_day'])) {
        $f['aidat_day'] = max(1, min(28, (int) $in['aidat_day']));
    }
    if (array_key_exists('checkin_time', $in)) {
        $f['checkin_time'] = preg_match('/^\d{1,2}:\d{2}$/', (string) $in['checkin_time']) ? str_pad((string) $in['checkin_time'], 5, '0', STR_PAD_LEFT) : null;
    }
    foreach (['owner_id' => 'owner', 'cleaner_id' => 'cleaner'] as $k => $role) {
        if (array_key_exists($k, $in)) {
            $pid = (int) $in[$k];
            $f[$k] = $pid && ($pp = ec_pm_row('pm_people', $pid, $aid)) && $pp['role'] === $role ? $pid : null;
        }
    }
    if (array_key_exists('listing_id', $in)) {
        $lid = (int) $in['listing_id'];
        $f['listing_id'] = $lid && ($lr = ec_listing_row($lid)) && in_array((int) $lr['agent_id'], function_exists('ec_crm_scope') ? ec_crm_scope($agent) : [$aid], true) ? $lid : null;
    }
    if (isset($in['clean_status']) && in_array($in['clean_status'], ['ready', 'dirty', 'cleaning', 'issue'], true)) {
        $f['clean_status'] = $in['clean_status'];
    }
    if (isset($in['svc_lang'])) {
        $f['svc_lang'] = ec_pm_lng($in['svc_lang']);
    }
    if (isset($in['archived'])) {
        $f['archived'] = $in['archived'] ? 1 : 0;
    }
    if ($row) {
        $wpdb->update(ec_table('pm_props'), $f, ['id' => $row['id']]);
        $id = (int) $row['id'];
    } else {
        $wpdb->insert(ec_table('pm_props'), $f + ['account_id' => $aid, 'created_at' => ec_now()]);
        $id = (int) $wpdb->insert_id;
    }
    // 1.65: "Bu kişileri tüm mülklerime uygula" (yalnız numarası yazılmış olan; boş alan diğer mülklerdekini silmez)
    if (!empty($in['svc_all'])) {
        $all = [];
        foreach (['clean', 'repair'] as $k) {
            if (!empty($f[$k . '_phone'])) {
                $all[$k . '_phone'] = $f[$k . '_phone'];
                $all[$k . '_name'] = $f[$k . '_name'] ?? null;
            }
        }
        if ($all) {
            $wpdb->update(ec_table('pm_props'), $all + (isset($f['svc_lang']) ? ['svc_lang' => $f['svc_lang']] : []), ['account_id' => $aid]);
        }
    }
    $p = ec_pm_row('pm_props', $id, $aid);
    // Günlük kiralık: takvim birimi (units) oluştur / güncelle
    if ($p['kind'] === 'daily' || array_key_exists('ical_in', $in)) {
        ec_pm_prop_unit($agent, $p, array_key_exists('ical_in', $in) ? (string) $in['ical_in'] : null);
    }
    return ec_pm_row('pm_props', $id, $aid);
}

/** Günlük kiralık mülkün takvim birimi (iCal içe/dışa aktarma için) */
function ec_pm_prop_unit(array $agent, array $p, ?string $ical = null): ?array
{
    global $wpdb;
    $U = ec_table('units');
    $u = $p['unit_id'] ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d AND agent_id = %d", $p['unit_id'], $agent['id']), ARRAY_A) : null;
    $name = mb_substr(($p['code'] ? $p['code'] . ' · ' : '') . $p['name'], 0, 120);
    $urls = $ical !== null ? implode("\n", ec_unit_ical_urls($ical)) : null;
    if (!$u) {
        $wpdb->insert($U, ['agent_id' => $agent['id'], 'listing_id' => $p['listing_id'], 'name' => $name, 'ical_in' => $urls ?: null, 'token' => wp_generate_password(24, false, false), 'created_at' => ec_now()]);
        $uid = (int) $wpdb->insert_id;
        $wpdb->update(ec_table('pm_props'), ['unit_id' => $uid], ['id' => $p['id']]);
    } else {
        $uid = (int) $u['id'];
        $upd = ['name' => $name, 'listing_id' => $p['listing_id']];
        if ($urls !== null) {
            $upd['ical_in'] = $urls ?: null;
        }
        $wpdb->update($U, $upd, ['id' => $uid]);
    }
    if ($p['listing_id'] && function_exists('ec_stay_relink')) {
        ec_stay_relink((int) $p['listing_id'], $uid); // AdaBook ile tek takvim
    }
    $u = $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d", $uid), ARRAY_A);
    if ($urls && $u) {
        ec_unit_ical_import($u);
    }
    return $u;
}

/** @return array|WP_Error */
function ec_pm_lease_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $prop = ec_pm_row('pm_props', (int) ($row['prop_id'] ?? $in['prop_id'] ?? 0), $aid);
    if (!$prop) {
        return new WP_Error('ec_invalid', ec_pm_t('not_found', ec_pm_lang($agent)), ['status' => 404]);
    }
    $f = ['updated_at' => ec_now()];
    foreach (['tenant_name' => ['name', 120], 'tenant_phone' => ['phone', 40], 'tenant_email' => ['email', 190], 'tenant_idno' => ['idno', 60], 'tenant_nat' => ['nat', 60], 'emergency' => ['emergency', 190], 'deposit_note' => ['deposit_note', 255]] as $col => [$k, $len]) {
        if (array_key_exists($k, $in)) {
            $f[$col] = ec_pm_str($in[$k], $len);
        }
    }
    if (isset($f['tenant_email']) && $f['tenant_email'] && !is_email($f['tenant_email'])) {
        $f['tenant_email'] = null;
    }
    if (isset($in['lang'])) {
        $f['tenant_lang'] = ec_pm_lng($in['lang']);
    }
    if (array_key_exists('rent', $in)) {
        $f['rent'] = max(0, (float) ec_pm_num($in['rent']));
    }
    if (isset($in['cur'])) {
        $f['currency'] = ec_pm_cur($in['cur']);
    }
    if (isset($in['every'])) {
        $f['every'] = in_array((int) $in['every'], [1, 2, 3, 6, 12], true) ? (int) $in['every'] : 1;
    }
    if (isset($in['due_day'])) {
        $f['due_day'] = max(1, min(28, (int) $in['due_day']));
    }
    foreach (['start' => 'start_date', 'end' => 'end_date'] as $k => $col) {
        if (array_key_exists($k, $in)) {
            $f[$col] = ec_pm_datev($in[$k]);
        }
    }
    if (array_key_exists('deposit', $in)) {
        $f['deposit'] = ec_pm_num($in['deposit']);
    }
    if (isset($in['deposit_status'])) {
        $f['deposit_status'] = in_array($in['deposit_status'], ['held', 'returned', 'partial', 'none'], true) ? $in['deposit_status'] : 'held';
    }
    if (isset($in['bills_payer'])) {
        $f['bills_payer'] = $in['bills_payer'] === 'owner' ? 'owner' : 'tenant';
    }
    if (array_key_exists('notes', $in)) {
        $f['notes'] = ec_pm_text($in['notes']);
    }
    if (!empty($in['track_from']) && preg_match('/^\d{4}-\d{2}$/', (string) $in['track_from'])) {
        $f['track_from'] = $in['track_from'];
    }
    if ($row) {
        $wpdb->update(ec_table('pm_leases'), $f, ['id' => $row['id']]);
        // Gelecekteki ödenmemiş kira satırları yeni tutar / güne uyar
        if (isset($f['rent']) || isset($f['due_day']) || isset($f['currency'])) {
            $l = ec_pm_row('pm_leases', (int) $row['id'], $aid);
            foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_charges') . " WHERE lease_id = %d AND kind = 'rent' AND paid = 0 AND due_date >= %s", $row['id'], wp_date('Y-m-d')), ARRAY_A) as $c) {
                $wpdb->update(ec_table('pm_charges'), ['amount' => $l['rent'], 'currency' => $l['currency'], 'due_date' => ec_rent_due_date($c['period'], (int) $l['due_day'])], ['id' => $c['id']]);
            }
        }
        $id = (int) $row['id'];
    } else {
        // Önceki aktif sözleşme kapanır (bir mülkte tek aktif kiracı)
        $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('pm_leases') . " SET status = 'ended', updated_at = %s WHERE prop_id = %d AND status = 'active'", ec_now(), $prop['id']));
        $wpdb->insert(ec_table('pm_leases'), $f + ['account_id' => $aid, 'prop_id' => $prop['id'], 'token' => ec_pm_token(), 'status' => 'active', 'created_at' => ec_now()]);
        $id = (int) $wpdb->insert_id;
        if ($prop['kind'] === 'empty') {
            $wpdb->update(ec_table('pm_props'), ['kind' => 'long'], ['id' => $prop['id']]);
        }
    }
    ec_pm_sync($aid);
    return ec_pm_row('pm_leases', $id, $aid);
}

/** Sözleşmeyi bitir (kiracı çıktı) */
function ec_pm_lease_end(array $agent, array $l, array $in): array
{
    global $wpdb;
    $end = ec_pm_datev($in['end'] ?? '') ?: wp_date('Y-m-d');
    $f = ['status' => 'ended', 'end_date' => $end, 'updated_at' => ec_now()];
    if (isset($in['deposit_status'])) {
        $f['deposit_status'] = in_array($in['deposit_status'], ['held', 'returned', 'partial', 'none'], true) ? $in['deposit_status'] : $l['deposit_status'];
    }
    if (array_key_exists('deposit_note', $in)) {
        $f['deposit_note'] = ec_pm_str($in['deposit_note'], 255);
    }
    $wpdb->update(ec_table('pm_leases'), $f, ['id' => $l['id']]);
    // Bitişten sonraki dönemlerin ödenmemiş kira satırları silinir
    $wpdb->query($wpdb->prepare('DELETE FROM ' . ec_table('pm_charges') . " WHERE lease_id = %d AND kind = 'rent' AND paid = 0 AND period > %s", $l['id'], substr($end, 0, 7)));
    if (!empty($in['make_empty'])) {
        $wpdb->update(ec_table('pm_props'), ['kind' => 'empty', 'updated_at' => ec_now()], ['id' => $l['prop_id']]);
    }
    return ec_pm_row('pm_leases', (int) $l['id'], (int) $agent['id']);
}

/** @return array|WP_Error */
function ec_pm_charge_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $aid = (int) $agent['id'];
    if ($row) {
        $f = [];
        if (array_key_exists('paid', $in)) {
            $f['paid'] = max(0, (float) ec_pm_num($in['paid']));
            $f['paid_on'] = $f['paid'] > 0 ? (ec_pm_datev($in['paid_on'] ?? '') ?: wp_date('Y-m-d')) : null;
            $f['method'] = $f['paid'] > 0 ? (in_array($in['method'] ?? '', ['cash', 'bank', 'card', 'other'], true) ? $in['method'] : 'bank') : null;
        }
        if (array_key_exists('amount', $in)) {
            $f['amount'] = max(0, (float) ec_pm_num($in['amount']));
        }
        if (array_key_exists('note', $in)) {
            $f['note'] = ec_pm_str($in['note'], 255);
        }
        if (array_key_exists('due', $in) && ($d = ec_pm_datev($in['due']))) {
            $f['due_date'] = $d;
        }
        if ($f) {
            $wpdb->update(ec_table('pm_charges'), $f, ['id' => $row['id']]);
        }
        return ec_pm_row('pm_charges', (int) $row['id'], $aid);
    }
    $prop = ec_pm_row('pm_props', (int) ($in['prop_id'] ?? 0), $aid);
    if (!$prop) {
        return new WP_Error('ec_invalid', ec_pm_t('not_found', ec_pm_lang($agent)), ['status' => 404]);
    }
    $kind = in_array($in['kind'] ?? '', EC_PM_CHARGE_KINDS, true) ? $in['kind'] : 'other';
    $due = ec_pm_datev($in['due'] ?? '') ?: wp_date('Y-m-d');
    $amount = max(0, (float) ec_pm_num($in['amount'] ?? 0));
    $paid = max(0, (float) ec_pm_num($in['paid'] ?? 0));
    $lease = ec_pm_active_lease((int) $prop['id']);
    $wpdb->insert(ec_table('pm_charges'), ['account_id' => $aid, 'prop_id' => $prop['id'], 'lease_id' => $kind === 'rent' && $lease ? $lease['id'] : 0, 'kind' => $kind,
        'period' => preg_match('/^\d{4}-\d{2}$/', (string) ($in['period'] ?? '')) ? $in['period'] : substr($due, 0, 7), 'due_date' => $due, 'amount' => $amount,
        'paid' => $paid, 'paid_on' => $paid > 0 ? (ec_pm_datev($in['paid_on'] ?? '') ?: wp_date('Y-m-d')) : null, 'currency' => ec_pm_cur($in['cur'] ?? 'GBP'),
        'note' => ec_pm_str($in['note'] ?? '', 255), 'created_at' => ec_now()]);
    return ec_pm_row('pm_charges', (int) $wpdb->insert_id, $aid);
}

/** @return array|WP_Error */
function ec_pm_person_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $name = ec_pm_str($in['name'] ?? ($row['name'] ?? ''), 120);
    if (!$name) {
        return new WP_Error('ec_invalid', ec_pm_t('name_req', ec_pm_lang($agent)), ['status' => 400]);
    }
    $f = ['name' => $name];
    foreach (['company' => 120, 'phone' => 40, 'email' => 190] as $k => $len) {
        if (array_key_exists($k, $in)) {
            $f[$k] = ec_pm_str($in[$k], $len);
        }
    }
    if (isset($f['email']) && $f['email'] && !is_email($f['email'])) {
        $f['email'] = null;
    }
    if (isset($in['lang'])) {
        $f['lang'] = ec_pm_lng($in['lang']);
    }
    if (isset($in['role']) && !$row) {
        $f['role'] = in_array($in['role'], EC_PM_ROLES, true) ? $in['role'] : 'cleaner';
    }
    if (isset($in['active'])) {
        $f['active'] = $in['active'] ? 1 : 0;
    }
    if ($row) {
        $wpdb->update(ec_table('pm_people'), $f, ['id' => $row['id']]);
        return ec_pm_row('pm_people', (int) $row['id'], $aid);
    }
    $wpdb->insert(ec_table('pm_people'), $f + ['account_id' => $aid, 'token' => ec_pm_token(), 'tg_code' => 'PM' . strtoupper(wp_generate_password(8, false, false)), 'created_at' => ec_now()]);
    return ec_pm_row('pm_people', (int) $wpdb->insert_id, $aid);
}

/** @return array|WP_Error */
function ec_pm_task_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $propId = (int) ($row['prop_id'] ?? $in['prop_id'] ?? 0);
    $prop = ec_pm_row('pm_props', $propId, $aid);
    if (!$prop) {
        return new WP_Error('ec_invalid', ec_pm_t('not_found', ec_pm_lang($agent)), ['status' => 404]);
    }
    $f = ['updated_at' => ec_now()];
    if (isset($in['kind'])) {
        $f['kind'] = in_array($in['kind'], ['clean', 'repair', 'check', 'other'], true) ? $in['kind'] : 'other';
    }
    if (array_key_exists('title', $in)) {
        $f['title'] = ec_pm_str($in['title']);
    }
    if (array_key_exists('body', $in)) {
        $f['body'] = ec_pm_text($in['body']);
    }
    if (array_key_exists('due', $in)) {
        $f['due_date'] = ec_pm_datev($in['due']);
    }
    if (array_key_exists('person_id', $in)) {
        $pid = (int) $in['person_id'];
        $f['person_id'] = $pid && ec_pm_row('pm_people', $pid, $aid) ? $pid : null;
        if (!$row || (int) $row['person_id'] !== (int) $f['person_id']) {
            $f['notified'] = 0;
        }
    }
    if (array_key_exists('cost', $in)) {
        $f['cost'] = ec_pm_num($in['cost']);
        $f['currency'] = ec_pm_cur($in['cur'] ?? 'GBP');
    }
    if (isset($in['status']) && in_array($in['status'], ['new', 'open', 'done', 'cancel'], true)) {
        $f['status'] = $in['status'];
        if ($in['status'] === 'done' && (!$row || $row['status'] !== 'done')) {
            $f['done_at'] = ec_now();
        }
    }
    if (array_key_exists('done_note', $in)) {
        $f['done_note'] = ec_pm_str($in['done_note'], 255);
    }
    if ($row) {
        $wpdb->update(ec_table('pm_tasks'), $f, ['id' => $row['id']]);
        $id = (int) $row['id'];
    } else {
        $wpdb->insert(ec_table('pm_tasks'), $f + ['account_id' => $aid, 'prop_id' => $propId, 'status' => $f['status'] ?? 'open', 'source' => 'manual', 'created_at' => ec_now()]);
        $id = (int) $wpdb->insert_id;
    }
    $t = ec_pm_row('pm_tasks', $id, $aid);
    ec_pm_task_after($t, $row);
    return $t;
}

/** İş kaydından sonra: temizlik bitince ev hazır; masraf gidere yazılır; atanana bildirim */
function ec_pm_task_after(array $t, ?array $old): void
{
    global $wpdb;
    $P = ec_table('pm_props');
    if ($t['kind'] === 'clean') {
        if ($t['status'] === 'done') {
            $wpdb->update($P, ['clean_status' => 'ready', 'updated_at' => ec_now()], ['id' => $t['prop_id']]);
        } elseif ($t['status'] === 'open' && $t['due_date'] && $t['due_date'] <= wp_date('Y-m-d')) {
            $wpdb->query($wpdb->prepare("UPDATE $P SET clean_status = 'dirty' WHERE id = %d AND clean_status = 'ready'", $t['prop_id']));
        }
    }
    if ($t['kind'] === 'repair' && $t['status'] !== 'done' && $t['status'] !== 'cancel') {
        $wpdb->query($wpdb->prepare("UPDATE $P SET clean_status = 'issue' WHERE id = %d AND clean_status = 'ready'", $t['prop_id']));
    }
    if ($t['kind'] === 'repair' && $t['status'] === 'done' && $old && $old['status'] !== 'done') {
        $open = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_tasks') . " WHERE prop_id = %d AND kind = 'repair' AND status IN ('new','open')", $t['prop_id']));
        if (!$open) {
            $wpdb->query($wpdb->prepare("UPDATE $P SET clean_status = 'ready' WHERE id = %d AND clean_status = 'issue'", $t['prop_id']));
        }
    }
    // Tamamlanan işin masrafı gidere bir kez yazılır
    if ($t['status'] === 'done' && (float) $t['cost'] > 0 && !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('pm_expenses') . ' WHERE task_id = %d', $t['id']))) {
        $wpdb->insert(ec_table('pm_expenses'), ['account_id' => $t['account_id'], 'prop_id' => $t['prop_id'], 'date' => wp_date('Y-m-d'),
            'category' => $t['kind'] === 'clean' ? 'clean' : 'repair', 'amount' => $t['cost'], 'currency' => $t['currency'] ?: 'GBP',
            'note' => mb_substr((string) ($t['title'] ?: ''), 0, 255) ?: null, 'task_id' => $t['id'], 'created_at' => ec_now()]);
    }
    if ($t['person_id'] && !(int) $t['notified'] && in_array($t['status'], ['new', 'open'], true) && function_exists('ec_pm_notify_person_task')) {
        ec_pm_notify_person_task($t);
    }
}

/** @return array|WP_Error */
function ec_pm_booking_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $prop = $row ? ec_pm_prop_by_unit((int) $row['unit_id'], $aid) : ec_pm_row('pm_props', (int) ($in['prop_id'] ?? 0), $aid);
    if (!$prop) {
        return new WP_Error('ec_invalid', ec_pm_t('not_found', ec_pm_lang($agent)), ['status' => 404]);
    }
    if (!$prop['unit_id']) {
        ec_pm_prop_unit($agent, $prop);
        $prop = ec_pm_row('pm_props', (int) $prop['id'], $aid);
    }
    $unit = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('units') . ' WHERE id = %d', $prop['unit_id']), ARRAY_A);
    $res = ec_booking_save($unit, $in, $row);
    if (is_wp_error($res)) {
        return $res;
    }
    $bid = (int) (is_array($res) ? ($res['id'] ?? 0) : $res);
    if (!$bid) {
        $bid = $row ? (int) $row['id'] : (int) $wpdb->get_var($wpdb->prepare('SELECT MAX(id) FROM ' . ec_table('bookings') . ' WHERE unit_id = %d', $unit['id']));
    }
    $x = [];
    if (array_key_exists('lang', $in)) {
        $x['guest_lang'] = ec_pm_lng($in['lang']);
    }
    if (array_key_exists('guests', $in)) {
        $x['guests'] = $in['guests'] !== '' ? max(0, min(99, (int) $in['guests'])) : null;
    }
    if (array_key_exists('time', $in)) {
        $x['checkin_time'] = preg_match('/^\d{1,2}:\d{2}$/', (string) $in['time']) ? str_pad((string) $in['time'], 5, '0', STR_PAD_LEFT) : null;
    }
    if ($x && $bid) {
        $wpdb->update(ec_table('bookings'), $x, ['id' => $bid]);
    }
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE id = %d', $bid), ARRAY_A) ?: [];
}

function ec_pm_prop_by_unit(int $unit_id, int $account_id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . ' WHERE unit_id = %d AND account_id = %d', $unit_id, $account_id), ARRAY_A);
    return $r ?: null;
}

/** Excel'den yapıştırılan satırlar → mülk (+ kiracı). @return array{added:int, errors:array} */
function ec_pm_import(array $agent, array $rows): array
{
    $added = 0;
    $errs = [];
    $lang = ec_pm_lang($agent);
    $owners = [];
    global $wpdb;
    foreach ($wpdb->get_results($wpdb->prepare('SELECT id, name FROM ' . ec_table('pm_people') . " WHERE account_id = %d AND role = 'owner'", $agent['id']), ARRAY_A) as $o) {
        $owners[mb_strtolower($o['name'])] = (int) $o['id'];
    }
    // Aynı liste ikinci kez yapıştırılırsa çift kayıt olmasın: aynı ad (ve kod) zaten varsa satır atlanır
    $have = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT name, code FROM ' . ec_table('pm_props') . ' WHERE account_id = %d AND archived = 0', $agent['id']), ARRAY_A) as $x) {
        $have[mb_strtolower(trim($x['name'])) . '|' . mb_strtolower(trim((string) $x['code']))] = 1;
    }
    $skipped = 0;
    foreach (array_slice($rows, 0, 500) as $i => $r) {
        if (!is_array($r) || empty(trim((string) ($r['name'] ?? '')))) {
            continue;
        }
        $key = mb_strtolower(trim((string) $r['name'])) . '|' . mb_strtolower(trim((string) ($r['code'] ?? '')));
        if (isset($have[$key])) {
            $skipped++;
            continue;
        }
        $have[$key] = 1;
        $ok = ec_pm_can_write($agent, true);
        if (is_wp_error($ok)) {
            $errs[] = ['row' => $i + 1, 'msg' => $ok->get_error_message()];
            break;
        }
        $kind = (string) ($r['kind'] ?? '');
        $kind = in_array($kind, EC_PM_KINDS, true) ? $kind : (!empty($r['tenant']) || !empty($r['rent']) ? 'long' : 'empty');
        $city = '';
        foreach (ec_cities() as $ck => $c) {
            if ($r['city'] ?? '' ? (mb_strtolower(trim((string) $r['city'])) === mb_strtolower($ck) || in_array(mb_strtolower(trim((string) $r['city'])), array_map('mb_strtolower', (array) $c['name']), true)) : false) {
                $city = $ck;
            }
        }
        $ownerId = null;
        if (!empty($r['owner'])) {
            $on = mb_strtolower(trim((string) $r['owner']));
            if (!isset($owners[$on])) {
                $op = ec_pm_person_save($agent, ['role' => 'owner', 'name' => $r['owner'], 'phone' => $r['owner_phone'] ?? '']);
                if (!is_wp_error($op)) {
                    $owners[$on] = (int) $op['id'];
                }
            }
            $ownerId = $owners[$on] ?? null;
        }
        $p = ec_pm_prop_save($agent, ['name' => $r['name'], 'code' => $r['code'] ?? '', 'group' => $r['group'] ?? '', 'kind' => $kind, 'city' => $city, 'address' => $r['address'] ?? '',
            'aidat' => $r['aidat'] ?? '', 'aidat_cur' => $r['cur'] ?? 'GBP', 'owner_id' => $ownerId]);
        if (is_wp_error($p)) {
            $errs[] = ['row' => $i + 1, 'msg' => $p->get_error_message()];
            continue;
        }
        if ($kind === 'long' && (!empty($r['tenant']) || !empty($r['rent']))) {
            $l = ec_pm_lease_save($agent, ['prop_id' => $p['id'], 'name' => $r['tenant'] ?? '', 'phone' => $r['phone'] ?? '', 'rent' => $r['rent'] ?? 0,
                'cur' => $r['cur'] ?? 'GBP', 'due_day' => $r['due_day'] ?? 1, 'start' => $r['start'] ?? '', 'end' => $r['end'] ?? '', 'deposit' => $r['deposit'] ?? '', 'lang' => $r['lang'] ?? 'tr']);
            if (is_wp_error($l)) {
                $errs[] = ['row' => $i + 1, 'msg' => $l->get_error_message()];
            }
        }
        $added++;
    }
    return ['added' => $added, 'skipped' => $skipped, 'errors' => $errs];
}

/** Aylık rapor: mülk başına gelir (tahsil edilen kira), gider, aidat, yönetim ücreti, net. $owner_id verilirse yalnız onun mülkleri. */
function ec_pm_report(int $account_id, string $month, ?int $owner_id = null): array
{
    global $wpdb;
    $from = $month . '-01';
    $to = wp_date('Y-m-t', strtotime($from . ' 12:00:00'));
    $where = $owner_id ? $wpdb->prepare(' AND owner_id = %d', $owner_id) : '';
    $props = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . " WHERE account_id = %d$where ORDER BY group_name, code, name", $account_id), ARRAY_A);
    $rows = [];
    $tot = ['income' => 0.0, 'expense' => 0.0, 'fee' => 0.0, 'net' => 0.0, 'due' => 0.0];
    foreach ($props as $p) {
        $inc = [];
        $due = [];
        foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_charges') . " WHERE prop_id = %d AND kind = 'rent' AND ((paid_on BETWEEN %s AND %s) OR period = %s)", $p['id'], $from, $to, $month), ARRAY_A) as $c) {
            if ($c['paid_on'] && $c['paid_on'] >= $from && $c['paid_on'] <= $to) {
                $inc[] = ec_to_gbp((float) $c['paid'], $c['currency']);
            }
            if ($c['period'] === $month) {
                $due[] = ec_to_gbp((float) $c['amount'], $c['currency']);
            }
        }
        // Günlük kiralık geliri: bu ay çıkışı olan rezervasyonların fiyatı
        if ($p['unit_id']) {
            foreach ($wpdb->get_results($wpdb->prepare('SELECT price, currency FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND check_out BETWEEN %s AND %s AND price IS NOT NULL', $p['unit_id'], $from, $to), ARRAY_A) as $b) {
                $inc[] = ec_to_gbp((float) $b['price'], $b['currency'] ?: 'GBP');
            }
        }
        $exp = 0.0;
        $expList = [];
        foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_expenses') . ' WHERE prop_id = %d AND date BETWEEN %s AND %s ORDER BY date', $p['id'], $from, $to), ARRAY_A) as $e) {
            $exp += ec_to_gbp((float) $e['amount'], $e['currency']);
            $expList[] = ['date' => $e['date'], 'category' => $e['category'], 'amount' => (float) $e['amount'], 'cur' => $e['currency'], 'note' => $e['note']];
        }
        // Ev sahibinin ödediği aidat (ödendiyse) gider sayılır
        foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_charges') . " WHERE prop_id = %d AND kind = 'aidat' AND paid_on BETWEEN %s AND %s", $p['id'], $from, $to), ARRAY_A) as $c) {
            if ($p['aidat_payer'] === 'owner' && (float) $c['paid'] > 0) {
                $exp += ec_to_gbp((float) $c['paid'], $c['currency']);
                $expList[] = ['date' => $c['paid_on'], 'category' => 'aidat', 'amount' => (float) $c['paid'], 'cur' => $c['currency'], 'note' => null];
            }
        }
        $income = array_sum($inc);
        $fee = $p['fee_pct'] ? round($income * (float) $p['fee_pct'] / 100, 2) : 0.0;
        $net = $income - $exp - $fee;
        if (!$income && !$exp && !array_sum($due) && $p['archived']) {
            continue;
        }
        $rows[] = ['id' => (int) $p['id'], 'code' => $p['code'], 'name' => $p['name'], 'group' => $p['group_name'], 'kind' => $p['kind'], 'owner_id' => $p['owner_id'] ? (int) $p['owner_id'] : null,
            'due' => round(array_sum($due), 2), 'income' => round($income, 2), 'expense' => round($exp, 2), 'fee' => $fee, 'net' => round($net, 2), 'expenses' => $expList];
        $tot['income'] += $income;
        $tot['expense'] += $exp;
        $tot['fee'] += $fee;
        $tot['net'] += $net;
        $tot['due'] += array_sum($due);
    }
    return ['month' => $month, 'rows' => $rows, 'total' => array_map(fn($v) => round($v, 2), $tot)];
}

/* ================= REST ================= */

function ec_pm_rest_agent(WP_REST_Request $r): ?array
{
    $a = ec_rest_agent($r);
    return $a && in_array($a['status'], ['active', 'pending'], true) ? $a : null;
}

add_action('rest_api_init', function () {
    $auth = function (WP_REST_Request $r) {
        return ec_pm_rest_agent($r) ? true : new WP_Error('ec_unauthorized', 'Giriş yapın', ['status' => 401]);
    };
    $lang = fn(WP_REST_Request $r) => in_array($r->get_param('lang'), EC_LANGS, true) ? $r->get_param('lang') : 'tr';
    $in = fn(WP_REST_Request $r) => (array) ($r->get_json_params() ?: $r->get_body_params());
    $rid = fn(WP_REST_Request $r) => (int) ($r->get_url_params()['id'] ?? 0);
    $write = function (WP_REST_Request $r, bool $adding = false) {
        $a = ec_pm_rest_agent($r);
        $ok = ec_pm_can_write($a, $adding);
        return is_wp_error($ok) ? $ok : $a;
    };
    $route = fn(string $path, array $methods) => register_rest_route(EC_NS, '/me/pm' . $path, array_map(fn($m, $cb) => ['methods' => $m, 'permission_callback' => $auth, 'callback' => $cb], array_keys($methods), $methods));

    $route('', ['GET' => fn(WP_REST_Request $r) => ec_pm_dataset(ec_pm_rest_agent($r), $lang($r))]);

    // 1.37: logolu bağlantı sayfaları (100+ paket)
    $route('/brand', ['PUT' => function (WP_REST_Request $r) use ($in) {
        $a = ec_pm_rest_agent($r);
        if (!ec_pm_brand_eligible($a)) {
            return new WP_Error('ec_pm_brand', ec_pm_t('brand_plan'), ['status' => 402]);
        }
        $d = $in($r);
        $c = (string) ($d['color'] ?? '');
        update_option('ec_pm_brand_' . (int) $a['id'], ['on' => !empty($d['on']) ? 1 : 0, 'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : ''], false);
        return ['ok' => true];
    }]);

    // Mülkler
    $route('/props', ['POST' => function (WP_REST_Request $r) use ($write, $in, $lang) {
        $a = $write($r, true);
        if (is_wp_error($a)) {
            return $a;
        }
        $p = ec_pm_prop_save($a, $in($r));
        return is_wp_error($p) ? $p : ['ok' => true, 'id' => (int) $p['id']];
    }]);
    $route('/props/(?P<id>\d+)', [
        'PUT' => function (WP_REST_Request $r) use ($in, $rid) {
            $a = ec_pm_rest_agent($r);
            $row = ec_pm_row('pm_props', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $data = $in($r);
            // Arşive kaldırma salt okunurda da serbest; arşivden çıkarma yeni mülk eklemek gibi sayılır
            if (array_keys($data) === ['archived'] && !empty($data['archived'])) {
                $ok = true;
            } elseif (array_key_exists('archived', $data) && empty($data['archived']) && (int) $row['archived']) {
                $ok = ec_pm_can_write($a, true);
            } else {
                $ok = ec_pm_can_write($a);
            }
            if (is_wp_error($ok)) {
                return $ok;
            }
            $p = ec_pm_prop_save($a, $data, $row);
            return is_wp_error($p) ? $p : ['ok' => true];
        },
        'DELETE' => function (WP_REST_Request $r) use ($rid) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $row = ec_pm_row('pm_props', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            ec_pm_prop_delete($row);
            return ['ok' => true];
        },
    ]);
    $route('/props/(?P<id>\d+)/to-listing', ['POST' => function (WP_REST_Request $r) use ($rid) {
        $a = ec_pm_rest_agent($r);
        $row = ec_pm_row('pm_props', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        $res = ec_pm_to_listing($a, $row);
        if (is_wp_error($res)) {
            return $res;
        }
        return $res + ['edit' => add_query_arg(['bolum' => 'ilan', 'id' => $res['id']], ec_url_section('panel', ec_pm_lang($a)))];
    }]);
    $route('/import', ['POST' => function (WP_REST_Request $r) use ($in) {
        $a = ec_pm_rest_agent($r);
        return ec_pm_import($a, (array) ($in($r)['rows'] ?? []));
    }]);
    $route('/props/(?P<id>\d+)/ical', ['POST' => function (WP_REST_Request $r) use ($write, $rid, $in) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $row = ec_pm_row('pm_props', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        $u = ec_pm_prop_unit($a, $row, array_key_exists('ical_in', $in($r)) ? (string) $in($r)['ical_in'] : null);
        return ['ok' => true] + ($u && $u['ical_in'] ? ec_unit_ical_import($u) : []);
    }]);

    // Kiracı / sözleşme
    $route('/leases', ['POST' => function (WP_REST_Request $r) use ($write, $in) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $l = ec_pm_lease_save($a, $in($r));
        return is_wp_error($l) ? $l : ['ok' => true, 'id' => (int) $l['id']];
    }]);
    $route('/leases/(?P<id>\d+)', ['PUT' => function (WP_REST_Request $r) use ($write, $in, $rid) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $row = ec_pm_row('pm_leases', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        $l = ec_pm_lease_save($a, $in($r), $row);
        return is_wp_error($l) ? $l : ['ok' => true];
    }]);
    $route('/leases/(?P<id>\d+)/end', ['POST' => function (WP_REST_Request $r) use ($write, $in, $rid) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $row = ec_pm_row('pm_leases', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        ec_pm_lease_end($a, $row, $in($r));
        return ['ok' => true];
    }]);

    // Tahsilatlar (kira, aidat, faturalar)
    $route('/charges', ['POST' => function (WP_REST_Request $r) use ($write, $in) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $c = ec_pm_charge_save($a, $in($r));
        return is_wp_error($c) ? $c : ['ok' => true, 'id' => (int) $c['id']];
    }]);
    $route('/charges/(?P<id>\d+)', [
        'PUT' => function (WP_REST_Request $r) use ($write, $in, $rid) {
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $row = ec_pm_row('pm_charges', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $c = ec_pm_charge_save($a, $in($r), $row);
            return is_wp_error($c) ? $c : ['ok' => true];
        },
        'DELETE' => function (WP_REST_Request $r) use ($write, $rid) {
            global $wpdb;
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $row = ec_pm_row('pm_charges', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            if (in_array($row['kind'], ['rent', 'aidat'], true)) {
                // Otomatik satır silinmez, tutarı sıfırlanır (yeniden üretilmesin)
                $wpdb->update(ec_table('pm_charges'), ['amount' => 0, 'paid' => 0, 'note' => 'iptal'], ['id' => $row['id']]);
            } else {
                $wpdb->delete(ec_table('pm_charges'), ['id' => $row['id']]);
            }
            return ['ok' => true];
        },
    ]);

    // Giderler
    $route('/expenses', [
        'GET' => function (WP_REST_Request $r) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $q = $wpdb->prepare('SELECT * FROM ' . ec_table('pm_expenses') . ' WHERE account_id = %d', $a['id']);
            if ($pid = (int) $r->get_param('prop_id')) {
                $q .= $wpdb->prepare(' AND prop_id = %d', $pid);
            }
            if (preg_match('/^\d{4}$/', (string) $r->get_param('year'))) {
                $q .= $wpdb->prepare(' AND date BETWEEN %s AND %s', $r->get_param('year') . '-01-01', $r->get_param('year') . '-12-31');
            }
            $rows = $wpdb->get_results($q . ' ORDER BY date DESC, id DESC LIMIT 2000', ARRAY_A);
            $files = ec_pm_files_present((int) $a['id'], array_column($rows, 'file_id'));
            return array_map(fn($e) => ['id' => (int) $e['id'], 'prop_id' => (int) $e['prop_id'], 'date' => $e['date'], 'category' => $e['category'], 'amount' => (float) $e['amount'],
                'cur' => $e['currency'], 'note' => $e['note'], 'file' => $files[(int) $e['file_id']] ?? null, 'task_id' => $e['task_id'] ? (int) $e['task_id'] : null], $rows);
        },
        'POST' => function (WP_REST_Request $r) use ($write, $in) {
            global $wpdb;
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $d = $in($r);
            $prop = ec_pm_row('pm_props', (int) ($d['prop_id'] ?? 0), (int) $a['id']);
            if (!$prop) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $fid = (int) ($d['file_id'] ?? 0);
            $wpdb->insert(ec_table('pm_expenses'), ['account_id' => $a['id'], 'prop_id' => $prop['id'], 'date' => ec_pm_datev($d['date'] ?? '') ?: wp_date('Y-m-d'),
                'category' => in_array($d['category'] ?? '', EC_PM_EXP_CATS, true) ? $d['category'] : 'other', 'amount' => max(0, (float) ec_pm_num($d['amount'] ?? 0)),
                'currency' => ec_pm_cur($d['cur'] ?? 'GBP'), 'note' => ec_pm_str($d['note'] ?? '', 255), 'file_id' => $fid && ec_pm_row('pm_files', $fid, (int) $a['id']) ? $fid : null, 'created_at' => ec_now()]);
            return ['ok' => true, 'id' => (int) $wpdb->insert_id];
        },
    ]);
    $route('/expenses/(?P<id>\d+)', ['DELETE' => function (WP_REST_Request $r) use ($rid) {
        global $wpdb;
        $a = ec_pm_rest_agent($r);
        $row = ec_pm_row('pm_expenses', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        $wpdb->delete(ec_table('pm_expenses'), ['id' => $row['id']]);
        return ['ok' => true];
    }]);

    // Rezervasyonlar (günlük kiralık)
    $route('/bookings', ['POST' => function (WP_REST_Request $r) use ($write, $in) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $b = ec_pm_booking_save($a, $in($r));
        return is_wp_error($b) ? $b : ['ok' => true, 'id' => (int) ($b['id'] ?? 0)];
    }]);
    $route('/bookings/(?P<id>\d+)', [
        'PUT' => function (WP_REST_Request $r) use ($write, $in, $rid) {
            global $wpdb;
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $row = ec_pm_booking_row($rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $b = ec_pm_booking_save($a, $in($r), $row);
            return is_wp_error($b) ? $b : ['ok' => true];
        },
        'DELETE' => function (WP_REST_Request $r) use ($rid) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $row = ec_pm_booking_row($rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $wpdb->delete(ec_table('bookings'), ['id' => $row['id']]);
            $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('pm_tasks') . " SET status = 'cancel', updated_at = %s WHERE booking_id = %d AND status IN ('new','open')", ec_now(), $row['id']));
            return ['ok' => true];
        },
    ]);

    // Kişiler (sahip, temizlikçi, tamirci)
    $route('/people', ['POST' => function (WP_REST_Request $r) use ($write, $in) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $p = ec_pm_person_save($a, $in($r));
        return is_wp_error($p) ? $p : ['ok' => true, 'id' => (int) $p['id'], 'person' => ec_pm_person_present($p)];
    }]);
    $route('/people/(?P<id>\d+)', [
        'PUT' => function (WP_REST_Request $r) use ($write, $in, $rid) {
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $row = ec_pm_row('pm_people', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $d = $in($r);
            if (!empty($d['new_link'])) {
                global $wpdb;
                $wpdb->update(ec_table('pm_people'), ['token' => ec_pm_token()], ['id' => $row['id']]);
                $row = ec_pm_row('pm_people', (int) $row['id'], (int) $a['id']);
            }
            $p = ec_pm_person_save($a, $d + ['name' => $row['name']], $row);
            return is_wp_error($p) ? $p : ['ok' => true, 'person' => ec_pm_person_present($p)];
        },
        'DELETE' => function (WP_REST_Request $r) use ($rid) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $row = ec_pm_row('pm_people', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $wpdb->delete(ec_table('pm_people'), ['id' => $row['id']]);
            $wpdb->update(ec_table('pm_props'), ['owner_id' => null], ['owner_id' => $row['id'], 'account_id' => $a['id']]);
            $wpdb->update(ec_table('pm_props'), ['cleaner_id' => null], ['cleaner_id' => $row['id'], 'account_id' => $a['id']]);
            $wpdb->update(ec_table('pm_tasks'), ['person_id' => null], ['person_id' => $row['id'], 'account_id' => $a['id']]);
            return ['ok' => true];
        },
    ]);

    // İşler (temizlik, tamir, kontrol)
    $route('/tasks', ['POST' => function (WP_REST_Request $r) use ($write, $in) {
        $a = $write($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $t = ec_pm_task_save($a, $in($r));
        return is_wp_error($t) ? $t : ['ok' => true, 'id' => (int) $t['id']];
    }]);
    $route('/tasks/(?P<id>\d+)', [
        'PUT' => function (WP_REST_Request $r) use ($write, $in, $rid) {
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $row = ec_pm_row('pm_tasks', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $t = ec_pm_task_save($a, $in($r), $row);
            return is_wp_error($t) ? $t : ['ok' => true];
        },
        'DELETE' => function (WP_REST_Request $r) use ($rid) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $row = ec_pm_row('pm_tasks', $rid($r), (int) $a['id']);
            if (!$row) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $wpdb->delete(ec_table('pm_tasks'), ['id' => $row['id']]);
            return ['ok' => true];
        },
    ]);

    // Giriş / çıkış tutanakları
    $route('/checks', [
        'GET' => function (WP_REST_Request $r) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_checks') . ' WHERE account_id = %d AND prop_id = %d ORDER BY date DESC, id DESC LIMIT 50', $a['id'], (int) $r->get_param('prop_id')), ARRAY_A);
            $out = [];
            foreach ($rows as $c) {
                $items = json_decode((string) $c['items'], true) ?: [];
                $files = ec_pm_files_present((int) $a['id'], array_merge(...array_map(fn($it) => array_map('intval', (array) ($it['files'] ?? [])), $items ?: [[]])));
                foreach ($items as &$it) {
                    $it['files'] = array_values(array_filter(array_map(fn($i) => $files[(int) $i] ?? null, (array) ($it['files'] ?? []))));
                }
                unset($it);
                $out[] = ['id' => (int) $c['id'], 'prop_id' => (int) $c['prop_id'], 'lease_id' => $c['lease_id'] ? (int) $c['lease_id'] : null, 'kind' => $c['kind'], 'date' => $c['date'], 'items' => $items, 'note' => $c['note']];
            }
            return $out;
        },
        'POST' => function (WP_REST_Request $r) use ($write, $in) {
            global $wpdb;
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $d = $in($r);
            $prop = ec_pm_row('pm_props', (int) ($d['prop_id'] ?? 0), (int) $a['id']);
            if (!$prop) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $items = [];
            foreach (array_slice((array) ($d['items'] ?? []), 0, 80) as $it) {
                $n = ec_pm_str($it['name'] ?? '', 120);
                if (!$n) {
                    continue;
                }
                $files = array_values(array_filter(array_map('intval', (array) ($it['files'] ?? [])), fn($i) => ec_pm_row('pm_files', $i, (int) $a['id'])));
                $items[] = ['name' => $n, 'state' => in_array($it['state'] ?? '', ['good', 'worn', 'broken', 'missing'], true) ? $it['state'] : 'good', 'note' => ec_pm_str($it['note'] ?? '', 255), 'files' => array_slice($files, 0, 10)];
            }
            $lease = ec_pm_active_lease((int) $prop['id']);
            $wpdb->insert(ec_table('pm_checks'), ['account_id' => $a['id'], 'prop_id' => $prop['id'], 'lease_id' => $lease['id'] ?? null, 'kind' => ($d['kind'] ?? '') === 'out' ? 'out' : 'in',
                'date' => ec_pm_datev($d['date'] ?? '') ?: wp_date('Y-m-d'), 'items' => wp_json_encode($items, JSON_UNESCAPED_UNICODE), 'note' => ec_pm_text($d['note'] ?? ''), 'created_at' => ec_now()]);
            return ['ok' => true, 'id' => (int) $wpdb->insert_id];
        },
    ]);
    $route('/checks/(?P<id>\d+)', ['DELETE' => function (WP_REST_Request $r) use ($rid) {
        global $wpdb;
        $a = ec_pm_rest_agent($r);
        $row = ec_pm_row('pm_checks', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        $wpdb->delete(ec_table('pm_checks'), ['id' => $row['id']]);
        return ['ok' => true];
    }]);

    // Dosyalar
    $route('/files', [
        'GET' => function (WP_REST_Request $r) {
            global $wpdb;
            $a = ec_pm_rest_agent($r);
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . ' WHERE account_id = %d AND prop_id = %d ORDER BY id DESC LIMIT 300', $a['id'], (int) $r->get_param('prop_id')), ARRAY_A);
            return array_map('ec_pm_file_present', $rows);
        },
        'POST' => function (WP_REST_Request $r) use ($write) {
            $a = $write($r);
            if (is_wp_error($a)) {
                return $a;
            }
            $files = $r->get_file_params();
            $pid = (int) $r->get_param('prop_id');
            if ($pid && !ec_pm_row('pm_props', $pid, (int) $a['id'])) {
                return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
            }
            $f = ec_pm_file_store((int) $a['id'], (array) ($files['file'] ?? []), $pid ?: null);
            return is_wp_error($f) ? $f : ec_pm_file_present($f);
        },
    ]);
    $route('/files/(?P<id>\d+)', ['DELETE' => function (WP_REST_Request $r) use ($rid) {
        $a = ec_pm_rest_agent($r);
        $row = ec_pm_row('pm_files', $rid($r), (int) $a['id']);
        if (!$row) {
            return new WP_Error('ec_not_found', ec_pm_t('not_found'), ['status' => 404]);
        }
        ec_pm_file_delete($row);
        return ['ok' => true];
    }]);

    // Rapor
    $route('/report', ['GET' => function (WP_REST_Request $r) {
        $a = ec_pm_rest_agent($r);
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $r->get_param('month')) ? $r->get_param('month') : wp_date('Y-m');
        return ec_pm_report((int) $a['id'], $m, (int) $r->get_param('owner') ?: null);
    }]);
    // Telegram sabah özeti aç / kapat
    $route('/settings', ['POST' => function (WP_REST_Request $r) use ($in) {
        $a = ec_pm_rest_agent($r);
        $off = (array) get_option('ec_pm_digest_off', []);
        if (!empty($in($r)['digest'])) {
            unset($off[(int) $a['id']]);
        } else {
            $off[(int) $a['id']] = 1;
        }
        update_option('ec_pm_digest_off', $off, false);
        return ['ok' => true];
    }]);
});

function ec_pm_booking_row(int $id, int $account_id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT b.* FROM ' . ec_table('bookings') . ' b JOIN ' . ec_table('pm_props') . ' p ON p.unit_id = b.unit_id AND p.account_id = %d WHERE b.id = %d', $account_id, $id), ARRAY_A);
    return $r ?: null;
}

/**
 * 1.37: Boşalan mülkü ilan TASLAĞINA dönüştürür (yayın her zaman emlakçının onayıyla, ilan formundan).
 * Mülk adı → başlık, şehir/adres → konum, son kira → fiyat, mülkün fotoğrafları → ilan fotoğrafları (en çok 15).
 * Mülke zaten bağlı ve silinmemiş bir ilan varsa yeni ilan açılmaz, o ilan döner.
 */
function ec_pm_to_listing(array $agent, array $p)
{
    global $wpdb;
    $lang = ec_pm_lang($agent);
    if (!empty($p['listing_id']) && ($lr = ec_listing_row((int) $p['listing_id'])) && $lr['status'] !== 'deleted') {
        return ['id' => (int) $lr['id'], 'existing' => true, 'status' => $lr['status']];
    }
    if ($p['kind'] === 'own') {
        return new WP_Error('ec_invalid', ec_pm_t('tl_own', $lang), ['status' => 400]);
    }
    if (empty($p['city']) || !isset(ec_cities()[$p['city']])) {
        return new WP_Error('ec_invalid', ec_pm_t('tl_city', $lang), ['status' => 400, 'fields' => ['city' => 'zorunlu']]);
    }
    $daily = $p['kind'] === 'daily';
    $last = $daily ? null : $wpdb->get_row($wpdb->prepare('SELECT rent, currency FROM ' . ec_table('pm_leases') . ' WHERE prop_id = %d ORDER BY start_date DESC, id DESC LIMIT 1', $p['id']), ARRAY_A);
    $in = [
        'mode' => $daily ? 'daily' : 'rent',
        'ptype' => 'konut',
        'city' => $p['city'],
        'district' => $p['address'] ? mb_substr((string) $p['address'], 0, 120) : '',
        'price' => $last ? (float) $last['rent'] : 0,
        'currency' => $last && in_array($last['currency'], EC_CURRENCIES, true) ? $last['currency'] : 'GBP',
        'status' => 'draft',
        'i18n' => [$lang === 'tr' || !in_array($lang, ['en', 'ru'], true) ? 'tr' : $lang => ['title' => mb_substr((string) $p['name'], 0, 150), 'description' => '']],
    ];
    if (!$daily && (float) $p['aidat'] > 0) {
        $in['fee_type'] = 'amount';
        $in['fee_amount'] = (float) $p['aidat'];
    }
    $lid = ec_listing_create($in, (int) $agent['id'], 'pm');
    if (is_wp_error($lid)) {
        return $lid;
    }
    $n = 0;
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . " WHERE prop_id = %d AND account_id = %d AND mime LIKE 'image/%%' ORDER BY id LIMIT 15", $p['id'], $agent['id']), ARRAY_A) as $f) {
        $src = ec_pm_dir() . '/' . $f['path'];
        if (is_file($src) && !is_wp_error(ec_photo_add($lid, $src))) {
            $n++;
        }
    }
    $wpdb->update(ec_table('pm_props'), ['listing_id' => $lid, 'updated_at' => ec_now()], ['id' => $p['id']]);
    if (!empty($p['unit_id']) && function_exists('ec_stay_relink')) {
        ec_stay_relink((int) $lid, (int) $p['unit_id']); // günlük kiralık mülk: ilan ve AdaBook aynı takvimi kullanır
    }
    return ['id' => (int) $lid, 'existing' => false, 'photos' => $n, 'status' => 'draft'];
}

/** Mülkü ve ona bağlı tüm kayıtları kalıcı siler (kullanıcı onayıyla, ekranda iki kez sorulur) */
function ec_pm_prop_delete(array $p): void
{
    global $wpdb;
    foreach (['pm_leases', 'pm_charges', 'pm_expenses', 'pm_tasks', 'pm_checks'] as $t) {
        $wpdb->delete(ec_table($t), ['prop_id' => $p['id']]);
    }
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . ' WHERE prop_id = %d', $p['id']), ARRAY_A) as $f) {
        ec_pm_file_delete($f);
    }
    if ($p['unit_id']) {
        $wpdb->delete(ec_table('bookings'), ['unit_id' => $p['unit_id']]);
        $wpdb->delete(ec_table('units'), ['id' => $p['unit_id']]);
    }
    $wpdb->delete(ec_table('pm_props'), ['id' => $p['id']]);
}
