// node ciz.js → her yüz ayrı PDF (tmp-dis.pdf, tmp-ic.pdf) + kılavuzlu önizleme
const {chromium}=require('playwright');const path=require('path');
const onizDir=process.argv[2]||'.';
(async()=>{const b=await chromium.launch();const p=await b.newPage({deviceScaleFactor:3});
await p.goto('file://'+path.resolve('brosur.html'));await p.waitForSelector('body[data-hazir]');await p.waitForTimeout(300);
console.log('boşluk/ölçek:',await p.evaluate(()=>document.body.dataset.rapor));
for(const [i,ad,renk] of [[0,'dis','#ffffff'],[1,'ic','#ffffff']]){
 await p.evaluate(([i,renk])=>{document.querySelectorAll('.sayfa').forEach((e,j)=>e.style.display=j===i?'':'none');document.documentElement.style.background=document.body.style.background=renk},[i,renk]);
 await p.pdf({path:`tmp-${ad}.pdf`,preferCSSPageSize:true,printBackground:true});}
await p.evaluate(()=>{document.querySelectorAll('.sayfa').forEach(e=>e.style.display='');document.documentElement.style.background=document.body.style.background='';document.body.classList.add('kilavuz')});
const s=await p.$$('.sayfa');await s[0].screenshot({path:onizDir+'/kilavuz-dis.png'});await s[1].screenshot({path:onizDir+'/kilavuz-ic.png'});
await b.close()})();
