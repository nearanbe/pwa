<?php
/**
 * Tema 1.56.5 metinleri: Google/Facebook ile kayıtta gelmeyen alanların istenmesi. Sıra: tr, en, ru, de, ar.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'social_need_email' => ['%s e-posta adresinizi iletmedi. Lütfen siz yazın.', '%s did not share your email address. Please enter it here.', '%s не передал ваш e-mail. Пожалуйста, укажите его сами.', '%s hat Ihre E-Mail-Adresse nicht übermittelt. Bitte tragen Sie sie hier ein.', 'لم يشارك %s بريدك الإلكتروني. يرجى كتابته هنا.'],
        'social_need_phone' => ['%s telefon numarası paylaşmaz. Lütfen siz yazın.', '%s does not share phone numbers. Please enter yours here.', '%s не передаёт номер телефона. Пожалуйста, укажите его сами.', '%s gibt keine Telefonnummern weiter. Bitte tragen Sie Ihre hier ein.', 'لا يشارك %s أرقام الهواتف. يرجى كتابة رقمك هنا.'],
    ]);
});
