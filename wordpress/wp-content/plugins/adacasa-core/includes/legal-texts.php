<?php
/**
 * Yasal metinler (1.1.5) — TR / EN / RU; DE ve AR: legal-texts-de.php, legal-texts-ar.php (1.30.0).
 * Yer tutucular ec_legal_render() ile doldurulur:
 *   {brand} {company} {address} {email} {phone} {taxno} {site} {date}
 *   {privacy_url} {cookies_url} {terms_url} {sales_url} {contact_url} {faq_url}
 * Hukuki dayanak: KKTC Kişisel Verilerin Korunması Yasası (89/2007); AB'de yerleşik ziyaretçiler için
 * uygulanabildiği ölçüde GDPR (AB 2016/679); Türkiye'de yerleşik ziyaretçiler için uygulanabildiği ölçüde 6698 sayılı KVKK.
 * Metinler bir avukata kontrol ettirilmelidir.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_legal_docs(): array
{
    static $docs = null;
    if ($docs !== null) {
        return $docs;
    }
    $docs = ec_legal_docs_base();
    // Almanca ve Arapça metinler ayrı dosyalarda (legal-texts-de.php, legal-texts-ar.php); adresler İngilizce kalır
    foreach (['de', 'ar'] as $l) {
        $file = __DIR__ . '/legal-texts-' . $l . '.php';
        $x = is_file($file) ? include $file : null;
        if (!is_array($x)) {
            continue;
        }
        foreach ($x as $k => $t) {
            if (isset($docs[$k], $t['title'], $t['html'])) {
                $docs[$k]['title'][$l] = $t['title'];
                $docs[$k]['html'][$l] = $t['html'];
            }
        }
    }
    $docs = apply_filters('ec_legal_docs', $docs);
    return $docs;
}

function ec_legal_docs_base(): array
{
    return ec_i18n_fill([
        'about' => [
            'slug' => ['tr' => 'hakkimizda', 'en' => 'about', 'ru' => 'o-nas'],
            'title' => ['tr' => 'Hakkımızda', 'en' => 'About us', 'ru' => 'О нас'],
            'html' => [
                'tr' => <<<'H'
<p><b>{brand}</b>, Kuzey Kıbrıs’ta satılık, kiralık ve günlük kiralık konutları, yeni projeleri ve emlak ofislerini tek yerde buluşturan bir emlak ilan platformudur. Site Türkçe, İngilizce, Rusça, Almanca ve Arapça yayın yapar.</p>
<h2>Ne yapıyoruz?</h2>
<ul>
<li><b>Uygun fiyatlı paketler.</b> Emlak ofisleri, inşaat firmaları, danışmanlar ve mülk sahipleri ilanlarını Tek İlan, Basic, Standart ya da Premium paketle yayınlar; ilk 100 emlak danışmanı (kurucu üye) ile ilk 100 emlak ofisi ve inşaat firması 12 ay ücretsizdir. İlanlara bakmak ve ilan sahibiyle iletişim kurmak her zaman ücretsizdir.</li>
<li><b>Beş dil.</b> İlanlar Türkçe, İngilizce, Rusça, Almanca ve Arapça olarak, her dilin kendi adresinde yayınlanır.</li>
<li><b>Şeffaf bilgi.</b> Satılık her ilanda tapu türü, bölge fiyat trendi, konum ve yakındaki önemli yerler gösterilir.</li>
<li><b>Zaman kazandıran araçlar.</b> Telegram ile yazılı ve sesli ilan, yapay zekâ ile çeviri, müşteri takibi; Premium pakette başka ilan sitelerine aktarım ve sosyal medya paylaşımı.</li>
</ul>
<h2>İlkelerimiz</h2>
<p>İlanların doğruluğu bizim için önemlidir: kopya ilanlar otomatik denetlenir, hatalı ilanlar tek tıkla bildirilebilir. {brand} bir ilan platformudur; mülklerin satıcısı ya da kiraya vereni değildir. Alım-satım ve kiralama işlemleri ilan sahibi ile alıcı arasında gerçekleşir.</p>
<h2>Şirket bilgileri</h2>
<p>{company}<br>{address}<br>E-posta: {email}<br>{phone}</p>
H,
                'en' => <<<'H'
<p><b>{brand}</b> is a property listing platform for North Cyprus that brings together homes for sale, long-term and holiday rentals, new developments and estate agencies in one place. The site is published in Turkish, English, Russian, German and Arabic.</p>
<h2>What we do</h2>
<ul>
<li><b>Affordable packages.</b> Agencies, developers, agents and owners publish their listings with a Single Listing, Basic, Standard or Premium package; the first 100 real estate agents (founding members) and the first 100 agencies and developers get 12 months free. Browsing listings and contacting advertisers is always free.</li>
<li><b>Five languages.</b> Every listing is published in Turkish, English, Russian, German and Arabic, each with its own address.</li>
<li><b>Transparent information.</b> Every property for sale shows its title deed type, area price trend, location and nearby places.</li>
<li><b>Time-saving tools.</b> Text and voice listings via Telegram, AI translation and client tracking; with Premium, transfer to other portals and social media sharing.</li>
</ul>
<h2>Our principles</h2>
<p>Accurate listings matter to us: duplicate listings are checked automatically and incorrect listings can be reported with one click. {brand} is a listing platform; it is not the seller or landlord of any property. Sales and rentals are concluded between the advertiser and the buyer or tenant.</p>
<h2>Company details</h2>
<p>{company}<br>{address}<br>Email: {email}<br>{phone}</p>
H,
                'ru' => <<<'H'
<p><b>{brand}</b> — платформа объявлений о недвижимости Северного Кипра: продажа, долгосрочная и посуточная аренда, новые проекты и агентства недвижимости в одном месте. Сайт работает на турецком, английском, русском, немецком и арабском языках.</p>
<h2>Что мы делаем</h2>
<ul>
<li><b>Доступные пакеты.</b> Агентства, застройщики, агенты и собственники публикуют объявления с пакетом «Одно объявление», «Базовый», «Стандарт» или «Премиум»; первые 100 риелторов (участники-основатели), а также первые 100 агентств и застройщиков получают 12 месяцев бесплатно. Просмотр объявлений и связь с продавцом всегда бесплатны.</li>
<li><b>Пять языков.</b> Каждое объявление публикуется на турецком, английском, русском, немецком и арабском, у каждого языка свой адрес.</li>
<li><b>Прозрачная информация.</b> Для объектов на продажу указываются тип документа о собственности (тапу), динамика цен в районе, расположение и ближайшие объекты.</li>
<li><b>Инструменты, экономящие время.</b> Объявления через Telegram текстом и голосом, перевод с помощью ИИ, учёт клиентов; в пакете «Премиум» — перенос на другие порталы и публикация в соцсетях.</li>
</ul>
<h2>Наши принципы</h2>
<p>Для нас важна достоверность объявлений: дубликаты проверяются автоматически, о неверном объявлении можно сообщить одним нажатием. {brand} — площадка объявлений, а не продавец или арендодатель объектов. Сделки заключаются между автором объявления и покупателем или арендатором.</p>
<h2>Реквизиты</h2>
<p>{company}<br>{address}<br>E-mail: {email}<br>{phone}</p>
H,
            ],
        ],

        'contact' => [
            'slug' => ['tr' => 'iletisim', 'en' => 'contact', 'ru' => 'kontakty'],
            'title' => ['tr' => 'İletişim', 'en' => 'Contact', 'ru' => 'Контакты'],
            'html' => [
                'tr' => <<<'H'
<p>Sorularınız, ilan bildirimleriniz ve iş birliği talepleriniz için bize ulaşın.</p>
<p><b>{company}</b><br>{address}</p>
<p>E-posta: <a href="mailto:{email}">{email}</a><br>{phone}</p>
<p>{whatsapp}</p>
<p>Bir ilanla ilgili sorunuz varsa ilan sayfasındaki <b>“Mesaj gönder”</b> formunu kullanın; mesajınız doğrudan ilan sahibine iletilir. Hatalı ya da yanıltıcı bir ilan gördüyseniz ilan sayfasındaki <b>“Hatalı ilan bildir”</b> bağlantısını kullanın.</p>
<p>Kişisel verilerinizle ilgili başvurularınız için: <a href="{privacy_url}">Gizlilik ve Kişisel Veriler</a>. Sık sorulan sorular: <a href="{faq_url}">SSS</a>.</p>
H,
                'en' => <<<'H'
<p>Contact us with questions, listing reports or partnership requests.</p>
<p><b>{company}</b><br>{address}</p>
<p>Email: <a href="mailto:{email}">{email}</a><br>{phone}</p>
<p>{whatsapp}</p>
<p>For questions about a specific property, please use the <b>“Send a message”</b> form on the listing page; your message goes directly to the advertiser. If you see an incorrect or misleading listing, use the <b>“Report listing”</b> link on that page.</p>
<p>Requests about your personal data: <a href="{privacy_url}">Privacy &amp; Personal Data</a>. Frequently asked questions: <a href="{faq_url}">FAQ</a>.</p>
H,
                'ru' => <<<'H'
<p>Свяжитесь с нами по вопросам, жалобам на объявления или сотрудничеству.</p>
<p><b>{company}</b><br>{address}</p>
<p>E-mail: <a href="mailto:{email}">{email}</a><br>{phone}</p>
<p>{whatsapp}</p>
<p>По вопросам о конкретном объекте используйте форму <b>«Написать сообщение»</b> на странице объявления — сообщение получит автор объявления. Если вы заметили неверное или вводящее в заблуждение объявление, нажмите <b>«Сообщить об ошибке»</b> на его странице.</p>
<p>Запросы о ваших персональных данных: <a href="{privacy_url}">Конфиденциальность</a>. Частые вопросы: <a href="{faq_url}">FAQ</a>.</p>
H,
            ],
        ],

        'privacy' => [
            'slug' => ['tr' => 'gizlilik', 'en' => 'privacy', 'ru' => 'konfidentsialnost'],
            'title' => ['tr' => 'Gizlilik ve Kişisel Verilerin Korunması (Aydınlatma Metni)', 'en' => 'Privacy Policy & Personal Data Notice', 'ru' => 'Политика конфиденциальности и обработки персональных данных'],
            'html' => [
                'tr' => <<<'H'
<p class="sub">Son güncelleme: {date}</p>
<p>Bu metin, <b>{site}</b> adresindeki {brand} platformunu kullanırken kişisel verilerinizin nasıl işlendiğini açıklar. Hazırlanırken KKTC <b>Kişisel Verilerin Korunması Yasası (89/2007)</b>; Avrupa Birliği’nde bulunan kullanıcılar için uygulanabildiği ölçüde <b>Genel Veri Koruma Tüzüğü (GDPR)</b>; Türkiye’de bulunan kullanıcılar için uygulanabildiği ölçüde <b>6698 sayılı KVKK</b> esas alınmıştır.</p>

<h2>1. Veri sorumlusu</h2>
<p>{company}, {address} · E-posta: {email}</p>

<h2>2. Hangi verileri işliyoruz?</h2>
<ul>
<li><b>Üyelik bilgileri:</b> ad soyad ya da firma adı, yetkili kişi, e-posta, cep telefonu, şehir, hesap türü, şifre (şifrelenmiş olarak), onay ve doğrulama kayıtları.</li>
<li><b>Profil ve vitrin bilgileri:</b> logo, adres, web sitesi, ruhsat numarası, sosyal medya hesapları, tanıtım yazısı.</li>
<li><b>İlan bilgileri:</b> ilan metinleri, fiyat, konum (harita işareti), fotoğraflar, 360° fotoğraflar ve videolar.</li>
<li><b>İletişim talepleri:</b> ilan sahibine “Mesaj gönder” formuyla ilettiğiniz ad, telefon, e-posta ve mesaj; hatalı ilan bildirimleri.</li>
<li><b>Emlak talepleri:</b> yapay zekâ aramasından sonra “Emlak talebi bırak” formuyla ilettiğiniz ad, telefon, e-posta, aradığınız emlağın özellikleri ve arama cümleniz.</li>
<li><b>Hizmet talepleri:</b> Hizmetler sayfasındaki formla ilettiğiniz ad, telefon, e-posta, mülkün yeri, uygun zaman ve notunuz; yalnızca size teklif vermek ve çekimi planlamak için kullanılır, 1 yıl sonra silinir.</li>
<li><b>Emlakçı müşteri takibi (CRM Pro) ve kira takibi:</b> emlakçılar, kendi müşterileri, kiracıları ve günlük kiralık misafirleri hakkında (ad, telefon, e-posta, aranan emlak, notlar, kira ödemeleri, rezervasyon tarihleri) panele bilgi girebilir. Bu kayıtlarda veri sorumlusu ilgili emlakçıdır; {brand} yalnızca saklama ve işleme hizmeti verir, bu bilgileri başka amaçla kullanmaz ve başkasıyla paylaşmaz. Emlakçı yapay zekâdan yararlandığında (müşteri notundan kriter çıkarma, mesaj taslağı) telefon ve e-posta önce ayıklanır, yapay zekâya gönderilmez. Günlük kiralık takvimi diğer rezervasyon sitelerinden yalnızca dolu tarihleri (iCal) alır; ilan sayfasında yalnızca dolu günler gösterilir, misafir bilgisi gösterilmez. Emlakçı bu kayıtları panelinden istediği zaman silebilir.</li>
<li><b>Mülk Yönetimi:</b> üyeler (ev sahipleri, yatırımcılar, emlak ofisleri) kendi mülkleri, kiracıları, günlük kiralık misafirleri, temizlik ve tamir yaptırdıkları kişiler ve ev sahipleri hakkında bilgi (ad, telefon, e-posta, kimlik/pasaport no, uyruk, kira ve aidat ödemeleri, depozito, rezervasyon tarihleri, giderler, teslim tutanakları, arıza bildirimleri, sözleşme ve fotoğraf gibi belgeler) girebilir. Bu kayıtlarda veri sorumlusu ilgili üyedir; {brand} yalnızca saklama ve işleme hizmeti verir, bu bilgileri başka amaçla kullanmaz, ilanlarda göstermez ve başkasıyla paylaşmaz. Yüklenen belgeler sitenin herkese açık klasörlerinde değil korumalı bir alanda saklanır ve yalnızca süreli, imzalı bağlantılarla açılır. Kiracı, temizlikçi, tamirci ve ev sahibine verilen kişisel bağlantılar yalnızca o kişiyle ilgili bilgileri gösterir; bu kişiler Telegram’a bağlanmayı seçerse iş ve rapor bildirimleri Telegram üzerinden gönderilir. Üye, ödeme ve giderleri Telegram’a yazarak ya da sesli söyleyerek kaydetmeyi seçerse mesaj (sesliyse önce Cloudflare’de yazıya çevrilerek) ve mülk adları, kodları, kiracı adları ile açık ödemelerin tutarları, kaydı hazırlamak için Anthropic’e (Claude yapay zekâ) iletilir; telefon numarası ve e-posta adresleri gönderilmeden önce çıkarılır, kayıt üye onaylamadan yapılmaz. Üye bu kayıtları panelinden istediği zaman silebilir.</li>
<li><b>Site asistanı (sohbet):</b> sağ alttaki yapay zekâ asistanına yazdığınız mesajlar, yanıt üretmek için anlık olarak işlenir; sohbet metni sunucumuzda saklanmaz, yalnızca tarayıcınızın bu sekmesinde tutulur. Asistan üzerinden “Size ulaşalım” formunu doldurursanız ad, telefon, e-posta ve notunuz ilgili ilan sahibine, emlakçılara ya da bize iletilir.</li>
<li><b>Sesli arama:</b> arama kutusundaki 🎤 düğmesine basarsanız, yalnızca siz konuşurken mikrofonunuz kaydedilir. Kayıt, yazıya çevrilmek için Cloudflare’e gönderilir; ses dosyası sunucumuzda saklanmaz. Yazıya çevrilen cümle, aramanızı filtrelere dönüştürmek için Anthropic’e iletilir. Kısa sesli cevap, tarayıcınızın kendi konuşma özelliğiyle cihazınızda okunur.</li>
<li><b>Telegram kullanımı:</b> Telegram sohbet numarası, bota gönderilen fotoğraflar, metinler ve doğrulama kodları.</li>
<li><b>Google veya Facebook ile giriş:</b> bu yöntemi seçerseniz ilgili hizmetin bize ilettiği ad soyad, e-posta adresi ve hesap numarası. Google veya Facebook şifreniz bize iletilmez.</li>
<li><b>Sosyal medya bağlantısı:</b> paylaşım yapılacak Facebook sayfasının ve Instagram işletme hesabının adı, numarası ve erişim anahtarı (şifrelenmiş olarak). Şifrenizi asla istemeyiz.</li>
<li><b>Ödeme ve sipariş bilgileri:</b> sipariş kodu, paket, tutar, havale dekontu. Kartla ödemede kart bilgileri bankanın güvenli ödeme sayfasında girilir; <b>kart numaranız bize ulaşmaz ve saklanmaz</b>, sadece bankanın onay kodu ve kartın son dört hanesi kaydedilir.</li>
<li><b>Kullanım verileri:</b> IP adresi, tarayıcı ve cihaz bilgisi, ziyaret edilen sayfalar, ilan görüntülenme sayıları, güvenlik kayıtları; izin vermeniz hâlinde analiz ve pazarlama çerezleri (bkz. <a href="{cookies_url}">Çerez Politikası</a>).</li>
<li><b>Tarayıcınızda saklananlar:</b> seçtiğiniz para birimi, favorileriniz, ilanlara aldığınız kişisel notlar ve son aramalarınız. Notlarınız sadece sizin cihazınızda tutulur, bize gönderilmez.</li>
</ul>

<h2>3. Hangi amaçlarla ve hangi hukuki sebeplerle?</h2>
<ul>
<li>Üyeliğin oluşturulması, ilanların yayınlanması ve platform hizmetlerinin sunulması (sözleşmenin kurulması ve ifası).</li>
<li>İlanlarla ilgili mesajların ilan sahibine iletilmesi (açık rızanız ve talebiniz).</li>
<li>Emlak talebinizin, size uygun ilan sunabilmeleri için AdaCasa’ya kayıtlı emlak ofisleri ve danışmanlarla paylaşılması (açık rızanız).</li>
<li>Paketlerin satışı, faturalandırılması ve muhasebe kayıtları (sözleşme ve yasal yükümlülük).</li>
<li>Sahte, kopya ve yanıltıcı ilanların önlenmesi; spam, bot ve kötüye kullanımın engellenmesi; güvenlik (meşru menfaat).</li>
<li>Ziyaret istatistikleri ve hizmetin iyileştirilmesi; reklam ölçümü (sadece açık rızanızla, çerez tercihlerinize göre).</li>
<li>Yetkili kurumların yasal talepleri (yasal yükümlülük).</li>
</ul>

<h2>4. Kimlerle paylaşıyoruz?</h2>
<ul>
<li><b>İlan sahipleri:</b> “Mesaj gönder” formuyla ilettiğiniz bilgiler, mesaj verdiğiniz ilanın sahibine (emlak ofisi, danışman ya da mülk sahibi) iletilir.</li>
<li><b>Kayıtlı emlak ofisleri ve danışmanlar:</b> “Emlak talebi bırak” formuyla ilettiğiniz bilgiler, açık rızanızla AdaCasa’ya kayıtlı tüm aktif emlak ofislerine ve bağımsız danışmanlara iletilir; size telefon, WhatsApp ya da e-postayla ulaşabilirler.</li>
<li><b>Herkese açık ilan ve vitrin bilgileri:</b> ilan sahibinin yayınladığı ilanlar, firma adı, logosu, telefon ve WhatsApp numarası ziyaretçilere gösterilir.</li>
<li><b>Hizmet sağlayıcılarımız</b> (sadece hizmetin gerektirdiği kadar):
  <ul>
  <li>Barındırma sağlayıcısı (sunucu),</li>
  <li>Cloudflare (içerik dağıtımı, güvenlik, Turnstile bot koruması; Workers AI ile sesli arama ve sesli mesajların yazıya çevrilmesi),</li>
  <li>Telegram (bot mesajları),</li>
  <li>Anthropic (Claude yapay zekâ: Telegram’dan ya da paneldeki İlan Asistanı’ndan (yazılı veya sesli) gönderilen ilan metinlerinden alan çıkarma ve çeviri, site asistanının yanıtları, emlakçının müşteri notlarından kriter çıkarma ve mesaj taslağı, Mülk Yönetimi’nde Telegram’dan gönderilen ödeme/gider mesajlarını kayda dönüştürme; bu veriler model eğitiminde kullanılmaz),</li>
  <li>Meta Platforms (Facebook ve Instagram paylaşımı; çerez izni verdiyseniz Meta Pixel),</li>
  <li>Google (çerez izni verdiyseniz Google Analytics ve Google AdSense reklamları),</li>
  <li>OpenStreetMap ve harita karo sağlayıcıları (harita gösterimi),</li>
  <li>YouTube ve Vimeo (ilan sahibi video eklediyse),</li>
  <li>Kartla ödemede ilgili banka ve ödeme altyapısı,</li>
  <li>E-posta gönderim hizmeti.</li>
  </ul></li>
<li><b>Paket kapsamında, üyenin isteğiyle:</b> 101evler ve hangiev gibi başka ilan sitelerine aktarım, üyenin kendi tarayıcısından ve kendi hesabıyla yapılır.</li>
<li><b>Yetkili kamu kurumları:</b> yasal zorunluluk hâlinde.</li>
</ul>
<p>Bazı hizmet sağlayıcıların sunucuları KKTC dışında (AB, ABD ve başka ülkelerde) bulunabilir. Bu aktarımlar hizmetin sunulması için gereklidir ve sağlayıcıların veri koruma taahhütlerine dayanır.</p>

<p><b>Google reklamları:</b> Sitemizde Google AdSense reklamları gösterilebilir. Google dahil üçüncü taraf sağlayıcılar, bu siteye ve diğer sitelere yaptığınız önceki ziyaretlere dayalı reklamlar sunmak için çerezler kullanır. Google’ın reklam çerezlerini kullanması, Google’ın ve iş ortaklarının size bu siteye ve/veya internetteki diğer sitelere yaptığınız ziyaretlere göre reklam göstermesini sağlar. Kişiselleştirilmiş reklamları <a href="https://adssettings.google.com" target="_blank" rel="noopener">Google Reklam Ayarları</a> sayfasından kapatabilir, üçüncü taraf sağlayıcıların çerezlerini <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a> üzerinden reddedebilirsiniz. Bu çerezler yalnızca sitemizdeki çerez tercihlerinde “Pazarlama ve reklam” iznini verdiğinizde yüklenir. Google’ın verileri nasıl kullandığı: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>5. Ne kadar süre saklıyoruz?</h2>
<ul>
<li>Üyelik ve ilan bilgileri: hesabınız açık olduğu sürece; hesabın kapatılmasından sonra en fazla 1 yıl (uyuşmazlık ve güvenlik için).</li>
<li>Mesaj (talep) kayıtları: 2 yıl.</li>
<li>Sipariş, ödeme ve fatura kayıtları: yasal saklama süresi boyunca.</li>
<li>Güvenlik ve sunucu kayıtları: en fazla 1 yıl.</li>
<li>Telegram taslakları: ilan yayınlanınca ya da iptal edilince silinir.</li>
</ul>

<h2>6. Haklarınız</h2>
<p>Kişisel verilerinizin işlenip işlenmediğini öğrenme, bilgi ve kopya isteme, düzeltilmesini, silinmesini ya da işlenmesinin kısıtlanmasını isteme, verilerinizi taşınabilir biçimde alma, işlemeye itiraz etme ve verdiğiniz rızayı her zaman geri alma haklarına sahipsiniz. Çerez iznini sayfanın altındaki <b>“Çerez ayarları”</b> bağlantısından değiştirebilirsiniz.</p>
<p>Başvurunuzu <a href="mailto:{email}">{email}</a> adresine, üyeliğinizde kayıtlı e-postadan gönderin. Başvurunuz en geç <b>30 gün</b> içinde yanıtlanır. Sonuçtan memnun kalmazsanız KKTC Kişisel Verileri Koruma Kurulu’na (AB’de yaşıyorsanız ülkenizin veri koruma otoritesine) başvurabilirsiniz.</p>

<p id="veri-silme"><b>Google / Facebook verilerinin silinmesi:</b> Hesabınızı ve Google veya Facebook ile girişte aldığımız bilgileri sildirmek için {email} adresine “hesabımı sil” yazmanız yeterlidir; 30 gün içinde silinir. Bağlantıyı Google veya Facebook hesap ayarlarınızdaki “Uygulamalar” bölümünden de kaldırabilirsiniz.</p>

<h2>7. Güvenlik</h2>
<p>Site HTTPS ile şifrelenir. Şifreler ve erişim anahtarları şifrelenmiş olarak saklanır. Erişim yetkileri sınırlıdır. Hiçbir sistem %100 güvenli değildir; bir ihlal fark edersek yasal sürelerde bildiririz.</p>

<h2>8. Çocuklar</h2>
<p>Platform 18 yaşından küçükler için tasarlanmamıştır; 18 yaşından küçüklerin üye olmaması gerekir.</p>

<h2>9. Değişiklikler</h2>
<p>Bu metni güncelleyebiliriz. Önemli değişiklikleri sitede ve üyelerimize e-postayla duyururuz.</p>
H,
                'en' => <<<'H'
<p class="sub">Last updated: {date}</p>
<p>This notice explains how your personal data is processed when you use the {brand} platform at <b>{site}</b>. It is based on the TRNC <b>Personal Data Protection Law (89/2007)</b>, and, to the extent applicable, the EU <b>General Data Protection Regulation (GDPR)</b> for users in the European Union and Turkish Law No. <b>6698 (KVKK)</b> for users in Turkey.</p>

<h2>1. Data controller</h2>
<p>{company}, {address} · Email: {email}</p>

<h2>2. What data do we process?</h2>
<ul>
<li><b>Account data:</b> name or company name, contact person, email, mobile phone, city, account type, password (hashed), consent and verification records.</li>
<li><b>Profile and showcase data:</b> logo, address, website, licence number, social media accounts, description.</li>
<li><b>Listing data:</b> texts, price, location (map pin), photos, 360° photos and videos.</li>
<li><b>Enquiries:</b> the name, phone, email and message you send to an advertiser via “Send a message”; listing reports.</li>
<li><b>Property requests:</b> the name, phone, email, property criteria and search sentence you send via the “Leave a property request” form after a smart search.</li>
<li><b>Service requests:</b> the name, phone, email, property location, preferred time and note you send via the form on the Services page; used only to quote and schedule the work, deleted after 1 year.</li>
<li><b>Agent client tracking (CRM Pro) and rent tracking:</b> agents may enter information about their own clients, tenants and holiday-let guests (name, phone, email, property wanted, notes, rent payments, booking dates) in their panel. The agent is the data controller for these records; {brand} only provides storage and processing, does not use this information for any other purpose and does not share it. When the agent uses AI features (extracting criteria from a note, drafting a message), phone numbers and email addresses are removed first and are not sent to the AI. The holiday-let calendar imports only booked dates (iCal) from other booking sites; the listing page shows only booked days, never guest details. The agent can delete these records from the panel at any time.</li>
<li><b>Property Management:</b> members (landlords, investors, agencies) may enter information about their own properties, tenants, holiday-let guests, the cleaners and repairers they use and property owners (name, phone, email, ID/passport number, nationality, rent and service-charge payments, deposits, booking dates, expenses, check-in/out inventories, repair reports and documents such as contracts and photos). The member is the data controller for these records; {brand} only provides storage and processing, does not use this information for any other purpose, never shows it on listings and does not share it. Uploaded documents are kept in a protected area, not in public folders of the site, and open only through time-limited signed links. Personal links given to tenants, cleaners, repairers and owners show only information relating to that person; if they choose to connect Telegram, job and report notifications are sent via Telegram. If the member chooses to record payments and expenses by writing or speaking to Telegram, the message (voice is first transcribed by Cloudflare) together with property names, codes, tenant names and open payment amounts is sent to Anthropic (Claude AI) to prepare the entry; phone numbers and email addresses are removed before sending, and nothing is saved until the member confirms. The member can delete these records from the panel at any time.</li>
<li><b>Site assistant (chat):</b> messages you write to the AI assistant (bottom right) are processed in real time to generate answers; the chat text is not stored on our servers, only in this browser tab. If you fill in the “We’ll get back to you” form in the assistant, your name, phone, email and note are passed to the relevant advertiser, agents or us.</li>
<li><b>Voice search:</b> if you press the 🎤 button in the search box, your microphone is recorded only while you speak. The recording is sent to Cloudflare to be turned into text; the audio file is not stored on our servers. The transcribed sentence is passed to Anthropic to turn your search into filters. The short spoken answer is read out on your device by your browser’s own speech feature.</li>
<li><b>Telegram:</b> chat ID, photos, texts and verification codes sent to the bot.</li>
<li><b>Sign-in with Google or Facebook:</b> if you choose this, the name, email address and account ID that the service sends us. Your Google or Facebook password is never shared with us.</li>
<li><b>Social media connection:</b> name, ID and access token (encrypted) of the Facebook page and Instagram business account used for sharing. We never ask for your password.</li>
<li><b>Orders and payments:</b> order code, package, amount, bank transfer receipt. For card payments, card details are entered on the bank’s secure payment page; <b>your card number never reaches or is stored by us</b> — only the bank’s approval code and the last four digits are recorded.</li>
<li><b>Usage data:</b> IP address, browser and device information, pages visited, listing view counts, security logs; analytics and marketing cookies only with your consent (see the <a href="{cookies_url}">Cookie Policy</a>).</li>
<li><b>Stored in your browser:</b> chosen currency, favourites, your private notes on listings and recent searches. Your notes stay on your device and are not sent to us.</li>
</ul>

<h2>3. Purposes and legal bases</h2>
<ul>
<li>Creating your account, publishing listings and providing the platform (performance of a contract).</li>
<li>Forwarding your enquiries to advertisers (your consent and request).</li>
<li>Sharing your property request with the estate agents registered on AdaCasa so they can offer suitable properties (your explicit consent).</li>
<li>Selling packages, invoicing and accounting (contract and legal obligation).</li>
<li>Preventing fake, duplicate and misleading listings, spam, bots and abuse; security (legitimate interests).</li>
<li>Visitor statistics, service improvement and advertising measurement (only with your consent, according to your cookie choices).</li>
<li>Lawful requests from competent authorities (legal obligation).</li>
</ul>

<h2>4. Who do we share data with?</h2>
<ul>
<li><b>Advertisers:</b> details you send via “Send a message” are forwarded to the owner of that listing (agency, agent or owner).</li>
<li><b>Registered estate agents:</b> with your explicit consent, details sent via “Leave a property request” are forwarded to all active agencies and independent agents registered on AdaCasa, who may contact you by phone, WhatsApp or email.</li>
<li><b>Public listing and showcase data:</b> listings, company name, logo, phone and WhatsApp number published by the advertiser are shown to visitors.</li>
<li><b>Our service providers</b> (only as needed to provide the service):
  <ul>
  <li>hosting provider,</li>
  <li>Cloudflare (content delivery, security, Turnstile bot protection; Workers AI speech-to-text for voice search and voice messages),</li>
  <li>Telegram (bot messages),</li>
  <li>Anthropic (Claude AI: extracting fields from and translating listing texts sent via Telegram or the Listing Assistant in the member panel (written or spoken), answers of the site assistant, extracting criteria from agents’ client notes and drafting messages, turning payment/expense messages sent via Telegram in Property Management into entries; not used for model training),</li>
  <li>Meta Platforms (Facebook and Instagram sharing; Meta Pixel if you consent),</li>
  <li>Google (Google Analytics and Google AdSense ads if you consent),</li>
  <li>OpenStreetMap and map tile providers,</li>
  <li>YouTube and Vimeo (if the advertiser adds a video),</li>
  <li>the bank and payment infrastructure for card payments,</li>
  <li>email delivery service.</li>
  </ul></li>
<li><b>At the member’s request, within a package:</b> transfer to other portals such as 101evler and hangiev is performed from the member’s own browser and account.</li>
<li><b>Public authorities:</b> where required by law.</li>
</ul>
<p>Some providers’ servers may be located outside the TRNC (EU, USA and other countries). These transfers are necessary to provide the service and rely on the providers’ data protection commitments.</p>

<p><b>Google ads:</b> Google AdSense ads may be shown on this site. Third-party vendors, including Google, use cookies to serve ads based on your prior visits to this website or other websites. Google’s use of advertising cookies enables it and its partners to serve ads to you based on your visits to this site and/or other sites on the Internet. You may opt out of personalised advertising by visiting <a href="https://adssettings.google.com" target="_blank" rel="noopener">Google Ads Settings</a>, and opt out of third-party vendors’ cookies at <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a>. These cookies are only loaded if you allow “Marketing and ads” in the cookie settings on our site. How Google uses data: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>5. How long do we keep data?</h2>
<ul>
<li>Account and listing data: while your account is open; up to 1 year after closure (disputes and security).</li>
<li>Enquiry records: 2 years.</li>
<li>Order, payment and invoice records: for the statutory retention period.</li>
<li>Security and server logs: up to 1 year.</li>
<li>Telegram drafts: deleted when the listing is published or cancelled.</li>
</ul>

<h2>6. Your rights</h2>
<p>You have the right to know whether your data is processed, to request information and a copy, rectification, erasure or restriction, to receive your data in a portable format, to object, and to withdraw your consent at any time. You can change your cookie consent via <b>“Cookie settings”</b> at the bottom of every page.</p>
<p>Send your request to <a href="mailto:{email}">{email}</a> from the email address registered to your account. We reply within <b>30 days</b>. If you are not satisfied, you may complain to the TRNC Personal Data Protection Board (or, if you live in the EU, to your national data protection authority).</p>

<p id="veri-silme"><b>Deleting Google / Facebook data:</b> to delete your account and the information we received through Google or Facebook sign-in, email {email} with “delete my account”; it is deleted within 30 days. You can also remove the connection under “Apps” in your Google or Facebook account settings.</p>

<h2>7. Security</h2>
<p>The site is encrypted with HTTPS. Passwords and access tokens are stored encrypted, and access is restricted. No system is 100% secure; if we become aware of a breach we will notify it within the legal time limits.</p>

<h2>8. Children</h2>
<p>The platform is not intended for persons under 18, who should not register.</p>

<h2>9. Changes</h2>
<p>We may update this notice. Significant changes will be announced on the site and emailed to members.</p>
H,
                'ru' => <<<'H'
<p class="sub">Последнее обновление: {date}</p>
<p>Настоящий документ объясняет, как обрабатываются ваши персональные данные при использовании платформы {brand} по адресу <b>{site}</b>. Он основан на <b>Законе ТРСК о защите персональных данных (89/2007)</b>, а также, в применимой мере, на <b>Общем регламенте ЕС по защите данных (GDPR)</b> для пользователей из ЕС и <b>Законе Турции № 6698 (KVKK)</b> для пользователей из Турции.</p>

<h2>1. Оператор данных</h2>
<p>{company}, {address} · E-mail: {email}</p>

<h2>2. Какие данные мы обрабатываем</h2>
<ul>
<li><b>Данные аккаунта:</b> имя или название компании, контактное лицо, e-mail, мобильный телефон, город, тип аккаунта, пароль (в зашифрованном виде), записи о согласии и подтверждении.</li>
<li><b>Профиль и витрина:</b> логотип, адрес, сайт, номер лицензии, соцсети, описание.</li>
<li><b>Объявления:</b> тексты, цена, расположение (метка на карте), фото, фото 360° и видео.</li>
<li><b>Запросы:</b> имя, телефон, e-mail и сообщение, отправленные автору объявления через форму «Написать сообщение»; жалобы на объявления.</li>
<li><b>Заявки на услуги:</b> имя, телефон, e-mail, расположение объекта, удобное время и комментарий из формы на странице «Услуги»; используются только для расчёта и планирования работ, удаляются через 1 год.</li>
<li><b>Заявки на недвижимость:</b> имя, телефон, e-mail, критерии объекта и поисковая фраза, отправленные через форму «Оставить заявку» после умного поиска.</li>
<li><b>Учёт клиентов агента (CRM Pro) и учёт аренды:</b> агенты могут вносить в свою панель данные о своих клиентах, арендаторах и гостях посуточной аренды (имя, телефон, e-mail, искомая недвижимость, заметки, платежи, даты бронирования). Оператором этих данных является агент; {brand} лишь хранит и обрабатывает их, не использует в других целях и никому не передаёт. Когда агент пользуется функциями ИИ (извлечение критериев из заметки, черновик сообщения), телефоны и e-mail сначала удаляются и в ИИ не передаются. Календарь посуточной аренды получает с других сайтов бронирования только занятые даты (iCal); на странице объявления показываются только занятые дни, без данных гостей. Агент может в любой момент удалить эти записи в своей панели.</li>
<li><b>Управление недвижимостью:</b> участники (владельцы, инвесторы, агентства) могут вносить данные о своих объектах, арендаторах, гостях посуточной аренды, уборщиках и мастерах, а также владельцах (имя, телефон, e-mail, номер паспорта, гражданство, платежи за аренду и обслуживание, депозиты, даты бронирования, расходы, акты заезда/выезда, заявки о неисправностях и документы, например договоры и фото). Оператором этих данных является участник; {brand} лишь хранит и обрабатывает их, не использует в других целях, не показывает в объявлениях и никому не передаёт. Загруженные документы хранятся в защищённой области, а не в общедоступных папках сайта, и открываются только по временным подписанным ссылкам. Личные ссылки арендаторов, уборщиков, мастеров и владельцев показывают только сведения, касающиеся этого человека; если он подключит Telegram, уведомления о задачах и отчётах отправляются через Telegram. Если участник решит записывать платежи и расходы, написав или сказав их в Telegram, сообщение (голосовое сначала переводится в текст через Cloudflare) вместе с названиями и кодами объектов, именами арендаторов и суммами неоплаченных начислений передаётся в Anthropic (ИИ Claude) для подготовки записи; телефоны и e-mail удаляются перед отправкой, а запись сохраняется только после подтверждения участника. Участник может в любой момент удалить эти записи в своей панели.</li>
<li><b>Ассистент сайта (чат):</b> сообщения ИИ-ассистенту (справа внизу) обрабатываются в момент ответа; текст переписки не хранится на нашем сервере, только в этой вкладке браузера. Если вы заполните форму «Мы свяжемся с вами», имя, телефон, e-mail и заметка передаются автору объявления, агентам или нам.</li>
<li><b>Голосовой поиск:</b> если вы нажимаете кнопку 🎤 в строке поиска, микрофон записывает только пока вы говорите. Запись отправляется в Cloudflare для преобразования в текст; аудиофайл на наших серверах не хранится. Распознанная фраза передаётся в Anthropic, чтобы превратить запрос в фильтры. Короткий голосовой ответ озвучивается на вашем устройстве встроенной функцией речи браузера.</li>
<li><b>Telegram:</b> ID чата, отправленные боту фото, тексты и коды подтверждения.</li>
<li><b>Вход через Google или Facebook:</b> если вы выбираете этот способ — имя, e-mail и идентификатор аккаунта, которые передаёт сервис. Ваш пароль Google или Facebook нам не передаётся.</li>
<li><b>Подключение соцсетей:</b> название, ID и ключ доступа (зашифрован) страницы Facebook и бизнес-аккаунта Instagram. Мы никогда не запрашиваем ваш пароль.</li>
<li><b>Заказы и платежи:</b> код заказа, пакет, сумма, квитанция банковского перевода. При оплате картой данные карты вводятся на защищённой странице банка; <b>номер карты к нам не поступает и не хранится</b> — сохраняются только код подтверждения банка и последние четыре цифры.</li>
<li><b>Данные об использовании:</b> IP-адрес, сведения о браузере и устройстве, посещённые страницы, число просмотров объявлений, журналы безопасности; аналитические и маркетинговые cookie — только с вашего согласия (см. <a href="{cookies_url}">Политику cookie</a>).</li>
<li><b>Хранится в вашем браузере:</b> выбранная валюта, избранное, личные заметки к объявлениям и недавние поиски. Заметки остаются на вашем устройстве и нам не передаются.</li>
</ul>

<h2>3. Цели и правовые основания</h2>
<ul>
<li>Создание аккаунта, публикация объявлений и работа платформы (исполнение договора).</li>
<li>Передача ваших запросов авторам объявлений (ваше согласие и запрос).</li>
<li>Передача вашей заявки на недвижимость зарегистрированным на AdaCasa агентствам и агентам, чтобы они предложили подходящие объекты (ваше явное согласие).</li>
<li>Продажа пакетов, выставление счетов и бухгалтерия (договор и требования закона).</li>
<li>Предотвращение фейковых, дублирующих и вводящих в заблуждение объявлений, спама, ботов и злоупотреблений; безопасность (законный интерес).</li>
<li>Статистика посещений, улучшение сервиса и измерение рекламы (только с вашего согласия, согласно настройкам cookie).</li>
<li>Законные запросы уполномоченных органов (требование закона).</li>
</ul>

<h2>4. Кому мы передаём данные</h2>
<ul>
<li><b>Авторам объявлений:</b> данные из формы «Написать сообщение» передаются владельцу этого объявления (агентству, агенту или собственнику).</li>
<li><b>Зарегистрированным агентствам и агентам:</b> с вашего явного согласия данные из формы «Оставить заявку» передаются всем активным агентствам и независимым агентам AdaCasa; они могут связаться с вами по телефону, WhatsApp или e-mail.</li>
<li><b>Публичные данные:</b> объявления, название компании, логотип, телефон и WhatsApp, опубликованные автором, видны посетителям.</li>
<li><b>Наши поставщики услуг</b> (только в необходимом объёме):
  <ul>
  <li>хостинг-провайдер,</li>
  <li>Cloudflare (доставка контента, безопасность, защита от ботов Turnstile; распознавание речи Workers AI для голосового поиска и голосовых сообщений),</li>
  <li>Telegram (сообщения бота),</li>
  <li>Anthropic (ИИ Claude: извлечение данных из текстов объявлений, присланных через Telegram или «Помощник объявлений» в личном кабинете (текстом или голосом), и перевод, ответы ассистента сайта, извлечение критериев из заметок агента и черновики сообщений, превращение сообщений о платежах/расходах из Telegram в записи модуля управления недвижимостью; данные не используются для обучения моделей),</li>
  <li>Meta Platforms (публикации в Facebook и Instagram; Meta Pixel — при вашем согласии),</li>
  <li>Google (Google Analytics и реклама Google AdSense — при вашем согласии),</li>
  <li>OpenStreetMap и поставщики картографических данных,</li>
  <li>YouTube и Vimeo (если автор добавил видео),</li>
  <li>банк и платёжная инфраструктура при оплате картой,</li>
  <li>сервис отправки e-mail.</li>
  </ul></li>
<li><b>По желанию участника в рамках пакета:</b> перенос объявлений на другие порталы (например, 101evler и hangiev) выполняется из браузера и аккаунта самого участника.</li>
<li><b>Государственным органам:</b> если это требуется по закону.</li>
</ul>
<p>Серверы некоторых поставщиков могут находиться за пределами ТРСК (в ЕС, США и других странах). Такая передача необходима для оказания услуг и основана на обязательствах поставщиков по защите данных.</p>

<p><b>Реклама Google:</b> на сайте может показываться реклама Google AdSense. Сторонние поставщики, в том числе Google, используют файлы cookie для показа рекламы с учётом ваших предыдущих посещений этого и других сайтов. Рекламные cookie позволяют Google и его партнёрам показывать вам рекламу на основе посещений этого сайта и/или других сайтов в интернете. Отключить персонализированную рекламу можно в <a href="https://adssettings.google.com" target="_blank" rel="noopener">настройках рекламы Google</a>, а cookie сторонних поставщиков — на <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a>. Эти cookie загружаются только если вы разрешили «Маркетинг и реклама» в настройках cookie на нашем сайте. Как Google использует данные: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>5. Сроки хранения</h2>
<ul>
<li>Данные аккаунта и объявлений: пока аккаунт открыт; до 1 года после закрытия (споры и безопасность).</li>
<li>Запросы: 2 года.</li>
<li>Заказы, платежи и счета: в течение установленного законом срока.</li>
<li>Журналы безопасности и сервера: до 1 года.</li>
<li>Черновики Telegram: удаляются после публикации или отмены.</li>
</ul>

<h2>6. Ваши права</h2>
<p>Вы вправе узнать, обрабатываются ли ваши данные, запросить сведения и копию, исправление, удаление или ограничение обработки, получить данные в переносимом формате, возразить против обработки и в любой момент отозвать согласие. Согласие на cookie можно изменить по ссылке <b>«Настройки cookie»</b> внизу каждой страницы.</p>
<p>Направляйте запросы на <a href="mailto:{email}">{email}</a> с адреса, указанного в аккаунте. Мы отвечаем в течение <b>30 дней</b>. Если ответ вас не устроит, вы можете обратиться в Совет по защите персональных данных ТРСК (а при проживании в ЕС — в национальный надзорный орган).</p>

<p id="veri-silme"><b>Удаление данных Google / Facebook:</b> чтобы удалить аккаунт и данные, полученные при входе через Google или Facebook, напишите на {email} «удалите мой аккаунт» — удаление в течение 30 дней. Связь можно также отключить в разделе «Приложения» настроек аккаунта Google или Facebook.</p>

<h2>7. Безопасность</h2>
<p>Сайт защищён HTTPS. Пароли и ключи доступа хранятся в зашифрованном виде, доступ ограничен. Ни одна система не защищена на 100%; об утечке мы сообщим в установленные законом сроки.</p>

<h2>8. Дети</h2>
<p>Платформа не предназначена для лиц младше 18 лет; им не следует регистрироваться.</p>

<h2>9. Изменения</h2>
<p>Мы можем обновлять этот документ. О существенных изменениях сообщим на сайте и по e-mail участникам.</p>
H,
            ],
        ],

        'cookies' => [
            'slug' => ['tr' => 'cerez-politikasi', 'en' => 'cookies', 'ru' => 'cookies'],
            'title' => ['tr' => 'Çerez Politikası', 'en' => 'Cookie Policy', 'ru' => 'Политика использования cookie'],
            'html' => [
                'tr' => <<<'H'
<p class="sub">Son güncelleme: {date}</p>
<p>Çerezler, siteyi ziyaret ettiğinizde tarayıcınıza kaydedilen küçük dosyalardır. Benzer amaçla tarayıcının yerel depolama alanını da kullanırız. Zorunlu çerezler sitenin çalışması için gereklidir. Analiz ve pazarlama çerezleri ise <b>sadece izin verirseniz</b> kullanılır. Tercihinizi her sayfanın altındaki <b>“Çerez ayarları”</b> bağlantısından istediğiniz zaman değiştirebilirsiniz.</p>
<h2>Zorunlu (her zaman açık)</h2>
<table class="ltable"><tr><th>Ad</th><th>Amaç</th><th>Süre</th></tr>
<tr><td>wordpress_logged_in_*, wordpress_sec_*, wordpress_test_cookie</td><td>Giriş yapmış üyelerin oturumu ve güvenliği</td><td>Oturum / 14 gün</td></tr>
<tr><td>ec_cur</td><td>Seçtiğiniz para birimi</td><td>1 yıl</td></tr>
<tr><td>ec_favs</td><td>Favori ilanlarınız</td><td>1 yıl</td></tr>
<tr><td>ec_pfavs</td><td>Favori projeleriniz</td><td>1 yıl</td></tr>
<tr><td>ac_consent</td><td>Çerez tercihiniz</td><td>6 ay</td></tr>
<tr><td>__cf_bm, cf_clearance (Cloudflare)</td><td>Bot ve saldırı koruması; Turnstile doğrulaması</td><td>30 dk – 1 yıl</td></tr>
<tr><td>Yerel depolama: notlar, son aramalar, uygulama yükleme hatırlatması</td><td>İlanlara aldığınız kişisel notlar ve son aramalarınız (sadece cihazınızda)</td><td>Siz silene kadar</td></tr>
</table>
<h2>Analiz (izninizle)</h2>
<table class="ltable"><tr><th>Ad</th><th>Sağlayıcı</th><th>Amaç</th><th>Süre</th></tr>
<tr><td>_ga, _ga_*</td><td>Google Analytics</td><td>Ziyaret istatistikleri; IP adresi kısaltılır</td><td>2 yıl</td></tr>
</table>
<h2>Pazarlama (izninizle)</h2>
<table class="ltable"><tr><th>Ad</th><th>Sağlayıcı</th><th>Amaç</th><th>Süre</th></tr>
<tr><td>_fbp, fr</td><td>Meta (Facebook / Instagram)</td><td>Reklamların etkisini ölçme ve ilgili reklam gösterme</td><td>3 ay</td></tr>
<tr><td>__gads, __gpi, IDE</td><td>Google AdSense (sitede Google reklamı gösteriliyorsa)</td><td>Reklam gösterme, sıklık sınırı ve reklam ölçümü</td><td>13 aya kadar</td></tr>
</table>
<p><b>Google reklamları:</b> Sitemizde Google AdSense reklamları gösterilebilir. Google dahil üçüncü taraf sağlayıcılar, bu siteye ve diğer sitelere yaptığınız önceki ziyaretlere dayalı reklamlar sunmak için çerezler kullanır. Google’ın reklam çerezlerini kullanması, Google’ın ve iş ortaklarının size bu siteye ve/veya internetteki diğer sitelere yaptığınız ziyaretlere göre reklam göstermesini sağlar. Kişiselleştirilmiş reklamları <a href="https://adssettings.google.com" target="_blank" rel="noopener">Google Reklam Ayarları</a> sayfasından kapatabilir, üçüncü taraf sağlayıcıların çerezlerini <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a> üzerinden reddedebilirsiniz. Bu çerezler yalnızca sitemizdeki çerez tercihlerinde “Pazarlama ve reklam” iznini verdiğinizde yüklenir. Google’ın verileri nasıl kullandığı: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>Üçüncü taraf içerikler</h2>
<p>İlan sayfasında video (YouTube gizlilik modu, Vimeo) ya da sanal tur (Matterport, Kuula vb.) varsa, bu içerikler oynatıldığında ilgili sağlayıcı kendi çerezlerini kullanabilir. Harita gösterimi OpenStreetMap ile yapılır ve çerez kullanmaz.</p>
<h2>Çerezleri tarayıcıdan yönetme</h2>
<p>Tarayıcınızın ayarlarından çerezleri silebilir ya da engelleyebilirsiniz. Zorunlu çerezleri engellerseniz giriş yapma ve favoriler gibi özellikler çalışmayabilir. Ayrıntılar için: <a href="{privacy_url}">Gizlilik ve Kişisel Veriler</a>.</p>
H,
                'en' => <<<'H'
<p class="sub">Last updated: {date}</p>
<p>Cookies are small files saved in your browser when you visit a website; for similar purposes we also use your browser’s local storage. Essential cookies are needed for the site to work. Analytics and marketing cookies are used <b>only if you consent</b>. You can change your choice at any time via <b>“Cookie settings”</b> at the bottom of every page.</p>
<h2>Essential (always on)</h2>
<table class="ltable"><tr><th>Name</th><th>Purpose</th><th>Duration</th></tr>
<tr><td>wordpress_logged_in_*, wordpress_sec_*, wordpress_test_cookie</td><td>Session and security for logged-in members</td><td>Session / 14 days</td></tr>
<tr><td>ec_cur</td><td>Your chosen currency</td><td>1 year</td></tr>
<tr><td>ec_favs</td><td>Your favourite listings</td><td>1 year</td></tr>
<tr><td>ec_pfavs</td><td>Your favourite projects</td><td>1 year</td></tr>
<tr><td>ac_consent</td><td>Your cookie choice</td><td>6 months</td></tr>
<tr><td>__cf_bm, cf_clearance (Cloudflare)</td><td>Bot and attack protection; Turnstile verification</td><td>30 min – 1 year</td></tr>
<tr><td>Local storage: notes, recent searches, app install reminder</td><td>Your private listing notes and recent searches (on your device only)</td><td>Until you delete them</td></tr>
</table>
<h2>Analytics (with your consent)</h2>
<table class="ltable"><tr><th>Name</th><th>Provider</th><th>Purpose</th><th>Duration</th></tr>
<tr><td>_ga, _ga_*</td><td>Google Analytics</td><td>Visitor statistics; IP addresses are anonymised</td><td>2 years</td></tr>
</table>
<h2>Marketing (with your consent)</h2>
<table class="ltable"><tr><th>Name</th><th>Provider</th><th>Purpose</th><th>Duration</th></tr>
<tr><td>_fbp, fr</td><td>Meta (Facebook / Instagram)</td><td>Measuring ad performance and showing relevant ads</td><td>3 months</td></tr>
<tr><td>__gads, __gpi, IDE</td><td>Google AdSense (when Google ads are shown on the site)</td><td>Showing ads, frequency capping and ad measurement</td><td>up to 13 months</td></tr>
</table>
<p><b>Google ads:</b> Google AdSense ads may be shown on this site. Third-party vendors, including Google, use cookies to serve ads based on your prior visits to this website or other websites. Google’s use of advertising cookies enables it and its partners to serve ads to you based on your visits to this site and/or other sites on the Internet. You may opt out of personalised advertising by visiting <a href="https://adssettings.google.com" target="_blank" rel="noopener">Google Ads Settings</a>, and opt out of third-party vendors’ cookies at <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a>. These cookies are only loaded if you allow “Marketing and ads” in the cookie settings on our site. How Google uses data: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>Third-party content</h2>
<p>If a listing contains a video (YouTube privacy-enhanced mode, Vimeo) or a virtual tour (Matterport, Kuula etc.), the provider may set its own cookies when the content is played. Maps are shown with OpenStreetMap and set no cookies.</p>
<h2>Managing cookies in your browser</h2>
<p>You can delete or block cookies in your browser settings. If you block essential cookies, features such as logging in and favourites may not work. More details: <a href="{privacy_url}">Privacy &amp; Personal Data</a>.</p>
H,
                'ru' => <<<'H'
<p class="sub">Последнее обновление: {date}</p>
<p>Cookie — небольшие файлы, которые сохраняются в браузере при посещении сайта; с той же целью мы используем локальное хранилище браузера. Необходимые cookie нужны для работы сайта. Аналитические и маркетинговые cookie используются <b>только с вашего согласия</b>. Изменить выбор можно в любой момент по ссылке <b>«Настройки cookie»</b> внизу каждой страницы.</p>
<h2>Необходимые (всегда включены)</h2>
<table class="ltable"><tr><th>Название</th><th>Назначение</th><th>Срок</th></tr>
<tr><td>wordpress_logged_in_*, wordpress_sec_*, wordpress_test_cookie</td><td>Сессия и безопасность авторизованных участников</td><td>Сессия / 14 дней</td></tr>
<tr><td>ec_cur</td><td>Выбранная валюта</td><td>1 год</td></tr>
<tr><td>ec_favs</td><td>Избранные объявления</td><td>1 год</td></tr>
<tr><td>ec_pfavs</td><td>Избранные проекты</td><td>1 год</td></tr>
<tr><td>ac_consent</td><td>Ваш выбор по cookie</td><td>6 месяцев</td></tr>
<tr><td>__cf_bm, cf_clearance (Cloudflare)</td><td>Защита от ботов и атак; проверка Turnstile</td><td>30 мин – 1 год</td></tr>
<tr><td>Локальное хранилище: заметки, недавние поиски, напоминание об установке приложения</td><td>Ваши личные заметки и недавние поиски (только на вашем устройстве)</td><td>Пока вы их не удалите</td></tr>
</table>
<h2>Аналитические (с вашего согласия)</h2>
<table class="ltable"><tr><th>Название</th><th>Поставщик</th><th>Назначение</th><th>Срок</th></tr>
<tr><td>_ga, _ga_*</td><td>Google Analytics</td><td>Статистика посещений; IP-адреса анонимизируются</td><td>2 года</td></tr>
</table>
<h2>Маркетинговые (с вашего согласия)</h2>
<table class="ltable"><tr><th>Название</th><th>Поставщик</th><th>Назначение</th><th>Срок</th></tr>
<tr><td>_fbp, fr</td><td>Meta (Facebook / Instagram)</td><td>Оценка эффективности и показ релевантной рекламы</td><td>3 месяца</td></tr>
<tr><td>__gads, __gpi, IDE</td><td>Google AdSense (если на сайте показывается реклама Google)</td><td>Показ рекламы, ограничение частоты и измерение эффективности</td><td>до 13 месяцев</td></tr>
</table>
<p><b>Реклама Google:</b> на сайте может показываться реклама Google AdSense. Сторонние поставщики, в том числе Google, используют файлы cookie для показа рекламы с учётом ваших предыдущих посещений этого и других сайтов. Рекламные cookie позволяют Google и его партнёрам показывать вам рекламу на основе посещений этого сайта и/или других сайтов в интернете. Отключить персонализированную рекламу можно в <a href="https://adssettings.google.com" target="_blank" rel="noopener">настройках рекламы Google</a>, а cookie сторонних поставщиков — на <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a>. Эти cookie загружаются только если вы разрешили «Маркетинг и реклама» в настройках cookie на нашем сайте. Как Google использует данные: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>Сторонний контент</h2>
<p>Если в объявлении есть видео (YouTube в режиме повышенной конфиденциальности, Vimeo) или виртуальный тур (Matterport, Kuula и др.), при воспроизведении поставщик может устанавливать свои cookie. Карты показываются через OpenStreetMap и cookie не устанавливают.</p>
<h2>Управление cookie в браузере</h2>
<p>Вы можете удалить или заблокировать cookie в настройках браузера. При блокировке необходимых cookie вход в аккаунт и избранное могут не работать. Подробнее: <a href="{privacy_url}">Конфиденциальность</a>.</p>
H,
            ],
        ],

        'terms' => [
            'slug' => ['tr' => 'kullanim-sartlari', 'en' => 'terms', 'ru' => 'usloviya'],
            'title' => ['tr' => 'Kullanım ve Üyelik Şartları', 'en' => 'Terms of Use & Membership', 'ru' => 'Условия использования и членства'],
            'html' => [
                'tr' => <<<'H'
<p class="sub">Son güncelleme: {date}</p>
<p>Bu şartlar <b>{site}</b> adresindeki {brand} platformunun ziyaretçiler ve üyeler tarafından kullanımını düzenler. Siteyi kullanarak ya da üye olarak bu şartları kabul etmiş olursunuz. Hizmet sağlayıcı: {company}, {address}.</p>

<h2>1. Platformun niteliği</h2>
<p>{brand} bir <b>ilan platformudur</b>. İlanları üyeler (emlak ofisleri, inşaat firmaları, danışmanlar ve mülk sahipleri) yayınlar. {brand} ilan konusu mülklerin sahibi, satıcısı, kiraya vereni ya da aracısı değildir; alım-satım, kiralama ve ödeme işlemlerinin tarafı olmaz ve bunlardan sorumlu tutulamaz. Fiyat endeksi, bölge karşılaştırmaları ve döviz kurları bilgi amaçlıdır; yatırım tavsiyesi değildir.</p>

<h2>2. Üyelik</h2>
<ul>
<li>Üye olmak için 18 yaşını doldurmuş olmanız ve doğru, güncel bilgi vermeniz gerekir. Firma hesapları firmayı temsile yetkili kişi tarafından açılmalıdır.</li>
<li>Emlak ofisi ve inşaat firması hesapları onaydan sonra kullanılabilir. Bireysel danışman ve mülk sahibi ilanları kontrol edildikten sonra yayınlanabilir.</li>
<li>Hesap güvenliğinden, şifrenizden ve API anahtarlarınızdan siz sorumlusunuz. Yetkisiz kullanımı fark ederseniz hemen bize bildirin.</li>
<li>Ofis hesapları, kayıtlı danışmanları ekiplerine ekleyebilir. Ofis, paketini ekip üyeleriyle paylaşıp paylaşmamaya ve kullanım sınırlarına kendisi karar verir. Ekip üyesinin ilanları kendi sorumluluğundadır; ofis de ekibinin ilanlarının doğruluğunu gözetmekle yükümlüdür.</li>
<li><b>Ofis portföyü:</b> Danışmanın bir ofisin ekibindeyken açtığı ilanlar o ofisin portföyüne aittir. Danışman ekipten ayrılır, çıkarılır ya da başka bir ofise geçerse bu ilanlar taslağa alınır, yayından kalkar ve kilitlenir; danışman bunları değiştiremez, yayınlayamaz ve silemez. Ofisin başvurusu üzerine {brand}, ilanları ofisin bildirdiği kullanıcıya (ofis hesabı ya da ofisin ekibindeki bir danışman) aktarır ya da ofis istemezse kilidi kaldırıp danışmana bırakır. Danışmanın ofise katılmadan önce açtığı ilanlar bu kuraldan etkilenmez.</li>
</ul>

<h2>3. İlan kuralları</h2>
<ul>
<li>İlan gerçek, güncel ve satılık/kiralık olarak <b>gerçekten mevcut</b> bir mülke ait olmalıdır. Satılan ya da kiralanan mülkün ilanı en geç 3 gün içinde “satıldı” işaretlenmeli ya da yayından kaldırılmalıdır.</li>
<li>Fiyat, metrekare, oda sayısı, konum ve satılıkta <b>tapu türü</b> doğru belirtilmelidir. Yanıltıcı fiyat (ör. “1 £”) ve yanıltıcı konum yasaktır.</li>
<li>Fotoğraf, video ve metinler ilan verene ait olmalı ya da kullanma izni bulunmalıdır. Başkasının fotoğrafını ya da ilanını kopyalamak yasaktır. Kopya ilanlar otomatik denetlenir.</li>
<li>Yapay zekâ ile üretilmiş görseller mülkün gerçek fotoğrafı gibi sunulamaz.</li>
<li>Aynı mülk için birden fazla ilan açılamaz. İlan, mülk dışında ürün ya da hizmet reklamı içeremez.</li>
<li>Yasa dışı, ayrımcı, hakaret içeren, kişisel verileri izinsiz paylaşan ya da üçüncü kişilerin haklarını ihlal eden içerik yasaktır.</li>
<li>İlan sahibi, ilanın ve içeriğinin yürürlükteki mevzuata (emlak, imar, tapu ve yabancıların mülk edinimi kuralları dâhil) uygunluğundan tek başına sorumludur.</li>
</ul>

<h2>4. Moderasyon</h2>
<p>{brand}, bu şartlara aykırı gördüğü ilanı bildirimde bulunarak ya da bulunmadan düzenletme, yayından kaldırma, reddetme hakkına; kuralları tekrar tekrar ihlal eden hesabı askıya alma ya da kapatma hakkına sahiptir. Ziyaretçiler hatalı ilanı ilan sayfasından bildirebilir.</p>

<h2>5. İçerik lisansı</h2>
<p>Üye, yüklediği içeriklerin (metin, fotoğraf, 360° fotoğraf, video, logo) platformda, sitenin TR/EN/RU/DE/AR sürümlerinde, arama motorlarında, sitenin sosyal medya hesaplarında ve tanıtımlarda gösterilmesi, boyutlandırılması, çevrilmesi ve filigran olmadan yayınlanması için {brand}’a ücretsiz, münhasır olmayan bir kullanım izni verir. İzin, içerik silinince sona erer; önceden yapılmış paylaşımların kaldırılması makul süre alabilir.</p>

<h2>6. Ücretli hizmetler</h2>
<p>İlan yayınlamak ücretli paketlerle yapılır: Tek İlan (mülk sahipleri için), Basic Paket, Standart Paket ve Premium Paket (başka sitelere aktarım ve sosyal medya paylaşımı Premium’dadır). İlk 100 emlak danışmanı (kurucu üye) ile ilk 100 emlak ofisi ve inşaat firması Premium paketi 12 ay ücretsiz kullanır. Standart, Premium ya da 12 aylık ücretsiz paket bitince bu paketle yayına çıkmış ilanlar yayında kalır; yalnızca yeni ilan ekleme ve paket özellikleri durur. Tek İlan süresi bitince ilan yayından kalkar ancak silinmez. Vitrin hizmetleri ayrıca satılır. Satın alma, ödeme ve iade koşulları <a href="{sales_url}">Paket Satış ve İade Koşulları</a>’nda yer alır. Başka ilan sitelerine aktarım, üyenin kendi hesabıyla ve kendi tarayıcısında yapılır. O sitelerin kurallarına uymak üyenin sorumluluğundadır.</p>

<h2>7. Yasak kullanımlar</h2>
<p>Siteden otomatik araçlarla veri toplamak (scraping), ilanları izinsiz başka yerlerde yayınlamak, sistemin güvenliğini aşmaya çalışmak, sahte hesap açmak, spam ya da toplu mesaj göndermek ve iletişim formlarını reklam amaçlı kullanmak yasaktır.</p>

<h2>8. Sorumluluğun sınırlandırılması</h2>
<p>Site “olduğu gibi” sunulur. Kesintisiz ya da hatasız çalışacağı garanti edilmez. {brand}; ilanların doğruluğundan, kullanıcılar arasındaki görüşme ve işlemlerden, üçüncü taraf hizmetlerin (Telegram, Meta, bankalar, diğer ilan siteleri) kesinti ya da kurallarından doğan zararlardan, yasaların izin verdiği ölçüde sorumlu değildir. Alıcıların satın almadan önce tapuyu ve belgeleri bağımsız bir avukata kontrol ettirmesi önerilir.</p>

<h2>9. Fikrî mülkiyet</h2>
<p>Sitenin tasarımı, yazılımı, logosu ve {brand} markası üzerindeki tüm haklar {company} tarafından saklıdır; izinsiz kullanılamaz.</p>

<h2>10. Hesabın kapatılması</h2>
<p>Üyeliğinizi istediğiniz zaman {email} adresine yazarak kapatabilirsiniz. Ücretli paketlerin iadesi için <a href="{sales_url}">Paket Satış ve İade Koşulları</a> geçerlidir.</p>

<h2>11. Uygulanacak hukuk</h2>
<p>Bu şartlara KKTC hukuku uygulanır. Uyuşmazlıklarda KKTC mahkemeleri yetkilidir. Tüketici sıfatıyla işlem yapan kullanıcıların yasal hakları saklıdır.</p>

<h2>12. Değişiklikler</h2>
<p>Bu şartları güncelleyebiliriz. Önemli değişiklikleri yürürlükten en az 7 gün önce sitede ve e-postayla duyururuz.</p>
H,
                'en' => <<<'H'
<p class="sub">Last updated: {date}</p>
<p>These terms govern the use of the {brand} platform at <b>{site}</b> by visitors and members. By using the site or registering you accept these terms. Service provider: {company}, {address}.</p>

<h2>1. Nature of the platform</h2>
<p>{brand} is a <b>listing platform</b>. Listings are published by members (estate agencies, developers, agents and owners). {brand} is not the owner, seller, landlord or broker of the advertised properties, is not a party to sales, rentals or payments between users, and cannot be held liable for them. The price index, area comparisons and exchange rates are for information only and are not investment advice.</p>

<h2>2. Membership</h2>
<ul>
<li>You must be at least 18 and provide accurate, up-to-date information. Company accounts must be opened by a person authorised to represent the company.</li>
<li>Agency and developer accounts can be used after approval; listings from independent agents and owners may be reviewed before publication.</li>
<li>You are responsible for the security of your account, password and API keys. Report any unauthorised use immediately.</li>
<li>Agency accounts may add registered agents to their team. The agency decides whether to share its package with team members and sets usage limits. Team members are responsible for their own listings; the agency also oversees the accuracy of its team’s listings.</li>
<li><b>Agency portfolio:</b> Listings an agent creates while in an agency’s team belong to that agency’s portfolio. If the agent leaves the team, is removed or moves to another agency, these listings are moved to draft, taken offline and locked; the agent cannot edit, publish or delete them. At the agency’s request, {brand} transfers them to the user the agency names (the agency account or an agent in its team), or, if the agency does not want them, unlocks them and leaves them with the agent. Listings the agent created before joining the agency are not affected.</li>
</ul>

<h2>3. Listing rules</h2>
<ul>
<li>A listing must relate to a <b>real and currently available</b> property. Sold or let properties must be marked “sold” or removed within 3 days.</li>
<li>Price, area, rooms, location and, for sales, the <b>title deed type</b> must be accurate. Misleading prices (e.g. “£1”) or locations are prohibited.</li>
<li>Photos, videos and texts must belong to the advertiser or be used with permission. Copying others’ photos or listings is prohibited; duplicates are detected automatically.</li>
<li>AI-generated images may not be presented as real photos of the property.</li>
<li>Only one listing per property. Listings may not advertise anything other than the property.</li>
<li>Illegal, discriminatory or defamatory content, unauthorised sharing of personal data and infringement of third-party rights are prohibited.</li>
<li>The advertiser is solely responsible for compliance of the listing with applicable law (including real estate, zoning, title deed and foreign ownership rules).</li>
</ul>

<h2>4. Moderation</h2>
<p>{brand} may, with or without notice, require changes to, remove or reject any listing it considers in breach of these terms, and may suspend or close accounts that repeatedly breach them. Visitors can report incorrect listings from the listing page.</p>

<h2>5. Content licence</h2>
<p>The member grants {brand} a free, non-exclusive licence to display, resize, translate and publish the content they upload (text, photos, 360° photos, videos, logo) on the platform, its TR/EN/RU/DE/AR versions, search engines, the site’s social media accounts and promotions. The licence ends when the content is deleted; removing earlier shares may take reasonable time.</p>

<h2>6. Paid services</h2>
<p>Publishing listings requires a paid package: Single Listing (for property owners), Basic, Standard or Premium (transfer to other portals and social media sharing are in Premium). The first 100 real estate agents (founding members) and the first 100 agencies and developers use Premium free for 12 months. When a Standard, Premium or free 12-month package ends, listings published with it stay live; only adding new listings and package features stop. When a Single Listing period ends, the listing goes offline but is not deleted. Showcase services are sold separately; purchase, payment and refund terms are set out in the <a href="{sales_url}">Package Sales &amp; Refund Terms</a>. Transfers to other portals are made with the member’s own account and browser; complying with those sites’ rules is the member’s responsibility.</p>

<h2>7. Prohibited use</h2>
<p>Automated data collection (scraping), republishing listings without permission, attempting to bypass security, fake accounts, spam or bulk messaging, and using contact forms for advertising are prohibited.</p>

<h2>8. Limitation of liability</h2>
<p>The site is provided “as is”; uninterrupted or error-free operation is not guaranteed. To the extent permitted by law, {brand} is not liable for the accuracy of listings, for negotiations and transactions between users, or for losses caused by outages or rules of third-party services (Telegram, Meta, banks, other portals). Buyers are advised to have the title deed and documents checked by an independent lawyer before purchase.</p>

<h2>9. Intellectual property</h2>
<p>The design, software, logo and the {brand} brand belong to {company} and may not be used without permission.</p>

<h2>10. Closing your account</h2>
<p>You can close your account at any time by writing to {email}. Refunds of paid packages are governed by the <a href="{sales_url}">Package Sales &amp; Refund Terms</a>.</p>

<h2>11. Governing law</h2>
<p>These terms are governed by TRNC law and TRNC courts have jurisdiction. Statutory rights of users acting as consumers are not affected.</p>

<h2>12. Changes</h2>
<p>We may update these terms. Significant changes will be announced on the site and by email at least 7 days before they take effect.</p>
H,
                'ru' => <<<'H'
<p class="sub">Последнее обновление: {date}</p>
<p>Настоящие условия регулируют использование платформы {brand} по адресу <b>{site}</b> посетителями и участниками. Пользуясь сайтом или регистрируясь, вы принимаете эти условия. Поставщик услуг: {company}, {address}.</p>

<h2>1. Характер платформы</h2>
<p>{brand} — <b>площадка объявлений</b>. Объявления публикуют участники (агентства, застройщики, агенты и собственники). {brand} не является владельцем, продавцом, арендодателем или посредником по объектам, не участвует в сделках, аренде и расчётах между пользователями и не несёт за них ответственности. Индекс цен, сравнения по районам и курсы валют носят информационный характер и не являются инвестиционной рекомендацией.</p>

<h2>2. Членство</h2>
<ul>
<li>Участнику должно быть не менее 18 лет; он обязан указывать достоверные и актуальные данные. Аккаунт компании открывает уполномоченное лицо.</li>
<li>Аккаунты агентств и застройщиков используются после одобрения; объявления частных агентов и собственников могут проверяться перед публикацией.</li>
<li>Вы отвечаете за безопасность аккаунта, пароля и API-ключей. Сообщайте о несанкционированном доступе немедленно.</li>
<li>Агентства могут добавлять зарегистрированных агентов в свою команду. Агентство само решает, делиться ли пакетом с участниками команды, и устанавливает лимиты. Участник команды отвечает за свои объявления; агентство также контролирует достоверность объявлений своей команды.</li>
<li><b>Портфель агентства:</b> объявления, созданные агентом в составе команды агентства, принадлежат портфелю этого агентства. Если агент покидает команду, исключается из неё или переходит в другое агентство, такие объявления переводятся в черновики, снимаются с публикации и блокируются; агент не может их изменять, публиковать или удалять. По запросу агентства {brand} передаёт их указанному агентством пользователю (аккаунту агентства или агенту его команды) либо, если агентство от них отказывается, снимает блокировку и оставляет их агенту. Объявления, созданные агентом до вступления в агентство, это правило не затрагивает.</li>
</ul>

<h2>3. Правила объявлений</h2>
<ul>
<li>Объявление должно относиться к <b>реально существующему и доступному</b> объекту. Проданный или сданный объект нужно отметить «продано» или снять в течение 3 дней.</li>
<li>Цена, площадь, комнаты, расположение и для продажи — <b>тип документа о собственности (тапу)</b> должны быть точными. Вводящие в заблуждение цены (например «1 £») и адреса запрещены.</li>
<li>Фото, видео и тексты должны принадлежать автору или использоваться с разрешения. Копирование чужих фото и объявлений запрещено; дубликаты выявляются автоматически.</li>
<li>Изображения, созданные ИИ, нельзя выдавать за реальные фото объекта.</li>
<li>Один объект — одно объявление. Нельзя рекламировать что-либо кроме объекта.</li>
<li>Запрещены незаконный, дискриминационный или оскорбительный контент, распространение чужих персональных данных без согласия и нарушение прав третьих лиц.</li>
<li>Автор объявления единолично отвечает за соответствие объявления законодательству (включая правила о недвижимости, застройке, тапу и приобретении недвижимости иностранцами).</li>
</ul>

<h2>4. Модерация</h2>
<p>{brand} вправе с уведомлением или без него требовать исправления, снимать или отклонять объявления, нарушающие условия, а также приостанавливать или закрывать аккаунты при повторных нарушениях. Посетители могут сообщить о неверном объявлении со страницы объявления.</p>

<h2>5. Лицензия на контент</h2>
<p>Участник предоставляет {brand} бесплатную неисключительную лицензию показывать, масштабировать, переводить и публиковать загруженный контент (тексты, фото, фото 360°, видео, логотип) на платформе, в её версиях TR/EN/RU/DE/AR, в поисковых системах, в соцсетях сайта и в рекламе. Лицензия прекращается при удалении контента; удаление ранее сделанных публикаций может занять разумное время.</p>

<h2>6. Платные услуги</h2>
<p>Публикация объявлений осуществляется по платным пакетам: «Одно объявление» (для собственников), «Базовый», «Стандарт» и «Премиум» (перенос на другие порталы и публикация в соцсетях входят в «Премиум»). Первые 100 риелторов (участники-основатели), а также первые 100 агентств и застройщиков 12 месяцев бесплатно пользуются пакетом «Премиум». По окончании пакета «Стандарт», «Премиум» или бесплатного 12-месячного пакета опубликованные с ним объявления остаются на сайте; прекращаются только добавление новых объявлений и функции пакета. По окончании срока «Одного объявления» объявление снимается с публикации, но не удаляется. Витрина продаётся отдельно; условия покупки, оплаты и возврата — в документе <a href="{sales_url}">Условия продажи пакетов и возврата</a>. Перенос на другие порталы выполняется с аккаунта и в браузере участника; соблюдение правил этих сайтов — обязанность участника.</p>

<h2>7. Запрещённое использование</h2>
<p>Запрещены автоматический сбор данных (скрейпинг), публикация объявлений в других местах без разрешения, попытки обойти защиту, фейковые аккаунты, спам и массовые рассылки, использование форм связи в рекламных целях.</p>

<h2>8. Ограничение ответственности</h2>
<p>Сайт предоставляется «как есть»; бесперебойная и безошибочная работа не гарантируется. В пределах, допускаемых законом, {brand} не отвечает за достоверность объявлений, переговоры и сделки между пользователями, а также за убытки из-за сбоев или правил сторонних сервисов (Telegram, Meta, банки, другие порталы). Покупателям рекомендуется до покупки проверить тапу и документы у независимого юриста.</p>

<h2>9. Интеллектуальная собственность</h2>
<p>Дизайн, программное обеспечение, логотип и бренд {brand} принадлежат {company} и не могут использоваться без разрешения.</p>

<h2>10. Закрытие аккаунта</h2>
<p>Вы можете закрыть аккаунт в любое время, написав на {email}. Возврат за платные пакеты регулируется <a href="{sales_url}">Условиями продажи пакетов и возврата</a>.</p>

<h2>11. Применимое право</h2>
<p>К условиям применяется право ТРСК; споры рассматривают суды ТРСК. Законные права пользователей-потребителей сохраняются.</p>

<h2>12. Изменения</h2>
<p>Мы можем обновлять условия. О существенных изменениях сообщим на сайте и по e-mail не менее чем за 7 дней до их вступления в силу.</p>
H,
            ],
        ],

        'sales' => [
            'slug' => ['tr' => 'paket-satis-kosullari', 'en' => 'package-terms', 'ru' => 'usloviya-paketov'],
            'title' => ['tr' => 'Paket Satış, Ödeme ve İade Koşulları', 'en' => 'Package Sales, Payment & Refund Terms', 'ru' => 'Условия продажи пакетов, оплаты и возврата'],
            'html' => [
                'tr' => <<<'H'
<p class="sub">Son güncelleme: {date}</p>
<p>Bu koşullar, {brand} üyelerinin satın aldığı ilan paketlerinin, vitrin paketlerinin ve çekim hizmetlerinin satışını düzenler. Satıcı: {company}, {address} · {email}{taxno_line}</p>

<h2>1. Paketler</h2>
<ul>
<li><b>Tek İlan:</b> 1 ilanın 180 gün (6 ay) yayınlanması; beş dilde otomatik çeviri, Telegram’dan ilan.</li>
<li><b>Ücretsiz kiralık ilan (mülk sahipleri):</b> “Mülk sahibi” hesabıyla kayıtlı bireysel ev sahipleri, kiralık ve günlük kiralık ilanlarından aynı anda en çok 2 tanesini paket almadan yayınlayabilir. Her ücretsiz ilan 180 gün yayında kalır; süre bitince ilan pasife alınır (silinmez) ve yeniden yayınlanabilir. Satılık ilan ve aynı anda yayındaki 3. kiralık ilan için paket gerekir. Ücretsiz yayındaki bir ilan satılığa çevrilirse ücretsiz kapsamdan çıkar. AdaCasa bu kampanyayı yeni ilanlar için sonlandırabilir; yayındaki ücretsiz ilanlar süresini doldurur.</li>
<li><b>Basic Paket (aylık ya da yıllık):</b> süre boyunca aynı anda en çok 10 ilan yayında (satılan, kiralanan ya da yayından kaldırılan ilan yer açar); beş dilde çeviri, Telegram’dan yazılı ve sesli ilan, vitrin sayfası, ofisler arası paylaşım, ilan istatistiği. Tek İlan paketi yalnızca mülk sahiplerine satılır; emlakçılar Basic, Standart ya da Premium paket alır.</li>
<li><b>Standart Paket (aylık ya da yıllık):</b> süre boyunca sınırsız ilan; beş dilde çeviri, Telegram’dan yazılı ve sesli ilan, vitrin sayfası ve ilan vitrini, XML aktarma, emlak talepleri, müşteri takibi, istatistik ve aylık rapor, doğrulanmış ilan rozeti, sanal eşya, 360° tur, ofis ekibi.</li>
<li><b>Premium Paket (aylık ya da yıllık):</b> Standart paketteki her şeye ek olarak başka ilan sitelerine üyenin kendi tarayıcısından aktarım (Chrome eklentisi), Facebook ve Instagram’da otomatik paylaşım ve çekim hizmetlerinde %10 indirim.</li>
<li><b>Vitrin paketleri:</b> öne çıkarma, ana sayfa vitrini, kategori vitrini, acil etiketi (her biri paketinde belirtilen gün sayısınca) ve yukarı taşıma. Vitrin, yayında bir ilan paketi olan üyelerin ilanlarına uygulanır.</li>
<li><b>Kurucu üyelik ve firma lansmanı:</b> emlak danışmanı olarak kaydolan ilk 100 üye kurucu üye olur ve “Kurucu Üye” rozeti alır; kurucu üyelere ve emlak ofisi ya da inşaat firması olarak kaydolan ilk 100 firmaya Premium paket 12 ay ücretsiz tanımlanır. Firmalar kurucu üye rozeti almaz; “Doğrulanmış” rozeti belge onayıyla verilir. Taahhüt ve kart bilgisi istenmez; süre bitmeden 30 gün önce haber verilir, devam edilmezse ilanlar yayında kalır, yalnızca yeni ilan ekleme ve paket özellikleri durur.</li>
<li><b>Proje paketleri (inşaat firmaları ve ofisler için, her paket bir proje):</b> Proje Standart (aylık ya da yıllık): beş dilde proje sayfası, daire stok tablosu, ödeme planı ve taksit hesaplayıcı, inşaat günlüğü, kat planı, broşür, video ve harita. Proje Premium (aylık ya da yıllık): buna ek olarak ana sayfada ve proje listesinin başında öne çıkarma, Facebook ve Instagram’da lansman ve aylık ilerleme paylaşımı, aylık rapor. Lansman döneminde sitedeki ilk 10 proje ile ilk 100 firmanın ve kurucu danışmanların ilk projesi 3 ay ücretsizdir (üye başına bir proje). Proje paketi bitince proje yayından kalkar, silinmez. Proje bilgilerinin (izin, fiyat, teslim tarihi, satış durumu) doğruluğundan projeyi yayınlayan üye sorumludur.</li>
</ul>
<p>Paketlerin içeriği, süresi ve fiyatı satın alma ekranında gösterilir. Fiyatlar sterlin (GBP) cinsindendir; aksi belirtilmedikçe vergiler dâhildir. Fiyat değişiklikleri satın alınmış paketleri etkilemez.</p>

<h2>2. Sipariş ve ödeme</h2>
<ul>
<li><b>Havale / EFT:</b> Siparişten sonra gösterilen hesaba, açıklamaya sipariş kodunu yazarak ödeme yapılır ve dekont Panelim → Paketim bölümüne yüklenir. Ödeme doğrulandığında paket tanımlanır (genellikle 1 iş günü içinde).</li>
<li><b>Kart:</b> Ödeme, bankanın 3D Secure güvenli ödeme sayfasında yapılır. Onay geldiği anda paket otomatik tanımlanır. Kart bilgileri {brand} tarafından görülmez ve saklanmaz.</li>
<li>Paket süresi tanımlandığı andan başlar. Aynı paket süresi bitmeden yeniden alınırsa yeni süre eskisinin bitişine eklenir. Bitmeden 3 gün önce e-posta ve Telegram ile hatırlatma yapılır. Paketler kendiliğinden yenilenmez ve kayıtlı karttan çekim yapılmaz.</li>
</ul>

<h2>3. Kullanım ve süre bitimi</h2>
<ul>
<li>Bir ilanın yayına (ya da onaya) gönderilmesi için geçerli bir ilan paketi gerekir; taslak kaydetmek ücretsizdir.</li>
<li>Tek İlan paketi bir ilan için kullanılır; ilan yayından kaldırılsa da paket başka ilana aktarılmaz.</li>
<li>Standart, Premium ya da 12 aylık ücretsiz paket (kurucu üye ya da firma lansmanı) bitince bu paketle yayına çıkmış ilanlar yayında kalır; Basic Paket bitince ise ilanlar paket bitiminden sonra 180 gün daha yayında kalır, ardından yayından kaldırılır ancak silinmez. Her iki durumda yalnızca yeni ilan ekleme ve paket özellikleri (başka sitelere aktarım, sosyal medya paylaşımı vb.) durur. İlanlar üye kaldırmadıkça ya da ilan teyidine yanıt vermedikçe yayından kalkmaz. Tek İlan süresi bitince ilan yayından kaldırılır ancak silinmez; yeni paket alındığında kendiliğinden yeniden yayına girer.</li>
<li>Kullanılmayan vitrin kredileri paket süresi bitince sona erer, sonraki döneme devretmez. Uygulanmış bir vitrin başka bir ilana aktarılamaz.</li>
<li>Ofis paketleri, ofisin izin verdiği ve belirlediği sınırlar içinde ekip üyelerince kullanılabilir.</li>
</ul>

<h2>4. Çekim hizmetleri</h2>
<ul>
<li>Fotoğraf, drone, video, 360° tur ve kat planı hizmetlerinde fiyat “başlangıç” fiyatıdır; mülkün büyüklüğü ve konumuna göre kesin fiyat talepten sonra yazılı olarak bildirilir ve üye onaylamadan iş başlamaz.</li>
<li>Drone çekimleri yalnızca yasal olarak uçuşa izin verilen yerlerde ve uygun hava koşullarında yapılır; izin ya da hava nedeniyle yapılamayan çekim ücretsiz olarak ertelenir.</li>
<li>Teslim edilen fotoğraf ve videolar üyenin ilanlarında ve kendi tanıtımlarında süresiz kullanılabilir.</li>
</ul>

<h2>5. Cayma ve iade</h2>
<ul>
<li>Paketler dijital hizmettir ve tanımlandığı anda ifasına başlanır. Hiç kullanılmamış bir paket için, tanımlandığı günden itibaren <b>14 gün içinde</b> {email} adresine yazarak cayma hakkınızı kullanabilirsiniz. Ödeme 14 gün içinde aynı yöntemle iade edilir.</li>
<li>Kullanılmaya başlanmış paketlerde (en az bir ilan yayınlanmış ya da bir vitrin uygulanmışsa) bedel iadesi yapılmaz. Ancak hizmet bizim kaynaklı bir sebeple sunulamadıysa kullanılmayan kısım için orantılı iade ya da süre uzatımı yapılır.</li>
<li>Üçüncü taraf sitelerin ve hizmetlerin (diğer ilan siteleri, Meta/Facebook/Instagram, Telegram) kural, erişim ya da teknik değişikliklerinden kaynaklanan kesintilerde süre uzatımı yapılır; bu durum tek başına bedel iadesi gerektirmez.</li>
<li>Çekim hizmetinde, çekim gününden 24 saat öncesine kadar yapılan iptallerde ücret alınmaz; yapılmış çekim iade edilmez.</li>
<li>Kurallara aykırılık nedeniyle askıya alınan ya da kapatılan hesaplarda kalan süre için iade yapılmaz.</li>
</ul>

<h2>6. Fatura</h2>
<p>Ödeme alınan her sipariş için talep hâlinde fatura düzenlenir. Fatura bilgilerinizi {email} adresine iletin.</p>

<h2>7. Şikâyet ve uyuşmazlık</h2>
<p>Şikâyetlerinizi {email} adresine iletebilirsiniz. Uyuşmazlıklarda KKTC hukuku uygulanır ve KKTC mahkemeleri yetkilidir. Tüketicinin yasal hakları saklıdır.</p>
H,
                'en' => <<<'H'
<p class="sub">Last updated: {date}</p>
<p>These terms govern the sale of listing packages, showcase packages and photography services purchased by {brand} members. Seller: {company}, {address} · {email}{taxno_line}</p>

<h2>1. Packages</h2>
<ul>
<li><b>Single Listing:</b> one listing published for 180 days (6 months), with automatic translation into five languages and listing via Telegram.</li>
<li><b>Free rental listings (property owners):</b> private owners registered with an “Owner” account may publish up to 2 rental or holiday-rental listings at the same time without a package. Each free listing stays live for 180 days; when that period ends the listing is set to passive (not deleted) and can be republished. A listing for sale, or a third rental listing live at the same time, requires a package. A free listing that is changed to “for sale” is no longer covered. AdaCasa may end this offer for new listings; free listings already live complete their period.</li>
<li><b>Basic (monthly or yearly):</b> up to 10 listings live at the same time during the term (a sold, let or removed listing frees a slot); translation into five languages, text and voice listings via Telegram, showcase page, agent network, listing statistics. The Single Listing package is sold only to property owners; agents buy Basic, Standard or Premium.</li>
<li><b>Standard (monthly or yearly):</b> unlimited listings for the period; translation into five languages, text and voice listings via Telegram, showcase page and listing widget, XML import, property requests, client tracking, statistics and monthly report, verified listing badge, virtual staging, 360° tours, agency team.</li>
<li><b>Premium (monthly or yearly):</b> everything in Standard, plus transfer to other listing portals from the member’s own browser (Chrome extension), automatic Facebook and Instagram posting and 10% off photography services.</li>
<li><b>Showcase packages:</b> featured, homepage showcase, category showcase, urgent label (each for the number of days stated in the package) and bump to top. Showcases apply to listings of members with a valid listing package.</li>
<li><b>Founding membership and firm launch offer:</b> the first 100 members registering as real estate agents become founding members and receive the “Founding Member” badge; founding members and the first 100 firms registering as an agency or developer receive Premium free for 12 months. Firms do not receive the founding member badge; the “Verified” badge is given after a document check. No contract or card is required; we notify you 30 days before it ends, and if you do not continue your listings stay live; only adding new listings and package features stop.</li>
<li><b>Project packages (for developers and agencies, one project per package):</b> Project Standard (monthly or yearly): a project page in five languages, unit stock table, payment plan and instalment calculator, construction log, floor plans, brochure, video and map. Project Premium (monthly or yearly): in addition, featured placement on the home page and at the top of the projects list, launch and monthly progress posts on Facebook and Instagram, and a monthly report. During the launch period the first 10 projects on the site, and the first project of each of the first 100 firms and of every founding agent, are free for 3 months (one project per member). When a project package ends the project goes offline but is not deleted. The member publishing a project is responsible for the accuracy of its details (permits, prices, delivery date, availability).</li>
</ul>
<p>Package contents, duration and price are shown on the purchase screen. Prices are in pounds sterling (GBP) and include taxes unless stated otherwise. Price changes do not affect packages already purchased.</p>

<h2>2. Order and payment</h2>
<ul>
<li><b>Bank transfer:</b> pay to the account shown after ordering, quoting the order code, and upload the receipt in My account → My package. The package is activated once payment is confirmed (usually within 1 business day).</li>
<li><b>Card:</b> payment is made on the bank’s 3D Secure page; the package is activated automatically on approval. Card details are never seen or stored by {brand}.</li>
<li>The package period starts on activation. If the same package is bought again before it ends, the new period is added to the end of the current one. A reminder is sent by email and Telegram 3 days before expiry. Packages do not renew automatically and no card is charged automatically.</li>
</ul>

<h2>3. Use and expiry</h2>
<ul>
<li>A valid listing package is needed to publish a listing (or submit it for review); saving drafts is free.</li>
<li>A Single Listing package is used for one listing and cannot be moved to another listing, even if that listing is taken offline.</li>
<li>When a Standard, Premium or free 12-month package (founding member or firm launch) ends, listings published with it stay live; when a Basic package ends, its listings stay live for a further 180 days and are then taken offline but not deleted. In both cases only adding new listings and package features (transfer to other portals, social media sharing, etc.) stop. Listings are not taken offline unless the member removes them or does not answer a listing confirmation. When a Single Listing package ends, the listing is taken offline but not deleted; it is republished automatically when a new package is purchased.</li>
<li>Unused showcase credits expire at the end of the package period and do not carry over. A showcase cannot be transferred to another listing once applied.</li>
<li>Agency packages may be used by team members within the permissions and limits set by the agency.</li>
</ul>

<h2>4. Photography services</h2>
<ul>
<li>Prices for photo, drone, video, 360° tour and floor plan services are “from” prices; the final price depends on the size and location of the property, is confirmed in writing after the request, and no work starts without the member’s approval.</li>
<li>Drone shoots are carried out only where flying is legally permitted and the weather allows; a shoot that cannot take place for these reasons is rescheduled free of charge.</li>
<li>Delivered photos and videos may be used indefinitely in the member’s listings and own marketing.</li>
</ul>

<h2>5. Cancellation and refunds</h2>
<ul>
<li>Packages are digital services whose performance starts on activation. For a <b>completely unused</b> package you may cancel within <b>14 days</b> of activation by writing to {email}; the payment is refunded within 14 days using the same method.</li>
<li>Once a package has been used (at least one listing published or one showcase applied) no refund is given; however, if the service could not be provided for reasons attributable to us, the unused part is refunded pro rata or the period is extended.</li>
<li>For interruptions caused by changes in the rules, access or technology of third-party sites and services (other listing portals, Meta/Facebook/Instagram, Telegram), the period is extended; this alone does not entitle a refund.</li>
<li>Photography services cancelled up to 24 hours before the shoot are free of charge; completed shoots are not refunded.</li>
<li>No refund is given for the remaining period of accounts suspended or closed for breach of the rules.</li>
</ul>

<h2>6. Invoices</h2>
<p>An invoice is issued on request for every paid order; send your invoice details to {email}.</p>

<h2>7. Complaints and disputes</h2>
<p>Send complaints to {email}. TRNC law applies and TRNC courts have jurisdiction. Consumers’ statutory rights are not affected.</p>
H,
                'ru' => <<<'H'
<p class="sub">Последнее обновление: {date}</p>
<p>Настоящие условия регулируют продажу пакетов объявлений, пакетов витрины и услуг съёмки участникам {brand}. Продавец: {company}, {address} · {email}{taxno_line}</p>

<h2>1. Пакеты</h2>
<ul>
<li><b>Одно объявление:</b> публикация одного объявления на 180 дней (6 месяцев), автоперевод на пять языков и размещение через Telegram.</li>
<li><b>Бесплатные объявления об аренде (собственники):</b> частные собственники с аккаунтом «Собственник» могут без пакета публиковать одновременно до 2 объявлений о долгосрочной или посуточной аренде. Каждое бесплатное объявление действует 180 дней; затем оно снимается с публикации (не удаляется) и может быть опубликовано снова. Для объявления о продаже или третьего одновременно опубликованного объявления об аренде нужен пакет. Бесплатное объявление, переведённое в «продажу», перестаёт быть бесплатным. AdaCasa может прекратить это предложение для новых объявлений; уже опубликованные бесплатные объявления действуют до конца срока.</li>
<li><b>«Базовый» (на месяц или год):</b> в течение срока одновременно до 10 опубликованных объявлений (проданное, сданное или снятое объявление освобождает место); перевод на пять языков, объявления через Telegram текстом и голосом, витрина, сеть агентств, статистика объявлений. Пакет «Одно объявление» продаётся только собственникам; агенты оформляют «Базовый», «Стандарт» или «Премиум».</li>
<li><b>Стандарт (на месяц или год):</b> неограниченное число объявлений на срок пакета; перевод на пять языков, объявления через Telegram текстом и голосом, страница-витрина и виджет объявлений, импорт XML, запросы покупателей, учёт клиентов, статистика и ежемесячный отчёт, значок «Проверено», виртуальная меблировка, туры 360°, команда агентства.</li>
<li><b>Премиум (на месяц или год):</b> всё из «Стандарта», а также перенос на другие порталы из браузера участника (расширение Chrome), автопубликация в Facebook и Instagram и скидка 10% на услуги съёмки.</li>
<li><b>Пакеты витрины:</b> выделение, витрина на главной, витрина категории, метка «срочно» (каждая — на указанное в пакете число дней) и поднятие объявления. Витрина применяется к объявлениям участников с действующим пакетом объявлений.</li>
<li><b>Участники-основатели и стартовое предложение для компаний:</b> первые 100 участников, зарегистрированных как риелторы, становятся участниками-основателями и получают значок «Основатель»; они, а также первые 100 компаний, зарегистрированных как агентство или застройщик, получают «Премиум» бесплатно на 12 месяцев. Компании не получают значок основателя; значок «Проверено» выдаётся после проверки документов. Без договора и без карты; за 30 дней до окончания мы предупредим, и если вы не продолжите, объявления остаются на сайте, прекращаются только добавление новых объявлений и функции пакета.</li>
<li><b>Пакеты для проектов (для застройщиков и агентств, один проект на пакет):</b> «Стандарт» (на месяц или на год): страница проекта на пяти языках, таблица квартир, план оплаты и калькулятор рассрочки, журнал строительства, планировки, брошюра, видео и карта. «Премиум» (на месяц или на год): дополнительно — показ на главной и вверху списка проектов, публикации о запуске и ежемесячном ходе строительства в Facebook и Instagram, ежемесячный отчёт. Первый проект каждой из первых 100 компаний и риелторов-основателей — 3 месяца бесплатно. По окончании пакета проект снимается с публикации, но не удаляется. За достоверность данных проекта (разрешения, цены, срок сдачи, наличие) отвечает опубликовавший его участник.</li>
</ul>
<p>Состав, срок и цена пакетов указываются на экране покупки. Цены в фунтах стерлингов (GBP), налоги включены, если не указано иное. Изменение цен не затрагивает уже купленные пакеты.</p>

<h2>2. Заказ и оплата</h2>
<ul>
<li><b>Банковский перевод:</b> оплатите на указанный после заказа счёт, указав код заказа, и загрузите квитанцию в разделе Кабинет → Пакет. Пакет активируется после подтверждения оплаты (обычно в течение 1 рабочего дня).</li>
<li><b>Карта:</b> оплата на защищённой странице банка 3D Secure; пакет активируется автоматически после подтверждения. {brand} не видит и не хранит данные карты.</li>
<li>Срок пакета начинается с момента активации. Если тот же пакет куплен повторно до окончания, новый срок добавляется к концу текущего. За 3 дня до окончания приходит напоминание по e-mail и в Telegram. Пакеты не продлеваются автоматически, списаний с карты не производится.</li>
</ul>

<h2>3. Использование и окончание срока</h2>
<ul>
<li>Для публикации объявления (или отправки на проверку) нужен действующий пакет объявлений; сохранение черновиков бесплатно.</li>
<li>Пакет «Одно объявление» используется для одного объявления и не переносится на другое, даже если объявление снято с публикации.</li>
<li>По окончании пакета «Стандарт», «Премиум» или бесплатного 12-месячного пакета (участника-основателя или стартового для компаний) опубликованные с ним объявления остаются на сайте; по окончании пакета «Базовый» объявления остаются на сайте ещё 180 дней, затем снимаются с публикации, но не удаляются. В обоих случаях прекращаются только добавление новых объявлений и функции пакета (передача на другие порталы, публикации в соцсетях и т. п.). Объявления не снимаются, если участник сам их не снимет или не ответит на подтверждение актуальности. По окончании пакета «Одно объявление» объявление снимается с публикации, но не удаляется и автоматически публикуется снова после покупки нового пакета.</li>
<li>Неиспользованные кредиты витрины сгорают по окончании срока пакета. Применённую витрину нельзя перенести на другое объявление.</li>
<li>Пакеты агентства могут использовать участники команды в пределах разрешений и лимитов агентства.</li>
</ul>

<h2>4. Услуги съёмки</h2>
<ul>
<li>Цены на фото, съёмку с дрона, видео, туры 360° и планировки указаны «от»; окончательная цена зависит от размера и расположения объекта, сообщается письменно после заявки, и работа не начинается без согласия участника.</li>
<li>Съёмка с дрона проводится только там, где полёты законно разрешены, и при подходящей погоде; съёмка, не состоявшаяся по этим причинам, переносится бесплатно.</li>
<li>Переданные фото и видео можно бессрочно использовать в объявлениях и собственной рекламе участника.</li>
</ul>

<h2>5. Отказ и возврат</h2>
<ul>
<li>Пакеты — цифровые услуги, исполнение начинается с момента активации. Для <b>полностью неиспользованного</b> пакета можно отказаться в течение <b>14 дней</b> с даты активации, написав на {email}; оплата возвращается в течение 14 дней тем же способом.</li>
<li>После начала использования (опубликовано хотя бы одно объявление или применена витрина) возврат не производится; если услуга не была оказана по нашей вине, неиспользованная часть возвращается пропорционально или срок продлевается.</li>
<li>При перебоях из-за изменения правил, доступа или технологий сторонних сайтов и сервисов (другие порталы объявлений, Meta/Facebook/Instagram, Telegram) срок продлевается; само по себе это не даёт права на возврат.</li>
<li>Съёмку можно отменить бесплатно не позднее чем за 24 часа; проведённая съёмка не возвращается.</li>
<li>За оставшийся срок аккаунтов, приостановленных или закрытых за нарушение правил, возврат не производится.</li>
</ul>

<h2>6. Счета</h2>
<p>Счёт выставляется по запросу для каждого оплаченного заказа; реквизиты направляйте на {email}.</p>

<h2>7. Жалобы и споры</h2>
<p>Жалобы направляйте на {email}. Применяется право ТРСК, споры рассматривают суды ТРСК. Законные права потребителей сохраняются.</p>
H,
            ],
        ],
    ]);
}
