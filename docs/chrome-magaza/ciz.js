// node docs/chrome-magaza/ciz.js → ekran-1..3.png (1280x800), tanitim-440x280.png
const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1400,height:3000},deviceScaleFactor:1});
await p.goto('file://'+path.join(__dirname,'gorseller.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
for(const [id,f] of [['s1','ekran-1.png'],['s2','ekran-2.png'],['s3','ekran-3.png'],['promo','tanitim-440x280.png']]) await (await p.$('#'+id)).screenshot({path:path.join(__dirname,f)});
await b.close()})();
