const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const f='file://'+path.resolve('brosur.html');
const p=await b.newPage({viewport:{width:1146,height:817},deviceScaleFactor:2});
await p.goto(f);await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(400);
await p.pdf({path:'AdaCasa-Brosur-3-kirim-baski.pdf',width:'303mm',height:'216mm',printBackground:true,preferCSSPageSize:true});
await p.goto(f+'?kilavuz=1');await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(400);
const s=await p.$$('.sayfa');await s[0].screenshot({path:'onizleme-dis.png'});await s[1].screenshot({path:'onizleme-ic.png'});
// taşma denetimi
await p.goto(f);await p.evaluate(()=>document.fonts.ready);
console.log(await p.evaluate(()=>[...document.querySelectorAll('.p')].map(e=>{const r=e.getBoundingClientRect();let m=0;e.querySelectorAll('*').forEach(c=>{const q=c.getBoundingClientRect();if(q.bottom>m)m=q.bottom});return e.className+' '+Math.round(r.bottom-m)})));
await b.close()})();
