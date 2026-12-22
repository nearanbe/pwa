# Özgün fon müziği (telifsiz, burada sentezlenir) + seslendirme → ses/karisim.wav
import numpy as np,json,subprocess
R=44100;Z=json.loads(open('zaman.js').read().split('=',1)[1].split(';\nif')[0]);T=Z[-1]['t']+Z[-1]['sure'];N=int(T*R)
def oku(f):
    return np.frombuffer(subprocess.run(['ffmpeg','-v','error','-i',f,'-f','f32le','-ac','1','-ar',str(R),'-'],capture_output=True,check=True).stdout,np.float32)
ses=np.zeros(N)
for z in Z:
    x=oku(f"ses/{z['ad']}.wav");i=int((z['t']+.22)*R);x=x*(.09/np.sqrt((x[np.abs(x)>.01]**2).mean()));x=x[:N-i];ses[i:i+len(x)]+=x
v=np.zeros((2,N+R*4));B=60/104;f=lambda m:440*2**((m-69)/12);rng=np.random.default_rng(4)
def ekle(s,t,g,pan=.5):
    i=int(t*R);s=s[:v.shape[1]-i]
    if len(s)>0: v[0,i:i+len(s)]+=s*g*np.sqrt(1-pan);v[1,i:i+len(s)]+=s*g*np.sqrt(pan)
def tel(m,d=1.1):
    t=np.arange(int(d*R))/R;return sum(np.sin(2*np.pi*f(m)*k*t)*np.exp(-t*(3.5+2.2*k))/k**1.3 for k in range(1,6))*np.minimum(1,t/.004)
def ped(m,d):
    t=np.arange(int(d*R))/R;e=np.minimum(1,t/.5)*np.minimum(1,(d-t)/.5);return sum(np.sin(2*np.pi*f(m)*c*t+c) for c in(.997,1,1.004))*e/3
def vur():
    t=np.arange(int(.28*R))/R;return np.sin(2*np.pi*(48*t+9*(1-np.exp(-t*32))))*np.exp(-t*15)
def sus():
    t=np.arange(int(.05*R))/R;return np.diff(rng.standard_normal(len(t)+1))*np.exp(-t*90)
A=[(50,[62,66,69,73]),(47,[59,62,66,69]),(43,[59,62,67,71]),(45,[57,61,64,69])]
o=0
while o*4*B<T:
    b,c=A[o%4];t=o*4*B
    for m in c: ekle(ped(m,4*B+.4),t,.05,.3+.4*rng.random())
    for k in(0,1.5,2.5): ekle(tel(b,1.3),t+k*B,.2)
    for j,k in enumerate([0,2,1,3,2,1,3,2]): ekle(tel(c[k]+12),t+j*B/2,.075 if o>0 else .05,.25+.5*(j%2))
    if o>0:
        for k in range(4): ekle(vur(),t+k*B,.3);ekle(sus(),t+(k+.5)*B,.03,.6)
    o+=1
v=v[:,:N];g=np.ones(N);n=int(1.8*R);g[-n:]=np.linspace(1,0,n);v*=g
zarf=np.convolve(np.abs(ses[::100]),np.ones(130)/130,'same');k=np.repeat(1-.55*np.clip(zarf/.03,0,1),100)[:N];k=np.pad(k,(0,N-len(k)),'edge')
rms=lambda x:np.sqrt((x**2).mean());m=v/rms(v)*rms(ses[np.abs(ses)>.01])*.27*k
y=np.stack([ses,ses])+m;y/=np.abs(y).max()*1.05
subprocess.run(['ffmpeg','-v','error','-y','-f','f32le','-ac','2','-ar',str(R),'-i','-','-af','loudnorm=I=-14:TP=-1.5:LRA=9','-ar',str(R),'ses/karisim.wav'],input=y.T.astype(np.float32).tobytes(),check=True)
