#!/usr/bin/env python3
"""Yerel SEO teknik testi (1.71.1): site haritası tekrarları, emlakçı sayfaları, olmayan sayfa numarası, furnished=0. Yalnız okur."""
import re, sys, urllib.request, urllib.error
B = sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080'
def g(u):
    try:
        r = urllib.request.urlopen(urllib.request.Request(u, headers={'User-Agent': 'Mozilla/5.0'}), timeout=30); return r.status, r.read().decode()
    except urllib.error.HTTPError as e: return e.code, e.read().decode()
ok = no = 0
def t(ad, v, ek=''):
    global ok, no; ok += bool(v); no += not v; print('✔' if v else '✘', ad, '' if v else ek)
loc = lambda u: re.findall(r'<loc>([^<]*)', g(u)[1])
L = [x for m in loc(B + '/sitemap.xml') for x in loc(m)]
t('haritada tekrar yok', len(L) == len(set(L)), [x for x in set(L) if L.count(x) > 1])
for l in ('tr', 'en', 'ru', 'de', 'ar'): t(f'/{l}/ haritada bir kez', L.count(f'{B}/{l}/') == 1, L.count(f'{B}/{l}/'))
ag = re.findall(r'hreflang="(\w\w)" href="([^"]+)"', g(B + '/tr/emlakcilar-icin/')[1])
t('emlakçılar sayfası 5 dilde haritada', len(ag) == 5 and all(u in L for _, u in ag), ag)
rob = lambda h: ' '.join(re.findall(r"name=.robots. content=.([^'\"]+)", h))
for u, k in (('/tr/satilik/', 200), ('/tr/satilik/?sayfa=1', 200), ('/tr/satilik/?sayfa=2', 200), ('/tr/satilik/?sayfa=99', 404), ('/en/for-sale/?sayfa=99', 404), ('/tr/satilik/girne/?sayfa=50', 404)):
    s, h = g(B + u); t(f'{u} → {k}', s == k and '</html>' in h, s)
t('/tr/satilik/ dizine açık', 'noindex' not in rob(g(B + '/tr/satilik/')[1]))
for q in ('furnished=0', 'furnished=1', 'rooms=2%2B1'): t(f'?{q} noindex', 'noindex' in rob(g(B + '/tr/kiralik/?' + q)[1]))
# 1.72.1: tür sayfaları haritada; her biri açılır, dizine açık, canonical kendisi
import html
from concurrent.futures import ThreadPoolExecutor
Q = [html.unescape(x) for x in L if '?' in x]
t('tür sayfaları haritada', len(Q) > 0 and len(Q) % 5 == 0, len(Q))
t('?ptype=konut tek başına yok', not [x for x in Q if x.endswith('ptype=konut')])
def bak(u):
    s, h = g(u); c = re.findall(r'rel="canonical" href="([^"]+)', h)
    return u, s == 200 and 'noindex' not in rob(h) and [html.unescape(x) for x in c] == [u]
with ThreadPoolExecutor(3) as ex: kotu = [u for u, v in ex.map(bak, Q) if not v]
t(f'{len(Q)} tür sayfası 200 + dizine açık + canonical kendisi', not kotu, kotu[:5])
print(f'\nSONUÇ: {ok} geçti, {no} kaldı')
