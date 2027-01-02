// Kullanım: node sigdir.js  → rehber-a4*.html içinde alt satıra taşan sayfaları okunur ölçüde küçültür (kuralı dosyaya yazar)
const {chromium}=require('playwright');const fs=require('fs'),path=require('path');
const BAS='<style id="sigdir">',re=/<style id="sigdir">[^<]*<\/style>\n?/;
(async()=>{const b=await chromium.launch();
await Promise.all(['','-en','-ru','-de','-ar'].map(async l=>{const f=`rehber-a4${l}.html`;let h=fs.readFileSync(f,'utf8').replace(re,'');fs.writeFileSync(f,h);
 const p=await b.newPage();await p.goto('file://'+path.resolve(f));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
 const r=await p.evaluate(()=>{const c=[],log=[];[...document.querySelectorAll('section.sayfa')].forEach((e,i)=>{const alt=e.querySelector('.alt');
   const ks=[...e.children].filter(x=>x!==alt&&!x.matches('.ust'));
   const bos=()=>{let m=0;ks.forEach(k=>{if(k.tagName!=='STYLE'){m=Math.max(m,k.getBoundingClientRect().bottom)}});return (alt.getBoundingClientRect().top-m)/3.78};
   const ilk=bos();let z=1;while(bos()<2&&z>.8){z=Math.round((z-.01)*100)/100;ks.forEach(k=>k.style.zoom=z)}
   log.push(`${i+1}:${ilk.toFixed(0)}`+(z<1?`→${bos().toFixed(0)}mm z${z}`:''));
   if(z<1)c.push(`section.sayfa:nth-of-type(${i+1})>*:not(.alt):not(.ust){zoom:${z}}`)});return{c,log}});
 if(r.c.length)fs.writeFileSync(f,h.replace('</body>',BAS+r.c.join('')+'</style>\n</body>'));
 console.log(f,h.includes('</body>'),r.log.join(' | '));}));
await b.close()})();
