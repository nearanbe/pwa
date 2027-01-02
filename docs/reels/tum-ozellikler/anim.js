// render(t): her kare zamana bağlı ve bağımsız çizilir (parçalı üretim için)
const $=i=>document.getElementById(i),qa=s=>[...document.querySelectorAll(s)];
const LS=(w)=>LOGO.replace(/width="\d+" height="\d+"/,`width="${w}" height="${Math.round(w*200/330)}"`);
qa('.lg').forEach(e=>e.innerHTML=LS(210));qa('.lg2').forEach(e=>e.innerHTML=LS(120));qa('.lgk').forEach(e=>e.innerHTML=LS(44));
const cl=(x,a=0,b=1)=>Math.min(b,Math.max(a,x)),eo=x=>1-Math.pow(1-x,3),eio=x=>x<.5?4*x*x*x:1-Math.pow(-2*x+2,3)/2;
const p=(t,a,d=.45)=>eo(cl((t-a)/d)),io=(t,a,b)=>eio(cl((t-a)/(b-a))),ls=(a,b,k)=>a+(b-a)*k;
const gir=(id,t,a,y=26)=>{const k=p(t,a),e=typeof id=='string'?$(id):id;e.style.opacity=k;e.style.transform=`translateY(${(1-k)*y}px)`};
const pop=(id,t,a)=>{const x=cl((t-a)/.42),k=x<=0?0:1+2.2*Math.pow(x-1,3)+1.2*Math.pow(x-1,2),e=$(id);e.style.opacity=cl(x*2.5);e.style.transform=`scale(${.7+.3*k})`};
const kay=(id,y)=>$(id).style.transform=`translateY(${-y}px)`,op=(id,o)=>$(id).style.opacity=o;
const dok=(id,t,a,x,y)=>{const e=$(id),k=t-a;e.style.left=x+'px';e.style.top=y+'px';e.style.opacity=k<-.35||k>.4?0:cl((k+.35)*5)*cl((.4-k)*5);e.style.transform=`scale(${k<0?1.35:ls(.8,1.1,cl(k*3))})`};
// durağan içerik
$('duv').innerHTML=[1,3,2,5,1,4,3,2,5,4,1,3,2,5,4,3,1,2].map(i=>`<img src="ekran/f${i}.jpg">`).join('');
$('dalga').innerHTML=Array.from({length:17},(_,i)=>`<i style="width:4px;border-radius:3px;background:#5aa866;height:${8+Math.abs(Math.sin(i*1.7)*Math.cos(i*.6))*25}px"></i>`).join('');
$('dler').innerHTML=['TR','EN','RU','DE','AR'].map(x=>`<span class="et ma dlr">${x}</span>`).join('');
$('cp').innerHTML=['Yeni','Görüşülüyor','Gezi'].map((b,i)=>`<div style="background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.16);border-radius:18px;height:276px;padding:12px 9px;font-weight:700;font-size:15px;text-align:center">${b}${[[],['Mehmet A.|Arsa · İskele'],['Sarah W.|Villa · Lapta']][i].map(x=>`<div style="background:#fff;color:#142036;border-radius:13px;padding:10px;margin-top:${i?98:10}px;text-align:left;font-size:15px">${x.split('|')[0]}<small style="display:block;font-weight:500;color:#5f6c82;font-size:13px">${x.split('|')[1]}</small></div>`).join('')}</div>`).join('');
$('gun').innerHTML=Array.from({length:21},(_,i)=>`<i class="gn">${i+1}</i>`).join('');
$('ml').innerHTML=[['Kira · Girne 2+1','£650','Ödendi','ye'],['Aidat · İskele stüdyo','£45','Bekliyor','sa'],['Temizlik · Alsancak villa','Misafir çıktı','Temizlikçiye iletildi','ma'],['Tamir · Lefkoşa 3+1','Klima arızası','Tamirci yolda','ma'],['Kira · Mağusa 1+1','3 gün gecikti','Hatırlatma hazır','ki']].map(x=>`<div class="kart mls" style="position:relative;margin-bottom:11px;padding:12px 17px"><div class="sat"><div><b>${x[0]}</b><small>${x[1]}</small></div><span class="et ${x[3]}">${x[2]}</span></div></div>`).join('');
const TEMS={telegram:1,paylasim:1,crm:1,mls:1,mulk:1,bildirim:1,adabook:1};
// a(i): i. altyazının başlangıcı (sahne içi sn)
const F={
kanca(t,a){const d=$('duv');d.style.transform=`rotate(-7deg) translateY(${-t*24}px) scale(1.06)`;const c=1-p(t,a(2)-.15,.3);
 op('k1',c);$('k1').style.transform=`scale(${ls(1.04,1,p(t,0,.5))})`;gir('k2',t,a(1)-.1);if(c<1)op('k2',c);gir('k3',t,a(2)+.05)},
arama(t,a){const yz=cl((t-.35)/1.3);const X=348/390;$('ary').style.clipPath=`inset(${600*X}px ${348-ls(44,212,yz)*X}px ${753-648*X}px ${42*X}px)`;
 const z=io(t,.0,.6);$('ar').style.transformOrigin='50% 556px';$('ar').style.transform=`translateY(${-z*190}px) scale(${1+.05*z})`;
 dok('ard',t,1.78,314,366);op('ar2',cl((t-1.98)/.2));kay('ar2i',ls(330,820,io(t,2.15,a(1)+.15)));
 op('ar3',cl((t-a(1)-.15)/.25));$('ar3i').style.transformOrigin='66% 56%';$('ar3i').style.transform=`translateY(-60px) scale(${ls(1,1.18,cl((t-a(1))/3))})`;
 pop('ark',t,a(1)+1.05);pop('arf',t,a(2)+.25);if(t>a(2)+.1)op('ark',cl(1-(t-a(2)-.1)*5))},
ilan(t,a){const H=2957*348/390-30;kay('il',ls(ls(60,240,io(t,.2,2.2)),H,io(t,a(1)-.3,a(1)+.5))+ls(0,330,io(t,a(2)-.1,a(2)+1.4)));
 pop('il1',t,.95);pop('il2',t,1.9);const c=cl((t-a(1)+.35)*6);if(c>0){op('il1',1-c);op('il2',1-c)}},
bildirim(t){kay('bi',500+t*22);gir('b1',t,.2,-50);gir('b2',t,1.15,-50)},
dil(t,a){const s=a(1)-.1,n=4,w=s/n;qa('.dl').forEach((e,i)=>e.style.opacity=i==0?1:cl((t-i*w)/.16));const i=Math.min(3,Math.floor(t/w));$('dlk').textContent=['🇬🇧 English','🇷🇺 Русский','🇩🇪 Deutsch','🇸🇦 العربية'][i];op('dlk',1-cl((t-s)*5));
 $('das').style.transform=`translateY(${ls(620,-250,p(t,s,.6))}px)`;op('das',cl((t-s)*6))},
telegram(t,a){gir('t1',t,.75);gir('t2',t,a(2)-.05);gir('t3',t,a(3)-.1,50);qa('.dlr').forEach((e,i)=>e.style.opacity=ls(.15,1,p(t,a(3)+.55+i*.17,.2)));
 $('tk').style.transform=`translateY(${-ls(0,236,io(t,a(3)-.15,a(3)+.4))}px)`;$('dalga').childNodes.forEach((e,i)=>{if(e.style)e.style.opacity=i/17<cl((t-a(2))/1.2)?1:.35});
 const y=a(4)+.45;dok('td',t,y,152,316);$('ty').textContent=t>y+.1?'🎉 5 dilde yayında':'✅ Yayınla';$('ty').style.background=t>y+.1?'#1c7d42':'#14284b'},
paylasim(t,a){pop('p0',t,0);const k=[p(t,.5,.5),p(t,.7,.5),p(t,a(1)-.2,.5)];qa('#pyol path').forEach((e,i)=>{const L=e.getTotalLength();e.style.strokeDasharray=L;e.style.strokeDashoffset=L*(1-k[i]);e.style.opacity=k[i]?1:0});
 pop('p1',t,.85);pop('p2',t,1.15);pop('p3',t,a(1)+.05);const o=t>a(2)+.7;$('pe').textContent=o?'Onayladınız ✓':'Onayınızı bekliyor';$('pe').className='et '+(o?'ye':'sa')},
crm(t,a){gir('cp',t,-.2);const m=io(t,1.35,1.95),e=$('c1');const k=p(t,.35);e.style.opacity=k;e.style.left=ls(29,195,m)+'px';e.style.top=ls(310,310,m)-Math.sin(m*Math.PI)*26-(1-k)*60+'px';e.style.transform=`rotate(${Math.sin(m*Math.PI)*5}deg)`;gir('c2',t,a(1)-.05)},
mls(t,a){const m=p(t,a(2)-.05,.5);gir('m1',t,.05);gir('m2',t,a(1)-.05);if(m>0){$('m1').style.transform=`translateX(${m*10}px)`;$('m2').style.transform=`translateX(${-m*10}px)`}pop('m3',t,a(2));gir('m4',t,a(2)+.9)},
adabook(t,a){kay('ab',io(t,.2,a(1)-.2)*300);op('abt',cl((t-a(1)+.2)*5));const g=cl((t-a(1)-.2)/1);qa('.gn').forEach((e,i)=>{const n=i+1,s=n>=12&&n<=ls(11.5,16,g);const u=n==12||n==16;e.style.background=s?(u?'#14284b':'#e3c78d'):[3,4,5,19,20].includes(n)?'#dde3ec':'#f0f4f9';e.style.color=s&&u?'#fff':[3,4,5,19,20].includes(n)?'#8390a5':'#142036'});
 dok('abk',t,a(2)-.35,174,310);gir('ab1',t,a(2),60);const o=t>a(2)+.75;$('abo').textContent=o?'✓ Onaylandı':'✅ Onayla';$('abo').style.background=o?'#1c7d42':'#14284b'},
mulk(t){qa('.mls').forEach((e,i)=>gir(e,t,.1+i*.42,30))},
proje(t,a){kay('pr',ls(500,760,io(t,0,a(1))));op('pr2',cl((t-a(1)+.15)*5));kay('pr2i',ls(1735,2440,io(t,a(1)+.95,a(1)+1.6)))},
teklif(t,a){gir('f0',t,-.3);gir('f1',t,0);pop('f2',t,a(1)+.2);gir('f3',t,a(3)-.05)},
kapanis(t,a){gir('z1',t,-.1);gir('z2',t,.1);pop('z3',t,a(2)-.05);if(t>a(2)+.4)$('z3').style.transform=`scale(${1+.025*Math.sin((t-a(2)-.4)*5)})`}};
window.SURE=Z.at(-1).t+Z.at(-1).sure;
let on=null;
window.render=T=>{let i=Z.findIndex(z=>T<z.t+z.sure);if(i<0)i=Z.length-1;const z=Z[i],t=T-z.t,e=$(z.ad);
 if(on!==e){qa('.sc').forEach(x=>x.style.visibility='hidden');e.style.visibility='visible';on=e}
 F[z.ad](t,k=>z.alt[k][1]);
 const son=i==Z.length-1,g=i?p(t,0,.28):1,c=son?1:cl((z.sure-t)/.14);e.style.opacity=Math.min(g,c);e.style.transform=i?`translateX(${(1-g)*46}px)`:'';
 const b=e.querySelector('.bas');if(b)b.style.transform=`translateY(${(1-p(t,0,.4))*16}px)`;
 const s=z.alt.filter(x=>t>=x[1]-.06).at(-1),A=$('alt').firstChild,gz=z.ad=='kanca'||z.ad=='kapanis'||z.ad=='teklif';A.textContent=s?s[0]:'';$('alt').style.opacity=s&&!gz&&z.sure-t>.12?1:0;
 $('tem').textContent=TEMS[z.ad]?'Temsili ekran':'';$('bar').style.width=T/SURE*540+'px'};
render(0);
