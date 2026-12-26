// Behance proje görsellerini üretir: node ciz.js  → cikti/*.png ve .jpg
const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1500,height:1000},deviceScaleFactor:2});
await p.goto('file://'+path.resolve('sunum.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(1500);
const m=await p.$$('.mod');const ad=['00-kapak','01-giris','02-ana-sayfa','03-arama-ilan','04-mobil','05-diller','06-fiyat-endeksi','07-emlakcilar','08-marka','09-kapanis'];
for(let i=0;i<m.length;i++){await m[i].screenshot({path:`cikti/${ad[i]}.png`});}
await b.close()})();
