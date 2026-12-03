# AdaCasa broşürü: brosur.html (Türkçe) stilini kullanarak İngilizce, Rusça ve Arapça sürümleri üretir.
# Kullanım: python3 yap.py  → brosur-en.html, brosur-ru.html, brosur-ar.html
import re, html

SRC = open('brosur.html', encoding='utf-8').read()
HEAD = SRC.split('</style></head><body>')[0]
SCRIPT = '''<script>
if(location.search.includes('kilavuz')){document.body.classList.add('kil');
 const rtl=document.documentElement.dir==='rtl';
 [['dis',rtl?[103,203]:[100,200]],['ic',rtl?[100,200]:[103,203]]].forEach(([c,xs])=>{const s=document.querySelector('.'+c);
  xs.forEach(x=>{const d=document.createElement('div');d.className='k';d.style.left=x+'mm';s.appendChild(d)});
  const t=document.createElement('div');t.className='t';s.appendChild(t)})}
</script>
</body></html>'''

AR_CSS = '''
/* Arapça: sağdan sola. Broşür soldan açılır, bu yüzden paneller aynalanır.
   Dış yüz: [ön kapak 100] [arka 100] [içe katlanan 97]   İç yüz: [içe katlanan 97] [iç 2] [iç 1] */
:root{--d:"Noto Naskh Arabic","Cormorant Garamond",serif;--b:"Noto Sans Arabic",Inter,sans-serif}
body{line-height:1.6}
h2 em,.p1 h1 em{font-style:normal}
.ust,.adim .yer,.kart small,.neden .et,.marka small{letter-spacing:0}
.ust{font-size:7.6pt}.adim .yer{font-size:7pt}.neden .et{font-size:6.6pt}
h2{font-size:19pt;line-height:1.25}.p1 h1{font-size:25pt;line-height:1.35}
h3{font-size:11.5pt;line-height:1.35}.neden h3{font-size:11pt}.oz h3{font-size:10.5pt}
.marka{direction:ltr;justify-content:flex-end}
.marka b{font-family:"Cormorant Garamond",serif}
.dis .p1{left:0;padding-left:11mm;padding-right:8mm}
.dis .p6{left:103mm}
.dis .p5{left:203mm;padding-left:8mm;padding-right:11mm}
.ic .p2{left:200mm;padding-left:8mm;padding-right:11mm}
.ic .p3{left:100mm;border-left:0;border-right:.2mm solid var(--line)}
.ic .p4{left:0;padding-left:11mm;padding-right:8mm}
.rozet{left:11mm;right:8mm}
.oz{border-left:0;border-right:.6mm solid var(--gold);padding:.4mm 3mm .4mm 0}
.p4 .oz{border-right-color:var(--blue)}
.mik{margin-right:0;margin-left:1mm}
.ltr{direction:ltr;unicode-bidi:isolate;display:inline-block}
'''
RU_CSS = '''
.p1 h1{font-size:28pt}
h2{font-size:19pt}
.neden .et{font-size:5.3pt}
.oz p,.neden p{font-size:7.6pt}
.adim p{font-size:7.8pt}
'''
EN_CSS = ''
FONTS_AR = '<link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">\n'

BODY = '''
<!-- ============ OUTSIDE ============ -->
<div class="sayfa dis">
 <div class="p p5">
  <div class="ust">{f_ust}</div>
  <h2>{f_h2}</h2>
  <p class="giris">{f_giris}</p>
  <div class="liste">{nedenler}</div>
 </div>

 <div class="p p6">
  <div class="marka"><img src="isaret.svg" alt=""><span><b>ada<em>ca</em>sa</b><small>{marka_alt}</small></span></div>
  <h2 style="margin-top:9mm">{b_h2}</h2>
  <p class="giris">{b_giris}</p>
  <ol class="baslat">{adimlar}</ol>
  <div class="kart">
   <div><small>{iletisim}</small><div class="ad">Umut Demir Özdemir</div><div class="rol">{rol}</div>
    <p><span>WhatsApp</span> <span class="ltr" style="color:inherit">+90 548 857 01 07</span></p>
    <p><span class="ltr" style="color:inherit">bilgi@adacasa.com</span><br><span class="ltr" style="color:inherit">adacasa.com</span></p></div>
   <div class="qr"><img src="qr-whatsapp-{lang}.svg" alt=""><span>{qr}</span></div>
  </div>
  <p class="dipnot">{dipnot}</p>
 </div>

 <div class="p p1">
  <div class="marka"><img src="isaret-beyaz.svg" alt=""><span><b>ada<em>ca</em>sa</b><small>{marka_alt}</small></span></div>
  <div class="ust">{c_ust}</div>
  <h1>{c_h1}</h1>
  <p class="lead">{c_lead}</p>
  <div class="akis">{akis}</div>
  <div class="rozet"><div class="ucret">{ucret}<small>{ucret_alt}</small></div><div class="web ltr">adacasa.com</div></div>
 </div>
</div>

<!-- ============ INSIDE ============ -->
<div class="sayfa ic">
 <div class="p p2">
  <div class="ust">{p2_ust}</div>
  <h2>{p2_h2}</h2>
  {kilavuz}
  <div class="tg">
   <div class="b ben">{t_foto}</div>
   <div class="b ben"><span class="mik"></span>{t_ses}</div>
   <div class="b bot">{t_anladim}</div>
   <div class="b bot">{t_onizleme}
    <div class="dg"><span>{t_yayinla}</span><span>{t_duzelt}</span></div></div>
   <div class="b ben"><span class="mik"></span>{t_fiyat}</div>
   <div class="b bot"><b>{t_yayinda}</b></div>
  </div>
  <p class="not">{p2_not}</p>
 </div>

 <div class="p p3">
  <div class="ust">{p3_ust}</div>
  <h2>{p3_h2}</h2>
  <div class="ozl">{p3_ozl}</div>
 </div>

 <div class="p p4">
  <div class="ust">{p4_ust}</div>
  <h2>{p4_h2}</h2>
  <div class="ozl">{p4_ozl}</div>
  <div class="paket">
   <div class="pk u"><h3>{ucretsiz_h}</h3>{ucretsiz}</div>
   <div class="pk l"><h3>{paketli_h}</h3>{paketli}</div>
  </div>
 </div>
</div>
'''

def build(lang, T, css, fonts='', rtl=False):
    d = dict(T)
    d['lang'] = lang
    d['nedenler'] = ''.join(f'\n   <div class="neden"><div class="et">{e}</div><div><h3>{h}</h3><p>{p}</p></div></div>' for e, h, p in T['nedenler'])
    d['adimlar'] = ''.join(f'\n   <li><span>{a}</span></li>' for a in T['adimlar'])
    d['akis'] = '\n   <i>↓</i>\n'.join(f'   <div><b>{b}</b><span>{s}</span></div>' for b, s in T['akis'])
    d['kilavuz'] = ''.join(f'\n  <div class="adim"><div class="no">{i}</div><div><div class="yer">{y}</div><h3>{h}</h3><p>{p}</p></div></div>' for i, (y, h, p) in enumerate(T['kilavuz'], 1))
    for k in ('p3_ozl', 'p4_ozl'):
        d[k] = ''.join(f'\n   <div class="oz"><h3>{h}</h3><p>{p}</p></div>' for h, p in T[k])
    body = BODY
    for k, v in d.items():
        if isinstance(v, str):
            body = body.replace('{' + k + '}', v)
    left = re.findall(r'\{[a-z0-9_]+\}', body)
    assert not left, left
    head = HEAD.replace('<html lang="tr">', f'<html lang="{lang}"' + (' dir="rtl"' if rtl else '') + '>')
    head = head.replace('<title>AdaCasa Broşür</title>', f'<title>{T["title"]}</title>')
    head = head.replace('<link href="https://fonts.googleapis.com', fonts + '<link href="https://fonts.googleapis.com', 1)
    out = head + css + '</style></head><body>\n' + body + SCRIPT
    open(f'brosur-{lang}.html', 'w', encoding='utf-8').write(out)

EN = {
 'title': 'AdaCasa Brochure',
 'marka_alt': 'PROPERTY LISTING PLATFORM',
 'f_ust': 'At a glance', 'f_h2': 'Why <em>AdaCasa?</em>',
 'f_giris': 'Entering the same listing on many sites, answering foreign buyers in their own language, following up every enquiry. We built AdaCasa to do this work for you.',
 'nedenler': [
  ('FREE', 'Listing is free', 'No listing limit, no listing fee. Only the optional automation packages are paid.'),
  ('5 LANGS', 'TR · EN · RU · DE · AR', 'Your listing is published in five languages, each at its own address. AI does the translation.'),
  ('TELEGRAM', 'Send photos, just talk', 'Send the photos, type the details or describe them in a voice message; the listing is ready in five languages.'),
  ('NEW CLIENTS', 'Property requests come to you', 'When a buyer can’t find a match, their request goes instantly to every registered office. The fastest reply wins.'),
  ('FOLLOW-UP', 'Never miss a client', 'Enquiries reach your phone, Telegram and e-mail, with notes, status and reminder notifications.'),
  ('TRUST', 'Verified, up-to-date listings', 'A “Verified listing” badge backed by documents, and a monthly “still for sale?” check.'),
 ],
 'b_h2': 'Get started <em>today</em>',
 'b_giris': 'Your first listing goes live in about 10 minutes. After that, it takes a few minutes from Telegram.',
 'adimlar': [
  '<b>adacasa.com</b> → Register → choose your account type (agency, developer, consultant, owner).',
  '<b>My account → Connect Telegram</b> → tap Start in the chat.',
  '<b>Send the photos</b> of your first listing; type the details or say them in a voice message.',
  '<b>My account → Enquiries</b> → Get reminders on this device.',
 ],
 'iletisim': 'Contact', 'rol': 'AdaCasa · Founder', 'qr': 'Scan to message us<br>on WhatsApp',
 'dipnot': 'December 2026. Screen names follow the site’s English interface. The cost calculator and title deed information are general guidance; refer your buyers to an independent lawyer.',
 'c_ust': 'For estate agents, developers and consultants',
 'c_h1': 'List it once.<br><em>Live everywhere, in five languages.</em>',
 'c_lead': 'The North Cyprus property listing site, published in five languages. Send your listing on Telegram as text or a voice message; the system does the rest.',
 'akis': [('Telegram or your panel', 'text · voice · photos'), ('AdaCasa', 'TR · EN · RU · DE · AR'), ('Other sites, social media', 'Facebook · Instagram')],
 'ucret': 'Listing is free', 'ucret_alt': 'Unlimited listings, no listing fee',
 'p2_ust': 'User guide', 'p2_h2': 'Your first listing, <em>step by step</em>',
 'kilavuz': [
  ('Website → Register', 'Sign up', 'Choose your account type: estate agency, developer, independent consultant or property owner. You can also sign up with Google or Facebook.'),
  ('My account → Profile &amp; showcase', 'Set up your showcase page', 'Logo, address, licence number and social accounts. Put your showcase page address on your business card.'),
  ('My account → Telegram', 'List from Telegram', '<b>Connect Telegram</b> → Start. Send the photos and type the details as you would on WhatsApp, or say them. If something is missing, the bot asks.'),
 ],
 't_foto': '4 photos', 't_ses': 'Voice message · 0:12',
 't_anladim': '<b>What I understood:</b> “Alsancak, 2+1 for sale, 95 m², sea view, shared pool. £145,000, Turkish title deed, VAT paid.”',
 't_onizleme': '<b>Preview · #11024</b><br>Alsancak sea-view 2+1 apartment<br>£145,000 · 95 m² · 2+1 · TR / EN / RU / DE / AR',
 't_yayinla': 'Publish', 't_duzelt': 'Edit', 't_fiyat': '“make the price 139k”', 't_yayinda': 'Your listing is live.',
 'p2_not': 'Sales, long-term and holiday rentals; homes, land and commercial. The bot’s buttons are in Turkish for now; you can write or speak in English.',
 'p3_ust': 'Management &amp; follow-up', 'p3_h2': 'Your listings, <em>always up to date</em>',
 'p3_ozl': [
  ('Update in one sentence', 'On Telegram, <b>/ilanlarim</b> (my listings): “price £175,000”, “furnished, parking too”. The text updates in all five languages; Sold / Rented in one tap.'),
  ('Virtual staging for empty rooms', 'A furnished view of an empty room is prepared and shown to you first. The original photo stays; the image is labelled “Virtually staged (illustrative)”.'),
  ('Verified listing badge', 'Send a copy of the title deed or the owner’s authorisation; once approved, the badge appears. The document is never published and is deleted after review.'),
  ('A check every 30 days', '“Is #11024 still for sale?” Yes · Sold · Remove. With no answer within 7 days the listing comes down; “Yes” brings it back.'),
  ('Client follow-up and reminders', 'Messages, WhatsApp and video viewing requests in one list. Status, notes and reminders 1 day, 1 hour and 5 minutes before, on your phone.'),
  ('Property requests', 'A buyer who finds no match leaves a request; their name, phone and wishes go to all registered offices at once. Be the first to call.'),
  ('Export to other sites, and your team', 'The Listing Exporter fills in the forms and stops at “Publish”: the final decision is yours. Invite your consultants; listings stay in the office portfolio.'),
 ],
 'p4_ust': 'What buyers see', 'p4_h2': 'Listings that <em>bring more business</em>',
 'p4_ozl': [
  ('Their language, their currency', 'Pound, euro, dollar, Turkish lira. The lira price follows the market rate.'),
  ('Total cost calculator', 'Title deed fee, VAT, stamp duty, lawyer, transformer; move-in costs for rentals.'),
  ('Price drops and saved searches', 'When you cut a price or add a new listing, interested buyers get a notification.'),
  ('Smart search and assistant', '“Near the sea in Kyrenia, 2+1 with garden, to rent”: it understands all five languages. The site assistant answers 24/7.'),
  ('Video viewings and 360° tours', 'Buyers abroad choose a day and time and request a video viewing.'),
  ('Visible on Google', 'Every listing has its own page in five languages; area guides bring buyers to your listings.'),
 ],
 'ucretsiz_h': 'Free', 'ucretsiz': 'Unlimited listings · translation into five languages · text and voice listings on Telegram · property requests · virtual staging · verified badge · client follow-up · video viewings · 360° · office team.',
 'paketli_h': 'Packages', 'paketli': 'Export to other listing sites · automatic Facebook and Instagram posts · showcase options. Let’s discuss the terms in person.',
}

RU = {
 'title': 'Брошюра AdaCasa',
 'marka_alt': 'ОБЪЯВЛЕНИЯ О НЕДВИЖИМОСТИ',
 'f_ust': 'Коротко', 'f_h2': 'Почему <em>AdaCasa?</em>',
 'f_giris': 'Вводить одно объявление на многих сайтах, отвечать иностранным покупателям на их языке, не терять ни одного клиента. AdaCasa создан, чтобы делать эту работу за вас.',
 'nedenler': [
  ('БЕСПЛАТНО', 'Размещение бесплатно', 'Без лимита объявлений и платы за размещение. Платные только дополнительные пакеты автоматизации.'),
  ('5 ЯЗЫКОВ', 'TR · EN · RU · DE · AR', 'Объявление публикуется на пяти языках, у каждого свой адрес. Переводит искусственный интеллект.'),
  ('TELEGRAM', 'Пришлите фото и расскажите', 'Отправьте фото, напишите детали или надиктуйте голосом — объявление готово на пяти языках.'),
  ('КЛИЕНТЫ', 'Заявки приходят к вам', 'Если покупатель не нашёл вариант, его заявка сразу уходит всем зарегистрированным агентствам. Выигрывает тот, кто ответит первым.'),
  ('КОНТРОЛЬ', 'Не упустите ни одного клиента', 'Заявки приходят на телефон, в Telegram и на e-mail; заметки, статус и напоминания.'),
  ('ДОВЕРИЕ', 'Проверенные и актуальные', 'Значок «Проверенное объявление» по документам и ежемесячный вопрос «ещё продаётся?».'),
 ],
 'b_h2': 'Начните <em>сегодня</em>',
 'b_giris': 'Первое объявление публикуется примерно за 10 минут. Следующие — за пару минут из Telegram.',
 'adimlar': [
  '<b>adacasa.com</b> → Зарегистрироваться → выберите тип аккаунта (агентство, застройщик, консультант, владелец).',
  '<b>Кабинет → Подключить Telegram</b> → нажмите «Старт» в чате.',
  '<b>Отправьте фото</b> первого объявления; напишите детали или надиктуйте голосом.',
  '<b>Кабинет → Заявки</b> → Напоминания на это устройство.',
 ],
 'iletisim': 'Контакты', 'rol': 'AdaCasa · Основатель', 'qr': 'Сканируйте и напишите<br>в WhatsApp',
 'dipnot': 'Декабрь 2026. Названия разделов даны по русской версии сайта. Калькулятор расходов и сведения о документах на собственность носят общий характер; направляйте покупателей к независимому юристу.',
 'c_ust': 'Для агентств недвижимости, застройщиков и консультантов',
 'c_h1': 'Разместите один раз.<br><em>Везде и на пяти языках.</em>',
 'c_lead': 'Сайт объявлений о недвижимости Северного Кипра на пяти языках. Отправьте объявление текстом или голосовым сообщением в Telegram — остальное сделает система.',
 'akis': [('Telegram или кабинет', 'текст · голос · фото'), ('AdaCasa', 'TR · EN · RU · DE · AR'), ('Другие сайты, соцсети', 'Facebook · Instagram')],
 'ucret': 'Размещение бесплатно', 'ucret_alt': 'Без лимита и платы за объявление',
 'p2_ust': 'Инструкция', 'p2_h2': 'Первое объявление <em>шаг за шагом</em>',
 'kilavuz': [
  ('Сайт → Зарегистрироваться', 'Регистрация', 'Выберите тип аккаунта: агентство недвижимости, застройщик, независимый консультант или владелец. Можно войти через Google или Facebook.'),
  ('Кабинет → Профиль и витрина', 'Оформите витрину', 'Логотип, адрес, номер лицензии и соцсети. Адрес своей витрины укажите на визитке.'),
  ('Кабинет → Telegram', 'Объявление из Telegram', '<b>Подключить Telegram</b> → «Старт». Пришлите фото и напишите детали, как в WhatsApp, или скажите голосом. Если чего-то не хватает, бот спросит.'),
 ],
 't_foto': '4 фото', 't_ses': 'Голосовое · 0:12',
 't_anladim': '<b>Я понял:</b> «Алсанджак, продажа, 2+1, 95 м², вид на море, общий бассейн. £145 000, турецкий кочан, НДС оплачен».',
 't_onizleme': '<b>Предпросмотр · #11024</b><br>Алсанджак, 2+1 с видом на море<br>£145 000 · 95 м² · 2+1 · TR / EN / RU / DE / AR',
 't_yayinla': 'Опубликовать', 't_duzelt': 'Исправить', 't_fiyat': '«поменяй цену на 139 тысяч»', 't_yayinda': 'Объявление опубликовано.',
 'p2_not': 'Продажа, долгосрочная и посуточная аренда; жильё, земля и коммерция. Кнопки бота пока на турецком; писать и говорить можно по-русски.',
 'p3_ust': 'Управление и клиенты', 'p3_h2': 'Объявления <em>всегда актуальны</em>',
 'p3_ozl': [
  ('Правка одной фразой', 'В Telegram <b>/ilanlarim</b> (мои объявления): «цена 175 000 фунтов», «с мебелью, есть парковка». Текст обновляется на всех пяти языках; «Продано / Сдано» — одним нажатием.'),
  ('Виртуальная мебель', 'Для фото пустой комнаты готовится вариант с мебелью и сначала показывается вам. Оригинал остаётся; на изображении пометка «Виртуальная расстановка мебели».'),
  ('Значок «Проверенное объявление»', 'Пришлите копию кочана или доверенность владельца; после проверки появится значок. Документ не публикуется и удаляется после решения.'),
  ('Проверка раз в 30 дней', '«#11024 ещё продаётся?» Да · Продано · Снять. Без ответа 7 дней объявление снимается; «Да» возвращает его.'),
  ('Клиенты и напоминания', 'Сообщения, WhatsApp и заявки на видеопросмотр в одном списке. Статус, заметки и напоминания за 1 день, 1 час и 5 минут на телефон.'),
  ('Заявки покупателей', 'Покупатель, не нашедший вариант, оставляет заявку; имя, телефон и пожелания сразу уходят всем агентствам. Позвоните первым.'),
  ('Выгрузка на другие сайты и команда', 'Расширение заполняет формы и останавливается на «Опубликовать»: решение за вами. Пригласите консультантов; объявления остаются в портфеле агентства.'),
 ],
 'p4_ust': 'Что видит покупатель', 'p4_h2': 'Объявления, которые <em>приносят больше</em>',
 'p4_ozl': [
  ('Свой язык, своя валюта', 'Фунты, евро, доллары, лиры. Цена в лирах идёт по рыночному курсу.'),
  ('Калькулятор расходов', 'Пошлина за переоформление, НДС, гербовый сбор, юрист, трансформатор; для аренды — расходы на въезд.'),
  ('Снижение цены и сохранённые поиски', 'Когда вы снижаете цену или добавляете объявление, заинтересованные покупатели получают уведомление.'),
  ('Умный поиск и ассистент', '«Кирения, у моря, 2+1 с садом, аренда» — понимает все пять языков. Ассистент сайта отвечает 24/7.'),
  ('Видеопросмотр и туры 360°', 'Покупатель из-за рубежа выбирает день и время видеопросмотра.'),
  ('Видимость в Google', 'У каждого объявления своя страница на пяти языках; гиды по районам приводят покупателей.'),
 ],
 'ucretsiz_h': 'Бесплатно', 'ucretsiz': 'Без лимита объявлений · перевод на пять языков · объявления текстом и голосом в Telegram · заявки покупателей · виртуальная мебель · значок проверки · работа с клиентами · видеопросмотры · 360° · команда агентства.',
 'paketli_h': 'Пакеты', 'paketli': 'Выгрузка на другие сайты объявлений · автопубликация в Facebook и Instagram · варианты продвижения. Условия обсудим при встрече.',
}

AR = {
 'title': 'كتيّب AdaCasa',
 'marka_alt': 'منصة إعلانات عقارية',
 'f_ust': 'لمحة سريعة', 'f_h2': 'لماذا <em><span class="ltr">AdaCasa</span>؟</em>',
 'f_giris': 'إدخال الإعلان نفسه في مواقع كثيرة، والرد على المشترين الأجانب بلغتهم، ومتابعة كل عميل. أنشأنا <span class="ltr">AdaCasa</span> ليقوم بهذه المهام عنك.',
 'nedenler': [
  ('مجاني', 'نشر الإعلانات مجاني', 'لا حدّ لعدد الإعلانات ولا رسوم نشر. المدفوع فقط باقات الأتمتة الاختيارية.'),
  ('5 لغات', '<span class="ltr">TR · EN · RU · DE · AR</span>', 'يُنشر إعلانك بخمس لغات، لكل لغة عنوانها الخاص. الترجمة بالذكاء الاصطناعي.'),
  ('تيليجرام', 'أرسل الصور وتحدّث', 'أرسل الصور واكتب التفاصيل أو اشرحها برسالة صوتية، فيصبح الإعلان جاهزًا بخمس لغات.'),
  ('عملاء جدد', 'طلبات العقار تصلك', 'حين لا يجد المشتري ما يبحث عنه، يصل طلبه فورًا إلى جميع المكاتب المسجّلة. الأسرع ردًا يفوز.'),
  ('المتابعة', 'لا تفوّت أي عميل', 'تصلك الطلبات على هاتفك وتيليجرام وبريدك، مع ملاحظات وحالة وتنبيهات تذكير.'),
  ('الثقة', 'إعلانات موثّقة ومحدّثة', 'شارة «إعلان موثّق» بالمستندات، وسؤال شهري: «هل ما زال للبيع؟».'),
 ],
 'b_h2': 'ابدأ <em>اليوم</em>',
 'b_giris': 'يُنشر إعلانك الأول في نحو 10 دقائق، والإعلانات التالية في دقائق قليلة من تيليجرام.',
 'adimlar': [
  '<b class="ltr">adacasa.com</b> ← التسجيل ← اختر نوع الحساب (مكتب، شركة إنشاءات، مستشار، مالك).',
  '<b>حسابي ← ربط تيليجرام</b> ← اضغط «ابدأ» في المحادثة.',
  '<b>أرسل صور</b> إعلانك الأول، واكتب التفاصيل أو قلها برسالة صوتية.',
  '<b>حسابي ← الطلبات</b> ← تفعيل التذكيرات على هذا الجهاز.',
 ],
 'iletisim': 'للتواصل', 'rol': '<span class="ltr">AdaCasa</span> · المؤسس', 'qr': 'امسح الرمز وراسلنا<br>على واتساب',
 'dipnot': 'ديسمبر 2026. قد تختلف أسماء الشاشات قليلًا في الواجهة العربية. حاسبة التكاليف ومعلومات سندات الملكية للإرشاد العام فقط؛ يُرجى توجيه المشترين إلى محامٍ مستقل.',
 'c_ust': 'لمكاتب العقارات وشركات الإنشاءات والمستشارين',
 'c_h1': 'أدخل إعلانك مرة واحدة.<br><em>ويُنشر في كل مكان بخمس لغات.</em>',
 'c_lead': 'موقع إعلانات عقارية لشمال قبرص يُنشر بخمس لغات. أرسل إعلانك نصًا أو برسالة صوتية عبر تيليجرام، والنظام يتكفّل بالباقي.',
 'akis': [('تيليجرام أو لوحة التحكم', 'نص · صوت · صور'), ('<span class="ltr">AdaCasa</span>', '<span class="ltr">TR · EN · RU · DE · AR</span>'), ('مواقع أخرى ووسائل التواصل', '<span class="ltr">Facebook · Instagram</span>')],
 'ucret': 'نشر الإعلانات مجاني', 'ucret_alt': 'إعلانات بلا حدود وبلا رسوم نشر',
 'p2_ust': 'دليل الاستخدام', 'p2_h2': 'إعلانك الأول <em>خطوة بخطوة</em>',
 'kilavuz': [
  ('الموقع ← التسجيل', 'أنشئ حسابك', 'اختر نوع الحساب: مكتب عقارات، شركة إنشاءات، مستشار مستقل أو مالك عقار. يمكنك التسجيل أيضًا عبر <span class="ltr">Google</span> أو <span class="ltr">Facebook</span>.'),
  ('حسابي ← الملف والواجهة', 'جهّز صفحة واجهتك', 'الشعار والعنوان ورقم الترخيص وحساباتك على وسائل التواصل. ضع رابط صفحة واجهتك على بطاقة عملك.'),
  ('حسابي ← تيليجرام', 'أعلن من تيليجرام', '<b>ربط تيليجرام</b> ← ابدأ. أرسل الصور واكتب التفاصيل كما في واتساب أو قلها بصوتك. إذا نقصت معلومة يسألك البوت.'),
 ],
 't_foto': '4 صور', 't_ses': 'رسالة صوتية · 0:12',
 't_anladim': '<b>ما فهمته:</b> «ألسانجاك، شقة 2+1 للبيع، 95 م²، إطلالة بحرية، مسبح مشترك. 145,000 جنيه إسترليني، سند ملكية تركي، الضريبة مدفوعة».',
 't_onizleme': '<b>معاينة · <span class="ltr">#11024</span></b><br>شقة 2+1 بإطلالة بحرية في ألسانجاك<br><span class="ltr">£145,000 · 95 m² · 2+1 · TR / EN / RU / DE / AR</span>',
 't_yayinla': 'نشر', 't_duzelt': 'تعديل', 't_fiyat': '«اجعل السعر 139 ألفًا»', 't_yayinda': 'إعلانك منشور الآن.',
 'p2_not': 'بيع وإيجار طويل ويومي؛ سكني وأراضٍ وتجاري. أزرار البوت بالتركية حاليًا، ويمكنك الكتابة أو التحدث بالعربية.',
 'p3_ust': 'الإدارة والمتابعة', 'p3_h2': 'إعلاناتك <em>محدّثة دائمًا</em>',
 'p3_ozl': [
  ('التعديل بجملة واحدة', 'في تيليجرام اكتب <b>&#x2066;/ilanlarim&#x2069;</b> (إعلاناتي): «السعر 175,000 إسترليني»، «مفروشة ومعها موقف سيارات». يتحدّث النص بخمس لغات معًا، و«بيع / أُجّر» بلمسة واحدة.'),
  ('أثاث افتراضي للغرف الفارغة', 'تُجهَّز صورة مفروشة للغرفة الفارغة وتُعرض عليك أولًا. تبقى الصورة الأصلية، وتحمل الصورة الجديدة عبارة «أثاث افتراضي للتوضيح».'),
  ('شارة الإعلان الموثّق', 'أرسل نسخة من سند الملكية أو تفويض المالك، وبعد الموافقة تظهر الشارة. لا يُنشر المستند ويُحذف بعد القرار.'),
  ('تأكيد كل 30 يومًا', '«هل ما زال <span class="ltr">#11024</span> للبيع؟» نعم · بيع · إزالة. إن لم يصل رد خلال 7 أيام يُوقف الإعلان، و«نعم» تعيده.'),
  ('متابعة العملاء والتذكير', 'الرسائل وواتساب وطلبات الجولات المرئية في قائمة واحدة. الحالة والملاحظات وتذكيرات على هاتفك قبل يوم وساعة و5 دقائق.'),
  ('طلبات العقار', 'المشتري الذي لم يجد ما يريد يترك طلبًا، فيصل اسمه وهاتفه وما يبحث عنه إلى جميع المكاتب معًا. كن أول من يتصل.'),
  ('النقل إلى مواقع أخرى وفريقك', 'أداة نقل الإعلانات تملأ النماذج وتتوقف عند «نشر»: القرار الأخير لك. ادعُ مستشاريك، وتبقى الإعلانات ضمن محفظة المكتب.'),
 ],
 'p4_ust': 'ما يراه المشتري', 'p4_h2': 'إعلانات <em>تجلب عملًا أكثر</em>',
 'p4_ozl': [
  ('لغته وعملته', 'إسترليني، يورو، دولار، ليرة تركية. سعر الليرة يتبع سعر السوق.'),
  ('حاسبة التكلفة الكاملة', 'رسوم نقل الملكية، الضريبة، الطوابع، المحامي، المحوّل الكهربائي؛ وتكاليف الانتقال في الإيجار.'),
  ('انخفاض السعر والبحث المحفوظ', 'عند خفض السعر أو إضافة إعلان جديد يصل تنبيه إلى المشترين المهتمين.'),
  ('بحث ذكي ومساعد', '«قرب البحر في كيرينيا، 2+1 مع حديقة، للإيجار» — يفهم اللغات الخمس. ومساعد الموقع يجيب على مدار الساعة.'),
  ('جولة مرئية و360°', 'المشتري في الخارج يختار اليوم والوقت ويطلب جولة بالفيديو.'),
  ('الظهور في <span class="ltr">Google</span>', 'لكل إعلان صفحة بخمس لغات، وأدلة المناطق تجلب المشترين إلى إعلاناتك.'),
 ],
 'ucretsiz_h': 'مجاني', 'ucretsiz': 'إعلانات بلا حدود · ترجمة إلى خمس لغات · إعلانات نصية وصوتية عبر تيليجرام · طلبات العقار · أثاث افتراضي · شارة التوثيق · متابعة العملاء · جولات مرئية · 360° · فريق المكتب.',
 'paketli_h': 'الباقات', 'paketli': 'النقل إلى مواقع إعلانات أخرى · نشر تلقائي على <span class="ltr">Facebook</span> و<span class="ltr">Instagram</span> · خيارات الإبراز. نناقش الشروط في لقاء.',
}

build('en', EN, EN_CSS)
build('ru', RU, RU_CSS)
build('ar', AR, AR_CSS, FONTS_AR, rtl=True)
print('ok')
