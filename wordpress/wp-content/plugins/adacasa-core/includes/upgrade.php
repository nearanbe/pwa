<?php
/**
 * 1.40: Basic → Standart/Premium geçiş teklifi.
 * - Basic kullanan (ya da kullanmış) ve hiç sınırsız paket (Standart, Premium, kurucu) almamış emlakçıya
 *   Standart ya da Premium'un İLK AYI %50 indirimli (yalnız aylık paket, bir kez).
 * - 10 ilan sınırına gelince (yayına çıkan 10. ilan ya da 11. ilan denemesi) Telegram + e-posta ile haber; 7 günde en çok bir kez.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_UPGRADE_PCT = 50;
const EC_UPGRADE_CODES = ['standart', 'premium'];

/** Teklif açık mı? (Emlak → Paketler'den kapatılabilir: ec_upgrade_off = 1) */
function ec_upgrade_on(): bool
{
    return !get_option('ec_upgrade_off');
}

/** Üye ilk ay indirimine uygun mu? */
function ec_upgrade_eligible(?array $agent): bool
{
    global $wpdb;
    if (!$agent || !ec_upgrade_on() || ($agent['kind'] ?? '') === 'sahibi' || (function_exists('ec_package_exempt') && ec_package_exempt($agent))) {
        return false;
    }
    $S = ec_table('subscriptions');
    $aid = (int) $agent['id'];
    $basic = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $S WHERE agent_id = %d AND FIND_IN_SET('live_cap', features)", $aid));
    if (!$basic) {
        return false;
    }
    // Daha önce sınırsız ilan paketi (Standart, Premium, kurucu) almış olan yararlanamaz
    $unl = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $S WHERE agent_id = %d AND FIND_IN_SET('listing', features) AND quota = 0", $aid));
    return $unl === 0;
}

/** İndirimli tutar */
function ec_upgrade_price(float $amount): float
{
    return round($amount * (100 - EC_UPGRADE_PCT) / 100, 2);
}

/** Siparişte uygulanacak mı? (paket kodu aylık Standart/Premium) */
function ec_upgrade_applies(array $agent, int $package_id): bool
{
    return in_array(ec_package_code($package_id), EC_UPGRADE_CODES, true) && ec_upgrade_eligible($agent);
}

/** Basic'te yayındaki ilan sayısı sınırda mı? [kullanılan, sınır] ya da null */
function ec_upgrade_cap_state(array $agent): ?array
{
    foreach (ec_subscriptions_active((int) $agent['id']) as $s) {
        if (ec_subscription_live_cap($s)) {
            return [ec_subscription_live_used((int) $s['id']), (int) $s['quota']];
        }
    }
    return null;
}

/** Sınıra gelince haber ver (7 günde bir) */
function ec_upgrade_nudge(array $agent, bool $force = false): bool
{
    if (!ec_upgrade_on()) {
        return false;
    }
    $st = ec_upgrade_cap_state($agent);
    if (!$st || $st[0] < $st[1]) {
        return false;
    }
    $key = 'ec_upg_nudge_' . (int) $agent['id'];
    if (!$force && get_transient($key)) {
        return false;
    }
    set_transient($key, 1, 7 * DAY_IN_SECONDS);
    $p = ec_plans();
    $url = add_query_arg('bolum', 'paket', ec_url_section('panel', 'tr'));
    $msg = sprintf('Basic paketinizde aynı anda %d ilan sınırına ulaştınız (%d/%d yayında).', $st[1], $st[0], $st[1]) . "\n\n";
    if (ec_upgrade_eligible($agent)) {
        $msg .= sprintf('Basic’ten geçenlere özel: Standart (sınırsız ilan) ilk ay %s yerine %s, Premium (sınırsız ilan + CRM Pro + diğer sitelere aktarım + sosyal medya) ilk ay %s yerine %s.',
            ec_plan_money($p['standart']['amount']), ec_plan_money(ec_upgrade_price((float) $p['standart']['amount'])),
            ec_plan_money($p['premium']['amount']), ec_plan_money(ec_upgrade_price((float) $p['premium']['amount'])));
    } else {
        $msg .= sprintf('Yeni ilan için birini yayından kaldırabilir ya da Standart (%s/ay) veya Premium (%s/ay) ile sınırsız ilana geçebilirsiniz.', ec_plan_money($p['standart']['amount']), ec_plan_money($p['premium']['amount']));
    }
    $msg .= "\n\nPanelim → Paketim: " . $url;
    ec_notify_member($agent, 'İlan sınırına ulaştınız', $msg);
    if (!empty($agent['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($agent['telegram_chat_id'], '📈 ' . $msg);
    }
    return true;
}

/** Hata mesajına eklenecek cümle (ilan formu / Telegram) */
function ec_upgrade_line(string $lang = 'tr'): string
{
    $p = ec_plans();
    $m = [
        'tr' => 'Basic’ten geçenlere özel: Standart ya da Premium’un ilk ayı %%%1$d indirimli (%2$s / %3$s).',
        'en' => 'Moving up from Basic: your first month of Standard or Premium is %1$d%% off (%2$s / %3$s).',
        'ru' => 'При переходе с «Базового»: первый месяц «Стандарта» или «Премиума» со скидкой %1$d%% (%2$s / %3$s).',
        'de' => 'Wechsel von Basic: der erste Monat Standard oder Premium kostet %1$d %% weniger (%2$s / %3$s).',
        'ar' => 'عند الترقية من الباقة الأساسية: خصم %1$d%% على الشهر الأول من القياسية أو المميزة (%2$s / %3$s).',
    ];
    return sprintf($m[$lang] ?? $m['tr'], EC_UPGRADE_PCT, ec_plan_money(ec_upgrade_price((float) $p['standart']['amount'])), ec_plan_money(ec_upgrade_price((float) $p['premium']['amount'])));
}
