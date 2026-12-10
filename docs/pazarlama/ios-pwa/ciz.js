const {chromium} = require('playwright');
const dir = process.argv[2];
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({viewport: {width: 1080, height: 1920}});
  for (let k = 0; k <= 5; k++) {
    await p.goto('file://' + dir + '/kare.html?k=' + k);
    await p.waitForTimeout(400);
    await p.screenshot({path: dir + '/kare-' + k + '.png'});
  }
  await b.close();
})();
