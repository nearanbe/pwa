#!/usr/bin/env python3
"""8 sayfalık baskı rehberi: rehber-a4.html stilini kullanır, içerik burada. python3 rehber-8.py && node ciz-8.js"""
import re
src=open('rehber-a4.html').read()
stil=re.search(r'<style>(.*?)</style>',src,re.S).group(1)
ek='''
/* 8 sayfa: kenar boşlukları biraz dar, yazı boyu 11 sayfalık rehberle aynı aralıkta (9.5-10pt) */
.sayfa{padding:12mm 15mm 13mm;font-size:9.7pt;line-height:1.42;display:flex;flex-direction:column}
.govde{flex:1;display:flex;flex-direction:column;justify-content:space-between}
.sayfa .alt{position:static;margin-top:3mm}
.ust{margin-bottom:4.5mm;padding-bottom:2.4mm}
h2{font-size:22pt;margin-bottom:1.4mm}h2 .no{margin-right:2.5mm}
.giris{font-size:9.8pt;margin-bottom:0;max-width:none;line-height:1.42}
h3,.iki h3{font-size:13.2pt;margin:0 0 .7mm}
.iki{gap:2.6mm 8mm}
.yol{margin:0 0 .8mm;font-size:7.7pt;padding:.8mm 1.8mm}
ul.t{gap:.9mm;margin-top:.6mm}
table{font-size:9.2pt;line-height:1.37}th,td{padding:1.35mm 2.2mm}th{font-size:8.3pt}td:first-child{width:35mm}
.kutu{font-size:9.3pt;line-height:1.4;padding:2.4mm 3.6mm}
.not{font-size:8.5pt;margin-top:1.4mm;line-height:1.38}
.adimlar{display:grid;grid-template-columns:1fr 1fr;column-gap:8mm;border-top:.25mm solid var(--line)}
.adim,.adim:first-of-type{border-top:0;padding:2.1mm 0;gap:2.6mm;font-size:9.4pt;line-height:1.39}
.adim h3{font-size:12.4pt;margin:0 0 .4mm}.adim .n{width:7.4mm;height:7.4mm;font:600 12pt/7.4mm Cor}
.ornek{font-size:9.1pt;margin-top:1.6mm;padding:.5mm 0 .5mm 3mm}
.fiyat td:last-child{white-space:nowrap;width:33mm}
.uclu{display:grid;grid-template-columns:repeat(3,1fr);gap:3mm}
.uclu div{background:var(--soft);border-radius:2mm;padding:2mm 2.8mm;font-size:9.1pt;line-height:1.36}.uclu b{color:var(--navy);display:block}
.iletisim{margin-top:0;padding:3mm 5mm;grid-template-columns:1fr 27mm}.iletisim img{width:27mm;height:27mm}
.kapak{padding:16mm 17mm 13mm}.kapak .marka img{width:34mm}.kapak .marka .w{font-size:33pt}
.kapak .ustb{margin-top:0}.kapak h1{font-size:45pt;margin-top:3mm}.kapak .alti{font-size:12.4pt;margin-top:4mm;max-width:165mm}
.kapak .ozet,.kapak .kutu,.kapak .icindekiler{margin-top:0}.kapak .ozet{gap:6mm}
.kapak .kutu{font-size:10.2pt;line-height:1.45;padding:4mm 5mm}.kapak table{font-size:9.8pt}
.kapak .icindekiler{font-size:9.7pt}.kapak .icindekiler div{padding:1mm 0}
.s2 .govde>*{zoom:1.06}.s3 .govde>*{zoom:1.08}.s4 .govde>*{zoom:1.06}.s5 .govde>*{zoom:1}.s6 .govde>*{zoom:1.04}.s7 .govde>*{zoom:1.03}
'''
Y='<span class="yeni">%s</span>'
def b(h,p,yol=''):return f'<div class="blok"><h3>{h}</h3>'+(f'<span class="yol">{yol}</span>' if yol else '')+f'<p>{p}</p></div>'
def iki(*x):return '<div class="iki">'+''.join(x)+'</div>'
def bas(no,t,g):return f'<div><h2><span class="no">{no}</span>{t}</h2><p class="giris">{g}</p></div>'
def tab(h,rows,c=''):return f'<table class="{c}"><tr>'+''.join(f'<th>{x}</th>' for x in h)+'</tr>'+''.join('<tr>'+''.join(f'<td>{y}</td>' for y in r)+'</tr>' for r in rows)+'</table>'
def adim(n,yol,h,p):return f'<div class="adim"><div class="n">{n}</div><div><span class="yol">{yol}</span><h3>{h}</h3><p>{p}</p></div></div>'
def ul(*x):return '<ul class="t">'+''.join(f'<li>{i}</li>' for i in x)+'</ul>'

kapak=f'''<section class="sayfa kapak"><div class="govde">
<div class="marka"><img src="../../wordpress/wp-content/themes/adacasa-theme/assets/img/logo-mark.svg" alt=""><div><div class="w">Ada<em>Casa</em></div><small>EMLAK · İLAN · YÖNETİM</small></div></div>
<div><div class="ustb">Emlak ofisleri · inşaat firmaları · danışmanlar</div><h1>Emlakçı Rehberi</h1>
<p class="alti">İlanı bir kez girin; beş dilde, sosyal medyada ve diğer ilan sitelerinde yayında olsun. Müşterinizi, kiralarınızı ve rezervasyonlarınızı da aynı panelden yönetin.</p></div>
<div class="ozet"><div><b>1 dakika</b>Telegram’dan birkaç fotoğraf ve birkaç satır ya da sesli mesajla ilan taslağı.</div><div><b>5 dil</b>Türkçe, İngilizce, Rusça, Almanca ve Arapça; her dil ayrı sayfada.</div><div><b>£19/ay’dan</b>Basic’te aynı anda 10 ilan, Standart’ta (£39) sınırsız.</div></div>
<div class="kutu"><h3>🏅 İlk 100 danışmana ve ilk 100 firmaya Premium 12 ay ücretsiz</h3>Emlak danışmanı olarak kaydolan ilk 100 üye 🏅 kurucu üye olur. Onlar ve ilk 100 firma (emlak ofisi ve inşaat firması), aylık £59’luk Premium paketi 12 ay ücretsiz kullanır: sınırsız ilan, CRM Pro, diğer ilan sitelerine aktarım, Facebook ve Instagram paylaşımı. Taahhüt yok, kart istenmez; bitmeden 30 gün önce haber veririz. Vitrin (öne çıkarma) dahil değildir.</div>
{tab(['İş','Elle','AdaCasa ile'],[['İlan metni ve çeviri','Her dil, her site için yeniden yazılır','Bir kez; beş dile otomatik'],['İlanı güncellemek','Her sitede formu yeniden açmak','Tek cümle ya da tek sesli mesaj'],['Diğer ilan siteleri','Alan alan doldurulur','Eklenti doldurur, siz onaylarsınız'],['Facebook / Instagram','Ayrı ayrı hazırlanıp paylaşılır','Yayına girince otomatik'],['Gelen müşteri','WhatsApp, telefon, not defteri','CRM Pro panosu, hatırlatma, uyan ilan'],['Kira ve temizlik','Defter, telefon trafiği','Tek ekran, otomatik uyarı'],['Sonucu ölçmek','Tahmin','İlan başına rakam ve aylık rapor']])}
<div class="icindekiler"><div><b>1</b>Paketler ve fiyatlar</div><div><b>2</b>Başlarken: 4 adımda ilk ilan</div><div><b>3</b>İlanlarınızı yönetmek</div><div><b>4</b>Müşteri, talepler ve ofis ekibi</div><div><b>5</b>Görünürlük ve rapor</div><div><b>6</b>CRM Pro</div><div><b>7</b>Mülk Yönetimi</div><div><b>8</b>İlan havuzu (MLS)</div><div><b>9</b>AdaBook: online rezervasyon</div><div><b>10</b>İnşaat projeleri</div><div><b>11</b>Alıcının gördüğü</div><div><b>12</b>Sık sorulanlar ve iletişim</div></div>
</div><div class="alt"><span>Baskı sürümü · Aralık 2026</span><span>adacasa.com · bilgi@adacasa.com</span></div></section>'''

s2=[bas(1,'Paketler ve fiyatlar','Kayıt ücretsiz, taahhüt yok. Yıllık ödemede 2 ay bedava. Paket bitince ilanlar yayında kalır (Basic: 180 gün).'),
'<div>'+tab(['Paket','Neler var','Fiyat'],[
['Basic','Aynı anda 10 ilan · 5 dile çeviri · Telegram’dan ilan · vitrin sayfası · ilan havuzu','£19/ay<br><small>£190/yıl</small>'],
['Standart','Sınırsız ilan · 5 dile çeviri · Telegram’dan sesli ilan · vitrin sayfası ve site vitrini · XML · talepler, müşteri takibi, aylık rapor · ofis ekibi','£39/ay<br><small>£390/yıl</small>'],
['Premium','Standart + <b>CRM Pro</b> + diğer ilan sitelerine aktarım + Facebook/Instagram otomatik paylaşım + çekimde %10 indirim','<span class="ok">£59/ay</span><br><small>£590/yıl</small>'],
['Mülk Yönetimi','Kira, aidat, günlük kiralık, temizlik · ilk 5 mülk ücretsiz · 25 / 100 mülk','£50 · £100/ay<br><small>£500 · £1.000/yıl</small>'],
['Proje (inşaat)','Proje başına sayfa, daire listesi, ödeme planı, inşaat günlüğü; Premium’da öne çıkma','£119 · £199/ay<br><small>£1.190 · £1.990/yıl</small>']],'fiyat')+
'<p class="not">AdaBook ve ilan havuzu için ek ücret yok · Ev sahibine 2 kiralık ilan 180 gün ücretsiz, satılık Tek İlan £10 · Öne çıkarma £2’den · Fotoğraf, drone, video çekimi £30’dan.</p></div>',
bas(2,'Başlarken: 4 adımda ilk ilan','İlk ilanınızı yayına almak yaklaşık 10 dakika sürer. Sonraki ilanlar Telegram’dan birkaç dakika.'),
'<div><div class="adimlar">'+adim(1,'adacasa.com → Kayıt ol','Üye olun','Hesap türünüzü seçin: emlak ofisi, inşaat firması, danışman ya da mülk sahibi. Google ya da Facebook hesabınızla da olur. E-postanızı doğrulayın; hesabınız kısa bir kontrolden sonra açılır.')+
adim(2,'Panelim → Profil ve vitrin','Vitrin sayfanızı hazırlayın','Logo, adres, web sitesi ve ruhsat numaranızı ekleyin; sosyal medya hesaplarınızı bağlayın. Vitrin adresinizi kartvizitinizde ve sosyal medyada kullanın.')+
adim(3,'Panelim → Telegram’ı bağla','Telegram’ı bağlayın','“Telegram’ı bağla”ya basın, açılan sohbette “Başlat”a dokunun. <b>/bilgi</b> yazarsanız hangi bilgilerin zorunlu, hangilerinin önerilen olduğunu görürsünüz.')+
adim(4,'Telegram','İlk ilanı gönderin','Fotoğrafları gönderin; bilgileri yazın ya da 🎙 sesli mesajla söyleyin, “İlanı hazırla”ya basın. Eksik bilgiyi bot sorar. Önizlemeye bakıp “Yayınla” deyin.')+'</div>'+
'<div class="ornek">🎙 Örnek: “Alsancak’ta satılık 2+1, 95 metrekare, deniz manzaralı, ortak havuz. 145 bin sterlin, Türk koçan, KDV ödendi.” Bot önce ne anladığını yazar, sonra beş dilli önizlemeyi gösterir: ✅ Yayınla · ✏️ Düzelt.</div></div>',
'<div><h3>Hangi ilanlar verilebilir?</h3>'+ul('<b>Satılık, kiralık, günlük kiralık;</b> konut, arsa ve ticari (dükkân, ofis, depo, devren).','<b>Kiralıkta:</b> ödeme dönemi (aylık, 6 aylık, yıllık peşin), depozito, komisyon. Günlükte en az konaklama süresi.','<b>Arsada:</b> imar oranı, kat izni, kat karşılığı, yol, elektrik, su. <b>Satılıkta:</b> “Takasa açık” seçeneği.','<b>İnşaat projesi:</b> broşürü ve fiyat listesini proje asistanına gönderin, sayfayı o hazırlar (10. bölüm).')+'</div>']

s3=[bas(3,'İlanlarınızı yönetmek','Değişiklikleri Telegram’dan ya da sitedeki 🤖 İlan Asistanı’ndan tek cümleyle yaparsınız. Değişiklik önce size gösterilir; <b>✅ Onayla</b> demeden hiçbir şey kaydedilmez. Beş dildeki metin birlikte güncellenir.'),
tab(['Ne yapmak istiyorsunuz?','Nasıl'],[
['İlanlarınızı görmek','Telegram’da <b>/ilanlarim</b> yazın; her ilanın altında ✏️ düğmesi çıkar.'],
['Bilgi değiştirmek','İlan numarasıyla yazın ya da söyleyin: “11017 nolu ilanın fiyatı 270.000 sterlin oldu”. Eski ve yeni değer gösterilir (£266.000 → £270.000); <b>✅ Onayla</b> deyince kaydedilir, <b>❌ Vazgeç</b> ile ilan aynı kalır.'],
['Fotoğraf','📷 Fotoğraflar düğmesiyle silin, sıralayın ya da kapak yapın; yeni fotoğraf ekleyin.'],
['Satıldı / kiralandı','🏷 Satıldı ya da Kiralandı düğmesi. İlan “satıldı” olarak görünür.'],
['Yayından kaldırmak','⏸ İlanı kaldır. Daha sonra geri açılabilir.'],
['Tamamen silmek','Telegram’da ilanın ✏️ düğmesinde, Panelim → İlanlarım’da ya da İlan Asistanı’nda <b>🗑 Tamamen sil</b>. “11017 nolu ilanı tamamen sil” diye yazabilir ya da söyleyebilirsiniz. Önce onayınız istenir. Bilgiler ve fotoğraflar silinir, <b>geri alınamaz</b>. Rezervasyon kaydı olan ilan silinmez.'],
['Bilgisayardan','Panelim → <b>🤖 İlan Asistanı</b>: yazarak ya da 🎤 konuşarak yeni ilan verin, ilanınızı değiştirin. Form isteyene Panelim → İlanlarım: <b>tek sayfalık form</b>, başlık ve fotoğraftan özelliklere hepsi bir ekranda.']]),
iki(b('Boş odaya sanal eşya','Fotoğrafta boş oda varsa bot sorar: “Eşyalı hâlini de göstermek ister misiniz?” Eşyalı görsel önce size gösterilir; beğenirseniz ilana eklenir. Asıl fotoğraf yerinde kalır, eşyalı görselde “Temsili eşyalı görünüm” yazar.'),
b('“✔ Doğrulanmış” ilan ve ofis','İlan için tapu fotokopisini ya da mal sahibi yetki belgesini, ofis için ruhsat, birlik üyelik belgesi ya da şirket kaydını yükleyin. Onaylanınca rozet ilanlarınızda ve ofis sayfanızda çıkar. Belgeler sitede yayınlanmaz.'),
b('2 ayda bir teyit','İlanlarınız siz kaldırmadıkça yayında kalır. İki ayda bir sorarız: “İlanınız aktif mi?” ✅ Evet · 🏷 Satıldı · ⏸ Kaldır. 3 gün cevap gelmezse ilan pasife alınır ve haber verilir; “İlan aktif” deyince hemen geri gelir.'),
b('Fotoğraf filigranı','Büyük fotoğraflarda AdaCasa logosu yarı saydam filigran olarak yer alır; izinsiz kopyalamayı zorlaştırır. Diğer ilan sitelerine aktarımda filigransız asıl fotoğraf gönderilir.'),
b('360° tur','Telefonun “Fotoğraf küresi” moduyla ya da 360° kamerayla çekip yükleyin (Telegram’da 📎 → Dosya). İlanda oda oda gezilebilir.'),
b('Kopya ilan denetimi','Fotoğraf ve açıklamalar otomatik karşılaştırılır; başkasının fotoğrafını kullanan ilan incelemeye alınır. Dürüst ilan öne çıkar.')),
'<div class="kutu"><b>⭐ İlan girdikçe puan kazanın.</b> 14 gün yayında kalan ilana <b>10 puan</b>, kaliteli ilana <b>+5</b>. <b>1 puan = £0,10:</b> vitrinin tamamı, paketin yarısına kadarı puanla ödenir. Ofis ekibinin puanı ofis hesabında toplanır.<br><b>🤝 Meslektaşınızı davet edin:</b> davet ettiğiniz ofis kayıttan 14 gün sonra 5 gerçek ilanla yayındaysa iki tarafa da <b>500 puan (£50)</b>, vitrin ve dopingde kullanılır. Davet bağlantınız: Panelim → Paketim ya da Telegram’da /davet.</div>']

s4=[bas(4,'Müşteri, talepler ve ofis ekibi','Her talep telefonunuza, Telegram’ınıza ve e-postanıza gelir; panelde tek listede toplanır.'),
tab(['Talep türü','Nereden gelir, size ne ulaşır'],[
['Mesaj formu','İlan sayfasındaki form. Alıcının adı, telefonu, e-postası ve mesajı.'],
['WhatsApp','İlan numarası yazılı hazır mesajla doğrudan sizin WhatsApp’ınıza.'],
['Görüntülü gezi','Yurt dışındaki alıcı gün, saat ve uygulama seçer (WhatsApp, Google Meet, Zoom, FaceTime). Arayıp teyit edersiniz.'],
['Emlak talebi','Aradığını bulamayan alıcı ne aradığını ve bütçesini bırakır; talep tüm kayıtlı ofislere aynı anda gider. Hızlı dönen kazanır.'],
['Site asistanı','Yapay zekâ asistanı alıcının sorusunu kendi dilinde yanıtlar, uygun ilanları bulur. Alıcı iletişim isterse bilgisi ve ne aradığının Türkçe özeti size iletilir.']]),
'<div class="kutu" style="padding:1.6mm 3.5mm"><b>📱 Bildirimler telefonunuza gelsin:</b> Panelim → <b>Bildirimler</b> → <b>Bildirimleri aç</b>. Yeni talep, hatırlatma, rezervasyon ve geciken kira ekranınıza düşer. <b>Telegram şart değil;</b> ikisi de kapalıysa önemli bilgiler e-postayla gelir. iPhone’da önce AdaCasa’yı Safari’den ana ekrana ekleyin.</div>',
iki(b('Müşteri takibi','Telefonla arayanı <b>＋ Müşteri ekle</b> ile siz girersiniz. Her müşteriye durum (Yeni, Arandı, Görüşme, Teklif, Satış oldu, Olumsuz), not ve hatırlatma. Bildirim 1 gün, 1 saat ve 5 dakika önce gelir. Alıcı, bilgisinin paylaşımına formda onay verir (KVKK).','Panelim → Talepler'),
b('Ofis ekibi','Danışmanlarınızı e-postayla davet edin; ilanları onay beklemeden yayına girer. Paketinizi aylık sınırlarla paylaşın; herkes yalnız kendi ilanını düzenler. Danışman ayrılırsa ilanlar sizin seçtiğiniz kişiye geçer.','Panelim → Ekip')),
bas(5,'Görünürlük ve rapor','AdaCasa yeni bir site; Google’da yerimizi her gün büyütüyoruz. Bu yüzden ilanınızı yalnız siteye değil, alıcının olduğu her yere taşıyoruz ve sonucu size rakamla gösteriyoruz.'),
iki(b('Facebook ve Instagram '+Y%'PREMIUM','İlan yayına girince AdaCasa’nın Facebook sayfasında ve Instagram hesabında fotoğraflarıyla otomatik paylaşılır.'),
b('Diğer ilan siteleri '+Y%'PREMIUM','Chrome için İlan Aktarıcı: ilanı seçin → Aktar. Form dolar, filigransız fotoğraflar yüklenir; ödeme ve “Yayınla” adımında durur. Kurulum: <b>adacasa.com/eklenti</b>'),
b('Google’da beş dil','Her ilan beş dilde ayrı sayfadır ve Google’a bildirilir. Bölge rehberleri (Alsancak, Lapta, İskele…) ve m² fiyat endeksi alıcıyı ilanlara getirir.'),
b('Vitrin sayfanız ve kendi siteniz','Logonuz, iletişiminiz ve tüm ilanlarınızla ofis sayfanız. İki satırlık kodla ilanlarınız kendi sitenizde de görünür; XML ile sitenizdeki ilanlar AdaCasa’ya her gün aktarılır.')),
'<div class="kutu"><b>📊 İlan istatistiği ve aylık rapor.</b> Son 30 gün için her ilanın görüntülenme, telefon, WhatsApp, paylaşım ve talep sayısı panelde görünür. Robotlar ve aynı kişinin 12 saat içindeki tekrarları sayılmaz. Her ayın ilk günlerinde geçen ayın raporu ve en çok ilgi gören ilanlarınız Telegram’ınıza ve e-postanıza gelir; AdaCasa’nın size ne kazandırdığını tahminle değil, rakamla görürsünüz.</div>']

s5=[bas(6,'CRM Pro: müşteri, kira ve takvim '+Y%'PREMIUM','Satış, müşteriyi unutmadan doğru zamanda doğru ilanla aramaktır. CRM Pro bunu sizin yerinize hatırlar. <span class="yol" style="margin:0">Panelim → CRM Pro</span>'),
iki(b('📋 Satış panosu','Her müşteri bir kart; kartı sütunlar arasında sürükleyin: Yeni → Arandı → Gezi → Teklif → Satış oldu. Her kartta tahmini satış tutarı ve komisyonunuz; üstte “beklenen komisyon” toplamı. Kırmızı kart: dönüş yapılmamış ya da görevi gecikmiş. Sarı kart: uzun süredir aranmamış.'),
b('⏰ Görev ve hatırlatma','“Cuma 10:00’da tekrar ara” yazın; zamanı gelince telefonunuza bildirim (yoksa Telegram) gelir, tek dokunuşla “yapıldı”. Her sabah 08:30’da günün özeti: bugünkü görevler, geciken işler, dönüş bekleyen müşteriler, yeni eşleşen ilanlar, kirası gelen mülkler.'),
b('🔎 Uyan ilan eşleştirme','Müşterinin ne aradığını kaydedin (ya da sistem sorduğu ilandan kendisi çıkarsın). Siteye uygun yeni ilan girdiği anda size haber gelir; “WhatsApp’la gönder” müşterinin dilinde (TR, EN, RU, DE, AR) hazır mesaj açar. Eski müşteriler yeniden satışa döner.'),
b('🎙 Telegram’dan müşteri','Görüşmeden çıkınca Telegram’a sesli mesaj: “Yeni müşteri Ahmet, 0533…, Girne’de 2+1, 150 bine kadar, cuma ara.” Yapay zekâ kartı, aradığı evi ve görevi hazırlar; siz ✅ dersiniz. /gorevler, /bugun ile günün listesi.'),
b('🏢 Ofis yönetimi','Müşteriyi danışmana atayın; isterseniz gelen talepler danışmanlara sırayla dağıtılır. Raporlar: dönüş oranı, ilk dönüş süresi, kazanılan satış, kaynak (form, WhatsApp, talep) ve danışman karşılaştırması. Tek tıkla Excel (CSV).'),
b('🤖 Mesaj taslağı','“Fiyat itirazına nazik cevap”, “gezi sonrası teşekkür” gibi mesajları müşterinin dilinde saniyeler içinde hazırlar; siz düzeltip gönderirsiniz. Telefon ve e-posta yapay zekâya gönderilmez.'),
b('🏠 Kira takibi','Yönettiğiniz kiralıkların ödeme günü takip edilir; geciken kira kırmızı yanar. Kiracıya kendi dilinde hazır hatırlatma, ev sahibine yıllık tahsilat özeti, sözleşme bitişinden 60/30/7 gün önce uyarı, depozito ve yönetim ücreti hesabı.'),
b('📅 Günlük kiralık takvimi','Tüm evleriniz tek takvimde. Diğer rezervasyon sitelerinin takvimleri (iCal) saatte bir eşitlenir, kendi takviminizi onlara da verebilirsiniz; çifte rezervasyon uyarısı, doluluk ve gelir. İlan sayfanızda alıcı dolu/boş günleri görür.')),
'<div><h3>CRM Pro ile bir gün</h3>'+tab(['Saat','Ne olur?'],[
['08:30','Telefonunuza sabah özeti gelir: “3 görev, 1 geciken kira, 2 müşteriye yeni uyan ilan”.'],
['09:00','Yabancı bir alıcı siteden yazar. Kart panoya kendiliğinden düşer; ararsınız, “Arandı”ya geçer.'],
['11:00','Ofise yeni bir Girne 2+1 girer. Sistem üç ay önceki iki müşteriye uyduğunu söyler; iki tıkla iki hazır WhatsApp mesajı.'],
['15:00','Geziden çıkınca arabada Telegram’a sesli not bırakırsınız; teklif görevi kendiliğinden kaydedilir.'],
['18:00','Ofis sahibi rapora bakar: ilk dönüş süresi, kazanılan satışlar, hangi danışmanın nerede takıldığı.']])+'</div>',
'<div class="kutu"><b>Neden önemli?</b> Hızlı dönülen müşteriyle satış şansı çok daha yüksektir; satışların çoğu da tek görüşmede değil, birkaç temastan sonra gelir. CRM Pro hem hızlı dönmenizi hem de kimseyi unutmamanızı sağlar. Premium’un içindedir, ek ücret yok. Kayıtlarınız yalnız sizin (ofiste: ofisinizin) panelindedir.</div>']

s6=[bas(7,'Mülk Yönetimi '+Y%'İLK 5 MÜLK ÜCRETSİZ','Kim kirasını ödedi, kim gecikti, aidat yatırıldı mı, günlük kiralık ev temizlendi mi: hepsi tek ekranda. Ayrı bir hizmettir, ilan paketi gerekmez. <span class="yol" style="margin:0">Panelim → Mülk Yönetimi</span>'),
iki(b('🟢🟡🔴 Kira durumu','Her mülk renkli görünür: ödendi, bekliyor, gecikti. Kiracıya kendi dilinde tek dokunuşla WhatsApp hatırlatması; 3 gün geciken kirada ve sözleşme bitişinden 60/30/7 gün önce uyarı.'),
b('🏢 Aidat ve faturalar','Aidat, elektrik, su ve internet takibi: kim ödüyor, ödendi mi. Bu ay beklenen, tahsil edilen ve toplam gecikmiş tutar özet ekranda.'),
b('🧹 Temizlik','Temizlikçinizi ve WhatsApp numarasını siz yazarsınız. Ev boşalınca “Temizlik iste”ye dokunun: adresin yazılı olduğu hazır mesaj WhatsApp’ta açılır.'),
b('🛠 Arıza ve tamir','Kiracı kendi bağlantısından fotoğraflı arıza bildirir. Siz sorunu tek dokunuşla ustanızın WhatsApp’ına iletirsiniz; yazdığınız masraf gidere eklenir.'),
b('📄 Belgeler','Depozito, fotoğraflı giriş/çıkış tutanağı, sözleşme ve belgeler korumalı alanda saklanır; ilanlarda görünmez.'),
b('📊 Ev sahibine rapor','Her ay gelir, gider ve net tutar; bağlantıyla ya da PDF olarak. Yurt dışındaki ev sahibi evinin durumunu kendisi görür.')),
'<div class="uclu"><div><b>1 · Evlerinizi ekleyin</b>Tek tek girin ya da Excel listenizi yapıştırın.</div><div><b>2 · Kiracıyı yazın</b>Kira günü ve aidatı girin; sistem her ay hatırlatır.</div><div><b>3 · Kişileri yazın</b>Temizlikçi ve ustanın WhatsApp numarası; kontrol sizde.</div></div>',
'<p>Sabah özeti telefonunuza ya da Telegram’a gelir; günlük kiralık takvimi diğer rezervasyon siteleriyle eşitlenir. <b>Ücret:</b> 25 mülke kadar £50/ay, 100 mülke kadar £100/ay; daha fazlası için bize yazın.</p>',
bas(8,'İlan havuzu (MLS): ofisler arası paylaşım '+Y%'EK ÜCRET YOK','Alıcısı sizde, evi başka ofiste; ya da tam tersi. İlan havuzu iki ofisi buluşturur. Yalnız onaylı emlak ofisleri, inşaat firmaları ve danışmanlar görür; halka kapalıdır. <span class="yol" style="margin:0">Panelim → Ofisler Arası</span>'),
'<div class="adimlar">'+adim(1,'Portföyünüzü paylaşın','İlanı havuza açın','Yayındaki ilanınızı seçin, karşı emlakçıya vereceğiniz komisyon payını baştan yazın (ör. %50). Pay herkes için nettir.')+
adim(2,'Ya da talep bırakın','Müşterinizin aradığını yazın','Bölge, oda, bütçe. Müşterinizin adı ve telefonu istenmez; nota yazılan telefon ve e-posta otomatik silinir. Talep 90 gün açık kalır.')+
adim(3,'Telegram · bildirim','Sistem eşleştirsin','Uyan ilan ve talep bulununca iki emlakçıya da haber gider. “Alıcım var” ya da “Portföyümde var” diye teklif gönderirsiniz.')+
adim(4,'Karşılıklı onay','İletişim açılsın','Karşı taraf kabul edince iki emlakçının iletişim bilgisi birbirine açılır; işi birlikte tamamlarsınız.')+'</div>',
'<div class="kutu"><b>🤫 Sessiz satış:</b> mal sahibi evinin herkese açık yayınlanmasını istemiyorsa ilan formunda <b>“Yalnız ofisler arası havuzda göster”</b> deyin. İlanı yalnız havuzdaki ofisler görür. Aynı ofisin danışmanları birbirini havuzda görmez; istediğiniz zaman havuzdan çıkabilirsiniz.</div>']

s7=[bas(9,'AdaBook: günlük kiralıkta rezervasyon '+Y%'KOMİSYONSUZ','Misafir tarih seçer, toplam fiyatı görür ve talep gönderir; siz Telegram’dan tek dokunuşla onaylarsınız. Kapora ve kalan tutar <b>doğrudan size</b> ödenir; AdaCasa paraya dokunmaz. Şu an komisyon ya da hizmet bedeli yoktur; ileride gelirse en az 30 gün önce haber veririz.'),
'<div class="adimlar">'+adim(1,'Panelim → İlanlarım','Günlük kiralık ilanı yayınlayın','Gecelik fiyatı ve en az konaklama süresini girin. İlan satırında <b>“⚡ AdaBook’a ekle”</b> düğmesi çıkar.')+
adim(2,'Panelim → AdaBook','Kuralları yazın','En çok kişi, temizlik ücreti, haftalık/aylık indirim, sezon fiyatları, kapora oranı (ör. %30), iptal kuralı (esnek, orta, katı), giriş-çıkış saati.')+
adim(3,'Telegram · e-posta','Talebi onaylayın','Talep kart olarak gelir: tarih, kişi sayısı, toplam tutar. ✅ Onayla ya da ❌ Reddet. Onaylayınca tarihler takvimde kapanır.')+
adim(4,'Telegram','“Kapora ödendi” deyin','Tek dokunuşla rezervasyon kesinleşir. Kalan tutar girişte ödenir; konaklama bitince misafire yorum bağlantısı gider.')+'</div>',
tab(['Konu','Nasıl çalışır?'],[
['Fiyat hesabı','Gece sayısı, sezon fiyatı, uzun kalış indirimi ve temizlik ücreti otomatik; misafir toplamı baştan görür.'],
['Diğer rezervasyon siteleri','Takvim bağlantılarını (iCal) karşılıklı ekleyin; dolu günler saatte bir eşitlenir. Aynı tarihe iki rezervasyon gelirse hemen uyarı alırsınız.'],
['Mülk Yönetimi ile','İkisi aynı takvimi kullanır; misafir çıkınca temizlik işi kendiliğinden açılır.'],
['İptal ve yorum','Misafir kendi sayfasından iptal eder, iade tutarını önceden görür. Siz iptal ederseniz ödenenin tamamı iade edilir. Yalnız gerçekten kalmış misafir yorum yazabilir.'],
['Ev sahibi müşteriniz','Evi siz yönetiyorsanız kapora bilgisine ev sahibinin hesabını yazın; para doğrudan ona gider, takvimi siz yönetirsiniz.']]),
bas(10,'İnşaat projeleri','İnşaat firmaları ve proje satan ofisler her proje için beş dilde ayrı bir sayfa açar. Form doldurmazsınız: broşürü ve fiyat listesini proje asistanına gönderirsiniz.'),
iki(b('Proje asistanı','Telegram’da /proje yazın ya da Panelim → Projelerim. Broşür (PDF), Excel ya da fotoğraftaki fiyat listesini gönderin; asistan özet çıkarır, onaylarsanız taslak kaydeder.'),
b('Canlı daire listesi','Blok, kat, daire, tip, m² ve fiyat; her daire satışta, opsiyonlu ya da satıldı. Hepsi satılınca projeye “SATILDI” etiketi gelir.'),
b('Tek mesajla güncelleme','“proje 45: B blok 3 satıldı, kaba inşaat bitti %60” yazın; onaylayınca daire listesi ve inşaat günlüğü güncellenir.'),
b('PDF broşür ve takip','Alıcı projeyi beş dilde PDF olarak indirir. Takibe alan alıcıya fiyat, stok ya da inşaat aşaması değişince haber gider.')),
'<p class="not" style="margin:0">Proje Standart £119/ay · Proje Premium £199/ay (ana sayfada ve listenin başında öne çıkma) · ücret proje başına · ilk 10 proje ile ilk 100 firmanın ve kurucu danışmanların ilk projesi 3 ay ücretsiz. Ayrı rehberimiz: AdaCasa İnşaat Firmaları Rehberi.</p>']

s8=[bas(11,'Alıcının gördüğü','İyi ilan, alıcının sorusunu sormadan cevaplayan ve onu tekrar geri getiren ilandır. İlanınızın yanında alıcıya şunlar sunulur:'),
'<div>'+tab(['Özellik','Alıcıya faydası'],[
['Kendi dili ve parası','Beş dil; sterlin, euro, dolar ya da sık güncellenen kurla TL.'],
['Toplam maliyet','Satılıkta tapu harcı, KDV, damga, avukat, trafo; kiralıkta peşin kira, depozito, komisyon, aidat.'],
['Fiyat düştü bildirimi','Fiyatı indirdiğiniz an, haber isteyen alıcının telefonuna bildirim gider. İlanda “🔻 Fiyat düştü” görünür.'],
['Kayıtlı ve akıllı arama','“Girne’de denize yakın bahçeli 2+1” diye cümleyle arar; uyan yeni ilan eklenince bildirim alır.'],
['Bilgi ve güven','Tapu türü, harita, yakındaki okul, market ve plaj, bölgenin m² fiyat eğilimi, ilan tarihi, “✔ Doğrulanmış” ve teyit satırları.'],
['Karşılaştırma','4 ilana kadar yan yana: fiyat, m² fiyatı, oda, tapu, denize uzaklık ve özellikler.'],
['Kredi ve kira getirisi','Aylık taksit; yatırımcı için brüt/net getiri ve kendini ödeme süresi.'],
['Alan çevirici','Arsada m², dönüm (1.338 m²), ayakkare ve akre arasında anında çeviri.'],
['Galeri ve iletişim','Tam ekran galeri, 360° tur; telefon, hazır WhatsApp mesajı, mesaj formu, görüntülü gezi.']])+
'<p class="not">Site yeni açıldığı için bazı ilanlar tanıtım amaçlı örnektir ve “Örnek ilan” etiketiyle işaretlidir; gerçek ilanlar geldikçe kaldırılacaktır.</p></div>',
'<h2 style="margin:0"><span class="no">12</span>Sık sorulanlar</h2>',
iki(b('Google’da üst sırada değilsiniz, neden ilan vereyim?','Haklısınız, yeniyiz; bu yüzden ilk 100 danışmana ve ilk 100 firmaya 12 ay ücretsiz. İlanınız ek emek olmadan beş dilde ve sosyal medyada görünür; ilgiyi her ay rakamla raporluyoruz.'),
b('Başka sitelerdeki ilanlarımı bırakmam gerekir mi?','Hayır. Aynı ilan, eklentiyle diğer sitelere de aktarılır; AdaCasa ek bir vitrin olur.'),
b('12 ay sonra ne olacak?','30 gün önce haber veririz. Devam ederseniz Basic £19, Standart £39 ya da Premium £59; etmezseniz ilanlarınız yayında kalır, yalnızca yeni ilan ekleme ve paket özellikleri durur.'),
b('Müşterilerim başkasına gider mi?','Hayır. Kayıtlar yalnız sizin panelinizdedir. İlan havuzunda da müşterinizin adı ve telefonu paylaşılmaz.')),
'''<div><div class="iletisim"><div><h3>Bugün başlayın</h3><p>1. adacasa.com → Kayıt ol · 2. Panelim → Telegram’ı bağla · 3. İlk ilanı Telegram’dan gönderin · 4. Panelim → Bildirimler → Bildirimleri aç. Zamanınız yoksa ofisinize gelip ilk kurulumu birlikte yaparız.</p><p style="margin-top:2mm"><b>Umut Demir Özdemir</b> · AdaCasa Kurucu<br>WhatsApp: <b>+90 548 857 01 07</b> · bilgi@adacasa.com · adacasa.com</p></div><img src="qr-whatsapp.svg" alt="WhatsApp QR kodu"></div>
<p class="not">Ekran adları sitenin Türkçe arayüzüne göredir. Maliyet hesabı ve tapu bilgileri genel bilgidir; alıcılarınızı bağımsız bir avukata yönlendirin.</p></div>''']

def sayfa(i,x):return f'<section class="sayfa s{i}"><div class="ust"><span class="w">Ada<em>Casa</em></span><span>Emlakçı Rehberi</span></div><div class="govde">'+'\n'.join(x)+f'</div><div class="alt"><span>AdaCasa Emlakçı Rehberi</span><span>{i}</span></div></section>'
html='<!doctype html><html lang="tr"><head><meta charset="utf-8"><title>AdaCasa Emlakçı Rehberi – Baskı (8 sayfa)</title><link rel="stylesheet" href="ortak.css"><style>'+stil+ek+'</style></head><body>'+kapak+''.join(sayfa(i+2,x) for i,x in enumerate([s2,s3,s4,s5,s6,s7,s8]))+'</body></html>'
open('rehber-8.html','w').write(html)
