const {chromium,devices}=require('playwright');
(async()=>{const b=await chromium.launch();
const sayfalar=[['ana-tr','https://adacasa.com/tr/'],['satilik-girne','https://adacasa.com/tr/satilik/girne/'],['fiyat','https://adacasa.com/tr/fiyat-endeksi/'],['ana-en','https://adacasa.com/en/'],['ana-ru','https://adacasa.com/ru/'],['ana-ar','https://adacasa.com/ar/'],['emlakci','https://adacasa.com/tr/emlakcilar-icin/'],['bolge','https://adacasa.com/tr/bolge/']];
const kapat=async p=>{await p.waitForTimeout(2500);await p.evaluate(()=>{document.querySelectorAll('article,.card,[class*=card]').forEach(e=>{if((/Deneme|Тест|Feriha/.test(e.textContent)||(e.matches('article')&&!e.querySelector('img')))&&e.textContent.length<600)e.remove()});document.querySelectorAll('[class*=consent],[id*=consent],[class*=cerez],[class*=cookie]').forEach(e=>e.remove())})};
const d=await b.newPage({viewport:{width:1440,height:900},deviceScaleFactor:2});
for(const [n,u] of sayfalar){await d.goto(u,{waitUntil:'load',timeout:45000}).catch(()=>{});await kapat(d);await d.screenshot({path:`ekran/d-${n}.png`});}
// ilk ilan
await d.goto('https://adacasa.com/tr/satilik/girne/',{waitUntil:'load',timeout:45000});const h=await d.$eval('a[href*="/ilan/"], a[href*="/listing/"]',a=>a.href).catch(()=>null);console.log('ilan',h);
if(h){await d.goto(h,{waitUntil:'load',timeout:45000}).catch(()=>{});await kapat(d);await d.screenshot({path:'ekran/d-ilan.png'});}
const m=await b.newPage({...devices['iPhone 13']});
for(const [n,u] of [['ana-tr','https://adacasa.com/tr/'],['satilik-girne','https://adacasa.com/tr/satilik/girne/'],['ilan',h]]){if(!u)continue;await m.goto(u,{waitUntil:'load',timeout:45000}).catch(()=>{});await kapat(m);await m.screenshot({path:`ekran/m-${n}.png`});}
await b.close()})();
