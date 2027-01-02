# Kullanım: python3 z-cevir.py → z-brosur.html'nin başlığı ve sığdırma betiğiyle ceviri/z-brosur-{dil}.govde.html'den z-brosur-{dil}.html üretir (en, ru, de, ar).
import pathlib, re
kok = pathlib.Path(__file__).parent
tr = (kok / 'z-brosur.html').read_text()
bas = tr.split('<!-- 1. YÜZ -->')[0]
betik = re.search(r'<script>.*?</script>', tr, re.S).group(0)
src = (kok / 'crm-cevir.py').read_text()
ek = re.search(r'ek = f"""(.*?)"""', src, re.S).group(1)
F = '../../wordpress/wp-content/themes/adacasa-theme/assets/fonts/'
ek = ek.replace('{{', '{').replace('}}', '}').replace('{F}', F).replace('{KIRIL}', 'U+0400-045F,U+0490-0491,U+04B0-04B1,U+2116')
ek += """<style>
.ust .k,.etiket,.yeni,.marka small,.kod,.pano h4,table th{font-family:Int,SansAr,Arial,sans-serif}
.ust .no,.neden .i,.neden b,.kutu b.bas,.akis b,.teklif .buyuk,.iletisim b,.adimlar div::before{font-family:Cor,NaskhAr,Georgia,serif}
</style>
"""
rtl = """<style>
[dir=rtl] .sayfa{line-height:1.5}
[dir=rtl] .ust .k,[dir=rtl] .marka small,[dir=rtl] .yeni,[dir=rtl] .etiket,[dir=rtl] .pano h4,[dir=rtl] table th{letter-spacing:0}
[dir=rtl] .ornek{border-left:0;border-right:.5mm solid var(--gold);padding-left:0;padding-right:2.4mm}
[dir=rtl] .lacivert .ornek{border-right-color:var(--gold2)}
[dir=rtl] ul.t li{padding-left:0;padding-right:3.4mm}
[dir=rtl] ul.t li::before{left:auto;right:0}
[dir=rtl] th,[dir=rtl] td{text-align:right}
[dir=rtl] table.fiyat td:last-child{text-align:left}
[dir=rtl] table.fark td+td,[dir=rtl] table.fark th+th{text-align:center}
[dir=rtl] .yeni,[dir=rtl] .etiket{margin-left:0;margin-right:1mm}
[dir=rtl] .marka{direction:ltr;justify-content:flex-end}
[dir=rtl] .pano>div>span{border-left:.25mm solid var(--line);border-right:.7mm solid var(--navy)}
[dir=rtl] .pano>div>span.s{border-right-color:#d4a72c}[dir=rtl] .pano>div>span.k{border-right-color:#c0392b}[dir=rtl] .pano>div>span.y{border-right-color:var(--ok)}
[dir=rtl] .serit div:not(:last-child)::after{content:"‹";right:auto;left:-1.5mm}
[dir=rtl] .mesaj{border-radius:2mm 2mm .4mm 2mm}
[dir=rtl] .ltr{direction:ltr;unicode-bidi:isolate;white-space:nowrap}
</style>
"""
# panel başına sıkıştırma: {dil: {(yüz, panel): (punto, satır aralığı)}}
SIK = {'en': {}, 'ru': {}, 'de': {}, 'ar': {}}
def sik(dil):
    out = []
    for (y, p), (pt, lh) in SIK[dil].items():
        s = f'section.sayfa:nth-of-type({y}) .p{p}'
        out.append(f'{s}{{font-size:{pt}pt;line-height:{lh}}}{s} h3{{margin:2.4mm 0 .4mm;font-size:10.6pt}}{s} table{{font-size:{pt-0.6}pt}}{s} th,{s} td{{padding-top:1.1mm;padding-bottom:1.1mm}}')
    return '<style>\n' + '\n'.join(out) + '\n</style>\n' if out else ''
BASLIK = {'en': 'AdaCasa — brochure', 'ru': 'AdaCasa — брошюра', 'de': 'AdaCasa — Broschüre', 'ar': 'AdaCasa — كتيّب'}
for dil in ['en', 'ru', 'de', 'ar']:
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
    (kok / f'z-brosur-{dil}.html').write_text(h + govde + '\n' + betik + '\n</body></html>\n')
    print('yazıldı', dil)
