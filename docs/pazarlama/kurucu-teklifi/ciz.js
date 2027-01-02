// AdaCasa açılış teklifi görselleri: node ciz.js  (gönderi 1080x1350, hikâye 1080x1920)
const {chromium}=require('playwright'),fs=require('fs'),path=require('path');
const T=path.resolve(__dirname,'../../../wordpress/wp-content/themes/adacasa-theme');
const h=fs.readFileSync(T+'/inc/helpers.php','utf8');
const kelime=h.match(/<svg class="lgw"[\s\S]*?<\/svg>/)[0].replace(/role="img" aria-label="[^>]*?"\s*>/,'>').replace(/aria-label="' \. esc_attr\(\$b\) \. '"/,'');
const mark=fs.readFileSync(T+'/assets/img/logo-mark.svg','utf8');
const ic={ok:'<path d="M5 12.5l4.5 4.5L19 7.5"/>'};
const li=t=>`<li><svg viewBox="0 0 24 24">${ic.ok}</svg><span>${t}</span></li>`;
const html=(H,story)=>`<!doctype html><html lang="tr"><meta charset="utf-8"><link rel="stylesheet" href="file://${T}/assets/fonts/fonts.css"><style>
*{box-sizing:border-box;margin:0;padding:0}body{width:1080px;height:${H}px;overflow:hidden;font-family:Inter,sans-serif;color:#fff;background:radial-gradient(900px 700px at 88% 24%,#27518a 0,transparent 70%),linear-gradient(170deg,#1b3765,#0c1a31 78%);display:flex;flex-direction:column}
.top{background:#fff;padding:${story?'250px 0 50px':'40px 0 34px'};display:flex;justify-content:center;align-items:center;gap:24px;border-bottom:6px solid #d9bd83}
.top .m svg{width:150px;height:91px;display:block}.lgw{height:74px;width:264px;display:block;fill:#14284b;margin-left:0}.lgw .lgc{fill:#b8893f}.lgw{overflow:visible}
.tag{color:#5f6c82;font-weight:600;font-size:18px;letter-spacing:1.55px;margin-top:2px;white-space:nowrap}
main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:${story?'flex-start':'space-between'};${story?'gap:58px;':''}padding:${story?'72px 70px 0':'40px 64px 40px'};text-align:center}
.k{font-weight:600;font-size:30px;color:#fff}
.b{font-family:"Cormorant Garamond",serif;font-weight:600;line-height:.86;color:#e6cd97}.b b{display:block;font-family:Inter;font-weight:600;font-size:200px;letter-spacing:-6px;line-height:1}.b i{display:block;font-style:normal;font-size:116px;color:#fff;margin-top:14px;letter-spacing:3px}
.p{font-size:34px;font-weight:600}
.c{display:flex;gap:24px;width:100%}.c div{flex:1;background:#fff;color:#14284b;border-radius:26px;padding:28px 20px 26px}.c small{display:block;font-size:27px;font-weight:600;color:#8a6224}.c strong{display:block;font-weight:600;font-size:92px;line-height:1.05;letter-spacing:-2px}.c span{display:block;font-size:31px;font-weight:600;line-height:1.25}
ul{list-style:none;display:grid;grid-template-columns:auto auto;gap:18px 52px;justify-content:center;text-align:left;font-size:29px;font-weight:600}li{display:flex;align-items:center;gap:14px}li svg{flex:none;width:38px;height:38px;border-radius:50%;background:#e6cd97;padding:6px;fill:none;stroke:#0c1a31;stroke-width:3.2;stroke-linecap:round;stroke-linejoin:round}
.u{background:#e6cd97;color:#0c1a31;border-radius:999px;padding:20px 54px;font-weight:600;font-size:38px}.n{font-size:25px;color:#d3deed}
</style><body><div class="top"><div class="m">${mark}</div><div>${kelime}<div class="tag">EMLAK · İLAN · YÖNETİM</div></div></div><main>
<div class="k">KKTC'deki emlakçılara açılış teklifi</div>
<div class="b"><b>12 AY</b><i>ÜCRETSİZ</i></div><div class="p">Premium paket: taahhüt yok, kart istenmez</div>
<div class="c"><div><small>İLK</small><strong>100</strong><span>emlak danışmanı</span></div><div><small>İLK</small><strong>100</strong><span>ofis ve inşaat firması</span></div></div>
<ul>${['Sınırsız ilan','İlanlar 5 dilde',"Telegram'dan ilan ekleme",'Otomatik sosyal medya'].map(li).join('')}</ul>
<div class="u">${story?'adacasa.com':'adacasa.com/tr/emlakcilar-icin'}</div>${story?'':'<div class="n">Öne çıkarma (vitrin) seçenekleri teklife dahil değildir.</div>'}
${story?'<div class="n">Öne çıkarma (vitrin) seçenekleri teklife dahil değildir.</div>':''}</main></body></html>`;
(async()=>{const b=await chromium.launch();for(const [ad,H,s] of [['adacasa-teklif-gonderi',1350,0],['adacasa-teklif-hikaye',1920,1]]){const f=path.join(__dirname,'_'+ad+'.html');fs.writeFileSync(f,html(H,s));const p=await b.newPage({viewport:{width:1080,height:H}});await p.goto('file://'+f);await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
console.log(ad,await p.evaluate(()=>[document.documentElement.scrollHeight,document.querySelector('main').scrollHeight-document.querySelector('main').clientHeight,document.querySelector('main').lastElementChild.getBoundingClientRect().bottom]));await p.screenshot({path:path.join(__dirname,ad+'.png')});fs.unlinkSync(f);}await b.close();})();
