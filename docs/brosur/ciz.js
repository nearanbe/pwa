// Kullanım: node ciz.js [tr|en|ru|ar ...]  (boşsa hepsi)
const {chromium}=require('playwright');const path=require('path');
const ad={tr:['brosur.html','AdaCasa-Brosur-3-kirim-baski.pdf','onizleme-dis.png','onizleme-ic.png']};
for(const l of ['en','ru','ar'])ad[l]=[`brosur-${l}.html`,`AdaCasa-Brochure-${l.toUpperCase()}-trifold-print.pdf`,`onizleme-${l}-dis.png`,`onizleme-${l}-ic.png`];
(async()=>{const b=await chromium.launch();
const diller=process.argv.slice(2).length?process.argv.slice(2):Object.keys(ad);
for(const l of diller){const [src,pdf,d,i]=ad[l];const f='file://'+path.resolve(src);
const p=await b.newPage({viewport:{width:1146,height:817},deviceScaleFactor:2});
await p.goto(f);await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(500);
await p.pdf({path:pdf,width:'303mm',height:'216mm',printBackground:true,preferCSSPageSize:true});
await p.goto(f+'?kilavuz=1');await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(500);
const s=await p.$$('.sayfa');await s[0].screenshot({path:d});await s[1].screenshot({path:i});
// Panel altında kalan boşluk (mm); eksi değer taşma demektir
const t=await p.evaluate(()=>[...document.querySelectorAll('.p')].map(e=>{const r=e.getBoundingClientRect();let m=0;
 [...e.children].forEach(c=>{if(getComputedStyle(c).position!=='absolute'){m=Math.max(m,c.getBoundingClientRect().bottom)}});
 return e.classList[1]+':'+Math.round((r.bottom-m)/3.78)+'mm'}));
console.log(l,t.join(' '));await p.close()}
await b.close()})();
