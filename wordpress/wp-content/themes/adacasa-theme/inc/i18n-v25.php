<?php
/**
 * Tema 1.25 metinleri: ilan puanı (Panelim → Paketim). Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'pf_status_pending_after' => ['Projeniz onaya gönderildi.', 'Your project was sent for review.', 'Проект отправлен на проверку.', 'Ihr Projekt wurde zur Prüfung gesendet.', 'تم إرسال مشروعك للمراجعة.'],
        'pf_status_live_after' => ['Projeniz yayında.', 'Your project is live.', 'Проект опубликован.', 'Ihr Projekt ist online.', 'مشروعك منشور الآن.'],
        'pt_h' => ['⭐ İlan puanlarım', '⭐ My listing points', '⭐ Мои баллы', '⭐ Meine Inseratspunkte', '⭐ نقاط إعلاناتي'],
        'pt_bal' => ['%1$s puan (≈ %2$s)', '%1$s points (≈ %2$s)', '%1$s баллов (≈ %2$s)', '%1$s Punkte (≈ %2$s)', '%1$s نقطة (≈ %2$s)'],
        'pt_how' => [
            'Yayına aldığınız her ilan %1$s gün yayında kalınca %2$s puan kazanırsınız; en az 8 fotoğraflı ve videolu/360° ya da ayrıntılı açıklamalı ilana +%3$s puan. Ayda en çok %4$s ilan. Puanla vitrin hizmetlerini tamamen, paketleri en fazla %%%5$s oranında ödeyebilirsiniz. Puan 12 ay geçerlidir, nakde çevrilmez.',
            'Each listing you publish earns %2$s points once it has been live for %1$s days; listings with at least 8 photos plus a video/360° tour or a detailed description get +%3$s. Up to %4$s listings a month. Points pay for showcase services in full and for packages up to %5$s%%. Points are valid for 12 months and have no cash value.',
            'За каждое объявление, которое провисит %1$s дней, начисляется %2$s баллов; объявлениям с 8+ фото и видео/360° или подробным описанием — ещё +%3$s. До %4$s объявлений в месяц. Баллами можно полностью оплатить продвижение, а пакеты — до %5$s%%. Баллы действуют 12 месяцев и не обмениваются на деньги.',
            'Für jedes Inserat, das %1$s Tage online ist, erhalten Sie %2$s Punkte; Inserate mit mindestens 8 Fotos und Video/360° oder ausführlicher Beschreibung +%3$s. Bis zu %4$s Inserate pro Monat. Mit Punkten zahlen Sie Showcase-Leistungen vollständig und Pakete bis zu %5$s%%. Punkte gelten 12 Monate und haben keinen Geldwert.',
            'تكسب %2$s نقاط عن كل إعلان يبقى منشوراً %1$s يوماً، و+%3$s للإعلان الذي يضم 8 صور على الأقل مع فيديو/جولة 360° أو وصف مفصّل. حتى %4$s إعلاناً شهرياً. تدفع النقاط خدمات الإبراز كاملةً والباقات حتى %5$s%%. النقاط صالحة 12 شهراً وليست لها قيمة نقدية.',
        ],
        'pt_office' => ['Puanlarınız ofisinizin (%s) hesabında toplanır; puanı ofis hesabı kullanır.', 'Your points are collected in your office account (%s); the office uses them.', 'Ваши баллы начисляются на счёт агентства (%s); использует их агентство.', 'Ihre Punkte werden dem Bürokonto (%s) gutgeschrieben; das Büro löst sie ein.', 'تُجمع نقاطك في حساب مكتبك (%s)، والمكتب هو من يستخدمها.'],
        'pt_use' => ['Puanımı kullan (paketlerde en fazla %%%s)', 'Use my points (up to %s%% on packages)', 'Использовать баллы (до %s%% стоимости пакета)', 'Punkte einsetzen (bei Paketen bis %s%%)', 'استخدم نقاطي (حتى %s%% من سعر الباقة)'],
        'pt_buy' => ['⭐ %s puanla al', '⭐ Buy with %s points', '⭐ Купить за %s баллов', '⭐ Mit %s Punkten kaufen', '⭐ اشترِ بـ %s نقطة'],
        'pt_done' => ['Puanla ödendi; hizmet hesabınıza tanımlandı.', 'Paid with points; the service has been added to your account.', 'Оплачено баллами; услуга добавлена в ваш аккаунт.', 'Mit Punkten bezahlt; die Leistung wurde Ihrem Konto hinzugefügt.', 'تم الدفع بالنقاط وأُضيفت الخدمة إلى حسابك.'],
        'pt_hist' => ['Puan hareketleri', 'Points history', 'История баллов', 'Punkteverlauf', 'سجل النقاط'],
        'pt_team' => ['Danışman katkısı (son 12 ay)', 'Agent contributions (last 12 months)', 'Вклад агентов (12 месяцев)', 'Beiträge der Makler (12 Monate)', 'مساهمة الوكلاء (آخر 12 شهراً)'],
        'pt_none' => ['Henüz puan hareketi yok. İlk puanınız, yayına aldığınız ilan %s günü doldurunca gelir.', 'No points yet. Your first points arrive once a listing you publish has been live for %s days.', 'Баллов пока нет. Первые баллы появятся, когда объявление провисит %s дней.', 'Noch keine Punkte. Die ersten Punkte kommen, sobald ein Inserat %s Tage online ist.', 'لا نقاط بعد. تصلك أولى النقاط عندما يبقى إعلانك منشوراً %s يوماً.'],
        'pt_k_earn' => ['İlan', 'Listing', 'Объявление', 'Inserat', 'إعلان'],
        'pt_k_bonus' => ['Kalite bonusu', 'Quality bonus', 'Бонус за качество', 'Qualitätsbonus', 'مكافأة الجودة'],
        'pt_k_revoke' => ['Geri alındı', 'Withdrawn', 'Списано', 'Zurückgenommen', 'سُحبت'],
        'pt_k_spend' => ['Harcandı', 'Spent', 'Потрачено', 'Eingelöst', 'استُخدمت'],
        'pt_k_refund' => ['İade', 'Returned', 'Возврат', 'Rückbuchung', 'أُعيدت'],
        'pt_k_admin' => ['Düzeltme', 'Adjustment', 'Корректировка', 'Korrektur', 'تعديل'],
        'pt_k_expire' => ['Süresi doldu', 'Expired', 'Сгорели', 'Verfallen', 'انتهت صلاحيتها'],
    ]);
});
