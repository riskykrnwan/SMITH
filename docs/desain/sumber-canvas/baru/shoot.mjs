import { chromium } from 'playwright-core';
import fs from 'fs';
const jobs = JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args:['--no-sandbox'] });
for (const j of jobs) {
  const p = await b.newPage({ viewport: { width: j.w, height: j.h }, deviceScaleFactor: 1 });
  await p.goto('file://' + j.html); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(150);
  await p.screenshot({ path: j.png, fullPage: !!j.full });
  await p.close(); console.log('ok', j.png);
}
await b.close();
