# Kullanım: python3 insaat-cevir.py → rehber-a4.html'nin başlığını (stiller) alıp
# ceviri/insaat-{dil}.govde.html gövdeleriyle insaat-a4[-dil].html üretir (tr, en, ru, de, ar).
import pathlib, re
kok = pathlib.Path(__file__).parent
bas = (kok / 'rehber-a4.html').read_text().split('<!-- 1 KAPAK -->')[0]
src = (kok / 'rehber-cevir.py').read_text()
ns = {}
# rehber-cevir.py'deki ek (yazı tipleri) ve rtl stillerini aynen kullan
exec(src.split("# sayfa başına sıkıştırma")[0].replace("kaynak = (kok / 'rehber-a4.html').read_text()", "kaynak = ''").replace("bas = kaynak.split('<!-- 1 KAPAK -->')[0]", ''), {'__file__': str(kok / 'rehber-cevir.py')}, ns)
ek, rtl = ns['ek'], ns['rtl']
BASLIK = {'tr': 'AdaCasa İnşaat Firmaları Rehberi', 'en': 'AdaCasa — Guide for Developers', 'ru': 'AdaCasa — руководство для застройщиков', 'de': 'AdaCasa — Leitfaden für Bauträger', 'ar': 'AdaCasa — دليل شركات التطوير العقاري'}
SIK = {'ru': '.sayfa{font-size:9.6pt}.iz div{font-size:8.9pt}', 'de': '.iz div{font-size:9pt}', 'ar': '.iz div{font-size:9pt;line-height:1.5}.iz b{font-size:12pt}'}
for dil in BASLIK:
    g = kok / 'ceviri' / f'insaat-{dil}.govde.html'
    if not g.exists():
        continue
    h = bas.replace('<html lang="tr">', f'<html lang="{dil}"' + (' dir="rtl"' if dil == 'ar' else '') + '>')
    h = h.replace('<title>AdaCasa Emlakçı Rehberi</title>', f'<title>{BASLIK[dil]}</title>')
    h += ('' if dil == 'tr' else ek) + (rtl if dil == 'ar' else '') + (f'<style>{SIK[dil]}</style>\n' if dil in SIK else '')
    govde = g.read_text()
    if dil != 'tr':  # stiller Türkçe gövdedekiyle ortak
        govde = (kok / 'ceviri' / 'insaat-tr.govde.html').read_text().split('</style>')[0] + '</style>\n' + govde
    if dil == 'ar':
        govde = re.sub('\u2066(.*?)\u2069', r'<span class="ltr">\1</span>', govde)
    (kok / ('insaat-a4.html' if dil == 'tr' else f'insaat-a4-{dil}.html')).write_text(h + govde + '\n</body></html>\n')
    print('yazıldı', dil)
