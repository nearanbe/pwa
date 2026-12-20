import osmium, json, sys, shapely.wkb as wkblib
from shapely.geometry import Point
from shapely.prepared import prep
wkbf = osmium.geom.WKBFactory()
W = {
 'amenity': {'hospital','clinic','doctors','pharmacy','dentist','school','kindergarten','university','college','bank','restaurant','cafe','fast_food','pub','bar'},
 'shop': {'supermarket','convenience','bakery','greengrocer','mall'},
 'tourism': {'attraction','museum','viewpoint'},
 'natural': {'beach'},
 'leisure': {'beach_resort','park','marina'},
}
COAST = {'beach','beach_resort','marina'}
def match(t):
    for k,vs in W.items():
        v=t.get(k)
        if v in vs: return k,v
    return None
class H(osmium.SimpleHandler):
    def __init__(s): super().__init__(); s.p=[]; s.kktc=None
    def add(s,t,lat,lng):
        m=match(t)
        if not m or not t.get('name'): return
        s.p.append([round(lat,5),round(lng,5),m[0],m[1],t['name'],t.get('name:en') or '',t.get('name:ru') or '',t.get('name:tr') or ''])
    def node(s,n):
        if n.tags and n.location.valid(): s.add(dict(n.tags),n.location.lat,n.location.lon)
    def area(s,a):
        if not a.from_way() and a.orig_id()==2514541:
            s.kktc=wkblib.loads(wkbf.create_multipolygon(a),hex=True); return
        t=dict(a.tags)
        if match(t) and t.get('name'):
            try:
                c=wkblib.loads(wkbf.create_multipolygon(a),hex=True).representative_point(); s.add(t,c.y,c.x)
            except Exception: pass
h=H(); h.apply_file('cyprus.pbf',locations=True)
land=prep(h.kktc); coast=prep(h.kktc.buffer(0.004))
out=[]; seen=set()
for x in h.p:
    pt=Point(x[1],x[0])
    if not (coast if x[3] in COAST else land).contains(pt): continue
    key=(x[3],x[4].lower(),round(x[0],3),round(x[1],3))
    if key in seen: continue
    seen.add(key)
    while x and x[-1]=='': x.pop()
    out.append(x)
from collections import Counter
print(len(out), Counter(x[3] for x in out).most_common())
json.dump({'v':1,'src':'© OpenStreetMap contributors (ODbL), Geofabrik cyprus-latest 2026-12-20','f':['lat','lng','key','val','name','name:en','name:ru','name:tr'],'e':out},open('osm-kktc.json','w'),ensure_ascii=False,separators=(',',':'))
