// node kare.js 1,5,9 <klasör> → denetim kareleri
const {chromium}=require('playwright');(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:540,height:960}});p.on('pageerror',e=>console.log('HATA',e.message));p.on('requestfailed',r=>console.log('YOK',r.url()));
await p.goto('file://'+__dirname+'/reels.html');await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(300);
for(const t of process.argv[2].split(',')){await p.evaluate(x=>render(x),+t);await p.screenshot({path:`${process.argv[3]}/kr-${t}.png`})}await b.close()})();
