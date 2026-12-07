<?php
/**
 * Tema 1.19 metinleri: ücretli ilan modeli (Tek İlan / Standart / Premium, kurucu üye 12 ay Premium).
 * Eski "ilan vermek ücretsiz" metinlerinin yerine geçer (array_merge ile sonra gelen kazanır). Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'add_title' => ['İlanınızı 5 dilde yayınlayın', 'Publish your listing in 5 languages', 'Публикуйте объявления на 5 языках', 'Inserieren Sie in 5 Sprachen', 'انشر إعلانك بخمس لغات'],
        'add_sub' => [
            'Telegram’dan fotoğrafları ve notlarınızı gönderin; ilanınızı Türkçe, İngilizce, Rusça, Almanca ve Arapça hazırlayıp yayınlayalım. Tek ilan 10 sterlin, ofisler için sınırsız ilan aylık 39 sterlinden başlar; ilk 100 kurucu ofise 12 ay ücretsiz.',
            'Send your photos and notes on Telegram and we will prepare and publish your listing in Turkish, English, Russian, German and Arabic. A single listing is £10; unlimited listings for agencies start at £39 a month. The first 100 founding agencies get 12 months free.',
            'Отправьте фото и описание в Telegram — мы подготовим и опубликуем объявление на турецком, английском, русском, немецком и арабском. Одно объявление — £10, безлимит для агентств — от £39 в месяц. Первые 100 агентств-основателей — 12 месяцев бесплатно.',
            'Senden Sie Fotos und Notizen per Telegram – wir erstellen und veröffentlichen Ihr Inserat auf Türkisch, Englisch, Russisch, Deutsch und Arabisch. Ein Einzelinserat kostet £10; unbegrenzte Inserate für Büros ab £39 im Monat. Die ersten 100 Gründungsbüros erhalten 12 Monate gratis.',
            'أرسل صورك وملاحظاتك عبر تيليجرام وسنُعدّ إعلانك وننشره بالتركية والإنجليزية والروسية والألمانية والعربية. الإعلان الواحد بـ10 جنيهات، والإعلانات غير المحدودة للمكاتب تبدأ من 39 جنيه شهرياً. أول 100 مكتب مؤسس يحصلون على 12 شهراً مجاناً.',
        ],
        'packages' => ['Paketler ve fiyatlar', 'Packages and prices', 'Пакеты и цены', 'Pakete und Preise', 'الباقات والأسعار'],
        'packages_sub' => [
            'Mülk sahipleri için Tek İlan; az ilanla çalışanlar için aynı anda 10 ilanlı Basic; ofisler için sınırsız ilanlı Standart ve her yerde görünmek isteyenler için Premium. Taahhüt yok, otomatik yenileme yok.',
            'Single Listing for property owners; Basic with up to 10 live listings for smaller agents; Standard with unlimited listings for agencies; Premium for those who want to be seen everywhere. No contract, no automatic renewal.',
            '«Одно объявление» — для собственников; «Базовый» до 10 объявлений — для небольших агентов; «Стандарт» с безлимитом — для агентств; «Премиум» — для тех, кто хочет быть везде. Без договора и автопродления.',
            'Einzelinserat für Eigentümer; Basic mit bis zu 10 Inseraten für kleinere Makler; Standard mit unbegrenzten Inseraten für Büros; Premium für alle, die überall sichtbar sein wollen. Kein Vertrag, keine automatische Verlängerung.',
            'إعلان واحد لأصحاب العقارات؛ الأساسية حتى 10 إعلانات للوكلاء الصغار؛ القياسية بإعلانات غير محدودة للمكاتب؛ المميزة لمن يريد الظهور في كل مكان. بلا التزام وبلا تجديد تلقائي.',
        ],
        'pk_promo' => [
            '🏅 Kurucu üye teklifi: emlak ofisi, inşaat firması ya da danışman olarak kaydolan ilk 100 üye Premium paketi 12 ay ücretsiz kullanır. Taahhüt yok, kart istenmez.',
            '🏅 Founding member offer: the first 100 members registering as an agency, developer or consultant use Premium free for 12 months. No contract, no card.',
            '🏅 Предложение для основателей: первые 100 участников, зарегистрированных как агентство, застройщик или агент, 12 месяцев бесплатно пользуются «Премиум». Без договора и без карты.',
            '🏅 Gründungsmitglieder-Angebot: Die ersten 100 Mitglieder, die sich als Maklerbüro, Bauträger oder Makler registrieren, nutzen Premium 12 Monate kostenlos. Kein Vertrag, keine Karte.',
            '🏅 عرض الأعضاء المؤسسين: أول 100 عضو يسجلون كمكتب عقاري أو شركة إنشاءات أو وكيل يستخدمون الباقة المميزة مجاناً لمدة 12 شهراً. بلا التزام وبلا بطاقة.',
        ],
        'pk_none' => [
            'Aktif paketiniz yok. İlanlarınızı taslak olarak kaydedebilirsiniz; yayınlamak için aşağıdan bir paket seçin.',
            'You have no active package. You can save listings as drafts; choose a package below to publish them.',
            'Нет активного пакета. Объявления можно сохранять как черновики; чтобы опубликовать, выберите пакет ниже.',
            'Sie haben kein aktives Paket. Sie können Inserate als Entwurf speichern; wählen Sie unten ein Paket, um sie zu veröffentlichen.',
            'ليست لديك باقة فعّالة. يمكنك حفظ الإعلانات كمسودات؛ اختر باقة أدناه لنشرها.',
        ],
        'pk_kurucu_wait' => [
            '🏅 Kurucu üye kontenjanı açık: hesabınız onaylandığında Premium paket 12 ay ücretsiz tanımlanır. Onaylandıysa birkaç dakika içinde burada görünür.',
            '🏅 Founding member places are open: once your account is approved, Premium is activated free for 12 months. If you are already approved, it will appear here within minutes.',
            '🏅 Места для основателей есть: после одобрения аккаунта «Премиум» активируется бесплатно на 12 месяцев. Если аккаунт уже одобрен, пакет появится здесь через несколько минут.',
            '🏅 Gründungsplätze frei: Sobald Ihr Konto freigegeben ist, wird Premium 12 Monate kostenlos aktiviert. Sind Sie bereits freigegeben, erscheint es hier in wenigen Minuten.',
            '🏅 مقاعد الأعضاء المؤسسين متاحة: بعد اعتماد حسابك تُفعَّل الباقة المميزة مجاناً لمدة 12 شهراً. إن كان حسابك معتمداً فستظهر هنا خلال دقائق.',
        ],
        'pk_buy' => ['WhatsApp’tan paket isteyin', 'Request a package on WhatsApp', 'Запросить пакет в WhatsApp', 'Paket per WhatsApp anfragen', 'اطلب باقة عبر واتساب'],
        'nav_agents' => ['Emlakçılar İçin', 'For Agents', 'Для агентов', 'Für Makler', 'للوكلاء'],
        'nav_services' => ['Çekim Hizmetleri', 'Photo & Drone Services', 'Фото и дрон', 'Foto & Drohne', 'خدمات التصوير'],
        'pk_get' => ['Paket seçin', 'Choose a package', 'Выбрать пакет', 'Paket wählen', 'اختر باقة'],
        'pk_f_listing' => ['İlan yayınlama', 'Publishing listings', 'Публикация объявлений', 'Inserate veröffentlichen', 'نشر الإعلانات'],
        'register_title' => ['Üye olun', 'Create an account', 'Регистрация', 'Konto erstellen', 'أنشئ حساباً'],
        'register_sub' => [
            'İlanlarınızı 5 dilde yayınlayın. İlk 100 kurucu ofise Premium 12 ay ücretsiz.',
            'Publish your listings in 5 languages. Premium free for 12 months for the first 100 founding agencies.',
            'Публикуйте объявления на 5 языках. Первым 100 агентствам — «Премиум» бесплатно на 12 месяцев.',
            'Veröffentlichen Sie Ihre Inserate in 5 Sprachen. Premium 12 Monate gratis für die ersten 100 Gründungsbüros.',
            'انشر إعلاناتك بخمس لغات. الباقة المميزة مجاناً لمدة 12 شهراً لأول 100 مكتب مؤسس.',
        ],
        'team_sub' => [
            'Danışmanlarınızı ekibinize ekleyin: ilanları onay beklemeden yayına girer, kartlarında ofisinizin adı görünür. Paketinizi (ilan yayınlama, diğer sitelere aktarım, sosyal medya, vitrin) kimin kullanacağını ve ayda kaç ilan vereceğini siz seçersiniz.',
            'Add agents to your team: their listings go live without review and show your agency name. You choose who may use your package (publishing, transfer to other portals, social media, showcase) and how many listings per month.',
            'Добавьте агентов: их объявления публикуются без проверки и показывают название агентства. Вы решаете, кто пользуется вашим пакетом (публикация, перенос на другие порталы, соцсети, витрина) и сколько объявлений в месяц.',
            'Fügen Sie Ihre Makler dem Team hinzu: Ihre Inserate gehen ohne Prüfung online und zeigen Ihren Büronamen. Sie bestimmen, wer Ihr Paket (Veröffentlichung, Übertragung auf andere Portale, soziale Medien, Hervorhebung) nutzt und wie viele Inserate pro Monat.',
            'أضف وكلاءك إلى فريقك: تُنشر إعلاناتهم دون مراجعة ويظهر اسم مكتبك عليها. أنت تختار من يستخدم باقتك (النشر، النقل إلى المواقع الأخرى، وسائل التواصل، الإبراز) وكم إعلاناً شهرياً.',
        ],
        'team_note' => [
            'Danışmanın önce siteye “Bireysel Danışman” olarak kayıt olması gerekir (kayıt ücretsizdir). Paket paylaşımı her danışman için ayrı açılır; danışmanın kendi paketi varsa önce o kullanılır, sonra sizin paketiniz.',
            'The agent must first register as an “Independent Agent” (registration is free). Package sharing is enabled per agent; the agent’s own package is used first, then yours.',
            'Агент должен сначала зарегистрироваться как «Частный агент» (регистрация бесплатна). Доступ к пакету включается для каждого агента отдельно; сначала используется его собственный пакет, затем ваш.',
            'Der Makler muss sich zuerst als „Unabhängiger Makler“ registrieren (kostenlos). Die Paketfreigabe wird pro Makler aktiviert; zuerst wird sein eigenes Paket genutzt, dann Ihres.',
            'يجب على الوكيل أولاً التسجيل كـ«وكيل مستقل» (التسجيل مجاني). تُفعَّل مشاركة الباقة لكل وكيل على حدة؛ تُستخدم باقته الخاصة أولاً ثم باقتك.',
        ],
    ]);
});
