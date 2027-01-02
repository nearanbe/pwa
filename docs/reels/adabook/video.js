const {chromium}=require('playwright');const {spawn}=require('child_process');
const FPS=30,DUR=+(process.env.DUR||32.2),out=process.argv[2];
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:540,height:960},deviceScaleFactor:2});
await p.goto('file://'+__dirname+'/'+(process.env.HTML||'reels.html'));await p.evaluate(()=>window.HAZIR||null);await p.waitForTimeout(400);
const ff=spawn('ffmpeg',['-loglevel','error','-y','-f','image2pipe','-framerate',String(FPS),'-i','-','-f','lavfi','-i','anullsrc=r=44100:cl=stereo','-shortest','-c:v','libx264','-pix_fmt','yuv420p','-profile:v','high','-crf','18','-preset','medium','-r',String(FPS),'-c:a','aac','-b:a','128k','-movflags','+faststart',out],{stdio:['pipe','inherit','inherit']});
const N=Math.round(FPS*DUR);
for(let i=0;i<N;i++){await p.evaluate(x=>render(x),i/FPS);const buf=await p.screenshot({type:'png',scale:'device'});if(!ff.stdin.write(buf))await new Promise(r=>ff.stdin.once('drain',r))}
ff.stdin.end();await new Promise(r=>ff.on('close',r));await b.close();console.log('bitti',N)})();
