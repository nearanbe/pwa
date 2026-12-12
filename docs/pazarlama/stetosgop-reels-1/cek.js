// Kullanım: node cek.js  → kareler/ klasörüne 30 fps JPEG, sonra ffmpeg ile MP4
const {chromium}=require('playwright');const fs=require('fs');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1080,height:1920},deviceScaleFactor:1});
await p.goto('file://'+path.resolve(__dirname,'reels.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(500);
fs.rmSync(path.join(__dirname,'kareler'),{recursive:true,force:true});fs.mkdirSync(path.join(__dirname,'kareler'));
const sur=await p.evaluate(()=>SUR);const N=Math.round(sur*30);
const ornek=process.argv[2]?process.argv[2].split(',').map(Number):null;
for(let i=0;i<N;i++){const t=i/30;if(ornek&&!ornek.some(x=>Math.abs(x-t)<1/60))continue;
 await p.evaluate(t=>cerceve(t),t);
 await p.screenshot({path:path.join(__dirname,'kareler',String(i).padStart(4,'0')+'.jpg'),type:'jpeg',quality:95});}
await b.close();})();
