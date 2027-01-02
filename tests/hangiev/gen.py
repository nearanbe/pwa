"""hangiev form dökümünden (hangiev-formlar.json) tek sayfalık sahte ilan-ver sayfası üretir: hv/hangiev.html
Kart seçimi → (satılıkta paket) → form; kategori → alt tip düğmeleri betikle eklenir; şehir → bölgeler; Summernote benzeri editör."""
import json, html, os, sys
D = os.path.dirname(os.path.abspath(__file__))
d = json.load(open(sys.argv[1], encoding='utf-8'))
o = d['_ortak']
e = html.escape


def sel(id_, name, opts, show):
    return '<div class="g" data-show="%s"><label for="%s">%s</label><select id="%s" name="%s">%s</select></div>' % (
        show, id_, id_, id_, name, ''.join('<option value="%s">%s</option>' % (e(v), e(t)) for v, t in opts))


def inp(id_, name, show, typ='number'):
    return '<div class="g" data-show="%s"><label for="%s">%s</label><input type="%s" id="%s" name="%s"></div>' % (show, id_, id_, typ, id_, name)


subs = {'1': d['konut_S']['radios']['listingsubtype']['items'], '3': d['ticari_S']['radios']['listingsubtype']['items'],
        '1d': d['konut_D']['radios']['listingsubtype']['items']}
out = ['<!doctype html><html><head><meta charset="utf-8"><title>İlan Ver | HangiEv</title><style>.hid{display:none!important}.g{margin:4px}</style></head><body>']
out.append('<div class="listing-type-personal view-options">' + ''.join(
    '<div class="card" data-val="%s"><h3>%s</h3><button type="button" class="btn btn-blue mt-auto">Seç</button></div>' % (k['data-val'], e(k['baslik']))
    for k in d['akis']['adim1_ilan_tipi']['kartlar']) + '</div>')
out.append('<div class="listing-type-personal view-sale-items hid">' + ''.join(
    '<div class="card" data-pk="%s"><button type="button" class="btn btn-blue pk">Paket %s</button></div>' % (i, i) for i in (1, 2, 3)) + '</div>')
f = ['<form class="add-listing-validate hid" method="post" action="/kullanici/ilan-kaydet">',
     '<input type="hidden" id="package" name="listingpackage"><input type="hidden" name="latlon" value="0,0">']
for v, n, t in [('sale', '1', 'Satılık'), ('rent', '2', 'Kiralık'), ('rent-daily', '5', 'Günlük')]:
    f.append('<label><input type="radio" name="listingchannel" id="%s" value="%s" disabled> %s</label>' % (v, n, t))
for v, n, t in d['akis']['form_ici_secimler']['listingtype']['items']:
    f.append('<label><input type="radio" name="listingtype" id="%s" value="%s"> %s</label>' % (v, n, t))
f.append('<div class="item-subtype-cont"></div>')
f.append(inp('item-price', 'listingprice', 'all'))
f.append(sel('item-curr', 'listingcurrency', [('', 'Seçiniz')] + [tuple(x[:2]) if isinstance(x, list) else (x, x) for x in o['para_birimi']], 'all'))
f.append(inp('item-cleaning', 'rentalcleaningfee', 'D'))
f.append(sel('item-person', 'rentalnoguests', d['konut_D']['selects'][1]['options'], 'D'))
f.append(inp('sqm-indoor', 'areaindoor', 'indoor'))
f.append(inp('sqm-area', 'arealand', 'land'))
f.append(sel('item-rent-time', 'listingminrentduration', d['konut_R']['selects'][1]['options'], 'R'))
f.append(sel('item-rent-paymentinterval', 'listingrentpaymentinterval', d['konut_R']['selects'][2]['options'], 'R'))
f.append(sel('item-rooms', 'listingbedrooms', o['yatak_oda'], 'rooms'))
f.append(sel('item-living-room', 'listinglivingrooms', o['salon'], 'konut'))
f.append(sel('item-bathroom', 'listingbathrooms', o['banyo'], 'konut'))
f.append(sel('item-floor-loc', 'floor', o['kat'], 'floor'))
f.append(sel('item-age', 'buildingage', o['bina_yasi'], 'age'))
f.append(sel('floor-permit', 'floorpermit', d['arsa_S']['selects'][1]['options'], 'arsa'))
f.append(sel('reconst-rate', 'developmentrate', d['arsa_S']['selects'][2]['options'], 'arsa'))
f.append('<div class="g" data-show="arsa"><label><input type="checkbox" id="land-for-flat" name="landforflat"> Kat karşılığı</label></div>')
f.append('<div class="g" data-show="R"><label><input type="radio" name="furnishingtype" id="esya-var" value="4">Eşyalı</label><label><input type="radio" name="furnishingtype" id="esya-yok" value="1">Eşyasız</label></div>')
f.append('<div class="g" data-show="S">' + ''.join('<label><input type="radio" name="listingdeeds" id="%s" value="%s">%s</label>' % (a, b, c) for a, b, c in o['kocan']) + '</div>')
f.append('<div class="g" data-show="Skonut"><label><input type="radio" name="isprojectresale" id="isprojectresaleyes" value="1">Evet</label><label><input type="radio" name="isprojectresale" id="isprojectresaleno" value="0" checked>Hayır</label></div>')
f.append(sel('item-city', 'listingcity', o['sehir']['options'], 'all'))
f.append(sel('item-area', 'listingregion', [('', '')], 'all'))
for L in ['TR', 'EN', 'RU', 'DE', 'FA', 'PL']:
    f.append('<div class="tab"><input type="text" id="title%s" name="editortitle%s"><textarea id="content%s" name="editordata%s" style="display:none"></textarea>'
             '<div class="note-editor"><input type="file" class="note-image-input" name="files" accept="image/*" multiple style="display:none"><div class="note-editable" contenteditable="true"></div></div></div>' % (L, L, L, L))
f.append('<div class="g" data-show="feat">' + ''.join('<label><input type="checkbox" id="%s" name="%s" value="true">%s</label>' % tuple(x) for x in o['ozellikler_konut']) + '</div>')
f.append('<label><input type="checkbox" id="soleagent" name="soleagent" value="true"> Tek yetkili</label><label><input type="checkbox" id="map-permission" name="showonmap" value="true"> Harita</label>')
f.append('<button type="submit" class="btn btn-blue">Kaydet ve Fotoğraf Yükle</button></form>')
out += f
areas = {c['value']: c['bolgeler'] for c in o['sehirler']}
out.append('<script>var SUBS=%s, AREAS=%s;' % (json.dumps(subs, ensure_ascii=False), json.dumps(areas, ensure_ascii=False)) + r"""
var $=function(s){return document.querySelector(s)}, ch=null;
function upd(){var t=(document.querySelector('[name=listingtype]:checked')||{}).value, st=(document.querySelector('[name=listingsubtype]:checked')||{}).value;
 var c={'1':'S','2':'R','5':'D'}[ch];
 document.querySelectorAll('[data-show]').forEach(function(g){var k=g.dataset.show,v=true;
  if(k==='S'||k==='R'||k==='D')v=c===k; else if(k==='Skonut')v=c==='S'&&t==='1'; else if(k==='konut')v=t==='1';
  else if(k==='indoor')v=t==='1'||t==='3'; else if(k==='land')v=t==='2'||t==='3'||(t==='1'&&c!=='D'&&st&&st!=='1'&&st!=='3');
  else if(k==='rooms'||k==='feat')v=t==='1'||t==='3'; else if(k==='floor')v=t==='1'&&st==='1'&&c!=='D'; else if(k==='age')v=(t==='1'||t==='3')&&c!=='D';
  else if(k==='arsa')v=t==='2'; g.classList.toggle('hid',!v);});}
function showForm(){ $('.add-listing-validate').classList.remove('hid'); var r=document.querySelector('[name=listingchannel][value="'+ch+'"]'); r.disabled=false; r.checked=true;
 var ok={'1':['1','2','3'],'2':['1','3'],'5':['1']}[ch]; document.querySelectorAll('[name=listingtype]').forEach(function(x){x.disabled=ok.indexOf(x.value)<0;}); upd();}
document.querySelectorAll('.view-options .card button').forEach(function(b){b.onclick=function(){ch=b.parentElement.dataset.val; $('.view-options').classList.add('hid');
 if(ch==='1'){$('.view-sale-items').classList.remove('hid');} else showForm();};});
document.querySelectorAll('.view-sale-items .pk').forEach(function(b){b.onclick=function(){$('#package').value=b.parentElement.dataset.pk; $('.view-sale-items').classList.add('hid'); showForm();};});
document.querySelectorAll('[name=listingtype]').forEach(function(r){r.addEventListener('change',function(){var c=$('.item-subtype-cont'); c.innerHTML='';
 setTimeout(function(){var l=r.value==='2'?[]:(ch==='5'?SUBS['1d']:SUBS[r.value]); l.forEach(function(s){c.insertAdjacentHTML('beforeend','<label><input type="radio" name="listingsubtype" id="'+s[0]+'" value="'+s[1]+'">'+s[2]+'</label>');});
 c.querySelectorAll('input').forEach(function(i){i.addEventListener('change',upd);}); upd();},300);});});
$('#item-city').addEventListener('change',function(){var a=$('#item-area'); a.innerHTML='<option value=""></option>'+(AREAS[this.value]||[]).map(function(x){return '<option value="'+x.value+'">'+x.text+'</option>';}).join('');
 document.querySelector('[name=latlon]').value='35.3,33.3';});
document.querySelectorAll('.note-editable').forEach(function(n){n.addEventListener('input',function(){window.editorInput=(window.editorInput||0)+1;});});
document.querySelector('form').addEventListener('submit',function(ev){ev.preventDefault();window.gonderildi=1;});
</script></body></html>""")
open(os.path.join(D, 'hangiev.html'), 'w', encoding='utf-8').write('\n'.join(out))
print('üretildi')
