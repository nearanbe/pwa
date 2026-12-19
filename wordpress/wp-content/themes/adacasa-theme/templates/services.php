<?php
/** Hizmetler: /tr/hizmetler/ · /en/services/ … (veri: eklenti includes/services.php) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$li = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
$li = $li === false ? 1 : $li;
$svc = function_exists('ec_services') ? ec_services() : [];
$pick = fn(array $x) => $x[$li] ?? $x[1];
$T = [
    'title' => ['Emlak çekim hizmetleri: fotoğraf, drone, video, 360° tur', 'Property photography services: photos, drone, video, 360° tours', 'Съёмка недвижимости: фото, дрон, видео, туры 360°', 'Immobilienfotografie: Fotos, Drohne, Video, 360°-Rundgänge', 'خدمات تصوير العقارات: صور، درون، فيديو، جولات 360°'],
    'h1' => ['İlanınız ilk bakışta satsın', 'Make your listing sell at first glance', 'Пусть объявление продаёт с первого взгляда', 'Ihr Inserat soll auf den ersten Blick überzeugen', 'اجعل إعلانك يبيع من النظرة الأولى'],
    'sub' => ['Kuzey Kıbrıs’ın her yerinde yerinde çekim: profesyonel fotoğraf, drone, tanıtım videosu, 360° sanal tur ve kat planı. Çekimler doğrudan ilanınıza eklenir, beş dilde yayınlanır.', 'On-site shoots anywhere in North Cyprus: professional photos, drone, promo video, 360° virtual tour and floor plan. Everything is added straight to your listing and published in five languages.', 'Выездная съёмка по всему Северному Кипру: профессиональные фото, дрон, промо-видео, тур 360° и планировка. Всё добавляется прямо в объявление и публикуется на пяти языках.', 'Vor-Ort-Aufnahmen überall in Nordzypern: professionelle Fotos, Drohne, Werbevideo, 360°-Rundgang und Grundriss. Alles wird direkt Ihrem Inserat hinzugefügt und in fünf Sprachen veröffentlicht.', 'تصوير في الموقع في كل أنحاء شمال قبرص: صور احترافية، درون، فيديو ترويجي، جولة 360° ومخطط. يُضاف كل شيء مباشرة إلى إعلانك ويُنشر بخمس لغات.'],
    'from' => ['Başlangıç', 'From', 'От', 'Ab', 'ابتداءً من'],
    'month' => ['/ay', '/month', '/мес.', '/Monat', '/شهرياً'],
    'quote' => ['Teklif ile', 'On request', 'По запросу', 'Auf Anfrage', 'حسب الطلب'],
    'disc' => ['Premium paket sahiplerine tüm çekim hizmetlerinde %%%d indirim.', 'Premium members get %d%% off all photography services.', 'Участникам с «Премиум» скидка %d%% на все услуги съёмки.', 'Premium-Mitglieder erhalten %d %% Rabatt auf alle Foto-Leistungen.', 'خصم %d%% لأعضاء الباقة المميزة على جميع خدمات التصوير.'],
    'why_h' => ['Neden önemli?', 'Why it matters', 'Почему это важно', 'Warum es wichtig ist', 'لماذا هذا مهم؟'],
    'why' => [
        ['İlk izlenim fotoğraftır: alıcı ilanı açmadan önce kapak fotoğrafına bakar. Karanlık, eğik telefon fotoğrafları en iyi mülkü bile sıradan gösterir.', 'First impressions are photos: buyers look at the cover photo before opening a listing. Dark, tilted phone photos make even the best property look ordinary.', 'Первое впечатление — фото: покупатель смотрит на обложку, прежде чем открыть объявление. Тёмные кривые фото с телефона делают обычным даже лучший объект.', 'Der erste Eindruck sind Fotos: Käufer sehen das Titelbild, bevor sie ein Inserat öffnen. Dunkle, schiefe Handyfotos lassen selbst die beste Immobilie gewöhnlich wirken.', 'الانطباع الأول هو الصورة: ينظر المشتري إلى صورة الغلاف قبل فتح الإعلان. الصور الداكنة والمائلة بالهاتف تجعل أفضل عقار يبدو عادياً.'],
        ['Yurt dışındaki alıcı mülkü gezemez: 360° tur ve video, uçağa binmeden karar vermesini sağlar ve daha ciddi talepler getirir.', 'Buyers abroad cannot visit: a 360° tour and video let them decide without flying in, and bring more serious enquiries.', 'Покупатель из-за рубежа не может приехать: тур 360° и видео позволяют решить без перелёта и приносят более серьёзные запросы.', 'Käufer im Ausland können nicht besichtigen: 360°-Rundgang und Video ermöglichen eine Entscheidung ohne Anreise und bringen ernsthaftere Anfragen.', 'المشتري في الخارج لا يستطيع الزيارة: الجولة 360° والفيديو يتيحان له القرار دون سفر ويجلبان طلبات أكثر جدية.'],
        ['Drone, denize ve merkeze yakınlığı tek karede gösterir; arsa ve villa ilanlarında en çok sorulan soruyu baştan cevaplar.', 'A drone shows how close the sea and centre are in a single frame, answering the most common question about plots and villas up front.', 'Дрон в одном кадре показывает близость моря и центра — главный вопрос по участкам и виллам.', 'Eine Drohne zeigt in einem Bild, wie nah Meer und Zentrum sind, und beantwortet so die häufigste Frage zu Grundstücken und Villen.', 'الدرون يُظهر قرب البحر والمركز في لقطة واحدة ويجيب مسبقاً عن السؤال الأكثر شيوعاً حول الأراضي والفلل.'],
    ],
    'how_h' => ['Nasıl işler?', 'How it works', 'Как это работает', 'So funktioniert es', 'كيف تعمل الخدمة؟'],
    'how' => [
        ['Formu doldurun; aynı gün size dönüp kesin fiyatı ve çekim gününü yazılı olarak bildirelim.', 'Fill in the form; we call you back the same day with the exact price and shoot date in writing.', 'Заполните форму — в тот же день сообщим точную цену и дату съёмки письменно.', 'Füllen Sie das Formular aus; wir melden uns noch am selben Tag mit dem genauen Preis und Termin schriftlich.', 'املأ النموذج؛ نعود إليك في اليوم نفسه بالسعر النهائي وموعد التصوير كتابةً.'],
        ['Onaylarsanız mülke geliriz; çekim genellikle 1–2 saat sürer. Drone yalnızca uçuşa izin verilen yerlerde ve uygun havada yapılır.', 'Once you approve, we come to the property; a shoot usually takes 1–2 hours. Drones fly only where permitted and in suitable weather.', 'После вашего согласия приезжаем на объект; съёмка обычно длится 1–2 часа. Дрон — только там, где полёты разрешены, и при хорошей погоде.', 'Nach Ihrer Zustimmung kommen wir zur Immobilie; ein Termin dauert meist 1–2 Stunden. Drohnen fliegen nur, wo erlaubt, und bei passendem Wetter.', 'بعد موافقتك نأتي إلى العقار؛ يستغرق التصوير عادة ساعة إلى ساعتين. يطير الدرون فقط حيث يُسمح وفي طقس مناسب.'],
        ['Düzenlenmiş fotoğraf ve videolar doğrudan AdaCasa ilanınıza eklenir; dosyaları kendi sosyal medya ve sitenizde de süresiz kullanabilirsiniz.', 'Edited photos and videos are added straight to your AdaCasa listing; you may also use the files on your own social media and website indefinitely.', 'Обработанные фото и видео добавляются прямо в объявление AdaCasa; файлы можно бессрочно использовать в своих соцсетях и на сайте.', 'Bearbeitete Fotos und Videos werden direkt Ihrem AdaCasa-Inserat hinzugefügt; Sie dürfen die Dateien auch unbegrenzt in eigenen sozialen Medien und auf Ihrer Website nutzen.', 'تُضاف الصور والفيديوهات المعدّلة مباشرة إلى إعلانك في AdaCasa، ويمكنك استخدام الملفات على وسائل التواصل وموقعك دون حد زمني.'],
    ],
    'form_h' => ['Çekim talebi', 'Request a shoot', 'Заявка на съёмку', 'Termin anfragen', 'اطلب تصويراً'],
    'pick' => ['Hangi hizmetler?', 'Which services?', 'Какие услуги?', 'Welche Leistungen?', 'ما الخدمات المطلوبة؟'],
    'name' => ['Adınız', 'Your name', 'Ваше имя', 'Ihr Name', 'اسمك'],
    'phone' => ['Telefon / WhatsApp', 'Phone / WhatsApp', 'Телефон / WhatsApp', 'Telefon / WhatsApp', 'الهاتف / واتساب'],
    'email' => ['E-posta (isteğe bağlı)', 'Email (optional)', 'E-mail (необязательно)', 'E-Mail (optional)', 'البريد الإلكتروني (اختياري)'],
    'place' => ['Mülkün yeri (bölge, köy)', 'Property location (area, village)', 'Расположение объекта (район, деревня)', 'Lage der Immobilie (Gegend, Ort)', 'موقع العقار (المنطقة، القرية)'],
    'when' => ['Ne zaman uygun?', 'When suits you?', 'Когда удобно?', 'Wann passt es?', 'متى يناسبك؟'],
    'ref' => ['İlan ya da proje no (varsa)', 'Listing or project no. (if any)', '№ объявления или проекта (если есть)', 'Inserats- oder Projektnr. (falls vorhanden)', 'رقم الإعلان أو المشروع (إن وُجد)'],
    'note' => ['Not (m², oda sayısı, özel istek)', 'Note (m², rooms, special requests)', 'Комментарий (м², комнаты, пожелания)', 'Notiz (m², Zimmer, Sonderwünsche)', 'ملاحظة (المساحة، الغرف، طلبات خاصة)'],
    'consent' => ['Bilgilerimin teklif ve çekim planlaması için işlenmesini kabul ediyorum.', 'I agree to my details being processed to quote and schedule the work.', 'Согласен(на) на обработку данных для расчёта и планирования работ.', 'Ich stimme der Verarbeitung meiner Angaben für Angebot und Terminplanung zu.', 'أوافق على معالجة بياناتي لتقديم العرض وجدولة العمل.'],
    'send' => ['Talep gönder', 'Send request', 'Отправить заявку', 'Anfrage senden', 'أرسل الطلب'],
    'ok' => ['Teşekkürler! Talebiniz alındı; en kısa sürede sizi arayacağız.', 'Thank you! Your request has been received; we will call you shortly.', 'Спасибо! Заявка получена, мы скоро позвоним.', 'Danke! Ihre Anfrage ist eingegangen; wir rufen Sie in Kürze an.', 'شكراً! تم استلام طلبك وسنتصل بك قريباً.'],
    'err' => ['Gönderilemedi. Lütfen zorunlu alanları ve onay kutusunu kontrol edin.', 'Could not send. Please check the required fields and the consent box.', 'Не удалось отправить. Проверьте обязательные поля и согласие.', 'Senden fehlgeschlagen. Bitte Pflichtfelder und Zustimmung prüfen.', 'تعذّر الإرسال. يُرجى التحقق من الحقول المطلوبة ومربع الموافقة.'],
    'many' => ['Bugün çok fazla talep gönderildi; lütfen WhatsApp’tan yazın.', 'Too many requests today; please message us on WhatsApp.', 'Сегодня слишком много заявок; напишите нам в WhatsApp.', 'Heute zu viele Anfragen; bitte schreiben Sie uns per WhatsApp.', 'طلبات كثيرة اليوم؛ يُرجى مراسلتنا عبر واتساب.'],
    'ask' => ['Seç', 'Select', 'Выбрать', 'Auswählen', 'اختر'],
    'terms' => ['Paket Satış ve İade Koşulları', 'Package & Refund Terms', 'Условия пакетов и возврата', 'Paket- und Rückerstattungsbedingungen', 'شروط الباقات والاسترداد'],
];
$title = $pick($T['title']);
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('services', $l);
}
$offers = [];
foreach ($svc as $k => $s) {
    if ($s['from'] > 0) {
        $offers[] = ['@type' => 'Offer', 'name' => $pick($s['name']), 'priceCurrency' => 'GBP', 'price' => (string) $s['from'],
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (string) $s['from'], 'priceCurrency' => 'GBP', 'valueAddedTaxIncluded' => true, 'minPrice' => (string) $s['from']]];
    }
}
ae_seo([
    'title' => $title,
    'description' => $pick($T['sub']),
    'canonical' => $alts[$lang],
    'alternates' => $alts,
    'jsonld' => ['@context' => 'https://schema.org', '@graph' => [
        ae_breadcrumb_ld([[ae_t('home'), ec_url_home()], [$title, ec_url_section('services')]]),
        ['@type' => 'Service', 'name' => $title, 'description' => $pick($T['sub']), 'serviceType' => 'Real estate photography', 'areaServed' => ['@type' => 'Place', 'name' => 'North Cyprus'],
            'provider' => ['@type' => 'Organization', 'name' => ae_brand(), 'url' => ec_url_home()],
            'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => $title, 'itemListElement' => $offers]],
    ]],
]);
$contact = (array) get_option('ec_contact', []);
$wa = preg_replace('/\D/', '', (string) ($contact['whatsapp'] ?? ''));
$pre = sanitize_key($_GET['hizmet'] ?? '');
get_header();
?>
<div class="pagehead slim"><div class="in">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?php echo esc_url(ec_url_home()); ?>"><?php ae_e('home'); ?></a> › <span><?php echo esc_html($title); ?></span></nav>
  <h1><?php echo esc_html($pick($T['h1'])); ?></h1>
</div></div>
<main id="main" class="main svcpage">
  <p class="lead"><?php echo esc_html($pick($T['sub'])); ?></p>
  <div class="svcgrid">
    <?php foreach ($svc as $k => $s) : ?>
      <div class="svc<?php echo !empty($s['hl']) ? ' hl' : ''; ?>">
        <div class="svci" aria-hidden="true"><?php echo esc_html($s['icon']); ?></div>
        <h3><?php echo esc_html($pick($s['name'])); ?></h3>
        <p><?php echo esc_html($pick($s['desc'])); ?></p>
        <div class="svcp">
          <?php if ($s['from'] > 0) : ?>
            <span class="svcfrom"><?php echo esc_html($pick($T['from'])); ?></span><b><?php echo esc_html(ec_plan_money((float) $s['from'])); ?></b><?php if (!empty($s['unit'])) : ?><span><?php echo esc_html($pick($T['month'])); ?></span><?php endif; ?>
          <?php else : ?><b class="q"><?php echo esc_html($pick($T['quote'])); ?></b><?php endif; ?>
        </div>
        <a class="ghost sm" href="#talep" data-svc="<?php echo esc_attr($k); ?>"><?php echo esc_html($pick($T['ask'])); ?> →</a>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="agp-promo">⭐ <?php echo esc_html(sprintf($pick($T['disc']), ec_service_discount())); ?> <a href="<?php echo esc_url(ec_url_section('agents') . '#fiyatlar'); ?>">Premium →</a></p>

  <h2 class="sec"><?php echo esc_html($pick($T['why_h'])); ?></h2>
  <div class="agp-grid"><?php foreach ($T['why'] as $w) : ?><div class="agp-card"><p><?php echo esc_html($pick($w)); ?></p></div><?php endforeach; ?></div>

  <h2 class="sec"><?php echo esc_html($pick($T['how_h'])); ?></h2>
  <ol class="gsteps"><?php foreach ($T['how'] as $h) : ?><li><span><?php echo esc_html($pick($h)); ?></span></li><?php endforeach; ?></ol>

  <h2 class="sec" id="talep"><?php echo esc_html($pick($T['form_h'])); ?></h2>
  <form class="panel form svcform" id="svcform" novalidate>
    <fieldset class="svcpick"><legend><?php echo esc_html($pick($T['pick'])); ?> *</legend>
      <?php foreach ($svc as $k => $s) : ?><label class="chk"><input type="checkbox" name="services" value="<?php echo esc_attr($k); ?>"<?php checked($pre, $k); ?>> <?php echo esc_html($s['icon'] . ' ' . $pick($s['name'])); ?></label><?php endforeach; ?>
    </fieldset>
    <div class="fg">
      <label><?php echo esc_html($pick($T['name'])); ?> *<input name="name" autocomplete="name" required></label>
      <label><?php echo esc_html($pick($T['phone'])); ?> *<input name="phone" type="tel" autocomplete="tel" required></label>
      <label><?php echo esc_html($pick($T['email'])); ?><input name="email" type="email" autocomplete="email"></label>
      <label><?php echo esc_html($pick($T['place'])); ?><input name="place"></label>
      <label><?php echo esc_html($pick($T['when'])); ?><input name="when"></label>
      <label><?php echo esc_html($pick($T['ref'])); ?><input name="ref"></label>
      <label class="wide"><?php echo esc_html($pick($T['note'])); ?><textarea name="note" rows="3"></textarea></label>
    </div>
    <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <label class="chk sub"><input type="checkbox" name="consent" value="1" required> <?php echo esc_html($pick($T['consent'])); ?> <a href="<?php echo esc_url(ec_url_legal('privacy')); ?>" target="_blank"><?php ae_e('privacy'); ?></a> · <a href="<?php echo esc_url(ec_url_legal('sales')); ?>" target="_blank"><?php echo esc_html($pick($T['terms'])); ?></a></label>
    <?php echo ae_turnstile(); ?>
    <p class="formmsg" role="status"></p>
    <div class="row"><button class="btn" type="submit"><?php echo esc_html($pick($T['send'])); ?></button>
      <?php if ($wa) : ?><a class="wa" href="https://wa.me/<?php echo esc_attr($wa); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></div>
  </form>
</main>
<script>
(function () {
  var f = document.getElementById('svcform'); if (!f) return;
  document.querySelectorAll('[data-svc]').forEach(function (a) {
    a.addEventListener('click', function () { var c = f.querySelector('input[name=services][value="' + a.dataset.svc + '"]'); if (c) c.checked = true; });
  });
  var M = <?php echo wp_json_encode(['ok' => $pick($T['ok']), 'err' => $pick($T['err']), 'many' => $pick($T['many']), 'lang' => $lang]); ?>;
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var m = f.querySelector('.formmsg'), b = f.querySelector('button[type=submit]');
    var body = { services: [].map.call(f.querySelectorAll('input[name=services]:checked'), function (i) { return i.value; }), name: f.name.value.trim(), phone: f.phone.value.trim(), email: f.email.value.trim(),
      place: f.place.value.trim(), when: f.when.value.trim(), ref: f.ref.value.trim(), note: f.note.value.trim(), website: f.website.value, consent: f.consent.checked ? 1 : 0, lang: M.lang };
    var ts = f.querySelector('[name="cf-turnstile-response"]'); if (ts) body['cf-turnstile-response'] = ts.value;
    if (!body.services.length || !body.name || body.phone.replace(/\D/g, '').length < 7 || !body.consent) { m.textContent = M.err; m.className = 'formmsg err'; return; }
    b.disabled = true;
    fetch(AE.api + 'services/request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) { j.status = r.status; throw j; } return j; }); })
      .then(function () { m.textContent = M.ok; m.className = 'formmsg ok'; f.reset(); })
      .catch(function (x) { m.textContent = x && x.status === 429 ? M.many : M.err; m.className = 'formmsg err'; b.disabled = false; });
  });
})();
</script>
<?php
get_footer();
