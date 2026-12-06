# Kullanım: python3 rehber-cevir.py  → rehber-a4.html'nin başlığını (stiller) alıp
# ceviri/rehber-a4-{dil}.govde.html gövdeleriyle rehber-a4-{dil}.html üretir (ru, de, ar).
import pathlib, re, importlib.util
kok = pathlib.Path(__file__).parent
kaynak = (kok / 'rehber-a4.html').read_text()
bas = kaynak.split('<!-- 1 KAPAK -->')[0]
# yazı tipi (Kiril/Arapça) ve RTL stilleri CRM çevirisiyle ortak
src = (kok / 'crm-cevir.py').read_text()
ek = re.search(r'ek = f"""(.*?)"""', src, re.S).group(1)
F = '../../wordpress/wp-content/themes/adacasa-theme/assets/fonts/'
KIRIL = 'U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116'
ek = ek.replace('{{', '{').replace('}}', '}').replace('{F}', F).replace('{KIRIL}', KIRIL)
ek += """<style>
.ust,.yol,.yeni,.kapak .ustb,.marka small,.alt{font-family:Int,SansAr,Arial,sans-serif}
.adim .n,.kapak .ozet b{font-family:Cor,NaskhAr,Georgia,serif}
</style>
"""
rtl = """<style>
[dir=rtl] .sayfa{line-height:1.62}
[dir=rtl] .ust,[dir=rtl] .kapak .ustb,[dir=rtl] .marka small,[dir=rtl] .yeni{letter-spacing:0}
[dir=rtl] h2 .no{margin-right:0;margin-left:3mm}
[dir=rtl] ul.t li{padding-left:0;padding-right:4mm}
[dir=rtl] ul.t li::before{left:auto;right:0}
[dir=rtl] th,[dir=rtl] td{text-align:right}
[dir=rtl] .ornek{border-left:0;border-right:.6mm solid var(--gold);padding:1mm 3mm 1mm 0}
[dir=rtl] .kapak .icindekiler b{margin-right:0;margin-left:2mm}
[dir=rtl] .yeni{margin-left:0;margin-right:1mm}
[dir=rtl] .marka{direction:ltr;justify-content:flex-end}
[dir=rtl] h3{font-size:13.5pt}
[dir=rtl] .adim h3{font-size:12.8pt}
</style>
"""
# sayfa başına sıkıştırma: {dil: {sayfa: (punto, satır aralığı)}}
SIK = {
    'ru': {},
    'de': {},
    'ar': {},
}
def sik(dil):
    out = []
    for n, (pt, lh) in SIK[dil].items():
        s = f'section.sayfa:nth-of-type({n})'
        out.append(f'{s}{{font-size:{pt}pt;line-height:{lh}}}{s} table{{font-size:{pt-0.5}pt}}'
                   f'{s} th,{s} td{{padding:1.5mm 2.2mm}}{s} h3{{margin-top:4mm}}{s} h2{{font-size:23pt}}{s} .giris{{margin-bottom:3.5mm}}')
    return '<style>\n' + '\n'.join(out) + '\n</style>\n' if out else ''
BASLIK = {'ru': 'AdaCasa — руководство для агентов', 'de': 'AdaCasa — Leitfaden für Makler', 'ar': 'AdaCasa — دليل الوكلاء العقاريين'}
for dil in ['ru', 'de', 'ar']:
    g = kok / 'ceviri' / f'rehber-a4-{dil}.govde.html'
    if not g.exists():
        continue
    h = bas.replace('<html lang="tr">', f'<html lang="{dil}"' + (' dir="rtl"' if dil == 'ar' else '') + '>')
    h = h.replace('<title>AdaCasa Emlakçı Rehberi</title>', f'<title>{BASLIK[dil]}</title>')
    h = h + ek + (rtl if dil == 'ar' else '') + sik(dil)
    (kok / f'rehber-a4-{dil}.html').write_text(h + g.read_text() + '\n</body></html>\n')
    print('yazıldı', dil)
