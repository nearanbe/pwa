// node ciz.js → Stetosgop-Kartvizit-RGB.pdf + kılavuzlu önizleme PNG'leri
const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({deviceScaleFactor:6});
await p.goto('file://'+path.resolve('kartvizit.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(400);
// her yüz ayrı PDF (yan yana sayfalarda Chrome'un yuvarlama kayması olmasın), sonra birleştir
for(const [i,ad] of [[0,'on'],[1,'arka']]){await p.evaluate(i=>document.querySelectorAll('.sayfa').forEach((e,j)=>e.style.display=j===i?'':'none'),i);await p.evaluate(i=>document.documentElement.style.background=document.body.style.background=i?'#0c5f9e':'#ffffff',i);
 await p.pdf({path:`tmp-${ad}.pdf`,preferCSSPageSize:true,printBackground:true});}
await p.evaluate(()=>document.querySelectorAll('.sayfa').forEach(e=>e.style.display=''));await p.evaluate(()=>document.documentElement.style.background=document.body.style.background='');
await p.evaluate(()=>document.body.classList.add('kilavuz'));
const s=await p.$$('.sayfa');await s[0].screenshot({path:'kilavuz-on.png'});await s[1].screenshot({path:'kilavuz-arka.png'});
await b.close()})();
