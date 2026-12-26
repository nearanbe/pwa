# python canli.py sahne…: sahneyi farklı biçimlerde okutur, metni doğru olanlardan tonlaması en canlı olanı seçer
import sys,os,json;K=sys.argv[1:]
import numpy as np,torch,soundfile as sf,librosa
from ses import *;from ses import S
from voxcpm import VoxCPM
T="Kıbrıs'ta ev mi arıyorsunuz, yoksa ilan mı vereceksiniz? İkisi de tek yerde: Ada Kasa! Emlakçı mısınız? Fotoğrafları Telegram'dan gönderin, evi sesli anlatın. İlanınız birkaç dakikada, beş dilde hazır!"
def ton(y,sr):
    y=librosa.resample(y,orig_sr=sr,target_sr=16000);p,v,_=librosa.pyin(y,fmin=90,fmax=480,sr=16000,hop_length=320);p=p[v&~np.isnan(p)];return float((12*np.log2(p/np.median(p))).std()),float(np.median(p))
torch.set_num_threads(4);m=VoxCPM.from_pretrained('openbmb/VoxCPM2',load_denoiser=False,optimize=False);sr=m.tts_model.sample_rate
R='anlatici-ses.flac'
for ad,ps in S:
    if ad not in K: continue
    t=' '.join(soy(p[-1]) for p in ps);en=ton(librosa.load(f'ses/{ad}.wav',sr=sr)[0],sr)[0] if os.path.exists(f'ses/{ad}.wav') else 0;print(ad,'mevcut',round(en,2),flush=True)
    for d,(tx,kw) in enumerate([(t,dict(prompt_wav_path=R,prompt_text=T,reference_wav_path=R)),(t,dict(prompt_wav_path=R,prompt_text=T,reference_wav_path=R)),(f'(very expressive, animated, big pitch changes, strong emphasis, {D[ad]}){t}',dict(reference_wav_path=R))]):
        torch.manual_seed(500+d*31+len(ad));y=m.generate(text=tx,cfg_value=2.0,inference_timesteps=10,**kw);y,_=librosa.effects.trim(y,top_db=42);sf.write('ses/_t.wav',y,sr)
        try:a,o,mt=hizala(ps,dinle('ses/_t.wav'))
        except Exception as e: print('  hata',e);continue
        s,h=ton(y,sr);print('  ',d,round(o,3),'ton',round(s,2),'perde',round(h),f'{len(y)/sr:.1f}sn',mt if o<.97 else '',flush=True)
        if o>=.975 and s>en and 205<h<300: en=s;sf.write(f'ses/{ad}.wav',y,sr);json.dump(a,open(f'ses/{ad}.json','w'))
print('BITTI')
