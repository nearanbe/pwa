# Seslendirme (edge-tts, Emel) + altyazı zamanları → ses/*.mp3 ve zaman.js
import asyncio,certifi,json,os,re,subprocess
if os.path.exists('/root/.ccr/ca-bundle.crt'): certifi.where=lambda:'/root/.ccr/ca-bundle.crt'
import edge_tts
os.makedirs('ses',exist_ok=True)
S=json.load(open('metin.json'))
n=lambda s:re.sub(r'\W','',s.lower())
async def uret(ad,ps):
    t=' '.join(p[-1] for p in ps); kel=[]
    with open(f'ses/{ad}.mp3','wb') as f:
        async for c in edge_tts.Communicate(t,'tr-TR-EmelNeural',rate='+15%',boundary='WordBoundary').stream():
            if c['type']=='audio': f.write(c['data'])
            elif c['type']=='WordBoundary': kel.append((c['text'],c['offset']/1e7,(c['offset']+c['duration'])/1e7))
    out=[];i=0
    for p in ps:
        h=n(p[-1]);a='';b=kel[i][1]
        while i<len(kel) and len(a)<len(h): a+=n(kel[i][0]);son=kel[i][2];i+=1
        if a!=h: print('UYUŞMAZLIK',ad,a,h)
        out.append([p[0],round(b,2),round(son,2)])
    return ad,out,son
async def m():
    r=await asyncio.gather(*[uret(a,p) for a,p in S]); t=0;Z=[]
    for ad,ps,son in r:
        ek={'kanca':.45,'kapanis':1.6,'teklif':.6}.get(ad,.38); bas=.22; sure=round(bas+son+ek,2)
        Z.append(dict(ad=ad,t=round(t,2),sure=sure,alt=[[x,round(a+bas,2),round(b+bas,2)] for x,a,b in ps])); t+=sure
    open('zaman.js','w').write('window.Z='+json.dumps(Z,ensure_ascii=False,indent=0)+';\nif(typeof module!="undefined")module.exports=window.Z;')
    print('toplam',round(t,2),[(z['ad'],z['t'],z['sure']) for z in Z])
asyncio.run(m())
