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
ekle(P[8],N,"Ev arayanlar ne istediklerini günlük dille yazarak ya da söyleyerek arama yapabiliyor; sitedeki yapay zekâ asistanı beş dilde soruları yanıtlıyor. İlan sayfalarında fiyat geçmişi, yaklaşık toplam maliyet, kredi ve kira getirisi hesaplayıcıları ile yakındaki okul, hastane ve market gibi noktalar yer alıyor. Kullanıcılar fiyatı düşen ya da aradıkları özelliklere uyan ilanlar için bildirim alabiliyor.")
ekle(P[8],H,"İnşaat firmalarına proje sayfası")
ekle(P[8],N,"İnşaat firmaları projelerini beş dilde yayımlayabiliyor; daire stok durumunu, ödeme planını ve inşaatın ilerleyişini aynı sayfada paylaşabiliyor. Proje broşürü beş dilde PDF olarak indirilebiliyor.")
yaz(P[10],P[10].text.replace("AdaBook komisyon almıyor;","AdaBook şu an komisyon almıyor;"))
ekle(P[11],N,"Evini kendisi kiralamak isteyen mülk sahipleri de aynı anda iki kiralık ilanı 180 gün boyunca ücretsiz yayımlayabiliyor.")
yaz(P[11],"İlk üyelere 1 yıl ücretsiz")
yaz(P[12],P[12].text.replace("ilk 100 emlak ofisine 12 ay","ilk 100 emlak danışmanına ve ilk 100 emlak ofisi ile inşaat firmasına 12 ay"))
yaz(P[17],P[17].text.replace("müşteri takibi, mülk","müşteri takibi, ofisler arası paylaşım, mülk"))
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
open('metin.txt','w').write('\n\n'.join(o).replace('METİN\n\n','METİN\n').replace('AdaCasa hakkında\n\n','AdaCasa hakkında\n')+'\n')
