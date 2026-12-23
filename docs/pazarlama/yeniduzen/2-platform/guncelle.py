# v2 metni: v1 Word dosyası + yeni özellikler. python3 guncelle.py  (kapak.jpg önce çizilmiş olmalı)
import docx,copy
d=docx.Document('Yeniduzen-AdaCasa-platform-haber-v1.docx');P=d.paragraphs
def yaz(p,t):
    p.runs[0].text=t
    for r in p.runs[1:]:r.text=''
def ekle(once,ornek,t):
    e=copy.deepcopy(ornek._p);once._p.addprevious(e);yaz(docx.text.paragraph.Paragraph(e,once._parent),t)
H,N=P[4],P[5]
yaz(P[1],P[1].text.replace("ilk 100 emlak ofisine 1 yıl ücretsiz kullanım sunuyor","ilk 100 emlak danışmanına ve ilk 100 firmaya 1 yıl ücretsiz kullanım sunuyor"))
yaz(P[7],P[7].text+" İlanı doğrulanan ve ofis belgeleri onaylanan üyeler sitede ayrı rozetlerle gösteriliyor.")
ekle(P[8],N,"Ofisler, sistemdeki paylaşım havuzu (MLS) sayesinde ilanlarını ve müşteri taleplerini birbirleriyle paylaşarak ortak satış yapabiliyor. Tarayıcı eklentisi ise AdaCasa'ya girilen ilanın diğer ilan sitelerinin formlarına aktarılmasını sağlıyor; son onayı yine emlakçı veriyor.")
ekle(P[8],H,"Alıcı ve kiracı için akıllı arama")
ekle(P[8],N,"Girne, Lefkoşa, Gazimağusa ya da İskele'de satılık veya kiralık ev arayanlar, ne istediklerini günlük dille yazarak ya da söyleyerek arama yapabiliyor; sitedeki yapay zekâ asistanı beş dilde soruları yanıtlıyor. İlan sayfalarında fiyat geçmişi, yaklaşık toplam maliyet, kredi ve kira getirisi hesaplayıcıları ile yakındaki okul, hastane ve market gibi noktalar yer alıyor. Kullanıcılar fiyatı düşen ya da aradıkları özelliklere uyan ilanlar için bildirim alabiliyor.")
ekle(P[8],H,"İnşaat firmalarına proje sayfası")
ekle(P[8],N,"İnşaat firmaları projelerini beş dilde yayımlayabiliyor; daire stok durumunu, ödeme planını ve inşaatın ilerleyişini aynı sayfada paylaşabiliyor. Proje broşürü beş dilde PDF olarak indirilebiliyor.")
yaz(P[10],P[10].text.replace("AdaBook komisyon almıyor;","AdaBook şu an komisyon almıyor;"))
ekle(P[11],N,"Evini kendisi kiralamak isteyen mülk sahipleri de aynı anda iki kiralık ilanı 180 gün boyunca ücretsiz yayımlayabiliyor.")
yaz(P[11],"İlk üyelere 1 yıl ücretsiz")
yaz(P[12],P[12].text.replace("ilk 100 emlak ofisine 12 ay","ilk 100 emlak danışmanına ve ilk 100 emlak ofisi ile inşaat firmasına 12 ay"))
yaz(P[17],P[17].text.replace("müşteri takibi, mülk","müşteri takibi, ofisler arası paylaşım, mülk"))
# 23.12 ölçümü: taslak ~30-40 sn; yayın emlakçı onayından sonra
def deg(i,a,b):
    assert P[i].text.count(a)==1,(i,a); yaz(P[i],P[i].text.replace(a,b))
yaz(P[0],"KKTC'de emlak ilanı artık 1 dakikada hazır, 5 dilde yayında: Yerli platform AdaCasa")
deg(1,"fotoğraf ve sesli mesajla 1 dakikada yayımlayabildiği, ilanları Türkçe, İngilizce, Rusça, Almanca ve Arapça olarak aynı anda yayına alan","fotoğraf ve sesli mesajla 1 dakikada hazırlayabildiği, onaylanan ilanları Türkçe, İngilizce, Rusça, Almanca ve Arapça yayına alan")
deg(14,"bir dakika sonra ilanı beş dilde yayında oluyor.","bir dakika içinde ilanı onayına hazır oluyor; onayladığında beş dilde yayına giriyor.")
# anahtar ifadeler (doğal, düz yazı) ve tıklanabilir bağlantılar (yalnız marka adı/adres metniyle)
deg(3,"KKTC'de geliştirilen AdaCasa (adacasa.com), bu işi","Kuzey Kıbrıs'ta satılık ve kiralık ev ilanlarını yayımlayan yerli platform AdaCasa, bu işi")
deg(17,"Kuzey Kıbrıs için satılık, kiralık ve günlük kiralık konut ilanlarını","KKTC emlak ilanlarını (satılık, kiralık ve günlük kiralık)")
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
def bagla(p,metin,url):
    run=[x for x in p.runs if metin in x.text][0];once,son=run.text.split(metin,1)
    h=OxmlElement('w:hyperlink');h.set(qn('r:id'),d.part.relate_to(url,docx.opc.constants.RELATIONSHIP_TYPE.HYPERLINK,is_external=True))
    lr=copy.deepcopy(run._r);sr=copy.deepcopy(run._r);run.text=once;run._r.addnext(h);h.append(lr);h.addnext(sr)
    a=docx.text.run.Run(lr,p);a.text=metin;a.font.underline=True;a.font.color.rgb=docx.shared.RGBColor(5,99,193)
    docx.text.run.Run(sr,p).text=son
import docx.opc.constants,docx.shared
bagla(P[3],"AdaCasa","https://adacasa.com/tr/")
bagla(P[15],"adacasa.com/tr/emlakcilar-icin/","https://adacasa.com/tr/emlakcilar-icin/")
bagla(P[17],"adacasa.com","https://adacasa.com/tr/")
for r in d.part.rels.values():
    if r.reltype.endswith('/image'):r.target_part._blob=open('kapak.jpg','rb').read()
d.save('Yeniduzen-AdaCasa-platform-haber.docx')
Q=docx.Document('Yeniduzen-AdaCasa-platform-haber.docx').paragraphs
o=[]
for i,p in enumerate(Q):
    t=p.text.strip()
    if not t:continue
    if i==0:o.append('BAŞLIK\n'+t)
    elif i==1:o.append('SPOT\n'+t+'\n\nMETİN')
    else:o.append(t)
NOT='\n\nBAĞLANTILAR (haberde tıklanabilir olmalı)\n1) Metnin ilk paragrafındaki "AdaCasa" -> https://adacasa.com/tr/\n2) "adacasa.com/tr/emlakcilar-icin/" -> https://adacasa.com/tr/emlakcilar-icin/\n3) "AdaCasa hakkında" bölümündeki "adacasa.com" -> https://adacasa.com/tr/'
open('metin.txt','w').write('\n\n'.join(o).replace('METİN\n\n','METİN\n').replace('AdaCasa hakkında\n\n','AdaCasa hakkında\n')+NOT+'\n')
