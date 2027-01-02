<?php
/**
 * Fiyat kartları (1.19.0): Tek İlan · Basic · Standart · Premium, aylık / yıllık seçimi.
 * Veri eklentiden: ec_plans() (fiyatlar Emlak → Paketler'deki tutarlardan). Panel (Paketim), İlan ver ve
 * Emlakçılar İçin sayfaları aynı bileşeni kullanır.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Bileşene özel kısa metinler (5 dil) */
function ae_pl(string $k, ...$a): string
{
    static $s = [
        'monthly' => ['Aylık', 'Monthly', 'Помесячно', 'Monatlich', 'شهري'],
        'yearly' => ['Yıllık · 2 ay bedava', 'Yearly · 2 months free', 'На год · 2 месяца бесплатно', 'Jährlich · 2 Monate gratis', 'سنوي · شهران مجاناً'],
        'per_month' => ['/ay', '/month', '/мес.', '/Monat', '/شهرياً'],
        'per_year' => ['/yıl', '/year', '/год', '/Jahr', '/سنوياً'],
        'per_listing' => ['/ilan · 180 gün', '/listing · 180 days', '/объявл. · 180 дней', '/Inserat · 180 Tage', '/إعلان · 180 يوماً'],
        'year_eq' => ['ayda %s’e denk gelir', 'works out at %s a month', 'это %s в месяц', 'entspricht %s im Monat', 'أي ما يعادل %s شهرياً'],
        'upg_first' => ['Basic’ten geçişe özel: ilk ay %s', 'Moving up from Basic: first month %s', 'При переходе с «Базового»: первый месяц %s', 'Wechsel von Basic: erster Monat %s', 'عند الترقية من الأساسية: الشهر الأول %s'],
        'popular' => ['Önerilen', 'Recommended', 'Рекомендуем', 'Empfohlen', 'موصى به'],
        'vat_p' => ['Fiyatlar sterlin (GBP). Paketler otomatik yenilenmez; süre bitince projeniz yayından kalkar, silinmez ve yeni paketle kaldığı yerden yayına döner.', 'Prices in pounds sterling (GBP). Packages do not renew automatically; when one ends your project goes offline, is not deleted, and returns when you buy a new package.', 'Цены в фунтах стерлингов (GBP). Пакеты не продлеваются автоматически; по окончании проект снимается с публикации, не удаляется и возвращается с новым пакетом.', 'Preise in Pfund Sterling (GBP). Pakete verlängern sich nicht automatisch; nach Ablauf geht Ihr Projekt offline, wird nicht gelöscht und kehrt mit einem neuen Paket zurück.', 'الأسعار بالجنيه الإسترليني (GBP). لا تتجدد الباقات تلقائياً؛ عند انتهائها يُزال مشروعك من النشر دون حذفه ويعود مع باقة جديدة.'],
        'buy' => ['Satın al', 'Buy', 'Купить', 'Kaufen', 'شراء'],
        'card' => ['Kartla öde', 'Pay by card', 'Оплатить картой', 'Mit Karte zahlen', 'ادفع بالبطاقة'],
        'bank' => ['Havale / EFT', 'Bank transfer', 'Банковский перевод', 'Überweisung', 'تحويل بنكي'],
        'wa' => ['WhatsApp’tan iste', 'Request on WhatsApp', 'Запросить в WhatsApp', 'Per WhatsApp anfragen', 'اطلب عبر واتساب'],
        'wa_text' => ['Merhaba, AdaCasa “%s” paketini almak istiyorum.', 'Hello, I would like to buy the AdaCasa “%s” package.', 'Здравствуйте, хочу купить пакет AdaCasa «%s».', 'Hallo, ich möchte das AdaCasa-Paket „%s“ kaufen.', 'مرحباً، أود شراء باقة AdaCasa «%s».'],
        'start' => ['Kayıt olun', 'Register', 'Зарегистрироваться', 'Registrieren', 'سجّل الآن'],
        'current' => ['Şu anki paketiniz', 'Your current package', 'Ваш текущий пакет', 'Ihr aktuelles Paket', 'باقتك الحالية'],
        'kurucu_h' => ['🏅 İlk 100 danışman kurucu üye, ilk 100 firmaya Premium 12 ay ücretsiz', '🏅 First 100 agents become founding members; Premium free for 12 months for the first 100 firms', '🏅 Первые 100 риелторов — основатели; первым 100 компаниям «Премиум» бесплатно 12 месяцев', '🏅 Die ersten 100 Makler werden Gründungsmitglieder; Premium 12 Monate kostenlos für die ersten 100 Firmen', '🏅 أول 100 وسيط أعضاء مؤسسون، والباقة المميزة مجاناً لمدة 12 شهراً لأول 100 شركة'],
        'kurucu_p' => ['Emlak danışmanı olarak kaydolan ilk 100 üye 🏅 kurucu üye olur ve Premium paketi 12 ay ücretsiz kullanır; ilk 100 emlak ofisi ve inşaat firması da Premium paketi 12 ay ücretsiz kullanır (firmalar ✔ Doğrulanmış rozetini belge onayıyla alır). Taahhüt yok, kart istenmez. Süre bitmeden 30 gün önce haber veririz; devam etmek isterseniz yukarıdaki fiyatlar geçerlidir, etmezseniz ilanlarınız yayında kalır, yalnızca yeni ilan ekleme ve paket özellikleri durur.', 'The first 100 members who register as real estate agents become 🏅 founding members and use Premium free for 12 months; the first 100 agencies and developers also use Premium free for 12 months (firms earn the ✔ Verified badge by document check). No contract, no card. We will remind you 30 days before it ends; if you continue, the prices above apply, and if not, your listings stay live; only adding new listings and package features stop.', 'Первые 100 участников, зарегистрированных как риелторы, становятся 🏅 основателями и 12 месяцев бесплатно пользуются пакетом «Премиум»; первые 100 агентств и застройщиков тоже получают «Премиум» бесплатно на 12 месяцев (значок ✔ «Проверено» компании получают после проверки документов). Без договора и без карты. За 30 дней до окончания мы напомним; если продолжите, действуют цены выше, если нет, объявления остаются на сайте, прекращаются только добавление новых и функции пакета.', 'Die ersten 100 Mitglieder, die sich als Immobilienmakler registrieren, werden 🏅 Gründungsmitglieder und nutzen Premium 12 Monate kostenlos; auch die ersten 100 Maklerbüros und Bauträger nutzen Premium 12 Monate kostenlos (Firmen erhalten das ✔ Verifiziert-Abzeichen nach Dokumentenprüfung). Kein Vertrag, keine Karte. 30 Tage vor Ablauf erinnern wir Sie; wenn Sie weitermachen, gelten die Preise oben, sonst bleiben Ihre Inserate online, nur neue Inserate und Paketfunktionen entfallen.', 'أول 100 عضو يسجلون كوسطاء عقاريين يصبحون 🏅 أعضاء مؤسسين ويستخدمون الباقة المميزة مجاناً لمدة 12 شهراً، وأول 100 مكتب عقاري وشركة تطوير يستخدمونها أيضاً مجاناً لمدة 12 شهراً (تحصل الشركات على شارة ✔ موثّق بعد التحقق من المستندات). بلا التزام وبلا بطاقة. نذكّرك قبل 30 يوماً من الانتهاء؛ إن واصلت تُطبق الأسعار أعلاه، وإن لم تواصل تبقى إعلاناتك منشورة ويتوقف فقط إضافة إعلانات جديدة وميزات الباقة.'],
        'vat' => ['Fiyatlar sterlin (GBP). Paketler otomatik yenilenmez; Standart ya da Premium bitince ilanlarınız yayında kalır (Basic’te 180 gün daha), yalnızca yeni ilan ekleme ve paket özellikleri durur.', 'Prices in pounds sterling (GBP). Packages do not renew automatically; when Standard or Premium ends your listings stay live (for 180 more days after Basic), only adding new listings and package features stop.', 'Цены в фунтах стерлингов (GBP). Пакеты не продлеваются автоматически; по окончании «Стандарта» или «Премиума» объявления остаются на сайте (после «Базового» — ещё 180 дней), прекращаются только добавление новых и функции пакета.', 'Preise in Pfund Sterling (GBP). Pakete verlängern sich nicht automatisch; nach Ablauf von Standard oder Premium bleiben Ihre Inserate online (nach Basic noch 180 Tage), nur neue Inserate und Paketfunktionen entfallen.', 'الأسعار بالجنيه الإسترليني (GBP). لا تتجدد الباقات تلقائياً؛ عند انتهاء الباقة القياسية أو المميزة تبقى إعلاناتك منشورة (وبعد الباقة الأساسية 180 يومًا إضافية)، ويتوقف فقط إضافة إعلانات جديدة وميزات الباقة.'],
    ];
    $i = array_search(function_exists('ec_lang') ? ec_lang() : 'tr', ['tr', 'en', 'ru', 'de', 'ar'], true);
    $t = $s[$k][$i === false ? 1 : $i] ?? $s[$k][1] ?? $k;
    return $a ? vsprintf($t, $a) : $t;
}

/**
 * @param array $o mode: 'buy' (panel; ödeme düğmeleri ya da WhatsApp) | 'info' (tanıtım; kayıt düğmesi)
 *                 methods: ödeme yöntemleri, current: üyenin geçerli plan kodları, kurucu: kurucu kutusu göster
 */
function ae_plans_html(array $o = []): string
{
    if (!function_exists('ec_plans')) {
        return '';
    }
    $lang = ec_lang();
    $P = ec_plans();
    $mode = $o['mode'] ?? 'info';
    $methods = (array) ($o['methods'] ?? []);
    $current = (array) ($o['current'] ?? []);
    $wa = preg_replace('/\D/', '', (string) (((array) get_option('ec_contact', []))['whatsapp'] ?? ''));
    $uid = 'pl' . wp_rand(100, 999);
    $isProj = ($o['set'] ?? '') === 'project';
    $isPm = ($o['set'] ?? '') === 'pm';
    // 1.29 (07.12): Tek İlan yalnız ev sahiplerine; emlakçıya Basic / Standart / Premium. who: agent | owner | all
    $who = $o['who'] ?? 'all';
    $set = $isPm ? ['mulk', 'mulk_pro'] : ($isProj ? ['proje', 'proje_premium'] : ($who === 'owner' ? ['tek', 'basic'] : ($who === 'agent' ? ['basic', 'standart', 'premium'] : ['tek', 'basic', 'standart', 'premium'])));
    $money = fn($v) => ec_plan_money((float) $v);
    $showTl = function_exists('ec_try_equiv') && in_array('bank', function_exists('ec_payment_methods') ? ec_payment_methods() : [], true) && ($mode === 'buy' || $lang === 'tr');
    $tl = function ($v) use ($showTl) {
        if (!$showTl) {
            return '';
        }
        [$t] = ec_try_equiv((float) $v, 'GBP');
        return $t > 0 ? '<small class="pltl">' . esc_html(ae_t('pay_tl_eq', ec_tl_money($t))) . '</small>' : '';
    };
    $buttons = function (array $p, string $code) use ($mode, $methods, $wa, $lang) {
        $name = ec_plan_pick($p['name'], $lang);
        if ($mode !== 'buy') {
            return '<a class="btn" href="' . esc_url(ec_url_section('register')) . '">' . esc_html(ae_pl('start')) . '</a>';
        }
        $h = '';
        if (!empty($p['package_id']) && !empty($p['active'])) {
            if (in_array('card', $methods, true)) {
                $h .= '<button type="button" class="btn" data-buy="' . (int) $p['package_id'] . '" data-method="card">💳 ' . esc_html(ae_pl('card')) . '</button>';
            }
            if (in_array('bank', $methods, true)) {
                $h .= '<button type="button" class="ghost" data-buy="' . (int) $p['package_id'] . '" data-method="bank">🏦 ' . esc_html(ae_pl('bank')) . '</button>';
            }
        }
        if (!$h && $wa) {
            $h = '<a class="btn" href="https://wa.me/' . esc_attr($wa) . '?text=' . esc_attr(rawurlencode(ae_pl('wa_text', ec_plan_pick($p['name'], 'tr')))) . '" target="_blank" rel="noopener">' . esc_html(ae_pl('wa')) . '</a>';
        }
        if (!$h) {
            $mail = (string) ((((array) get_option('ec_contact', []))['email'] ?? '') ?: get_option('admin_email'));
            $h = '<a class="btn" href="mailto:' . esc_attr($mail) . '?subject=' . esc_attr(rawurlencode(ae_pl('wa_text', ec_plan_pick($p['name'], 'tr')))) . '">' . esc_html(ae_pl('buy')) . '</a>';
        }
        return $h;
    };
    ob_start();
    ?>
    <div class="plans" id="<?php echo esc_attr($uid); ?>">
      <div class="plsw" role="radiogroup">
        <input type="radio" name="<?php echo esc_attr($uid); ?>p" id="<?php echo esc_attr($uid); ?>m" class="plm" checked><label for="<?php echo esc_attr($uid); ?>m"><?php echo esc_html(ae_pl('monthly')); ?></label>
        <input type="radio" name="<?php echo esc_attr($uid); ?>p" id="<?php echo esc_attr($uid); ?>y" class="ply"><label for="<?php echo esc_attr($uid); ?>y"><?php echo esc_html(ae_pl('yearly')); ?></label>
      </div>
      <div class="plgrid<?php echo $isProj || $isPm || count($set) === 2 ? ' pl2' : (count($set) === 4 ? ' pl4' : ''); ?>">
        <?php foreach ($set as $code) : if (!isset($P[$code])) { continue; } $p = $P[$code]; $y = $P[$code . '_yil'] ?? null; $hl = $code === 'premium' || $code === 'proje_premium' || $code === 'mulk_pro'; ?>
          <div class="plan plan-<?php echo esc_attr($code); ?><?php echo $hl ? ' hl' : ''; ?>">
            <?php if ($hl) : ?><span class="pltag"><?php echo esc_html(ae_pl('popular')); ?></span><?php endif; ?>
            <h3><?php echo esc_html(ec_plan_pick($p['name'], $lang)); ?></h3>
            <p class="plfor"><?php echo esc_html(ec_plan_pick($p['for'], $lang)); ?></p>
            <div class="plprice pm"><b><?php echo esc_html($money($p['amount'])); ?></b><span><?php echo esc_html(ae_pl($code === 'tek' ? 'per_listing' : 'per_month')); ?></span><?php echo $tl($p['amount']); ?><?php if (!empty($o['upgrade']) && function_exists('ec_upgrade_price') && in_array($code, EC_UPGRADE_CODES, true)) : ?><small class="plupg">🎁 <?php echo esc_html(ae_pl('upg_first', $money(ec_upgrade_price((float) $p['amount'])))); ?></small><?php endif; ?></div>
            <?php if ($y) : ?>
              <div class="plprice py"><b><?php echo esc_html($money($y['amount'])); ?></b><span><?php echo esc_html(ae_pl('per_year')); ?></span><small><?php echo esc_html(ae_pl('year_eq', $money(round($y['amount'] / 12)))); ?></small><?php echo $tl($y['amount']); ?></div>
            <?php else : ?>
              <div class="plprice py"><b><?php echo esc_html($money($p['amount'])); ?></b><span><?php echo esc_html(ae_pl('per_listing')); ?></span><?php echo $tl($p['amount']); ?></div>
            <?php endif; ?>
            <ul class="plitems"><?php foreach (ec_plan_pick($p['items'], $lang) as $it) : ?><li><?php echo esc_html($it); ?></li><?php endforeach; ?></ul>
            <?php if (in_array($code, $current, true) || ($y && in_array($code . '_yil', $current, true))) : ?><p class="plcur">✓ <?php echo esc_html(ae_pl('current')); ?></p><?php endif; ?>
            <div class="plbtn pm"><?php echo $buttons($p, $code); ?></div>
            <div class="plbtn py"><?php echo $buttons($y ?: $p, $y ? $code . '_yil' : $code); ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (!$isProj && !$isPm && !empty($o['kurucu']) && function_exists('ec_kurucu_left')) : ?>
        <div class="agp-promo plk">
          <b><?php echo esc_html(ae_pl('kurucu_h')); ?></b>
          <p><?php echo esc_html(ae_pl('kurucu_p')); ?></p>
          <p class="kleft"><b><?php ae_e('kurucu_left', ec_kurucu_left()); ?><?php if (function_exists('ec_firma_lansman_left')) : ?> · <?php ae_e('firma_left', ec_firma_lansman_left()); ?><?php endif; ?></b></p>
        </div>
      <?php endif; ?>
      <p class="sub plnote"><?php echo esc_html($isPm ? ae_t('pm_vat') : ae_pl($isProj ? 'vat_p' : 'vat')); ?></p>
    </div>
    <?php
    return (string) ob_get_clean();
}
