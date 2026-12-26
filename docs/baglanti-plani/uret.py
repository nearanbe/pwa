import openpyxl
from openpyxl.styles import Font,PatternFill,Alignment,Border,Side
from openpyxl.worksheet.datavalidation import DataValidation
src=openpyxl.load_workbook('../KKTC-Emlak-Firmalari-Listesi.xlsx',read_only=True)
F={}
for r in list(src['Firma listesi'].iter_rows(values_only=True))[1:]:
    if r[1]: F[r[1]]=r
def tel(k):
    for n,r in F.items():
        if k.lower() in n.lower(): return ' / '.join(str(x) for x in (r[7],r[5]) if x)
    return 'sitesinden bakılacak'
A='https://adacasa.com'
W=openpyxl.Workbook()
H=PatternFill('solid',fgColor='0F4C5C'); T=Side(style='thin',color='D5DCE0'); B=Border(T,T,T,T)
def sayfa(ad,bas,sat,gen,not_=None):
    s=W.create_sheet(ad); i=1
    if not_:
        s.append([not_]); s.merge_cells(start_row=1,start_column=1,end_row=1,end_column=len(bas)); s['A1'].alignment=Alignment(wrap_text=True,vertical='center'); s['A1'].font=Font(italic=True,color='444444'); s.row_dimensions[1].height=48; i=2
    s.append(bas)
    for c in s[i]: c.font=Font(bold=True,color='FFFFFF'); c.fill=H; c.alignment=Alignment(wrap_text=True,vertical='center')
    for r in sat: s.append(r)
    for row in s.iter_rows(min_row=i,max_row=s.max_row):
        for c in row:
            c.border=B
            if c.row>i:
                c.alignment=Alignment(wrap_text=True,vertical='top')
                if isinstance(c.value,str) and c.value.startswith('https://') and ' ' not in c.value: c.hyperlink=c.value; c.font=Font(color='0563C1',underline='single')
        r=row[0].row
        if r>i: s.row_dimensions[r].height=max(18,15*max(sum(len(p)//max(1,int(g*1.05))+1 for p in str(c.value or '').split('\n')) for c,g in zip(row,gen))+4)
    for n,g in enumerate(gen): s.column_dimensions[openpyxl.utils.get_column_letter(n+1)].width=g
    s.freeze_panes=s.cell(i+1,1); s.sheet_view.zoomScale=110
    s.page_setup.orientation='landscape'; s.page_setup.fitToWidth=1; s.page_setup.fitToHeight=0; s.sheet_properties.pageSetUpPr=openpyxl.worksheet.properties.PageSetupProperties(fitToPage=True)
    return s
W.remove(W.active)
sayfa('1 Ne yapacağım',['Ne zaman','Yapılacak','Kim','Kaç dakika','Hangi mesaj'],[
['25 Aralık','Kimibilin ve Kıbrıs Manşet firma rehberlerine AdaCasa\'yı ekleyin.','Siz','30','Kimibilin metni sohbette; Kıbrıs Manşet için M6'],
['25 Aralık','Search Console > Bağlantılar ekranının görüntüsünü bana gönderin. Bugünkü sayıyı "başlangıç" olarak yazacağım.','Siz','3','-'],
['28 Aralık ziyaretleri','Her ofiste çıkmadan önce tek cümleyle isteyin: "Sitenizde ilanlarınızın AdaCasa sayfasına bir bağlantı koyar mısınız?" Evet derlerse aynı gün M1\'i gönderin.','Siz','Ofis başına 2','M1'],
['29 Aralık','InfoNorthCyprus formunu doldurun.','Siz','10','M2'],
['30 Aralık','Yenidüzen cevap verdi mi bakın. Haberi aynı anda iki gazeteye göndermeyin; önce Yenidüzen\'e "yayınlayacak mısınız?" diye sorun.','Siz','5','M3'],
['5 Ocak','Yenidüzen yayınlamadıysa ya da yayınlayıp bitirdiyse Havadis\'e gönderin (metnin başı değiştirilmiş hâliyle).','Siz (yeni metni ben yazarım)','10','M4'],
['6-8 Ocak','Öğrenci rehberlerini üniversitelere ve öğrenci sitelerine gönderin. Yarıyıl öncesi doğru zaman.','Siz','40','M5'],
['12 Ocak','Emlak Haberi\'ne (Türkiye) yazın. Ücret isterlerse ödemeyin, bana söyleyin.','Siz','10','M4'],
['15 Ocak','Cevap vermeyenlere BİR kez hatırlatma. Sonra bırakın.','Siz','20','M7'],
['23 Ocak','Bağlantı ekranını tekrar gönderin, neyin işe yaradığına birlikte bakalım.','Siz + Claude','10','-'],
['Şubat ve sonrası','Ayda bir: yeni üye ofislerden bağlantı isteyin; tapu ve öğrenci rehberlerini yeni haberler çıktıkça güncelleyip gazetecilere bilgi notu gönderin.','Siz + Claude','Ayda 60','M1, M4'],
],[20,75,20,14,30],'AdaCasa bağlantı kazanma planı, 24 Aralık 2026. Hiçbir adımda ödeme yok. Mesajları siz gönderirsiniz; her yere en çok 1 mesaj ve 1 hatırlatma.')
D=[
[1,'Üye olan / ziyaret edilen ofisler','Emlak ofisi','Ofisin kendi AdaCasa sayfası','Konuyla en ilgili bağlantı; ofisin de ilanı daha çok görülür','M1','Ziyaret listeniz'],
[1,'Yenidüzen','Gazete',A+'/tr/','Haber metni hazır; site adresi tıklanabilir olmalı','M3','Görüştüğünüz kişi'],
[1,'InfoNorthCyprus','İngilizce rehber',A+'/en/','Emlakçılar sayfasındaki firmalara normal bağlantı veriyor (kontrol edildi)','M2','https://www.infonorthcyprus.com/advertise'],
[1,'Havadis Gazetesi','Gazete',A+'/tr/','8 Eylül 2026\'da başka bir yeni emlak sitesinin açılışını haber yapmış ve normal bağlantı vermiş (kontrol edildi)','M4','https://www.havadiskibris.com/kunye/'],
[1,'Kimibilin','Firma rehberi',A,'Ücretsiz kayıt, emlak bölümü var. Bağlantı verip vermediği belli değil','Hazır metin','https://kimibilin.com/firmalar-icin/'],
[1,'Kıbrıs Manşet firma rehberi','Firma rehberi',A,'"İnşaat & Emlak" bölümü var. Ücret yazmıyor; isterlerse vazgeçin','M6','https://www.kibrismanset.com/rehber'],
[2,'Unwins Estate Agents','Emlak ofisi','Ofisin AdaCasa sayfası','Sitesinde ilan sitelerindeki kendi sayfasına bağlantı veriyor, bizi de ekleyebilir','M1',tel('Unwin')],
[2,'Acorn Estate','Emlak ofisi','Ofisin AdaCasa sayfası','Aynı neden','M1',tel('Acorn')],
[2,'Property Stop North Cyprus','Emlak ofisi','Ofisin AdaCasa sayfası','İlan sitelerine bağlantı veriyor','M1',tel('Property Stop')],
[2,'Sebastian Real Estate','Emlak ofisi','Ofisin AdaCasa sayfası','İlan sitesine bağlantı veriyor','M1','+90 542 872 05 05 / sebastianemlak@gmail.com'],
[2,'Zeki Basri Estate','Emlak ofisi','Ofisin AdaCasa sayfası','İlan sitesine bağlantı veriyor','M1','+90 548 824 38 27 / zeki_basri@hotmail.com'],
[2,'Landmark Estate','Emlak ofisi','Ofisin AdaCasa sayfası','Sitesinde ayrı bir "Bağlantılar" sayfası var','M1',tel('Landmark')],
[2,'ODTÜ Kuzey Kıbrıs, kampüs dışı konut sayfası','Üniversite',A+'/odtu-kuzey-kibris-yakini-kiralik-ev/','Kampüs dışı ev sayfası var, bizim tam bu konuda yazımız var','M5','ncc@metu.edu.tr'],
[2,'Lefke Avrupa Üniversitesi','Üniversite',A+'/lefke-avrupa-universitesi-yakini-kiralik-daire/','Lefke kiralık aramalarında Google\'da görünmeye başladık','M5','info@eul.edu.tr'],
[2,'Doğu Akdeniz Üniversitesi, uluslararası ofis','Üniversite',A+'/en/blog/student-accommodation-north-cyprus/','Yabancı öğrenci çok; rehber 5 dilde','M5','info@emu.edu.tr'],
[2,'Study in North Cyprus','Öğrenci sitesi',A+'/en/blog/student-accommodation-north-cyprus/','2026 konaklama rehberi var; şu an başka sitelere bağlantı vermiyor, şans orta','M5','info@northcypruseducation.com'],
[2,'Eleman.net, Kıbrıs öğrenci yazısı','Rehber yazı',A+'/kktc-ogrenci-kiralik-ev-rehberi/','Yazıda ev arama sitelerinin adları sayılıyor, biz yokuz','M5','https://www.eleman.net/is-rehberi/egitim/kibris-ta-universite-kazanan-ogrencilerin-yapmasi-gerekenler-h13929'],
[3,'Emlak Haberi (Türkiye)','Sektör gazetesi',A+'/tr/','KKTC emlak sitesi haberi yapmış, ama karışık bağlantı işaretleri ücretli yazı olabileceğini düşündürüyor','M4','https://www.emlakhaberi.com/iletisim'],
[3,'Kıbrıs Türk Emlakçılar Birliği','Meslek birliği',A+'/tr/emlakcilar-icin/','Bağlantıdan çok güven kazandırır; üyelerine tanıtım isteyin','M1 uyarlanır','https://kibristurkemlakcilarbirligi.com/'],
[3,'Teknopark Kıbrıs','Teknoloji merkezi',A+'/tr/','Yalnız gerçekten başvuracaksanız; sırf bağlantı için değmez','-','https://www.kibristeknopark.com/'],
]
s=sayfa('2 Hedef listesi',['Öncelik','Yer','Tür','Bağlantı hangi sayfamıza?','Neden burası?','Mesaj','İletişim','Durum','Tarih','Not'],[r+['Yapılmadı','',''] for r in D],[9,30,16,62,46,12,48,16,13,24],'Durum sütununu açılır listeden değiştirin. Üniversite sayfaları dışındaki sitelerin çoğu 24 Aralık 2026\'da açılıp kontrol edildi. Hiçbirine henüz yazılmadı. Ofislerden bağlantı istemeden önce AdaCasa\'ya üye olmaları gerekir.')
dv=DataValidation(type='list',formula1='"Yapılmadı,Gönderildi,Hatırlatıldı,Bağlantı verdi,Haber oldu,Hayır dedi"'); s.add_data_validation(dv); dv.add(f'H3:H{s.max_row+40}')
s.auto_filter.ref=f'A2:J{s.max_row}'
sayfa('3 Hazır mesajlar',['Kod','Kime','Konu','Mesaj'],[
['M1','Emlak ofisine (WhatsApp)','-',"Merhaba, bugünkü görüşme için teşekkür ederim. İlanlarınızın AdaCasa sayfası: [ofisin AdaCasa bağlantısı]\nWeb sitenizin alt kısmına ya da iletişim sayfanıza bu bağlantıyı ekleyebilir misiniz? Yazı olarak \"İlanlarımız AdaCasa'da\" yeterli. Böylece yabancı müşterileriniz ilanlarınızı beş dilde görebilir. Sitenizle ilgilenen kişiye bu mesajı iletmeniz yeterli olur."],
['M2','InfoNorthCyprus (form)','Listing for AdaCasa in your directory',"Hello,\nI run AdaCasa (https://adacasa.com), a property listing site for North Cyprus. Listings are available in English, Turkish, Russian, German and Arabic, and are posted by estate agents, developers and owners.\nYour directory is one of the few written for foreign residents, so I would like to have AdaCasa listed there. Could you tell me whether a directory listing is free or paid, and please send your media kit?\nWe also have a plain-English guide to the new digital land registry, which your readers may find useful: https://adacasa.com/en/blog/north-cyprus-digital-land-registry-takbis/\nKind regards,\n[adınız], AdaCasa"],
['M3','Yenidüzen','AdaCasa haberi hakkında',"Merhaba, size ilettiğimiz AdaCasa haberini yayınlamayı düşünüyor musunuz? Yayınlanacaksa metindeki adacasa.com adresinin tıklanabilir olmasını rica ederim. Uygun değilse de haber verirseniz sevinirim, metni başka bir gazeteyle paylaşmadan önce sizden duymak isterim."],
['M4','Havadis / Emlak Haberi','Haber önerisi: KKTC\'de ilanlar beş dilde yayınlanıyor',"Merhaba, ben AdaCasa'nın kurucusu [adınız]. Kuzey Kıbrıs'taki emlak ilanlarını beş dilde yayınlayan yerli bir platform kurduk. Emlakçı fotoğrafları gönderip evi sesli anlatıyor, ilan taslağı onayına hazırlanıyor. Okurlarınızın ilgisini çekeceğini düşündüğüm haber metnini ve görselini ekte gönderiyorum. Sorularınızı yanıtlamaktan memnun olurum.\nTelefon: [telefonunuz]\n\n(Not: Göndermeden önce benden Yenidüzen'dekinden farklı yazılmış metni isteyin.)"],
['M5 (TR)','Üniversite / öğrenci sitesi','Öğrenciler için kiralık ev rehberi',"Merhaba, Kuzey Kıbrıs'ta okuyacak öğrenciler için ücretsiz bir kiralık ev rehberi hazırladık: sözleşmede nelere bakılır, depozito nasıl korunur, sahte ilan nasıl anlaşılır.\n[2. sayfadaki ilgili bağlantı]\nReklam değil, bilgi yazısı. Konaklama sayfanızda öğrencilere faydalı kaynak olarak yer verir misiniz? Eksik ya da hatalı gördüğünüz bir yer olursa düzeltiriz.\n[adınız], AdaCasa"],
['M5 (EN)','Uluslararası ofis / Study in North Cyprus','Renting guide for students in North Cyprus',"Hello,\nWe wrote a free guide for students renting in North Cyprus. It covers what to check in the contract, how to protect a deposit and how to spot a fake listing. It is available in English, Turkish, Russian, German and Arabic:\nhttps://adacasa.com/en/blog/student-accommodation-north-cyprus/\nWould you consider adding it to your accommodation page as a resource for students? If you notice anything missing or wrong, we will correct it.\nKind regards,\n[adınız], AdaCasa (a property listing site)"],
['M6','Kıbrıs Manşet rehberi','Firma açıklaması',"AdaCasa, Kuzey Kıbrıs'taki emlak ofisleri, inşaat firmaları ve ev sahiplerinin ilanlarını beş dilde yayınlayan internet platformudur. Satılık ve kiralık evler, günlük kiralıklar, arsalar ve yeni konut projeleri adacasa.com adresinde yer alır."],
['M7','Hatırlatma (tek sefer)','Aynı konu başlığı',"Merhaba, geçen haftaki mesajımı görme fırsatınız oldu mu? Uygun değilse sorun değil, tekrar yazmayacağım. İyi çalışmalar."],
],[10,26,30,110],'Köşeli parantez [ ] içindeki yerleri doldurun. Mesajları toplu göndermeyin, her birini ayrı yollayın.')
sayfa('4 Sayfalarımız',['Sayfa','Ne işe yarar?','Son 30 gün Google (24 Kasım - 23 Aralık)','Kime önerilir?'],[
[A+'/kktc-dijital-tapu-takbis/','Dijital tapu rehberi; en güçlü sayfamız','18 tıklama, 445 gösterim, ortalama 9. sıra','Gazeteler, avukatlar, emlak ofisleri'],
[A+'/takbis-kktc-web-tapu-kaydi/','Web tapuya nasıl kayıt olunur','3 tıklama, 160 gösterim, ortalama 10. sıra','Gazeteler, avukatlar'],
[A+'/kktc-tapu-kaydi-sorgulama/','Koçan ve parsel kontrolü','1 tıklama, 36 gösterim, ortalama 8. sıra','Avukatlar, yatırımcı siteleri'],
[A+'/kktc-ogrenci-kiralik-ev-rehberi/','Öğrenci kiralık rehberi (5 dilde benzerleri var)','Bu listede ölçüm alınmadı','Üniversiteler, öğrenci siteleri'],
[A+'/tr/satilik/girne/','Bağlantıya en çok ihtiyacı olan sayfalardan','Daire süzgeci: 1 tıklama, 376 gösterim, ortalama 43. sıra','Gazete haberinde ikinci bağlantı olabilir'],
[A+'/tr/','Ana sayfa','3 tıklama, 99 gösterim, ortalama 20. sıra','Rehber kayıtları, haberler'],
],[52,45,44,40],'Bağlantıların hepsi ana sayfaya gitmesin. Her yere en uygun sayfayı verin.')
sayfa('5 Kurallar ve hedef',['Konu','Kural'],[
['Para','Sıralama için bağlantı satın almayın. Google bunu spam sayıyor; çoğunu yok sayar, belirgin durumda ceza verir.'],
['Ücretli reklam','İsterseniz verebilirsiniz; bağlantı "sponsored" ya da "nofollow" işaretli olmalı. Ziyaretçi getirir, sıralamaya katkı beklemeyin.'],
['Karşılık','Ofise bağlantı karşılığında indirim, puan ya da bedava paket vermeyin. Bu da satın alma sayılıyor.'],
['Bağlantı yazısı','"AdaCasa" ya da "adacasa.com" yeterli. "Girne satılık daire" gibi yazılar istemeyin.'],
['Vitrin kodu','Ofis sitesine konan AdaCasa vitrini faydalı ama kutunun içindeki bağlantı ofisin sitesinden verilmiş sayılmayabilir. Bu yüzden M1 ile ayrıca normal bağlantı isteyin.'],
['30 gün hedefi','En az 4 farklı siteden bağlantı. Bu bir hedef, garanti değil.'],
['90 gün hedefi','En az 10-12 farklı site; bunların biri gazete, biri üniversite ya da öğrenci sitesi.'],
['Ne zaman etki eder?','Google\'daki değişim haftalar, bazen aylar sürer. Tapu ve öğrenci yazılarında daha erken görülebilir.'],
['Asıl engel','Girne satılık gibi büyük aramalarda bağlantı tek başına yetmez. Sitede yeterli gerçek ilan olması şart; ofis ziyaretleri bu yüzden en önemli iş.'],
],[24,110])
W.save('AdaCasa-Baglanti-Plani.xlsx'); print([ (r[1],r[6]) for r in D[6:12]])
