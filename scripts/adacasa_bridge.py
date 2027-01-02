#!/usr/bin/env python3
"""AdaCasa n8n rapor köprüsü istemcisi (Drive'daki adacasa_bridge.py'nin sade eşdeğeri, yalnız bulut oturumu için).
Anahtar bu betikte yoktur ve istenmez: ortamın Network secret ayarı başlığı oturum dışında ekler.
Kullanım: adacasa_bridge.py baglanti | submit AC-003 <40 hane sha> rapor.md | review AC-003-<sha>"""
import json, re, sys, urllib.error, urllib.parse, urllib.request

BASE = 'https://n8n.stetosgop.com/webhook/'
SENTETIK = 'AC-999-' + '1' * 40
YASAK = {
    'telefon': r'(?<![\w.])(?:\+|00)?90[\s-]?5\d{2}[\s-]?\d{3}[\s-]?\d{2}[\s-]?\d{2}(?!\w)|(?<!\w)05\d{9}(?!\w)',
    'e-posta': r'[\w.+-]+@[\w-]+\.[a-z]{2,}', 'IBAN': r'\bTR\d{2}[\s\d]{20,}',
    'anahtar': r'(?i)\b(?:sk-|EAA|AIza|ghp_|Bearer\s)[\w-]{12,}|(?:parola|password|secret|token)\s*[:=]\s*\S{8,}|X-AdaCasa-Bridge\s*:\s*\S+',
}

class Yonlendirme(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None

def istek(yol, govde=None, sorgu=None):
    url = BASE + yol + ('?' + urllib.parse.urlencode(sorgu) if sorgu else '')
    veri = json.dumps(govde, ensure_ascii=False).encode() if govde is not None else None
    r = urllib.request.Request(url, data=veri, headers={'Accept': 'application/json', 'Content-Type': 'application/json'})
    try:
        with urllib.request.build_opener(Yonlendirme()).open(r, timeout=30) as y:
            print(json.dumps(json.load(y), ensure_ascii=False, indent=2))
    except urllib.error.HTTPError as e:
        sys.exit(f'HTTP {e.code}: istek tamamlanmadı.' + (' Köprü anahtarı ortamda tanımlı değil ya da eşleşmiyor.' if e.code in (401, 403) else ''))
    except (urllib.error.URLError, ValueError):
        sys.exit('Köprüye ulaşılamadı ya da JSON yanıtı alınamadı.')

def main(a):
    if a[:1] == ['baglanti']:
        return istek('adacasa-ai-review-v1', sorgu={'request_id': SENTETIK})
    if len(a) == 2 and a[0] == 'review' and re.fullmatch(r'AC-\d{3}-[a-f0-9]{40}', a[1]):
        return istek('adacasa-ai-review-v1', sorgu={'request_id': a[1]})
    if len(a) == 4 and a[0] in ('submit', 'kontrol') and re.fullmatch(r'AC-\d{3}', a[1]) and re.fullmatch(r'[a-f0-9]{40}', a[2]):
        rapor = open(a[3], encoding='utf-8').read()
        if not 20 <= len(rapor) <= 30000:
            sys.exit('Rapor 20-30000 karakter olmalı.')
        kotu = [ad for ad, d in YASAK.items() if re.search(d, rapor)]
        if kotu:
            sys.exit('Gönderilmedi, raporda olabilir: ' + ', '.join(kotu))
        if a[0] == 'kontrol':
            return print('Rapor temiz,', len(rapor), 'karakter.')
        return istek('adacasa-ai-report-v1', {'task_id': a[1], 'commit_sha': a[2], 'report_md': rapor})
    sys.exit(__doc__)

if __name__ == '__main__':
    main(sys.argv[1:])
