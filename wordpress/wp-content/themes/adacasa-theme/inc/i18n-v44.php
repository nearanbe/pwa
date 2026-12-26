<?php
/**
 * Tema 1.44 metinleri: kurucu üyelik yalnız emlak danışmanlarına; firma şeridi + "Kurucu üyelerimiz". Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'fh_new_sub' => ['İlk 100 firmaya Premium 12 ay ücretsiz · kalan %s / %s', 'Premium free for 12 months for the first 100 firms · %s / %s left', '«Премиум» бесплатно 12 месяцев для первых 100 компаний · осталось %s / %s', 'Premium 12 Monate kostenlos für die ersten 100 Unternehmen · noch %s / %s frei', 'الباقة المميزة مجانًا لمدة 12 شهرًا لأول 100 شركة · المتبقي %s / %s'],
        'fh_cta_h' => ['Firmanızı ekleyin', 'Add your firm', 'Добавьте свою компанию', 'Unternehmen eintragen', 'أضف شركتك'],
        'fh_cta_p' => ['Emlak ofisi ya da inşaat firmasıysanız: Premium 12 ay ücretsiz.', 'Estate agencies and developers: Premium free for 12 months.', 'Агентствам и застройщикам: «Премиум» бесплатно 12 месяцев.', 'Maklerbüros und Bauträger: Premium 12 Monate kostenlos.', 'للمكاتب العقارية وشركات التطوير: الباقة المميزة مجانًا لمدة 12 شهرًا.'],
        'firma_left' => ['Kalan firma kontenjanı: %d / 100', 'Firm places left: %d / 100', 'Осталось мест для компаний: %d / 100', 'Freie Plätze für Unternehmen: %d / 100', 'المقاعد المتبقية للشركات: %d / 100'],
        'pt_gift' => ['Size özel hediye puanınız: %s puan (≈ %s). Ofis hesabından ayrıdır; vitrin ve paket ödemesinde kendiniz kullanabilirsiniz.', 'Your personal gift points: %s points (≈ %s). Separate from your agency’s account; you can use them yourself for featured spots and packages.', 'Ваши личные подарочные баллы: %s (≈ %s). Они не входят в счёт агентства; вы можете сами использовать их для продвижения и пакетов.', 'Ihre persönlichen Geschenkpunkte: %s Punkte (≈ %s). Getrennt vom Bürokonto; Sie können sie selbst für Hervorhebungen und Pakete nutzen.', 'نقاط الهدية الخاصة بك: %s نقطة (≈ %s). منفصلة عن حساب المكتب؛ يمكنك استخدامها بنفسك للتمييز والباقات.'],
        'mt_sale' => ['Satılık', 'For sale', 'Продажа', 'Zu verkaufen', 'للبيع'],
        'mt_rent' => ['Kiralık', 'For rent', 'Аренда', 'Zu vermieten', 'للإيجار'],
        'mt_daily' => ['Günlük kiralık', 'Holiday rental', 'Посуточно', 'Ferienmiete', 'إيجار يومي'],
        'kh_h' => ['Kurucu üyelerimiz', 'Our founding members', 'Наши первые участники', 'Unsere Gründungsmitglieder', 'أعضاؤنا المؤسسون'],
        'kh_sub' => ['🏅 Kurucu üyelik ilk 100 emlak danışmanına özel · kalan %s / %s', '🏅 Founding membership is for the first 100 real estate agents · %s / %s left', '🏅 Статус первого участника — для первых 100 риелторов · осталось %s / %s', '🏅 Gründungsmitgliedschaft für die ersten 100 Immobilienmakler · noch %s / %s frei', '🏅 العضوية المؤسسة لأول 100 وسيط عقاري · المتبقي %s / %s'],
        'kh_cta_h' => ['Kurucu üye olun', 'Become a founding member', 'Станьте первым участником', 'Gründungsmitglied werden', 'كن عضوًا مؤسسًا'],
        'kh_cta_p' => ['Emlak danışmanıysanız: 🏅 rozet ve Premium 12 ay ücretsiz.', 'Real estate agents: 🏅 badge and Premium free for 12 months.', 'Для риелторов: значок 🏅 и «Премиум» бесплатно 12 месяцев.', 'Für Makler: 🏅 Abzeichen und Premium 12 Monate kostenlos.', 'للوسطاء العقاريين: شارة 🏅 والباقة المميزة مجانًا لمدة 12 شهرًا.'],
    ]);
});
