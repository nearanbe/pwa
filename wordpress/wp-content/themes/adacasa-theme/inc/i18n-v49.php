<?php
/**
 * Tema 1.49 metinleri: tek sayfa ilan formu (fotoğraf/video/360° bölümü, vitrin seçimi). Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'f_dist_other' => ['Diğer (kendim yazayım)', 'Other (type it)', 'Другой (ввести)', 'Andere (eingeben)', 'أخرى (اكتبها)'],
        'f_dist_write' => ['Bölge adını yazın', 'Type the area name', 'Введите район', 'Gebiet eingeben', 'اكتب اسم المنطقة'],
        'f_step_media' => ['Fotoğraf, video ve 360°', 'Photos, video & 360°', 'Фото, видео и 360°', 'Fotos, Video & 360°', 'الصور والفيديو و360°'],
        'f_photos_queued' => [
            'Seçtiğiniz dosyalar hazır; fiyat, şehir ve başlık girildikten sonra ilanı kaydettiğinizde otomatik yüklenecek.',
            'Your files are ready; they will upload automatically when you save the listing (after entering price, city and title).',
            'Файлы готовы; они загрузятся автоматически при сохранении объявления (после ввода цены, города и заголовка).',
            'Ihre Dateien sind bereit; sie werden beim Speichern des Inserats automatisch hochgeladen (nach Preis, Stadt und Titel).',
            'ملفاتك جاهزة؛ سيتم رفعها تلقائياً عند حفظ الإعلان (بعد إدخال السعر والمدينة والعنوان).',
        ],
        'pf_files_queued' => [
            'Seçtiğiniz dosyalar hazır; projeyi kaydettiğinizde otomatik yüklenecek.',
            'Your files are ready; they will upload automatically when you save the development.',
            'Файлы готовы; они загрузятся автоматически при сохранении проекта.',
            'Ihre Dateien sind bereit; sie werden beim Speichern des Projekts automatisch hochgeladen.',
            'ملفاتك جاهزة؛ سيتم رفعها تلقائياً عند حفظ المشروع.',
        ],
        'f_promo_h' => ['Vitrin (doping)', 'Showcase (boost)', 'Витрина (продвижение)', 'Schaufenster (Hervorhebung)', 'الواجهة (ترويج)'],
        'f_promo_hint' => [
            'İşaretlediğiniz vitrinler ilan yayına girer girmez paketinizdeki krediyle uygulanır. Krediniz yoksa aşağıdan satın alabilirsiniz.',
            'The showcases you tick are applied with your package credits as soon as the listing goes live. No credits? You can buy them below.',
            'Отмеченные витрины применяются за кредиты пакета сразу после публикации. Нет кредитов — купите ниже.',
            'Die markierten Schaufenster werden mit Ihren Paketguthaben angewendet, sobald das Inserat online ist. Kein Guthaben? Unten kaufen.',
            'تُطبَّق الواجهات التي تحددها برصيد باقتك فور نشر الإعلان. لا يوجد رصيد؟ يمكنك الشراء من الأسفل.',
        ],
    ]);
});
