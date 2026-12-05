<?php
/**
 * Kiralık ilan koşulları ve taşınma maliyeti metinleri (tema 1.10). Sıra: tr, en, ru, de, ar.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'rt_title' => ['Kira koşulları', 'Rental terms', 'Условия аренды', 'Mietbedingungen', 'شروط الإيجار'],
        'rt_term' => ['Kira ödeme dönemi', 'Rent payment period', 'Период оплаты аренды', 'Zahlungsperiode der Miete', 'فترة دفع الإيجار'],
        'rt_term_hint' => ['Ev sahibi kirayı kaç aylık peşin istiyor? Fiyat alanına aylık kirayı yazın.', 'How many months of rent does the landlord want in advance? Enter the monthly rent as the price.', 'За сколько месяцев вперёд владелец хочет оплату? В поле цены укажите месячную аренду.', 'Wie viele Monatsmieten verlangt der Vermieter im Voraus? Geben Sie als Preis die Monatsmiete ein.', 'كم شهراً من الإيجار يطلب المالك مقدماً؟ اكتب الإيجار الشهري في خانة السعر.'],
        'rt_term_required' => ['Kiralık ilanda kira ödeme dönemini seçin (aylık, 6 aylık ya da yıllık).', 'Choose the rent payment period (monthly, 6 months or yearly).', 'Выберите период оплаты (помесячно, 6 месяцев или год).', 'Wählen Sie die Zahlungsperiode (monatlich, 6 Monate oder jährlich).', 'اختر فترة دفع الإيجار (شهري، 6 أشهر أو سنوي).'],
        'rt_deposit' => ['Depozito', 'Deposit', 'Депозит', 'Kaution', 'التأمين'],
        'rt_commission' => ['Emlak komisyonu', 'Agency commission', 'Комиссия агентства', 'Maklerprovision', 'عمولة الوكالة'],
        'rt_com_amount' => ['Komisyon tutarı', 'Commission amount', 'Сумма комиссии', 'Provisionsbetrag', 'مبلغ العمولة'],
        'rt_choose' => ['Seçin', 'Choose', 'Выберите', 'Bitte wählen', 'اختر'],
        'rt_fee' => ['Aidat', 'Service charge', 'Плата за обслуживание', 'Nebenkostenpauschale', 'رسوم الخدمات'],
        'rt_fee_amount' => ['Aylık aidat tutarı', 'Monthly service charge', 'Ежемесячная плата', 'Monatlicher Betrag', 'المبلغ الشهري'],
        'mv_monthly' => ['Aylık giderler', 'Monthly costs', 'Ежемесячные расходы', 'Monatliche Kosten', 'التكاليف الشهرية'],
        'mv_rent_monthly' => ['Aylık kira', 'Monthly rent', 'Аренда в месяц', 'Monatsmiete', 'الإيجار الشهري'],
        'mv_monthly_total' => ['Aylık toplam', 'Monthly total', 'Итого в месяц', 'Monatlich gesamt', 'المجموع الشهري'],
        'ld_zoning' => ['İmar oranı (%)', 'Building coverage ratio (%)', 'Коэффициент застройки (%)', 'Bebauungsgrad (%)', 'نسبة البناء (%)'],
        'ld_floors' => ['Kat izni', 'Permitted floors', 'Разрешённая этажность', 'Zulässige Geschosse', 'عدد الطوابق المسموح'],
        'ld_floors_n' => ['%d kat', '%d floors', '%d эт.', '%d Geschosse', '%d طوابق'],
        'ms_title' => ['Minimum konaklama', 'Minimum stay', 'Минимальный срок', 'Mindestaufenthalt', 'الحد الأدنى للإقامة'],
        'ms_required' => ['Günlük kiralıkta minimum konaklamayı seçin.', 'Choose the minimum stay.', 'Выберите минимальный срок проживания.', 'Wählen Sie den Mindestaufenthalt.', 'اختر الحد الأدنى للإقامة.'],
        'ms_cost' => ['En kısa konaklama tutarı (%d gece)', 'Shortest stay cost (%d nights)', 'Стоимость минимального срока (%d ноч.)', 'Kosten des Mindestaufenthalts (%d Nächte)', 'تكلفة أقصر إقامة (%d ليالٍ)'],
        'ms_note' => ['Gecelik fiyat üzerinden yaklaşık tutardır; temizlik ücreti ve depozito ilan sahibine sorulmalıdır.', 'Approximate, based on the nightly price; ask the host about cleaning fees and deposit.', 'Ориентировочно, по цене за ночь; уточните у хозяина плату за уборку и депозит.', 'Ungefährer Betrag auf Basis des Nachtpreises; Reinigungsgebühr und Kaution beim Gastgeber erfragen.', 'مبلغ تقريبي بحسب سعر الليلة؛ اسأل المضيف عن رسوم التنظيف والتأمين.'],
        'av_title' => ['Müsaitlik takvimi', 'Availability', 'Календарь занятости', 'Verfügbarkeit', 'التوفر'],
        'av_free' => ['Boş', 'Available', 'Свободно', 'Frei', 'متاح'],
        'av_busy' => ['Dolu', 'Booked', 'Занято', 'Belegt', 'محجوز'],
        'av_note' => ['Takvim ilan sahibinin rezervasyon takviminden otomatik güncellenir; kesin bilgi için ilan sahibine sorun.', 'Updated automatically from the host’s booking calendar; please confirm with the host.', 'Обновляется автоматически из календаря бронирований; уточните у хозяина.', 'Wird automatisch aus dem Buchungskalender des Gastgebers aktualisiert; bitte beim Gastgeber bestätigen.', 'يتم التحديث تلقائياً من تقويم حجوزات المضيف؛ يرجى التأكد من المضيف.'],
        'mv_title' => ['Taşınma maliyeti', 'Move-in cost', 'Расходы при заселении', 'Kosten beim Einzug', 'تكلفة الانتقال'],
        'mv_sub' => ['Eve taşınırken ilk seferde ödenecek yaklaşık tutar.', 'The approximate amount you pay up front when you move in.', 'Примерная сумма, которую нужно заплатить при въезде.', 'Der ungefähre Betrag, den Sie beim Einzug zahlen.', 'المبلغ التقريبي الذي تدفعه عند الانتقال.'],
        'mv_rent' => ['Peşin kira (%d ay)', 'Rent in advance (%d months)', 'Аренда вперёд (%d мес.)', 'Miete im Voraus (%d Monate)', 'إيجار مقدم (%d أشهر)'],
        'mv_rent1' => ['İlk ay kirası', 'First month’s rent', 'Аренда за первый месяц', 'Erste Monatsmiete', 'إيجار الشهر الأول'],
        'mv_deposit' => ['Depozito (%s)', 'Deposit (%s)', 'Депозит (%s)', 'Kaution (%s)', 'التأمين (%s)'],
        'mv_commission' => ['Emlak komisyonu (%s)', 'Agency commission (%s)', 'Комиссия агентства (%s)', 'Maklerprovision (%s)', 'عمولة الوكالة (%s)'],
        'mv_total' => ['Toplam', 'Total', 'Итого', 'Gesamt', 'المجموع'],
        'mv_unknown' => ['belirtilmemiş', 'not stated', 'не указано', 'nicht angegeben', 'غير محدد'],
        'mv_note' => ['Depozito, sözleşme sonunda hasar ve borç yoksa iade edilir. Aidat, elektrik ve su gibi aylık giderler taşınma maliyetine dahil değildir; koşulları sözleşmede netleştirin.', 'The deposit is returned at the end of the tenancy if there is no damage or debt. Monthly costs such as service charges, electricity and water are not included; confirm the terms in the contract.', 'Депозит возвращается в конце аренды при отсутствии ущерба и долгов. Ежемесячные расходы (обслуживание, электричество, вода) не включены; уточните условия в договоре.', 'Die Kaution wird am Ende des Mietverhältnisses zurückgezahlt, wenn keine Schäden oder Schulden bestehen. Monatliche Kosten wie Nebenkosten, Strom und Wasser sind nicht enthalten; klären Sie die Bedingungen im Vertrag.', 'يُعاد التأمين في نهاية الإيجار إذا لم تكن هناك أضرار أو ديون. ولا تشمل التكلفة المصاريف الشهرية مثل رسوم الخدمات والكهرباء والماء؛ تأكد من الشروط في العقد.'],
    ]);
});
