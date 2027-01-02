"""101evler form dökümünden (f.json) her tür için test sayfası üretir: forms/<tür>.html"""
import json, html, os
D = os.path.dirname(os.path.abspath(__file__))
d = json.load(open(os.path.join(D, '101evler-formlar.json'), encoding='utf-8'))
e = html.escape


def page(key):
    v = d[key]
    mode = key.split('_')[1]
    out = ['<!doctype html><html><head><meta charset="utf-8"><title>' + key + '</title></head><body>',
           '<ul><li><a href="https://www.101evler.com/hesabim/ilan-ver/adim2/1">Konut İlani</a></li></ul>',
           '<form id="form-ekle" method="post">']
    for r in v['radioIds']:
        out.append('<label><input type="radio" name="radioSaleRent" id="%s" value="%s"%s> %s</label>' % (r['id'], r['value'], ' checked' if r['value'] == 'S' else '', e(r['label'])))
    sels = v['selects']
    for sid, s in sels.items():
        if sid == 'district' and not s.get('options') and v.get('district_for_Girne'):
            s = {'options': v['district_for_Girne']['options']}
        opts = ''.join('<option value="%s"%s%s>%s</option>' % (e(o.get('value', '')), ''.join(' %s="%s"' % (k, e(str(x))) for k, x in (o.get('data') or {}).items()), ' disabled' if o.get('disabled') and sid != 'pricefreq' else '', e(o.get('text', ''))) for o in s.get('options', []))
        out.append('<label>%s<select id="%s" name="%s"%s>%s</select></label>' % (sid, e(sid), e(sid), ' onchange="setPayInterval()"' if sid == 'pricefreq' else '', opts))
    if 'district' not in sels and v.get('district_for_Girne'):
        dg = v['district_for_Girne']
        opts = dg.get('options', dg) if isinstance(dg, dict) else dg
        out.append('<select id="district" name="district">%s</select>' % ''.join('<option value="%s">%s</option>' % (e(o.get('value', '')), e(o.get('text', ''))) for o in opts))
    for f in v['visibleFields']:
        if f['tag'] == 'input' and f['id'] not in sels and f.get('type') != 'radio':
            out.append('<label>%s<input type="text" id="%s" name="%s"></label>' % (e(f.get('label') or f['id']), e(f['id']), e(f.get('name') or f['id'])))
    for l in ['tr', 'en', 'ru', 'de', 'fa', 'pl']:
        if l != 'tr':
            out.append('<input type="text" id="propertyName_%s" name="propertyName_%s">' % (l.upper(), l.upper()))
        out.append('<div><textarea id="desc-%s" name="desc-%s" class="desc_textarea" style="display:none"></textarea><iframe class="wysihtml5-sandbox"></iframe></div>' % (l, l))
    sp = v.get('siteProje') or {}
    for c in sp.get('kontroller', []):
        out.append('<input type="radio" id="%s" name="%s" value="%s"%s>' % (c['id'], c['name'], c['value'], ' checked' if c['value'] == '0' else ''))
    for c in v['checkboxes']:
        if c.get('id') and c['id'] != 'location_visible':
            out.append('<label for="%s">%s</label><input id="%s" name="%s" type="checkbox">' % (c['id'], e(c['label']), c['id'], c['id']))
    out.append('<button id="b-submit" type="submit">Kaydet ve Sonraki</button></form>')
    # 101evler'in kuralı: ödeme aralığı (ay) minimum süreden (ay) uzun olamaz
    out.append("""<script>
function setPayInterval(){var pf=document.getElementById('pricefreq'),pi=document.getElementById('payinterval');if(!pf||!pi)return;
var m=+((pf.options[pf.selectedIndex]||{}).dataset||{}).month||0;[].forEach.call(pi.options,function(o){if(!o.value)return;o.disabled=!(m&&+o.dataset.month<=m);});}
setPayInterval();
document.getElementById('form-ekle').addEventListener('submit',function(ev){ev.preventDefault();window.gonderildi=1;});
</script></body></html>""")
    open(os.path.join(D, key + '.html'), 'w', encoding='utf-8').write('\n'.join(out))


for k in d:
    if k != '_meta':
        page(k)
print('üretildi')
