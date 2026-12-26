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
        'social_member_q' => ['Zaten üye misiniz?', 'Already a member?', 'Уже зарегистрированы?', 'Bereits Mitglied?', 'هل أنت عضو بالفعل؟'],
        'social_member_t' => ['Yeni kayıt açmayın. Bir kez giriş yapın, %s hesabınız üyeliğinize bağlansın.', 'No need to register again. Log in once and we will link your %s account to your membership.', 'Не регистрируйтесь повторно. Войдите один раз, и мы привяжем ваш аккаунт %s.', 'Bitte nicht neu registrieren. Melden Sie sich einmal an, dann verknüpfen wir Ihr %s-Konto.', 'لا حاجة للتسجيل من جديد. سجّل الدخول مرة واحدة وسنربط حساب %s بعضويتك.'],
        'social_member_b' => ['Giriş yap ve bağla', 'Log in and link', 'Войти и привязать', 'Anmelden und verknüpfen', 'تسجيل الدخول والربط'],
        'social_link_login' => ['Üyeliğinize giriş yapın; %1$s hesabınız bağlanacak. Sonraki girişlerde doğrudan %1$s kullanabilirsiniz.', 'Log in to your membership and we will link your %1$s account. Next time you can log in with %1$s directly.', 'Войдите в свой аккаунт, и мы привяжем %1$s. В следующий раз сможете входить сразу через %1$s.', 'Melden Sie sich an, dann wird Ihr %1$s-Konto verknüpft. Künftig können Sie sich direkt mit %1$s anmelden.', 'سجّل الدخول إلى عضويتك وسنربط حساب %1$s. في المرة القادمة يمكنك الدخول مباشرة عبر %1$s.'],
        'social_linked' => ['%s hesabınız üyeliğinize bağlandı. Artık onunla giriş yapabilirsiniz.', 'Your %s account is linked. You can now log in with it.', 'Ваш аккаунт %s привязан. Теперь можно входить через него.', 'Ihr %s-Konto ist verknüpft. Sie können sich jetzt damit anmelden.', 'تم ربط حساب %s. يمكنك الآن تسجيل الدخول به.'],
    ]);
});
