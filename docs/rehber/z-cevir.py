# Kullanım: python3 z-cevir.py → z-brosur.html'nin başlığıyla ceviri/z-brosur-{dil}.govde.html'den z-brosur-{dil}.html üretir (ru, de, ar).
import pathlib, re
kok = pathlib.Path(__file__).parent
bas = (kok / 'z-brosur.html').read_text().split('<!-- 1. YÜZ -->')[0]
src = (kok / 'crm-cevir.py').read_text()
ek = re.search(r'ek = f"""(.*?)"""', src, re.S).group(1)
F = '../../wordpress/wp-content/themes/adacasa-theme/assets/fonts/'
ek = ek.replace('{{', '{').replace('}}', '}').replace('{F}', F).replace('{KIRIL}', 'U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116')
ek += """<style>
.ustb,.yol,.yeni,.marka small{font-family:Int,SansAr,Arial,sans-serif}
.adim .n,.kapak .ozet b,.kapak .kutu b,.kim b{font-family:Cor,NaskhAr,Georgia,serif}
</style>
"""
rtl = """<style>
[dir=rtl] .sayfa{line-height:1.55}
[dir=rtl] .ustb,[dir=rtl] .marka small,[dir=rtl] .yeni{letter-spacing:0}
[dir=rtl] .kapak .ozet div{border-left:0;border-right:.6mm solid var(--navy);padding-left:0;padding-right:3mm}
[dir=rtl] .ornek{border-left:0;border-right:.5mm solid var(--gold);padding-left:0;padding-right:2.5mm}
[dir=rtl] ul.t li{padding-left:0;padding-right:4mm}
[dir=rtl] ul.t li::before{left:auto;right:0}
[dir=rtl] th,[dir=rtl] td{text-align:right}
[dir=rtl] .yeni{margin-left:0;margin-right:1mm}
[dir=rtl] .marka{direction:ltr;justify-content:flex-end}
[dir=rtl] h3{font-size:10.8pt}
[dir=rtl] .ltr{direction:ltr;unicode-bidi:isolate;white-space:nowrap}
</style>
"""
# panel başına sıkıştırma: {dil: {(yüz, panel): (punto, satır aralığı)}}
SIK = {'ru': {(1, 3): (8.8, 1.38), (2, 3): (9.0, 1.4)}, 'de': {(1, 3): (8.7, 1.37), (2, 3): (8.8, 1.38)}, 'ar': {}}
def sik(dil):
    out = []
    for (y, p), (pt, lh) in SIK[dil].items():
        s = f'section.sayfa:nth-of-type({y}) .p{p}'
        out.append(f'{s}{{font-size:{pt}pt;line-height:{lh}}}{s} h3{{margin:2.4mm 0 .4mm;font-size:10.6pt}}{s} table{{font-size:{pt-0.6}pt}}{s} th,{s} td{{padding-top:1.1mm;padding-bottom:1.1mm}}')
    return '<style>\n' + '\n'.join(out) + '\n</style>\n' if out else ''
BASLIK = {'ru': 'AdaCasa — брошюра', 'de': 'AdaCasa — Broschüre', 'ar': 'AdaCasa — كتيّب'}
for dil in ['ru', 'de', 'ar']:
    g = kok / 'ceviri' / f'z-brosur-{dil}.govde.html'
    if not g.exists():
        continue
    h = bas.replace('<html lang="tr">', f'<html lang="{dil}"' + (' dir="rtl"' if dil == 'ar' else '') + '>')
    h = h.replace('<title>AdaCasa Z Broşür</title>', f'<title>{BASLIK[dil]}</title>') + ek + (rtl if dil == 'ar' else '') + sik(dil)
    govde = g.read_text()
    if dil == 'ar':
        govde = re.sub('⁦(.*?)⁩', r'<span class="ltr">\1</span>', govde)
        parca = re.split(r'(<[^>]+>)', govde)
        ic = False
        for i, p in enumerate(parca):
            if p.startswith('<'):
                ic = p == '<span class="ltr">' or (ic and p != '</span>')
                continue
            if not ic:
                parca[i] = re.sub(r'(?<![\w.])(/[a-z]+|#\d+|\d+°)', r'<span class="ltr">\1</span>', p)
        govde = ''.join(parca)
    (kok / f'z-brosur-{dil}.html').write_text(h + govde + '\n</body></html>\n')
    print('yazıldı', dil)
