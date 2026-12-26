# Seslendirme: VoxCPM2 (Apache-2.0, tarifle üretilmiş, gerçek bir kişiye ait olmayan ses: anlatici-ses.flac).
# Her sahne duygu tarifiyle okunur, Whisper ile doğrulanır; tutmazsa yeniden denenir. Kelime zamanlarından zaman.js çıkar.
import base64,difflib,json,os,re,subprocess,sys,urllib.request
os.makedirs('ses',exist_ok=True)
S=json.load(open('metin.json'))
ORT='smiling warm lively commercial voice-over, clear natural Turkish emphasis, '
D={'kanca':'curious inviting questions, then a proud reveal','arama':'light and easy, enthusiastic','ilan':'confident, impressed','bildirim':'reassuring, friendly','dil':'proud, welcoming','telegram':'playful question, then excited, fast payoff','paylasim':'energetic, then reassuring','crm':'confident, reassuring','mls':'curious question, then delighted','adabook':'cheerful, conversational','mulk':'rhythmic list, then relieved happy','proje':'professional, confident','teklif':'excited big announcement, strong emphasis','kapanis':'warm, confident closing'}
soy=lambda s:s.replace('AdaCasa.com','Ada Kasa nokta kom').replace('AdaCasa','Ada Kasa').replace("AdaBook","Ada Buk")
n=lambda s:re.sub(r'[\W_]','',s.replace('İ','i').replace('I','ı').lower().replace('.com','noktakom').replace('.kom','noktakom').replace('100','yüz').replace('12','oniki').replace('360','üçyüzaltmış').replace('°','derece').replace('5','beş'))
def dinle(f):
    a=subprocess.run(['ffmpeg','-v','error','-i',f,'-ac','1','-ar','16000','-b:a','64k','-f','mp3','-'],capture_output=True,check=True).stdout
    r=urllib.request.Request('https://api.cloudflare.com/client/v4/accounts/f8f895b79ad9f366a28517dd3fe89e52/ai/run/@cf/openai/whisper-large-v3-turbo',json.dumps(dict(audio=base64.b64encode(a).decode(),language='tr')).encode(),{'Content-Type':'application/json','User-Agent':'curl/8'})
    return [w for s in json.load(urllib.request.urlopen(r,timeout=60))['result']['segments'] for w in s['words']]
def hizala(ps,W):
    # Whisper harflerinin zamanını hedef metnin harflerine eşler
    h='';z=[]
    for w in W:
        k=n(w['word']);h+=k;z+=[(w['start'],w['end'])]*len(k)
    hedef=''.join(n(soy(p[-1])) for p in ps);m=difflib.SequenceMatcher(None,hedef,h,autojunk=False);es={}
    for b in m.get_matching_blocks():
        for i in range(b.size): es[b.a+i]=b.b+i
    out=[];i=0
    for p in ps:
        L=len(n(soy(p[-1])));k=[es[j] for j in range(i,i+L) if j in es]
        if not k: raise ValueError('eksik: '+p[0]+' <- '+h)
        out.append([p[0],z[k[0]][0],z[k[-1]][1]]);i+=L
    return out,m.ratio(),' '.join(w['word'].strip() for w in W)
def uret(sec):
    import torch,soundfile as sf,librosa;from voxcpm import VoxCPM
    torch.set_num_threads(4);m=VoxCPM.from_pretrained('openbmb/VoxCPM2',load_denoiser=False,optimize=False);sr=m.tts_model.sample_rate
    for ad,ps in S:
        if sec and ad not in sec: continue
        t=' '.join(soy(p[-1]) for p in ps);en=(-1,)
        for d in range(4):
            torch.manual_seed(100+d*17+len(ad)+int(os.environ.get('TOHUM',0)));y=m.generate(text=f'({ORT}{D[ad]}){t}',reference_wav_path='anlatici-ses.flac',cfg_value=2.0,inference_timesteps=10)
            y,_=librosa.effects.trim(y,top_db=42);sf.write('ses/_t.wav',y,sr)
            try: a,o,mt=hizala(ps,dinle('ses/_t.wav'))
            except Exception as e: print(ad,'hata',e);continue
            hiz=len(n(t))/(len(y)/sr)
            if o>en[0]: en=(o,mt,hiz);sf.write(f'ses/{ad}.wav',y,sr);json.dump(a,open(f'ses/{ad}.json','w'))
            if o>.965: break
        print(ad,d+1,'deneme',round(en[0],3),f'{en[2]:.1f} harf/sn',en[1],flush=True)
def zaman():
    t=0;Z=[]
    for ad,ps in S:
        a=json.load(open(f'ses/{ad}.json'));L=float(subprocess.check_output(['ffprobe','-v','error','-show_entries','format=duration','-of','csv=p=0',f'ses/{ad}.wav']))
        ek={'kanca':.4,'kapanis':1.5,'teklif':.5}.get(ad,.3);sure=round(.22+L+ek,2)
        Z.append(dict(ad=ad,t=round(t,2),sure=sure,alt=[[p[0],round(x[1]+.22,2),round(x[2]+.22,2)] for p,x in zip(ps,a)]));t+=sure
    open('zaman.js','w').write('window.Z='+json.dumps(Z,ensure_ascii=False,indent=0)+';\nif(typeof module!="undefined")module.exports=window.Z;');print('toplam',round(t,2),[(z['ad'],z['t'],z['sure']) for z in Z])
if __name__=='__main__':
    if sys.argv[1:2]!=['zaman']: uret(sys.argv[1:])
    zaman()
