<?php
/**
 * Tema 1.36 metinleri: fiyat endeksi hazırlanıyor. Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'idx_soon_h' => ['Fiyat endeksi hazırlanıyor', 'The price index is on its way', 'Индекс цен готовится', 'Der Preisindex wird vorbereitet', 'مؤشر الأسعار قيد الإعداد'],
        'idx_soon' => [
            'Endeksi yalnızca sitemizdeki gerçek ilanlardan hesaplıyoruz. Güvenilir bir ortalama verebilecek kadar ilan biriktiğinde şehir şehir metrekare fiyatları burada yayınlanacak.',
            'We calculate the index only from real listings on our site. Once there are enough listings to give a reliable average, square-metre prices for each town will be published here.',
            'Мы рассчитываем индекс только по реальным объявлениям на сайте. Как только их станет достаточно для надёжного среднего значения, здесь появятся цены за квадратный метр по каждому городу.',
            'Wir berechnen den Index ausschließlich aus echten Inseraten auf unserer Website. Sobald genug Inserate für einen verlässlichen Durchschnitt vorliegen, veröffentlichen wir hier die Quadratmeterpreise für jede Stadt.',
            'نحسب المؤشر من الإعلانات الحقيقية على موقعنا فقط. عندما يتوفر عدد كافٍ من الإعلانات لإعطاء متوسط موثوق، سننشر هنا أسعار المتر المربع لكل مدينة.',
        ],
    ]);
});
