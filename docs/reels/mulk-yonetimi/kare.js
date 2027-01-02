const {chromium}=require('playwright');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:540,height:960},deviceScaleFactor:2});
await p.goto('file://'+__dirname+'/'+(process.env.HTML||'reels.html'));await p.evaluate(()=>window.HAZIR||null);await p.waitForTimeout(300);
for(const t of (process.argv[2]||'1,5,8.5,10.5,13.5,15,19,21,25.5,30.5').split(',')){await p.evaluate(x=>render(x),+t);await p.screenshot({path:`/tmp/claude-0/-home-user/0b37fdf0-c54c-568b-9c77-2144e7079d16/scratchpad/rk-${t}.png`,scale:'css'})}
await b.close()})();
