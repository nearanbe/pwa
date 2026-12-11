// node ciz.js → her yüz ayrı PDF (tmp-dis.pdf, tmp-ic.pdf) + kılavuzlu önizleme
const {chromium}=require('playwright');const path=require('path');
const onizDir=process.argv[2]||'.';
(async()=>{const b=await chromium.launch();const p=await b.newPage({deviceScaleFactor:3});
await p.goto('file://'+path.resolve('brosur.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(600);
const bosluk=await p.evaluate(()=>[...document.querySelectorAll('.ic')].map(ic=>{const r=ic.getBoundingClientRect();let m=0;ic.querySelectorAll('*').forEach(c=>{if(getComputedStyle(c).position!=='absolute'&&!c.closest('.alt-blok,.rozet'))m=Math.max(m,c.getBoundingClientRect().bottom)});return ((r.bottom-m)/3.7795).toFixed(1)+'mm'}));
console.log('iç alanların altında kalan boşluk:',bosluk.join(' | '));
for(const [i,ad,renk] of [[0,'dis','#14284b'],[1,'ic','#ffffff']]){
 await p.evaluate(([i,renk])=>{document.querySelectorAll('.sayfa').forEach((e,j)=>e.style.display=j===i?'':'none');document.documentElement.style.background=document.body.style.background=renk},[i,renk]);
 await p.pdf({path:`tmp-${ad}.pdf`,preferCSSPageSize:true,printBackground:true});}
await p.evaluate(()=>{document.querySelectorAll('.sayfa').forEach(e=>e.style.display='');document.documentElement.style.background=document.body.style.background='';document.body.classList.add('kilavuz')});
const s=await p.$$('.sayfa');await s[0].screenshot({path:onizDir+'/kilavuz-dis.png'});await s[1].screenshot({path:onizDir+'/kilavuz-ic.png'});
await b.close()})();
