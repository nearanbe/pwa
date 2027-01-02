# Kullanım: python3 crm-cevir.py  → crm-pro.html'nin başlığını (stiller) alıp
# ceviri/crm-pro-{dil}.govde.html gövdeleriyle crm-pro-{dil}.html üretir.
import pathlib
kok = pathlib.Path(__file__).parent
kaynak = (kok / 'crm-pro.html').read_text()
bas = kaynak.split('<!-- 1 KAPAK -->')[0]
F = '../../wordpress/wp-content/themes/adacasa-theme/assets/fonts/'
KIRIL = 'U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116'
ek = f"""<style>
@font-face{{font-family:Cor;src:url({F}cormorant-garamond-cyrillic-600-normal.woff2);font-weight:600;unicode-range:{KIRIL}}}
@font-face{{font-family:Int;src:url({F}inter-cyrillic-400-normal.woff2);font-weight:400;unicode-range:{KIRIL}}}
@font-face{{font-family:Int;src:url({F}inter-cyrillic-600-normal.woff2);font-weight:600;unicode-range:{KIRIL}}}
@font-face{{font-family:SansAr;src:url(fonts/noto-sans-arabic-arabic-400-normal.woff2);font-weight:400}}
@font-face{{font-family:SansAr;src:url(fonts/noto-sans-arabic-arabic-600-normal.woff2);font-weight:600}}
@font-face{{font-family:NaskhAr;src:url(fonts/noto-naskh-arabic-arabic-700-normal.woff2);font-weight:600}}
body{{font-family:Int,SansAr,Arial,sans-serif}}
h1,h2,h3,.ust .w,.marka .w,.saat .s,.buyuk,.soz{{font-family:Cor,NaskhAr,Georgia,serif}}
</style>
"""
rtl = """<style>
[dir=rtl] body{line-height:1.7}
[dir=rtl] .sayfa{line-height:1.7}
[dir=rtl] .ust{letter-spacing:0}
[dir=rtl] h2 .no{margin-right:0;margin-left:3mm}
[dir=rtl] ul.t li{padding-left:0;padding-right:4mm}
[dir=rtl] ul.t li::before{left:auto;right:0}
[dir=rtl] th,[dir=rtl] td{text-align:right}
[dir=rtl] .sor div{border-left:0;border-right:.6mm solid var(--gold);padding:.6mm 3.5mm .6mm 0}
[dir=rtl] .kapak .icindekiler b{margin-right:0;margin-left:2mm}
[dir=rtl] .ltr{direction:ltr;unicode-bidi:isolate;display:inline-block}
[dir=rtl] h3{font-size:13.5pt}
</style>
"""
sik = """<style>
.sayfa:not(.kapak){font-size:BOYUTpt;line-height:1.46}
.sayfa:not(.kapak) h2{font-size:22pt}
.iki h3{margin-top:3.2mm;font-size:13.5pt}
.iki{gap:0 7mm}
h2[style]{margin-top:6mm!important}
h3[style]{margin-top:5mm!important}
th,td{padding:1.6mm 2.2mm}
.saat{gap:1.6mm 4mm}
ul.t{gap:1.2mm}
.sor{gap:1.8mm}
.iletisim{padding:4mm 5mm}
</style>
"""
for dil, baslik in [('en', 'AdaCasa CRM Pro'), ('ru', 'AdaCasa CRM Pro'), ('de', 'AdaCasa CRM Pro'), ('ar', 'AdaCasa CRM Pro')]:
    g = kok / 'ceviri' / f'crm-pro-{dil}.govde.html'
    if not g.exists():
        continue
    h = bas.replace('<html lang="tr">', f'<html lang="{dil}"' + (' dir="rtl"' if dil == 'ar' else '') + '>')
    h = h + ek + (rtl if dil == 'ar' else sik.replace('BOYUT', {'en': '9.9', 'ru': '9.65', 'de': '9.6'}[dil]))
    (kok / f'crm-pro-{dil}.html').write_text(h + g.read_text() + '\n</body></html>\n')
    print('yazıldı', dil)
