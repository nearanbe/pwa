#!/usr/bin/env python3
"""7.5 -> 7.6 (24.12.2026): kurucu kuralı, ev sahibi ilanları, logo alt yazısı, tek sayfa form, takas/tarih; yabancı dillerde eksik bölümler.
Bir kez çalışır (sonra `node ciz.js`). Her değişiklik tam bir kez eşleşmek zorunda."""
import re
L=['tr','en','ru','de','ar']
def ad(k,l): return k+('' if l=='tr' else '-'+l)+'.html'
class D:
    def __init__(s,k,l): s.f=ad(k,l); s.t=open(s.f).read()
    def r(s,a,b,n=1):
        c=s.t.count(a)
        if c!=n: raise SystemExit(f'{s.f}: {c}x bulundu (beklenen {n}): {a[:90]}')
        s.t=s.t.replace(a,b)
    def x(s,p,b,n=1):
        s.t,c=re.subn(p,lambda m:b,s.t,flags=re.S)
        if c!=n: raise SystemExit(f'{s.f}: {c}x desen (beklenen {n}): {p[:90]}')
    def yaz(s): open(s.f,'w').write(s.t)
P=lambda x:f'<span class="ltr">{x}</span>'
LOGO=dict(tr='EMLAK · İLAN · YÖNETİM',en='LISTINGS · MANAGEMENT',ru='ЖИЛЬЁ · УПРАВЛЕНИЕ',de='INSERATE · VERWALTUNG',ar='عقارات · إعلانات · إدارة')
SUR=dict(tr=('Sürüm ',),en=('Version ',),ru=('Версия ',),de=('Version ',),ar=('الإصدار ',))

# ---------- Emlakçı rehberi ----------
ucuncu=dict(
 tr='<b>£19/ay’dan</b>Basic’te aynı anda 10 ilan, Standart’ta (£39) sınırsız. İlk 100 danışmana ve ilk 100 firmaya 12 ay ücretsiz.',
 en='<b>From £19/month</b>10 listings at a time on Basic, unlimited on Standard (£39). 12 months free for the first 100 agents and first 100 firms.',
 ru='<b>от £19/мес</b>10 объявлений одновременно в Basic, безлимит в «Стандарте» (£39). Первым 100 агентам и первым 100 компаниям — 12 месяцев бесплатно.',
 de='<b>ab £19/Monat</b>10 Inserate gleichzeitig mit Basic, unbegrenzt mit Standard (£39). 12 Monate gratis für die ersten 100 Makler und die ersten 100 Firmen.',
 ar=f'<b>ابتداءً من {P("£19")} شهريًا</b>10 إعلانات في وقت واحد في Basic، وغير محدودة في Standard ({P("£39")}). 12 شهرًا مجانًا لأول 100 وكيل وأول 100 شركة.')
kur=dict(
 tr=('🏅 İlk 100 danışman kurucu üye, ilk 100 firmaya da Premium 12 ay ücretsiz','Emlak danışmanı olarak kaydolan ilk 100 üye 🏅 kurucu üye olur. Onlar ve ilk 100 emlak ofisi ile inşaat firması; sınırsız ilan + CRM Pro müşteri takibi + diğer ilan sitelerine aktarım + Facebook ve Instagram paylaşımı içeren Premium paketi (aylık £59) 12 ay ücretsiz kullanır. Taahhüt yok, kart bilgisi istenmez; süre bitmeden 30 gün önce haber veririz. Lansman: sitedeki ilk 10 proje ile ilk 100 firmanın ve kurucu danışmanların ilk projesi 3 ay ücretsiz. Vitrin (öne çıkarma) seçenekleri dahil değildir.'),
 en=('🏅 First 100 agents become founding members; Premium free for 12 months for the first 100 firms too','The first 100 members registering as real estate agents become 🏅 founding members. They and the first 100 agencies and developers use the Premium package (£59 a month) free for 12 months: unlimited listings + CRM Pro client tracking + transfer to other listing portals + Facebook and Instagram posting. No commitment, no card required; we let you know 30 days before the period ends. Launch offer: the first 10 projects on the site, and the first project of each of the first 100 firms and of every founding agent, are free for 3 months. Featured placement options are not included.'),
 ru=('🏅 Первые 100 агентов — члены-основатели; первым 100 компаниям Премиум тоже бесплатно на 12 месяцев','Первые 100 участников, зарегистрировавшихся как агенты по недвижимости, становятся 🏅 членами-основателями. Они, а также первые 100 агентств и застройщиков пользуются пакетом «Премиум» (£59 в месяц) бесплатно 12 месяцев: безлимитные объявления + учёт клиентов CRM Pro + перенос на другие порталы объявлений + публикация в Facebook и Instagram. Без обязательств, карта не нужна; мы предупредим за 30 дней до окончания срока. Стартовое предложение: первые 10 проектов на сайте, а также первый проект каждой из первых 100 компаний и каждого агента-основателя — 3 месяца бесплатно. Платные варианты продвижения не входят.'),
 de=('🏅 Die ersten 100 Makler werden Gründungsmitglieder; Premium 12 Monate gratis auch für die ersten 100 Firmen','Die ersten 100 Mitglieder, die sich als Immobilienmakler registrieren, werden 🏅 Gründungsmitglieder. Sie und die ersten 100 Maklerbüros und Bauträger nutzen das Premium-Paket (£59 im Monat) 12 Monate kostenlos: unbegrenzte Inserate + CRM Pro Kundenverwaltung + Übertragung auf andere Immobilienportale + Beiträge auf Facebook und Instagram. Keine Bindung, keine Karte nötig; 30 Tage vor Ablauf informieren wir Sie. Startangebot: Die ersten 10 Projekte auf der Website sowie das erste Projekt der ersten 100 Firmen und jedes Gründungsmaklers sind 3 Monate gratis. Optionen zur Hervorhebung sind nicht enthalten.'),
 ar=('🏅 أول 100 وكيل أعضاء مؤسسون، وباقة Premium مجانًا 12 شهرًا لأول 100 شركة أيضًا',f'أول 100 عضو يسجّلون كوكلاء عقاريين يصبحون 🏅 أعضاء مؤسسين. وهم وأول 100 مكتب عقاري وشركة إنشاءات يستخدمون باقة Premium ({P("£59")} شهريًا) مجانًا لمدة 12 شهرًا: إعلانات غير محدودة + متابعة العملاء عبر CRM Pro + النقل إلى مواقع الإعلانات الأخرى + النشر على فيسبوك وإنستغرام. لا التزام ولا حاجة لبطاقة؛ ونخبرك قبل انتهاء المدة بـ30 يومًا. عرض الإطلاق: أول 10 مشاريع على الموقع، والمشروع الأول لكل شركة من أول 100 شركة ولكل وكيل مؤسس، مجانًا لمدة 3 أشهر. خيارات الإبراز غير مشمولة.'))
dip=dict(
 tr='Ev sahibine 2 kiralık ilan 180 gün ücretsiz, satılık Tek İlan £10 · 12 aylık Premium kendiliğinden tanımlanır · çekim £30’dan.',
 en='Property owners: 2 rental listings free for 180 days, single sale listing £10 · the free 12-month Premium is applied automatically · photography from £30.',
 ru='Собственникам: 2 объявления об аренде бесплатно на 180 дней, одно объявление о продаже £10 · бесплатный Премиум на 12 месяцев подключается автоматически · фотосъёмка от £30.',
 de='Für Eigentümer: 2 Mietinserate 180 Tage gratis, einzelnes Verkaufsinserat £10 · das kostenlose 12-Monats-Premium wird automatisch aktiviert · Fotografie ab £30.',
 ar=f'لمالكي العقارات: إعلانان للإيجار مجانًا لمدة 180 يومًا، وإعلان البيع المنفرد {P("£10")} · تُطبَّق باقة Premium المجانية لمدة 12 شهرًا تلقائيًا · التصوير ابتداءً من {P("£30")}.')
basic=dict(
 en='<tr><td>Basic</td><td>10 listings at a time · translation into 5 languages · listing via Telegram · showcase page · MLS</td><td>£19/month<br><small>£190/year</small></td></tr>',
 ru='<tr><td>Basic</td><td>10 объявлений одновременно · перевод на 5 языков · публикация через Telegram · страница-витрина · MLS</td><td>£19/мес<br><small>£190/год</small></td></tr>',
 de='<tr><td>Basic</td><td>10 Inserate gleichzeitig · Übersetzung in 5 Sprachen · Inserieren per Telegram · Vitrinen-Seite · MLS</td><td>£19/Monat<br><small>£190/Jahr</small></td></tr>',
 ar=f'<tr><td>Basic</td><td>10 إعلانات في وقت واحد · ترجمة إلى 5 لغات · الإعلان عبر تيليجرام · صفحة واجهة · {P("MLS")}</td><td>{P("£19")} شهريًا<br><small>{P("£190")} سنويًا</small></td></tr>')
pmr=dict(
 en='<tr><td>Property Management</td><td>Rent, service charges, holiday lets, cleaning · first 5 properties free · 25 / 100 properties</td><td>£50 · £100/month<br><small>£500 · £1,000/year</small></td></tr>',
 ru='<tr><td>Управление недвижимостью</td><td>Аренда, айдат, посуточная сдача, уборка · первые 5 объектов бесплатно · 25 / 100 объектов</td><td>£50 · £100/мес<br><small>£500 · £1 000/год</small></td></tr>',
 de='<tr><td>Immobilien&shy;verwaltung</td><td>Miete, Hausgeld, Ferienvermietung, Reinigung · erste 5 Objekte gratis · 25 / 100 Objekte</td><td>£50 · £100/Monat<br><small>£500 · £1.000/Jahr</small></td></tr>',
 ar=f'<tr><td>إدارة العقارات</td><td>الإيجار، رسوم الخدمات، التأجير اليومي، التنظيف · أول 5 عقارات مجانًا · {P("25 / 100")} عقار</td><td>{P("£50 · £100")} شهريًا<br><small>{P("£500 · £1,000")} سنويًا</small></td></tr>')
giris=dict(en=('when a package ends your listings stay live.','when a package ends your listings stay live (Basic: 180 more days).'),
 ru=('ваши объявления остаются опубликованными.</p>\n  <table>','ваши объявления остаются опубликованными (Basic: ещё 180 дней).</p>\n  <table>'),
 de=('bleiben Ihre Inserate online.</p>\n  <table>','bleiben Ihre Inserate online (Basic: noch 180 Tage).</p>\n  <table>'),
 ar=('تبقى إعلاناتك منشورة.</p>\n  <table>','تبقى إعلاناتك منشورة (Basic: 180 يومًا إضافية).</p>\n  <table>'))
sahip=dict(
 tr='<li><b>Ev sahibi ve yatırımcı:</b> 2 kiralık ilan 180 gün ücretsiz, satılık için Tek İlan £10; kiradaki evler için <b>Mülk Yönetimi</b> (ilk 5 mülk ücretsiz).</li>',
 en='<li><b>Owners and investors:</b> 2 rental listings free for 180 days, a single sale listing £10; <b>Property Management</b> for let homes (first 5 properties free).</li>',
 ru='<li><b>Собственники и инвесторы:</b> 2 объявления об аренде бесплатно на 180 дней, одно объявление о продаже £10; для сданного жилья — <b>управление недвижимостью</b> (первые 5 объектов бесплатно).</li>',
 de='<li><b>Eigentümer und Investoren:</b> 2 Mietinserate 180 Tage gratis, einzelnes Verkaufsinserat £10; für vermietete Objekte <b>Immobilienverwaltung</b> (erste 5 Objekte gratis).</li>',
 ar=f'<li><b>المالكون والمستثمرون:</b> إعلانان للإيجار مجانًا لمدة 180 يومًا، وإعلان البيع المنفرد {P("£10")}؛ و<b>إدارة العقارات</b> للبيوت المؤجَّرة (أول 5 عقارات مجانًا).</li>')
pcden=dict(
 tr='Panelim → <b>🤖 İlan Asistanı</b>: yazarak ya da 🎤 konuşarak yeni ilan verin ya da ilanınızı değiştirin; aynı onay adımıyla. Form isteyene Panelim → İlanlarım: <b>tek sayfalık form</b> <span class="yeni">YENİ</span>, başlık ve fotoğraftan özelliklere hepsi bir ekranda; satılıkta “Takasa açık” da işaretlenir.',
 en='My account → <b>🤖 Listing Assistant</b>: type or 🎤 speak to add or change a listing, with the same approval step. Prefer a form? My account → My listings: a <b>single-page form</b> <span class="yeni">NEW</span> with everything from title and photos to features; for sales you can also tick “Open to part-exchange”.',
 ru='Кабинет → <b>🤖 Помощник</b>: напишите или 🎤 скажите, чтобы добавить или изменить объявление, с тем же подтверждением. Удобнее форма? Кабинет → Мои объявления: <b>форма на одной странице</b> <span class="yeni">НОВОЕ</span>, от заголовка и фото до характеристик; для продажи можно отметить «Возможен обмен».',
 de='Mein Konto → <b>🤖 Inserat-Assistent</b>: per Text oder 🎤 Sprache inserieren oder ändern, mit derselben Bestätigung. Lieber ein Formular? Mein Konto → Meine Inserate: <b>Formular auf einer Seite</b> <span class="yeni">NEU</span>, von Titel und Fotos bis zur Ausstattung; bei Verkauf auch „Tausch möglich“.',
 ar='حسابي ← <b>🤖 مساعد الإعلانات</b>: اكتب أو 🎤 تحدّث لإضافة إعلان أو تعديله، بخطوة الموافقة نفسها. تفضّل النموذج؟ حسابي ← إعلاناتي: <b>نموذج في صفحة واحدة</b> <span class="yeni">جديد</span> من العنوان والصور إلى المواصفات؛ وللبيع يمكنك تحديد «قابل للمقايضة».')
giris4=dict(
 en='Make changes with a single sentence from Telegram or the 🤖 Listing Assistant on the site. You see the change first; nothing is saved until you approve with ✅. The text is updated in all five languages together.',
 ru='Изменения вносятся одной фразой в Telegram или через 🤖 Помощника на сайте. Сначала вы видите изменение; пока вы не подтвердите ✅, ничего не сохраняется. Текст обновляется сразу на пяти языках.',
 de='Änderungen erledigen Sie mit einem einzigen Satz per Telegram oder mit dem 🤖 Inserat-Assistenten auf der Website. Sie sehen die Änderung zuerst; ohne Ihr ✅ wird nichts gespeichert. Der Text wird in allen fünf Sprachen gemeinsam aktualisiert.',
 ar='أجرِ التغييرات بجملة واحدة من تيليجرام أو عبر 🤖 مساعد الإعلانات على الموقع. يُعرض التغيير عليك أولًا؛ ولا يُحفظ شيء قبل موافقتك بـ✅. ويُحدَّث النص باللغات الخمس معًا.')
degis=dict(
 en='Write or say it with the listing number: “listing 11017, price is now 270,000 pounds”. The old and new values are shown (£266,000 → £270,000); ✅ saves it, ❌ leaves the listing as it was.',
 ru='Напишите или скажите с номером объявления: «объявление 11017, цена теперь 270 000 фунтов». Показываются старое и новое значение (£266 000 → £270 000); ✅ сохраняет, ❌ оставляет всё как было.',
 de='Mit Inseratsnummer schreiben oder sprechen: „Inserat 11017, Preis jetzt 270.000 Pfund“. Alter und neuer Wert werden gezeigt (£266.000 → £270.000); ✅ speichert, ❌ lässt das Inserat unverändert.',
 ar=f'اكتب أو قل التغيير مع رقم الإعلان: «الإعلان 11017 سعره الآن 270,000 جنيه». تُعرض القيمة القديمة والجديدة ({P("£266,000")} ← {P("£270,000")})؛ ✅ للحفظ، و❌ لإبقاء الإعلان كما هو.')
guven=dict(tr=('eğilimi, “✔ Doğrulanmış”','eğilimi, ilan tarihi, “Takasa açık” bilgisi, “✔ Doğrulanmış”'),
 en=('trend, “✔ Verified”','trend, listing date, “Open to part-exchange”, “✔ Verified”'),
 ru=('в районе, строки «✔ Проверено»','в районе, дата публикации, «Возможен обмен», строки «✔ Проверено»'),
 de=('der Gegend, Hinweise „✔ Verifiziert“','der Gegend, Inseratsdatum, „Tausch möglich“, Hinweise „✔ Verifiziert“'),
 ar=('في المنطقة، وعبارتا «✔ موثّق»','في المنطقة، تاريخ النشر، «قابل للمقايضة»، وعبارتا «✔ موثّق»'))
# "kurucu üyeye 12 ay ücretsiz" cümlecikleri
parca=dict(
 tr=[('Kurucu üyelerde Premium’un içinde, ek ücret yok.','Premium’un içindedir, ek ücret yok.',1),('kurucu üyeye 12 ay ücretsiz','ilk 100 danışman ve ilk 100 firmaya 12 ay ücretsiz',2),('ilk 10 proje ve kurucuların ilk projesi 3 ay ücretsiz','ilk 10 proje, ilk 100 firmanın ve kurucu danışmanların ilk projesi 3 ay ücretsiz',1),('bu yüzden ilk 100 ofise 12 ay ücretsiz','bu yüzden ilk 100 danışmana ve ilk 100 firmaya 12 ay ücretsiz',1)],
 en=[('For founding members it is included in Premium at no extra cost.','It is included in Premium at no extra cost.',1),('free for 12 months for founding members','free for 12 months for the first 100 agents and first 100 firms',1),('12 months free for founding members','12 months free for the first 100 agents and firms',1),('first 10 projects and founding members’ first project free for 3 months','first 10 projects, and the first project of the first 100 firms and founding agents, free for 3 months',1),('that is why the first 100 agencies get 12 months free','that is why the first 100 agents and the first 100 firms get 12 months free',1),('If you continue, Standard is £39/month','If you continue, Basic is £19/month, Standard £39/month',1),('Airbnb and Booking calendars (iCal) sync every hour','Calendars from other booking sites (iCal) sync every hour',1)],
 ru=[('Для членов-основателей он входит в Премиум без доплаты.','Он входит в Премиум без доплаты.',1),('для членов-основателей — 12 месяцев бесплатно','первым 100 агентам и 100 компаниям — 12 месяцев бесплатно',2),('первые 10 проектов и первый проект основателей — 3 месяца бесплатно','первые 10 проектов, а также первый проект первых 100 компаний и агентов-основателей — 3 месяца бесплатно',1),('поэтому первые 100 агентств получают','поэтому первые 100 агентов и первые 100 компаний получают',1),('Если продолжите — «Стандарт» £39/мес','Если продолжите — Basic £19/мес, «Стандарт» £39/мес',1)],
 de=[('Für Gründungsmitglieder ist es ohne Aufpreis in Premium enthalten.','Es ist ohne Aufpreis in Premium enthalten.',1),('für Gründungsmitglieder 12 Monate gratis','für die ersten 100 Makler und 100 Firmen 12 Monate gratis',2),('die ersten 10 Projekte und das erste Projekt von Gründungsmitgliedern 3 Monate kostenlos','die ersten 10 Projekte sowie das erste Projekt der ersten 100 Firmen und der Gründungsmakler 3 Monate kostenlos',1),('deshalb erhalten die ersten 100 Büros','deshalb erhalten die ersten 100 Makler und die ersten 100 Firmen',1),('Machen Sie weiter, kostet Standard £39/Monat','Machen Sie weiter, kostet Basic £19/Monat, Standard £39/Monat',1)],
 ar=[('وهو مشمول في Premium للأعضاء المؤسسين دون أي تكلفة إضافية.','وهو مشمول في Premium دون أي تكلفة إضافية.',1),('مجانًا لمدة 12 شهرًا للأعضاء المؤسسين','مجانًا لمدة 12 شهرًا لأول 100 وكيل وأول 100 شركة',2),('أول 10 مشاريع والمشروع الأول للمؤسسين مجانًا لمدة 3 أشهر','أول 10 مشاريع، والمشروع الأول لأول 100 شركة وللوكلاء المؤسسين، مجانًا لمدة 3 أشهر',1),('ولهذا يحصل أول 100 مكتب على','ولهذا يحصل أول 100 وكيل وأول 100 شركة على',1),('إذا استمررت فباقة Standard بـ',f'إذا استمررت فباقة Basic بـ{P("£19")} شهريًا أو Standard بـ',1)])
Y=dict(en='NEW',ru='НОВОЕ',de='NEU',ar='جديد')
KS='  <div class="kutu" style="margin-top:2.5mm;font-size:8.6pt;line-height:1.36;padding:2mm 3.5mm">'
mls=dict(
 en='<b>🤝 Agent-to-agent sharing (MLS)</b> <span class="yeni">NEW</span> Share your listing with other AdaCasa agencies and set the commission split up front. If the home your client wants is with another agency, the system matches it; contact details open once both sides accept. Choose <b>“Show only in the agent network”</b> in the form and only agencies in the network see the listing: a quiet sale.',
 ru='<b>🤝 Обмен между агентствами (MLS)</b> <span class="yeni">НОВОЕ</span> Делитесь объявлением с другими агентствами AdaCasa и заранее указывайте раздел комиссии. Если нужный клиенту объект есть у другого агентства, система найдёт совпадение; контакты открываются, когда согласны обе стороны. Отметьте в форме <b>«Показывать только в сети агентств»</b> — и объявление увидят только агентства сети: тихая продажа.',
 de='<b>🤝 Objektteilung unter Maklern (MLS)</b> <span class="yeni">NEU</span> Teilen Sie Ihr Inserat mit anderen AdaCasa-Büros und legen Sie die Provisionsteilung vorab fest. Liegt die Wunschimmobilie Ihres Kunden bei einem anderen Büro, findet das System sie; die Kontaktdaten öffnen sich, sobald beide zustimmen. Mit <b>„Nur im Maklerverbund zeigen“</b> sehen nur Büros im Verbund das Inserat: stiller Verkauf.',
 ar=f'<b>🤝 المشاركة بين المكاتب ({P("MLS")})</b> <span class="yeni">جديد</span> شارك إعلانك مع مكاتب AdaCasa الأخرى وحدّد تقسيم العمولة مسبقًا. إذا كان العقار الذي يريده عميلك لدى مكتب آخر يطابقه النظام؛ وتُفتح بيانات الاتصال عند موافقة الطرفين. اختر في النموذج <b>«إظهار في شبكة المكاتب فقط»</b> فلا يرى الإعلان إلا مكاتب الشبكة: بيع هادئ.')
pmk=dict(
 en='<b>🏘 New: Property Management</b> <span class="yeni">5 PROPERTIES FREE</span> 5 homes let, or 100? See on one screen whether rent and service charges are paid or late, holiday bookings and “cleaned, ready for guests” status. Private links for cleaners and repairers, fault reports from tenants, a monthly report for the owner, bulk upload from Excel. A separate service, no listing package needed; for more than 100 properties, write to us: <b>My account → Property Management</b>.',
 ru='<b>🏘 Новое: управление недвижимостью</b> <span class="yeni">5 ОБЪЕКТОВ БЕСПЛАТНО</span> Сдаёте 5 квартир или 100? На одном экране: оплачены ли аренда и айдат, брони посуточной аренды и статус «убрано, готово к заселению». Отдельные ссылки для уборщиков и мастеров, заявки о поломках от жильцов, ежемесячный отчёт собственнику, загрузка из Excel. Отдельная услуга, пакет объявлений не нужен; больше 100 объектов — напишите нам: <b>Кабинет → Управление недвижимостью</b>.',
 de='<b>🏘 Neu: Immobilienverwaltung</b> <span class="yeni">5 OBJEKTE GRATIS</span> 5 vermietete Objekte oder 100? Auf einem Bildschirm: Miete und Hausgeld bezahlt oder überfällig, Ferienbuchungen und Status „gereinigt, bereit für Gäste“. Eigene Links für Reinigung und Handwerker, Schadensmeldung durch Mieter, Monatsbericht für Eigentümer, Excel-Import. Eigener Dienst, kein Inseratspaket nötig; bei über 100 Objekten schreiben Sie uns: <b>Mein Konto → Immobilienverwaltung</b>.',
 ar='<b>🏘 جديد: إدارة العقارات</b> <span class="yeni">5 عقارات مجانًا</span> لديك 5 بيوت مؤجّرة أو 100؟ شاشة واحدة تعرض هل دُفع الإيجار ورسوم الخدمات أم تأخرت، وحجوزات التأجير اليومي وحالة «نُظّف وجاهز للضيوف». روابط خاصة لعمال التنظيف والصيانة، وبلاغات الأعطال من المستأجرين، وتقرير شهري للمالك، ورفع جماعي من Excel. خدمة مستقلة لا تحتاج باقة إعلانات؛ ولأكثر من 100 عقار راسلنا: <b>حسابي ← إدارة العقارات</b>.')
for l in L:
    d=D('rehber-a4',l)
    d.x(r'(?<=<small>)[^<£]*(?=</small></div></div>)',LOGO[l])
    d.r(SUR[l][0]+'7.5',SUR[l][0]+'7.6')
    d.x(r'(?<=<div>)<b>(?:<span class="ltr">)?£(?:19|39)[^\n]*(?=</div>\n)',ucuncu[l])
    i=d.t.index('<h3>🏅');j=d.t.index('</div>',i)
    d.t=d.t[:i]+f'<h3>{kur[l][0]}</h3>\n    {kur[l][1]}\n  '+d.t[j:]
    s=d.t.index('<span class="no">2</span>');i=d.t.index('<p class="not"',s);j=d.t.index('>',i)+1;k=d.t.index('</p>',j)
    d.t=d.t[:j]+dip[l]+d.t[k:]
    if l=='tr': d.x(r'<li><b>Ev sahibi ve yatırımcı:</b>.*?</li>',sahip[l])
    else:
        i=d.t.index('<ul class="t">',d.t.index('<span class="no">3</span>'));j=d.t.index('  </ul>',i)
        d.t=d.t[:j]+'    '+sahip[l]+'\n'+d.t[j:]
        d.r(*giris[l])
        d.r('<h2 style="margin-top:5mm"><span class="no">2</span>','<h2 style="margin-top:2mm"><span class="no">2</span>')
        s=d.t.index('<span class="no">2</span>',d.t.index('margin-top:2mm"><span class="no">2</span>'))
        i=d.t.index('</tr>',s)+6;j=d.t.index('\n',i);assert '£10' in d.t[i:j]
        d.t=d.t[:i]+'    '+basic[l]+d.t[j:]
        j=d.t.index('  </table>',i);d.t=d.t[:j]+'    '+pmr[l]+'\n'+d.t[j:]
        s=d.t.index('<span class="no">4</span>');i=d.t.index('<p class="giris">',s)+17;d.t=d.t[:i]+giris4[l]+d.t[d.t.index('</p>',i):]
        satir=[m for m in re.finditer(r'<tr><td>[^<]*</td><td>(.*?)</td></tr>',d.t[s:],re.S)][1]
        d.t=d.t[:s+satir.start(1)]+degis[l]+d.t[s+satir.end(1):]
        # 6. bölüm: MLS + Mülk Yönetimi
        s=d.t.index('<span class="no">7</span>');k=d.t.rindex('<div class="alt">',0,s);k=d.t.rindex('\n',0,k)+1
        d.t=d.t[:k]+KS+mls[l]+'</div>\n'+KS+pmk[l]+'</div>\n'+d.t[k:]
        d.t=d.t.replace('  <div class="kutu" style="margin-top:4mm;font-size:9.5pt;line-height:1.45">\n','  <div class="kutu" style="margin-top:2.5mm;font-size:8.8pt;line-height:1.38;padding:2mm 3.5mm">\n')
    s=d.t.index('<span class="no">4</span>')
    satir=[m for m in re.finditer(r'<tr><td>[^<]*</td><td>(.*?)</td></tr>',d.t[s:],re.S)][5]
    d.t=d.t[:s+satir.start(1)]+pcden[l]+d.t[s+satir.end(1):]
    d.r(*guven[l])
    for a,b,n in parca[l]: d.r(a,b,n)
    if l=='en':
        d.x(r'<h3>“✔ Verified listing” badge</h3><p>.*?</p>','<h3>“✔ Verified”: listing and agency <span class="yeni">NEW</span></h3><p>Send a copy of the title deed or the owner’s authorisation via My account → My listings → 📄 Verification document (or /edit in Telegram). Once approved, the badge appears. For your agency, upload your licence, association membership or company registration (My account → Profile): the “✔ Verified agency” badge appears on your agency page and listings. Documents are never published.</p>')
        d.r('Team points collect in the office account. My account → My package.','Team points collect in the office account. <b>🤝 Invite a colleague:</b> if the agency you invite has 5 genuine listings live 14 days after registering, <b>both sides get 500 points (£50)</b> for promotions. Invite link: My account → My package or /invite in Telegram.')
    d.yaz()

# ---------- İnşaat firmaları ----------
ins=dict(
 tr=[('kurucu üyelerin ilk projesi her zaman 3 ay ücretsizdir','ilk 100 firmanın ve kurucu danışmanların ilk projesi de 3 ay ücretsizdir'),('ilk 10 proje ve kurucu üyelerin ilk projesi 3 ay ücretsiz','ilk 10 proje, ilk 100 firmanın ve kurucu danışmanların ilk projesi 3 ay ücretsiz')],
 en=[('a founding member’s first project is always free for 3 months','the first project of each of the first 100 firms and of every founding agent is also free for 3 months'),('first 10 projects and founding members’ first project free for 3 months','first 10 projects, and the first project of the first 100 firms and founding agents, free for 3 months')],
 ru=[('первый проект участника-основателя всегда бесплатен 3 месяца','первый проект каждой из первых 100 компаний и каждого агента-основателя тоже бесплатен 3 месяца'),('первые 10 проектов и первый проект основателей — 3 месяца бесплатно','первые 10 проектов, а также первый проект первых 100 компаний и агентов-основателей — 3 месяца бесплатно')],
 de=[('das erste Projekt eines Gründungsmitglieds ist immer 3 Monate kostenlos','auch das erste Projekt der ersten 100 Firmen und jedes Gründungsmaklers ist 3 Monate kostenlos'),('die ersten 10 Projekte und das erste Projekt von Gründungsmitgliedern 3 Monate kostenlos','die ersten 10 Projekte sowie das erste Projekt der ersten 100 Firmen und der Gründungsmakler 3 Monate kostenlos')],
 ar=[('والمشروع الأول للعضو المؤسس مجاني دائمًا لمدة 3 أشهر','والمشروع الأول لكل شركة من أول 100 شركة ولكل وكيل مؤسس مجاني أيضًا لمدة 3 أشهر'),('أول 10 مشاريع والمشروع الأول للأعضاء المؤسسين مجانًا لمدة 3 أشهر','أول 10 مشاريع، والمشروع الأول لأول 100 شركة وللوكلاء المؤسسين، مجانًا لمدة 3 أشهر')])
for l in L:
    d=D('insaat-a4',l);d.x(r'(?<=<small>)[^<£]*(?=</small></div></div>)',LOGO[l]);d.r(SUR[l][0]+'1.0',SUR[l][0]+'1.1')
    for a,b in ins[l]: d.r(a,b)
    d.yaz()

# ---------- Z broşür ----------
z=dict(
 tr=[('🏅 İlk 100 üyeye Premium 12 ay ücretsiz','🏅 İlk 100 danışmana ve ilk 100 firmaya Premium 12 ay ücretsiz'),('>Kurucu üyelik<','>Lansman teklifi<'),('İlk 100 ofis, inşaat firması ve danışman; hesap','İlk 100 danışman ile ilk 100 ofis ve inşaat firması; hesap'),('Profilinizde “🏅 Kurucu Üye” rozeti.','Danışmanlara profilde “🏅 Kurucu Üye” rozeti.'),('kurucu üyelere 12 ay ücretsiz','ilk 100 danışman ve ilk 100 firmaya 12 ay ücretsiz')],
 en=[('🏅 Premium free for 12 months for the first 100 members','🏅 Premium free for 12 months for the first 100 agents and first 100 firms'),('>Founding membership<','>Launch offer<'),('The first 100 agencies, developers and agents; applied','The first 100 agents, plus the first 100 agencies and developers; applied'),('A “🏅 Founding Member” badge on your profile.','Agents get a “🏅 Founding Member” badge on their profile.'),('free for 12 months for founding members','free for 12 months for the first 100 agents and first 100 firms')],
 ru=[('🏅 Премиум бесплатно 12 месяцев первым 100 участникам','🏅 Премиум бесплатно 12 месяцев первым 100 агентам и 100 компаниям'),('>Членство основателя<','>Стартовое предложение<'),('Первые 100 агентств, застройщиков и агентов; подключается','Первые 100 агентов, а также первые 100 агентств и застройщиков; подключается'),('Значок «🏅 Член-основатель» в профиле.','Агентам — значок «🏅 Член-основатель» в профиле.'),('основателям — 12 месяцев бесплатно','первым 100 агентам и 100 компаниям — 12 месяцев бесплатно')],
 de=[('🏅 Premium 12 Monate gratis für die ersten 100 Mitglieder','🏅 Premium 12 Monate gratis für die ersten 100 Makler und 100 Firmen'),('>Gründungsmitglied<','>Startangebot<'),('Die ersten 100 Büros, Bauträger und Makler; automatisch','Die ersten 100 Makler sowie die ersten 100 Büros und Bauträger; automatisch'),('Abzeichen „🏅 Gründungsmitglied“ im Profil.','Für Makler: Abzeichen „🏅 Gründungsmitglied“ im Profil.'),('für Gründungsmitglieder 12 Monate gratis','für die ersten 100 Makler und 100 Firmen 12 Monate gratis')],
 ar=[('🏅 باقة Premium مجانًا 12 شهرًا لأول 100 عضو','🏅 باقة Premium مجانًا 12 شهرًا لأول 100 وكيل وأول 100 شركة'),('>العضوية المؤسسة<','>عرض الإطلاق<'),('أول 100 مكتب عقاري وشركة إنشاءات ووكيل؛','أول 100 وكيل، وأول 100 مكتب عقاري وشركة إنشاءات؛'),('شارة «🏅 عضو مؤسس» في ملفك الشخصي.','للوكلاء: شارة «🏅 عضو مؤسس» في الملف الشخصي.'),('ومجاني للأعضاء المؤسسين 12 شهرًا','ومجانًا 12 شهرًا لأول 100 وكيل وأول 100 شركة')])
for l in L:
    d=D('z-brosur',l);d.x(r'(?<=<small>)[^<£]*(?=</small></div></div>)',LOGO[l])
    for a,b in z[l]: d.r(a,b)
    d.yaz()

# ---------- CRM Pro ----------
crm=dict(
 tr='<b>🏅 Lansman teklifi:</b> kurucu üye olan ilk 100 emlak danışmanı ile ilk 100 emlak ofisi ve inşaat firması Premium’u (CRM Pro dahil) <b>12 ay ücretsiz</b> kullanır.',
 en='<b>🏅 Launch offer:</b> the first 100 real estate agents (founding members) and the first 100 agencies and developers use Premium (including CRM Pro) <b>free for 12 months</b>.',
 ru='<b>🏅 Стартовое предложение:</b> первые 100 агентов (члены-основатели), а также первые 100 агентств и застройщиков пользуются Premium (включая CRM Pro) <b>бесплатно 12 месяцев</b>.',
 de='<b>🏅 Startangebot:</b> Die ersten 100 Makler (Gründungsmitglieder) sowie die ersten 100 Maklerbüros und Bauträger nutzen Premium (inklusive CRM Pro) <b>12 Monate kostenlos</b>.',
 ar='<b>🏅 عرض الإطلاق:</b> أول 100 وكيل عقاري (أعضاء مؤسسون) وأول 100 مكتب عقاري وشركة إنشاءات يستخدمون باقة Premium (بما فيها CRM Pro) <b>مجانًا لمدة 12 شهرًا</b>.')
son=dict(tr='kullanır.',en='</b>.',ru='</b>.',de='</b>.',ar='</b>.')
for l in L:
    d=D('crm-pro',l);d.x(r'(?<=<small>)[^<£]*(?=</small></div></div>)',LOGO[l])
    i=d.t.index('<b>🏅');j=d.t.index(son[l],i)+len(son[l]);d.t=d.t[:i]+crm[l]+d.t[j:];d.yaz()
print('tamam')
