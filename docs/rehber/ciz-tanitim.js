// node ciz-tanitim.js → AdaCasa-Tanitim-Emlak.pdf (baskı için 1 yaprak); taşma varsa içerik/sayfa yüksekliğini yazar
const {chromium}=require('playwright');(async()=>{const b=await chromium.launch(),p=await b.newPage();
await p.goto('file://'+__dirname+'/tanitim-emlak.html');await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
console.log(await p.evaluate(()=>[...document.querySelectorAll('.sayfa')].map(s=>{const c=[...s.children].map(e=>e.getBoundingClientRect());return {bosluk_mm:c.slice(1).map((r,i)=>+((r.top-c[i].bottom)/3.78).toFixed(1)),alt_mm:+((s.getBoundingClientRect().bottom-c.at(-1).bottom)/3.78).toFixed(1)}})));
await p.pdf({path:__dirname+'/AdaCasa-Tanitim-Emlak.pdf',preferCSSPageSize:true,printBackground:true});await b.close()})();
