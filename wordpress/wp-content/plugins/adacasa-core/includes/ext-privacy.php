<?php
/**
 * Tarayıcı eklentisi (İlan Aktarıcı) gizlilik politikası (1.34.0)
 * Chrome Web Store bu sayfanın adresini ister: /tr/yasal/tarayici-eklentisi/ · /en/legal/browser-extension/ …
 * Yasal sayfalar listesine ec_legal_docs filtresiyle eklenir (5 dil).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('ec_legal_docs', function (array $docs): array {
    $docs['extension'] = [
        'slug' => ['tr' => 'tarayici-eklentisi', 'en' => 'browser-extension', 'ru' => 'rasshirenie-brauzera', 'de' => 'browser-extension', 'ar' => 'browser-extension'],
        'title' => [
            'tr' => 'İlan Aktarıcı eklentisi gizlilik politikası',
            'en' => 'Listing Transfer extension privacy policy',
            'ru' => 'Политика конфиденциальности расширения «Перенос объявлений»',
            'de' => 'Datenschutzerklärung der Erweiterung „Inserat-Übertragung“',
            'ar' => 'سياسة الخصوصية لإضافة نقل الإعلانات',
        ],
        'html' => [
            'tr' => <<<'H'
<p>Bu metin, {brand} üyelerinin kullandığı “AdaCasa İlan Aktarıcı” Chrome eklentisinin hangi bilgileri nasıl kullandığını açıklar. Eklentiyi yalnızca {brand} üyesi emlak ofisleri, danışmanlar ve inşaat firmaları kullanır. Son güncelleme: {date}.</p>
<h2>1. Eklenti ne yapar?</h2>
<p>Eklenti, {brand}’daki kendi ilanınızın bilgilerini (başlık, açıklama, fiyat, oda, alan, konum, fotoğraflar) sizin tarayıcınızda, giriş yapmış olduğunuz diğer ilan sitelerinin ilan formlarına doldurur. Ödeme ve “Yayınla” adımında durur; ilanı yayınlama kararı her zaman sizdedir. Eklenti sizin adınıza ödeme yapmaz, hesabınıza giriş yapmaz, parolanızı görmez.</p>
<h2>2. Hangi bilgileri kullanır?</h2>
<ul>
<li><b>Ayarlar:</b> {brand} adresi, size verilen kişisel API anahtarı, ilan metni dili ve “adımları kendiliğinden ilerlet” tercihi. Bunlar yalnızca sizin tarayıcınızda (Chrome’un eklenti deposunda) saklanır.</li>
<li><b>İlan bilgileri:</b> Aktarmak için seçtiğiniz ilanın bilgileri ve fotoğrafları {site} adresinden, API anahtarınızla alınır ve yalnızca form doldurmak için kullanılır.</li>
<li><b>Aktarım sonucu:</b> İlan diğer sitede kaydedildiğinde, hangi ilanın hangi siteye aktarıldığı, durumu ve oradaki ilan adresi/numarası {brand}’ya bildirilir; böylece panelinizde “aktarıldı” olarak görünür.</li>
<li><b>SMS doğrulama kodu:</b> Diğer site telefonunuza SMS kodu gönderirse eklenti, {brand} Telegram botunun size kodu sormasını ister. Telegram’a yazdığınız kod en fazla 5 dakika saklanır, eklenti bir kez okur ve hemen silinir.</li>
</ul>
<h2>3. Neleri yapmaz?</h2>
<ul>
<li>Tarama geçmişinizi, açtığınız diğer sayfaları, sekmelerinizi ya da diğer sitelerdeki kişisel bilgilerinizi okumaz, kaydetmez, göndermez.</li>
<li>Diğer ilan sitelerindeki parolanızı ya da oturum çerezlerinizi okumaz.</li>
<li>Reklam göstermez, takip/analiz aracı içermez; bilgileri üçüncü kişilere satmaz, devretmez ya da reklam amacıyla kullanmaz.</li>
<li>İnternetten sonradan kod indirip çalıştırmaz; tüm kodu Chrome Web Store’da incelenen pakettedir.</li>
</ul>
<h2>4. Hangi sitelerde çalışır?</h2>
<p>Eklenti yalnızca {site} ile ve kurulum ekranında Chrome’un size gösterdiği ilan sitelerinin sayfalarında çalışır. Bu siteler eklenti ayrıntılarında “site erişimi” olarak listelenir.</p>
<h2>5. Saklama ve silme</h2>
<p>Eklentiyi kaldırdığınızda tarayıcınızdaki ayarlar ve API anahtarı Chrome tarafından silinir. Aktarım kayıtları {brand} hesabınızda, ilanınız durdukça saklanır ve <a href="{privacy_url}">Gizlilik politikası</a>ndaki kurallara tabidir. API anahtarınızı istediğiniz zaman yeniletebilir ya da iptal ettirebilirsiniz.</p>
<h2>6. İletişim</h2>
<p>{company}<br>{address}<br>E-posta: {email}</p>
H,
            'en' => <<<'H'
<p>This notice explains which information the “AdaCasa Listing Transfer” Chrome extension uses and how. The extension is used only by estate agencies, agents and developers who are members of {brand}. Last updated: {date}.</p>
<h2>1. What does the extension do?</h2>
<p>It fills the details of your own {brand} listing (title, description, price, rooms, area, location, photos) into the listing forms of other property portals where you are already logged in, inside your own browser. It stops at the payment and “Publish” step; the decision to publish is always yours. The extension does not pay on your behalf, does not log in to your accounts and never sees your passwords.</p>
<h2>2. Which information does it use?</h2>
<ul>
<li><b>Settings:</b> the {brand} address, your personal API key, the listing text language and the “advance steps automatically” preference. These are stored only in your browser (Chrome’s extension storage).</li>
<li><b>Listing data:</b> the details and photos of the listing you choose to transfer are fetched from {site} with your API key and used only to fill in the form.</li>
<li><b>Transfer result:</b> when the listing is saved on the other portal, which listing was transferred to which portal, its status and the remote listing address/number are reported to {brand}, so it is shown as “transferred” in your panel.</li>
<li><b>SMS verification code:</b> if the other portal sends an SMS code to your phone, the extension asks the {brand} Telegram bot to ask you for it. The code you type in Telegram is kept for at most 5 minutes, read once by the extension and deleted immediately.</li>
</ul>
<h2>3. What it does not do</h2>
<ul>
<li>It does not read, store or send your browsing history, other pages you open, your tabs or your personal data on other websites.</li>
<li>It does not read your passwords or session cookies on other portals.</li>
<li>It shows no ads and contains no tracking or analytics tools; data is never sold, transferred to third parties or used for advertising.</li>
<li>It does not download or run remote code; all of its code is in the package reviewed by the Chrome Web Store.</li>
</ul>
<h2>4. Where does it run?</h2>
<p>Only on {site} and on the pages of the listing portals that Chrome shows you when you install it. These are listed as “site access” in the extension details.</p>
<h2>5. Retention and deletion</h2>
<p>When you remove the extension, Chrome deletes its settings and your API key from your browser. Transfer records are kept in your {brand} account while your listing exists and are subject to our <a href="{privacy_url}">Privacy policy</a>. You can have your API key renewed or revoked at any time.</p>
<h2>6. Contact</h2>
<p>{company}<br>{address}<br>Email: {email}</p>
H,
            'ru' => <<<'H'
<p>Здесь объясняется, какую информацию использует расширение Chrome «AdaCasa Перенос объявлений» и как. Расширением пользуются только агентства недвижимости, агенты и застройщики — участники {brand}. Последнее обновление: {date}.</p>
<h2>1. Что делает расширение?</h2>
<p>Оно заполняет данные вашего собственного объявления на {brand} (заголовок, описание, цена, комнаты, площадь, расположение, фото) в формы других порталов, где вы уже вошли в аккаунт, прямо в вашем браузере. Расширение останавливается на шаге оплаты и «Опубликовать»: решение о публикации всегда за вами. Оно не платит за вас, не входит в ваши аккаунты и не видит ваших паролей.</p>
<h2>2. Какие данные используются?</h2>
<ul>
<li><b>Настройки:</b> адрес {brand}, ваш личный API-ключ, язык текста объявления и настройка «переходить по шагам автоматически». Хранятся только в вашем браузере (хранилище расширений Chrome).</li>
<li><b>Данные объявления:</b> сведения и фото выбранного объявления загружаются с {site} по вашему API-ключу и используются только для заполнения формы.</li>
<li><b>Результат переноса:</b> когда объявление сохранено на другом портале, в {brand} передаётся, какое объявление и куда перенесено, его статус и адрес/номер объявления там — чтобы в кабинете оно отображалось как «перенесено».</li>
<li><b>SMS-код:</b> если другой портал присылает SMS-код, расширение просит Telegram-бот {brand} спросить его у вас. Код, который вы пишете в Telegram, хранится не более 5 минут, считывается расширением один раз и сразу удаляется.</li>
</ul>
<h2>3. Чего расширение не делает</h2>
<ul>
<li>Не читает, не сохраняет и не передаёт историю просмотров, другие открытые страницы, вкладки и ваши личные данные на других сайтах.</li>
<li>Не читает пароли и cookie-сессии на других порталах.</li>
<li>Не показывает рекламу и не содержит средств отслеживания и аналитики; данные не продаются, не передаются третьим лицам и не используются для рекламы.</li>
<li>Не загружает и не запускает код из интернета; весь код находится в пакете, проверенном Chrome Web Store.</li>
</ul>
<h2>4. Где работает?</h2>
<p>Только на {site} и на страницах порталов объявлений, которые Chrome показывает при установке («доступ к сайтам» в сведениях о расширении).</p>
<h2>5. Хранение и удаление</h2>
<p>При удалении расширения Chrome стирает его настройки и ваш API-ключ из браузера. Записи о переносах хранятся в вашем аккаунте {brand}, пока существует объявление, и подчиняются нашей <a href="{privacy_url}">Политике конфиденциальности</a>. API-ключ можно в любой момент обновить или отозвать.</p>
<h2>6. Контакты</h2>
<p>{company}<br>{address}<br>Эл. почта: {email}</p>
H,
            'de' => <<<'H'
<p>Hier erklären wir, welche Informationen die Chrome-Erweiterung „AdaCasa Inserat-Übertragung“ nutzt und wie. Die Erweiterung wird nur von Maklerbüros, Maklern und Bauträgern genutzt, die Mitglied bei {brand} sind. Zuletzt aktualisiert: {date}.</p>
<h2>1. Was macht die Erweiterung?</h2>
<p>Sie trägt die Angaben Ihres eigenen {brand}-Inserats (Titel, Beschreibung, Preis, Zimmer, Fläche, Lage, Fotos) in Ihrem eigenen Browser in die Inseratsformulare anderer Immobilienportale ein, bei denen Sie bereits angemeldet sind. Sie stoppt beim Bezahl- und „Veröffentlichen“-Schritt; die Entscheidung liegt immer bei Ihnen. Die Erweiterung bezahlt nicht für Sie, meldet sich nicht in Ihren Konten an und sieht nie Ihre Passwörter.</p>
<h2>2. Welche Informationen werden genutzt?</h2>
<ul>
<li><b>Einstellungen:</b> die {brand}-Adresse, Ihr persönlicher API-Schlüssel, die Sprache des Inseratstextes und die Einstellung „Schritte automatisch fortsetzen“. Sie werden nur in Ihrem Browser (Chrome-Erweiterungsspeicher) gespeichert.</li>
<li><b>Inseratsdaten:</b> Angaben und Fotos des gewählten Inserats werden mit Ihrem API-Schlüssel von {site} geladen und nur zum Ausfüllen des Formulars verwendet.</li>
<li><b>Übertragungsergebnis:</b> Wenn das Inserat auf dem anderen Portal gespeichert ist, werden {brand} das Inserat, das Portal, der Status und die dortige Inseratsadresse/-nummer gemeldet, damit es in Ihrem Panel als „übertragen“ erscheint.</li>
<li><b>SMS-Bestätigungscode:</b> Sendet das andere Portal einen SMS-Code, bittet die Erweiterung den {brand}-Telegram-Bot, Sie danach zu fragen. Der in Telegram eingegebene Code wird höchstens 5 Minuten gespeichert, einmal von der Erweiterung gelesen und sofort gelöscht.</li>
</ul>
<h2>3. Was sie nicht tut</h2>
<ul>
<li>Sie liest, speichert oder sendet weder Ihren Browserverlauf noch andere geöffnete Seiten, Tabs oder Ihre persönlichen Daten auf anderen Websites.</li>
<li>Sie liest keine Passwörter oder Sitzungs-Cookies anderer Portale.</li>
<li>Sie zeigt keine Werbung und enthält keine Tracking- oder Analysewerkzeuge; Daten werden weder verkauft, an Dritte weitergegeben noch für Werbung genutzt.</li>
<li>Sie lädt keinen Code aus dem Internet nach; der gesamte Code ist im vom Chrome Web Store geprüften Paket enthalten.</li>
</ul>
<h2>4. Wo läuft sie?</h2>
<p>Nur auf {site} und auf den Seiten der Inseratsportale, die Chrome Ihnen bei der Installation anzeigt („Websitezugriff“ in den Erweiterungsdetails).</p>
<h2>5. Speicherung und Löschung</h2>
<p>Wenn Sie die Erweiterung entfernen, löscht Chrome ihre Einstellungen und Ihren API-Schlüssel aus dem Browser. Übertragungsdaten bleiben in Ihrem {brand}-Konto, solange das Inserat besteht, und unterliegen unserer <a href="{privacy_url}">Datenschutzerklärung</a>. Ihren API-Schlüssel können Sie jederzeit erneuern oder sperren lassen.</p>
<h2>6. Kontakt</h2>
<p>{company}<br>{address}<br>E-Mail: {email}</p>
H,
            'ar' => <<<'H'
<p>يوضح هذا النص المعلومات التي تستخدمها إضافة Chrome «AdaCasa لنقل الإعلانات» وكيفية استخدامها. لا يستخدم الإضافة إلا المكاتب العقارية والوكلاء وشركات الإنشاءات الأعضاء في {brand}. آخر تحديث: {date}.</p>
<h2>1. ماذا تفعل الإضافة؟</h2>
<p>تملأ بيانات إعلانك الخاص على {brand} (العنوان، الوصف، السعر، الغرف، المساحة، الموقع، الصور) في نماذج الإعلانات لدى مواقع العقارات الأخرى التي سجّلت الدخول إليها، وذلك داخل متصفحك. تتوقف عند خطوة الدفع و«نشر»، فقرار النشر لك دائمًا. لا تدفع الإضافة نيابةً عنك، ولا تسجّل الدخول إلى حساباتك، ولا ترى كلمات مرورك.</p>
<h2>2. ما المعلومات التي تستخدمها؟</h2>
<ul>
<li><b>الإعدادات:</b> عنوان {brand}، ومفتاح API الشخصي، ولغة نص الإعلان، وخيار «متابعة الخطوات تلقائيًا». تُحفظ في متصفحك فقط (مخزن إضافات Chrome).</li>
<li><b>بيانات الإعلان:</b> تُجلب بيانات الإعلان الذي تختاره وصوره من {site} بمفتاحك، وتُستخدم لملء النموذج فقط.</li>
<li><b>نتيجة النقل:</b> عند حفظ الإعلان في الموقع الآخر يُبلَّغ {brand} بالإعلان المنقول والموقع وحالته ورابط/رقم الإعلان هناك، ليظهر في لوحتك بأنه «منقول».</li>
<li><b>رمز التحقق عبر SMS:</b> إذا أرسل الموقع الآخر رمزًا إلى هاتفك، تطلب الإضافة من بوت تيليجرام التابع لـ {brand} أن يسألك عنه. يُحفظ الرمز الذي تكتبه في تيليجرام 5 دقائق على الأكثر، وتقرؤه الإضافة مرة واحدة ثم يُحذف فورًا.</li>
</ul>
<h2>3. ما لا تفعله</h2>
<ul>
<li>لا تقرأ سجل التصفح أو الصفحات الأخرى أو علامات التبويب أو بياناتك الشخصية في المواقع الأخرى، ولا تحفظها ولا ترسلها.</li>
<li>لا تقرأ كلمات المرور أو ملفات تعريف الجلسة في المواقع الأخرى.</li>
<li>لا تعرض إعلانات ولا تحتوي أدوات تتبع أو تحليل، ولا تُباع البيانات ولا تُنقل إلى أطراف ثالثة ولا تُستخدم للإعلان.</li>
<li>لا تنزّل شيفرة من الإنترنت ولا تشغّلها؛ فكل شيفرتها موجودة في الحزمة التي راجعها متجر Chrome الإلكتروني.</li>
</ul>
<h2>4. أين تعمل؟</h2>
<p>على {site} وعلى صفحات مواقع الإعلانات التي يعرضها Chrome عند التثبيت فقط («الوصول إلى المواقع» في تفاصيل الإضافة).</p>
<h2>5. الحفظ والحذف</h2>
<p>عند إزالة الإضافة يحذف Chrome إعداداتها ومفتاح API من متصفحك. تبقى سجلات النقل في حسابك على {brand} ما دام الإعلان موجودًا، وتخضع لـ<a href="{privacy_url}">سياسة الخصوصية</a>. يمكنك تجديد مفتاح API أو إلغاؤه في أي وقت.</p>
<h2>6. التواصل</h2>
<p>{company}<br>{address}<br>البريد الإلكتروني: {email}</p>
H,
        ],
    ];
    return $docs;
});
