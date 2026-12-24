<?php
/**
 * Tema 1.53 metinleri: telefonda ilan formunun başındaki fotoğraf kartı. Sıra: tr, en, ru, de, ar.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'fh_title' => ['Fotoğraf ekle', 'Add photos', 'Добавить фото', 'Fotos hinzufügen', 'إضافة صور'],
        'fh_hint' => ['Önce fotoğrafları seçin, sonra ilan bilgilerini doldurun. Birden fazla fotoğraf seçebilirsiniz.', 'Choose your photos first, then fill in the details. You can select several at once.', 'Сначала выберите фото, затем заполните данные. Можно выбрать сразу несколько.', 'Wählen Sie zuerst die Fotos und füllen Sie dann die Angaben aus. Mehrere Fotos auf einmal sind möglich.', 'اختر الصور أولاً ثم املأ بيانات الإعلان. يمكنك اختيار عدة صور معًا.'],
        'fh_hint2' => ['İlk fotoğraf kapak olur. Kapağı ★ ile, sırayı ◀ ▶ ile değiştirebilirsiniz.', 'The first photo is the cover. Change the cover with ★ and the order with ◀ ▶.', 'Первое фото — обложка. Обложку меняет ★, порядок — ◀ ▶.', 'Das erste Foto ist das Titelbild. Titelbild mit ★, Reihenfolge mit ◀ ▶ ändern.', 'الصورة الأولى هي الغلاف. غيّر الغلاف بـ ★ والترتيب بـ ◀ ▶.'],
        'fh_gallery' => ['Galeriden seç', 'From gallery', 'Из галереи', 'Aus Galerie', 'من المعرض'],
        'fh_camera' => ['Fotoğraf çek', 'Take a photo', 'Снять фото', 'Foto aufnehmen', 'التقاط صورة'],
        'fh_order' => ['Kapağı ve sırayı düzenle', 'Edit cover and order', 'Изменить обложку и порядок', 'Titelbild und Reihenfolge ändern', 'تعديل الغلاف والترتيب'],
        'fh_types' => ['Yalnız JPG, PNG ve WebP fotoğraflar yüklenebilir. Telefonunuz HEIC çekiyorsa kamera ayarından JPEG seçin.', 'Only JPG, PNG and WebP photos can be uploaded. If your phone saves HEIC, choose JPEG in the camera settings.', 'Можно загрузить только JPG, PNG и WebP. Если телефон снимает в HEIC, выберите JPEG в настройках камеры.', 'Nur JPG, PNG und WebP sind möglich. Falls Ihr Handy HEIC speichert, wählen Sie in den Kameraeinstellungen JPEG.', 'يمكن رفع صور JPG وPNG وWebP فقط. إذا كان هاتفك يحفظ بصيغة HEIC فاختر JPEG من إعدادات الكاميرا.'],
    ]);
});
