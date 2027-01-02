import re,json,subprocess,collections,html
from concurrent.futures import ThreadPoolExecutor as T
def get(u,ua='Mozilla/5.0 (compatible; ac001-check)'):
    r=subprocess.run(['curl','-s','-m','30','-A',ua,'-D','-','-w','\n@@%{http_code} %{time_starttransfer}',u],capture_output=True).stdout.decode('utf8','ignore')
    h,_,b=r.partition('\r\n\r\n')
    while b.startswith('HTTP/'): h,_,b=b.partition('\r\n\r\n')
    c=re.search(r'\n@@(\d+) ([\d.]+)$',b); return int(c[1]) if c else 0,h,b[:c.start()] if c else b,float(c[2]) if c else 0
_,_,i,_=get('https://adacasa.com/sitemap.xml'); maps=re.findall('<loc>(.*?)</loc>',i); U={}
for m in maps:
    l=[html.unescape(x) for x in re.findall('<loc>(.*?)</loc>',get(m)[2])]; print(m,len(l)); 
    for u in l: U[u]=m
def one(u):
    c,h,b,t=get(u); hd=b[:b.find('</head>')]
    at=lambda n,s:(re.search(n+r'=["\']([^"\']*)',s) or [0,''])[1]
    ln=re.findall(r'<link\b[^>]*>',hd); R=re.findall(r'<meta name=["\']robots["\'][^>]*>',hd)
    return dict(u=u,map=U.get(u,''),code=c,t=t,loc=(re.search(r'(?im)^location: (.*?)\r?$',h) or [0,''])[1],cf=(re.search(r'(?im)^cf-cache-status: (\S+)',h) or [0,''])[1],
     canon=[html.unescape(at('href',x)) for x in ln if 'canonical' in x],hl={at('hreflang',x):html.unescape(at('href',x)) for x in ln if 'hreflang' in x},robots=[at('content',x) for x in R],xr=re.findall(r'(?im)^x-robots-tag: (.*?)\r?$',h),
     title=html.unescape((re.search(r'<title>(.*?)</title>',hd,re.S) or [0,''])[1].strip()),desc=html.unescape((re.search(r'<meta name="description" content="([^"]*)',hd) or [0,''])[1]),h1=len(re.findall(r'<h1\b',b)),lang=(re.search(r'<html[^>]*lang="([^"]*)',b) or [0,''])[1],ld=[x for x in re.findall(r'<script type="application/ld\+json"[^>]*>(.*?)</script>',b,re.S)],links=list({html.unescape(x).split('#')[0] for x in re.findall(r'<a\b[^>]*href=["\'](https://adacasa\.com[^"\']*|/[^"\'/][^"\']*)',b)}),words=len(re.sub('<[^>]+>',' ',re.sub(r'<(script|style).*?</\1>','',b,flags=re.S)).split()))
if __name__=='__main__':
    with T(6) as t: D=list(t.map(one,U))
    json.dump(D,open('/tmp/adacasa-tarama.json','w'))
    M={d['u']:d for d in D}; print('adres',len(D),collections.Counter(d['code'] for d in D))
    P=lambda n,x:print(f'{n}: {len(x)}',x[:8])
    P('noindex haritada',[d['u'] for d in D if any('noindex' in r for r in d['robots']+d['xr'])]); P('canonical farkli/eksik',[(d['u'],d['canon']) for d in D if d['canon']!=[d['u']]])
    P('hreflang kendine yok',[d['u'] for d in D if d['hl'] and d['u'] not in d['hl'].values()]); P('hreflang hic yok',[d['u'] for d in D if not d['hl']])
    P('karsilik vermeyen',[(d['u'],l,v) for d in D for l,v in d['hl'].items() if l!='x-default' and v in M and d['u'] not in M[v]['hl'].values()]); hedef={v for d in D for v in d['hl'].values()}-set(M); P('hreflang hedefi haritada yok',sorted(hedef))
    P('x-default yok',[d['u'] for d in D if d['hl'] and 'x-default' not in d['hl']]); P('h1!=1',[(d['u'],d['h1']) for d in D if d['h1']!=1]); P('desc yok',[d['u'] for d in D if not d['desc']])
    for k in('title','desc'):
        c=collections.defaultdict(list); [c[d[k]].append(d['u']) for d in D if d[k]]; P('cift '+k,[v for v in c.values() if len(v)>1])
    bad=[]
    for d in D:
        for x in d['ld']:
            try: json.loads(x)
            except Exception as e: bad.append((d['u'],str(e)))
    P('bozuk jsonld',bad); P('jsonld yok',[d['u'] for d in D if not d['ld']]); P('kisa<250',[(d['u'],d['words']) for d in D if d['words']<250]); ts=sorted(d['t'] for d in D); print('ttfb medyan/p90',ts[len(ts)//2],ts[int(len(ts)*.9)],collections.Counter(d['cf'] for d in D))
