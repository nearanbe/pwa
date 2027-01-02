# 28 Aralık ziyaret sırası: tek sayfa A4. python3 ziyaret-28-aralik.py -> .html ; PDF: node ile (aşağıda)
import html,urllib.parse as P
e=html.escape
R=[
("10:00","R","Sebastian Real Estate","0542 872 05 05","Kolordu Sok. Kortan İş Merkezi, Ofis 6E (Mahkemeler karşısı)","Girne","~51 ilan. Türkçe site, orta boy ofis: ilk görüşme için rahat bir başlangıç."),
("10:45","K","Avertiss Real Estate","0533 851 23 23","Yeni Liman Yolu, Port Tower No: 12","Girne","~78 ilan. 1 Aralık'ta e-posta gitti."),
("11:30","R","All Pro Homes","0533 876 41 41","CC Towers A Blok No: 5, Şht. Orhan Durusoy Sok. No: 48, Yukarı Girne","Girne","~145 ilan. Sitesinde Pzt–Cmt 09:00–17:00 yazıyor. İlanlarını izinle hızlı aktarabiliriz."),
("14:30","R","BD Investment","0392 444 12 13","Şht. Erol Drahonlu Sok. Berberoğlu Apt. D: 1, Yukarı Girne","Girne","542 ilan, günün en büyüğü. Tam XML verebilirler mi, sorun."),
("15:30","K","Fraser Properties","0392 816 08 14","20 Temmuz Kordonboyu Cad. 34B","Girne","~50 ilan, İngilizce çalışıyor. EN broşür götürün. 2 Aralık'ta e-posta gitti."),
("16:15","K","Unique Homes Cyprus","0548 821 02 21","Şht. Temel Şimşir Sok. Avangart Kyrenia, C Blok No: 3","Girne","~141 ilan. Hafta içi 09:00–17:00. EN broşür. Geç kalırsanız ertesi güne bırakın."),
]
rows=""
for s,t,f,tel,a,c,n in R:
    m="https://www.google.com/maps/search/?api=1&query="+P.quote(f"{f} {a} {c}")
    rows+=f'<tr class="{t}"><td class=s>{s}</td><td><span class="b {t}">{"Randevu" if t=="R" else "Çat kapı"}</span></td><td><b>{e(f)}</b><br><a href="tel:+9{tel.replace(" ","")}">{tel}</a></td><td>{e(a)}<br><a href="{e(m)}">Haritada aç</a></td><td>{e(n)}</td><td class=x>☐ Kaydoldu<br>☐ Düşünecek<br>☐ İstemiyor<br>☐ Aktarım izni</td></tr>'
open("ziyaret-28-aralik.html","w").write(f'''<!doctype html><html lang=tr><meta charset=utf-8><style>@page{{size:A4 landscape;margin:9mm}}body{{font:11.5px/1.4 "DejaVu Sans",Arial,sans-serif;color:#16324a;margin:0}}h1{{font-size:20px;margin:0}}p{{margin:4px 0 8px}}table{{width:100%;border-collapse:collapse}}th{{text-align:left;background:#0f3d5e;color:#fff;padding:5px 7px}}td{{border-bottom:1px solid #b9c8d3;padding:6px 7px;vertical-align:top}}.s{{font-size:17px;font-weight:700}}.b{{padding:2px 7px;border-radius:9px;white-space:nowrap;font-weight:700}}.b.R{{background:#d8efe2;color:#125a35}}.b.K{{background:#fdebc8;color:#6d4500}}.x{{white-space:nowrap}}a{{color:#0b5f96}}.g{{display:flex;gap:16px;margin-top:9px}}.g>div{{flex:1;border:1px solid #b9c8d3;border-radius:7px;padding:7px 10px}}h2{{font-size:13px;margin:0 0 3px}}ul{{margin:0;padding-left:16px}}</style>
<h1>AdaCasa · 28 Aralık Pazartesi · Girne merkez ve Yukarı Girne</h1><p>İç kullanım, ofise bırakmayın. Randevu saatleri öneridir; ofis onaylayınca yazın. Yılbaşı haftası olduğu için gitmeden arayın.</p>
<table><tr><th>Saat</th><th>Nasıl</th><th>Ofis</th><th>Adres</th><th>Not</th><th>Sonuç</th></tr>{rows}</table>
<div class=g><div><h2>Pazartesi 09:00 – telefon sırası</h2><ul><li>1. BD Investment &nbsp; 2. All Pro Homes &nbsp; 3. Sebastian</li><li>"10 dakika uğrasam, 11:30 mu uygun 14:30 mu?"</li><li>Randevu çıkmazsa o saate yedeklerden birini arayın.</li></ul></div>
<div><h2>Yedek · Karaoğlanoğlu yolu</h2><ul><li><b>Unwin Estates</b> 0533 824 35 33 · Terkan Plaza No: 1</li><li><b>Goldmark Estates</b> 0533 889 09 99 · Karaoğlanoğlu Cad. Ufuk Sok. No: 1 (~499 ilan)</li><li><b>Flagship Rentals</b> 0533 821 00 22 · 102A Karaoğlanoğlu</li></ul></div>
<div><h2>Çantada</h2><ul><li>Şarjlı telefon + taşınabilir şarj, Telegram botu açık</li><li>TR ve EN broşür, kartvizit, ziyaret kâğıdı</li><li>Hedef: 3–4 iyi görüşme, 1 kayıt</li></ul></div></div></html>''')
