// Kullanım: node ciz.js  → PDF + önizleme PNG + taşma kontrolü
const {chromium}=require('playwright');const path=require('path');
const isler=[['insaat-a4.html','AdaCasa-Insaat-Firmalari-Rehberi.pdf','A4'],['insaat-a4-en.html','AdaCasa-Developers-Guide-EN.pdf','A4'],['insaat-a4-ru.html','AdaCasa-Developers-Guide-RU.pdf','A4'],['insaat-a4-de.html','AdaCasa-Developers-Guide-DE.pdf','A4'],['insaat-a4-ar.html','AdaCasa-Developers-Guide-AR.pdf','A4'],['rehber-a4.html','AdaCasa-Emlakci-Rehberi.pdf','A4'],['rehber-a4-en.html','AdaCasa-Agent-Guide-EN.pdf','A4'],['crm-pro.html','AdaCasa-CRM-Pro.pdf','A4'],['crm-pro-en.html','AdaCasa-CRM-Pro-EN.pdf','A4'],['crm-pro-ru.html','AdaCasa-CRM-Pro-RU.pdf','A4'],['crm-pro-de.html','AdaCasa-CRM-Pro-DE.pdf','A4'],['crm-pro-ar.html','AdaCasa-CRM-Pro-AR.pdf','A4'],['rehber-a4-ru.html','AdaCasa-Agents-Guide-RU.pdf','A4'],['rehber-a4-de.html','AdaCasa-Agents-Guide-DE.pdf','A4'],['rehber-a4-ar.html','AdaCasa-Agents-Guide-AR.pdf','A4'],['z-brosur.html','AdaCasa-Z-Brosur.pdf','yatay'],['z-brosur-en.html','AdaCasa-Z-Brochure-EN.pdf','yatay'],['z-brosur-ru.html','AdaCasa-Z-Brochure-RU.pdf','yatay'],['z-brosur-de.html','AdaCasa-Z-Brochure-DE.pdf','yatay'],['z-brosur-ar.html','AdaCasa-Z-Brochure-AR.pdf','yatay']];
(async()=>{const b=await chromium.launch();
for(const [src,pdf,tur] of isler){if(process.argv[2]&&!src.startsWith(process.argv[2]))continue;
 const p=await b.newPage({deviceScaleFactor:1});if(!require('fs').existsSync(src)){await p.close();continue}await p.goto('file://'+path.resolve(src));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(400);
 const t=await p.evaluate(()=>[...document.querySelectorAll('.sayfa,.p')].map((e,i)=>{const r=e.getBoundingClientRect();let m=0;
  e.querySelectorAll('*').forEach(c=>{if(c.closest('.alt'))return;const s=getComputedStyle(c);if(s.position!=='absolute'&&!c.classList.contains('p'))m=Math.max(m,c.getBoundingClientRect().bottom)});
  return (e.className)+':'+Math.round((r.bottom-m)/3.78)+'mm'}));
 console.log(src,t.join(' | '));
 await p.pdf({path:pdf,preferCSSPageSize:true,printBackground:true});
 const s=await p.$$('.sayfa');for(let i=0;i<s.length;i++)await s[i].screenshot({path:`onizleme-${src.split('.')[0]}-${i+1}.png`});
 await p.close()}
await b.close()})();
