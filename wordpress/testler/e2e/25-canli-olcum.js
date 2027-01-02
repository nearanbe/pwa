// CANLI denetim: Google, WhatsApp ve sitenin POST istekleri yakalanır; hiçbir veri yazılmaz. node 25-canli-olcum.js
const { chromium, devices } = require('playwright');
const UA='Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
const S='https://adacasa.com';
async function ac(iz,url,mobil,kontrol){ const b=await chromium.launch(process.env.HTTPS_PROXY?{proxy:{server:process.env.HTTPS_PROXY}}:{}); const c=await b.newContext(mobil?devices['iPhone 13']:{viewport:{width:1440,height:900},userAgent:UA}); const g=[],post=[],err=[];
 if(iz) await c.addCookies([{name:'ac_consent',value:iz,domain:'adacasa.com',path:'/'}]);
 await c.route('**/*',async r=>{const q=r.request(),u=q.url();
  if(/google-analytics|analytics\.google|doubleclick|\/collect/.test(u)){(q.postData()||'').split('\n').forEach((x,i,a)=>{if(x||a.length===1)g.push({en:new URLSearchParams(x).get('en')||new URL(u).searchParams.get('en'),ham:decodeURIComponent((u+' '+x).replace(/%(?![0-9a-f]{2})/gi,''))})});return r.fulfill({status:204});}
  if(q.method()!=='GET'){post.push(new URL(u).pathname+' '+(q.postData()||'').slice(0,90));return r.fulfill({status:200,contentType:'application/json',body:'{"ok":true}'});}
  if(/wa\.me|whatsapp|example\.com|facebook|t\.me/.test(u))return r.abort(); return r.continue();});
 const p=await c.newPage(); p.on('pageerror',e=>err.push(e.message)); const y=await p.goto(S+url,{waitUntil:'load',timeout:40000}); await p.waitForTimeout(5000);
 const n=await p.evaluate(()=>{const l=[...document.querySelectorAll('a[href^="tel:"],a[href*="wa.me"],a[href*="whatsapp"],a[href^="mailto:"]')];l.forEach(a=>{a.target='_blank';a.click()});return l.length}); await p.waitForTimeout(6000); const k=g.length;
 if(kontrol){await p.evaluate(()=>{const a=document.createElement('a');a.href='https://example.com/kontrol';a.target='_blank';document.body.appendChild(a);a.click()});await p.waitForTimeout(6000);}
 const ham=g.map(x=>x.ham).join('\n'); console.log(`${iz||'cerezsiz'} ${mobil?'telefon':'masaustu'} ${url} HTTP ${y.status()} baglanti=${n} GA=[${g.map(x=>x.en)}] sizinti=${/wa\.me|whatsapp\.com|tel:|mailto:|text=/i.test(ham)} post=${JSON.stringify(post)} hata=${JSON.stringify(err)}`+(kontrol?` DIS-TIKLAMA-GIDIYOR=${g.slice(k).some(x=>x.en==='click')}`:'')); await b.close(); }
(async()=>{const il='/tr/ilan/alsancak-ta-ozel-havuzlu-3-1-villa-10073/'; const a=await Promise.allSettled([ac('a1m0',il,false,true),ac('a1m0',il,true),ac('a0m0',il),ac('',il),ac('a1m0','/tr/')]); a.forEach(x=>x.reason&&console.log('HATA',x.reason.message.slice(0,300)));})();
