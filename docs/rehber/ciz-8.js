// node ciz-8.js → AdaCasa-Emlakci-Rehberi-Baski-8.pdf; "pay" = sayfada kalan boşluk (mm), eksi ise taşma
const {chromium}=require('playwright');(async()=>{const b=await chromium.launch(),p=await b.newPage();
await p.goto('file://'+__dirname+'/rehber-8.html');await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
console.log(await p.evaluate(()=>[...document.querySelectorAll('.govde')].map((g,i)=>{const h=[...g.children].reduce((a,e)=>a+e.getBoundingClientRect().height,0),s=g.parentElement,H=s.getBoundingClientRect(),al=s.querySelector('.alt').getBoundingClientRect();
const bos=297-(+(getComputedStyle(s).paddingTop.replace('px',''))+ +(getComputedStyle(s).paddingBottom.replace('px','')))/3.7795-al.height/3.7795-3-((s.querySelector('.ust')?.getBoundingClientRect().height||0)/3.7795+(s.querySelector('.ust')?4.5:0));
return (i+1)+': pay '+(bos-h/3.7795).toFixed(1)+'mm / '+(g.children.length-1)+' ara'}).join('\n')));
await p.pdf({path:__dirname+'/AdaCasa-Emlakci-Rehberi-Baski-8.pdf',preferCSSPageSize:true,printBackground:true});await b.close()})();
