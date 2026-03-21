import { chromium } from '@playwright/test';
const browser = await chromium.launch();
const ctx = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1440, height: 900 } });

const p = await ctx.newPage();
await p.goto('https://champi-carte.ddev.site/cartes/1', { waitUntil: 'domcontentloaded', timeout: 30000 });
await p.waitForTimeout(10000);
await p.screenshot({ path: '/tmp/fix_blondes.png', fullPage: true, timeout: 30000 });
console.log('blondes ok');

const p2 = await ctx.newPage();
await p2.goto('https://champi-carte.ddev.site/cartes/2', { waitUntil: 'domcontentloaded', timeout: 30000 });
await p2.waitForTimeout(10000);
await p2.screenshot({ path: '/tmp/fix_coniques.png', fullPage: true, timeout: 30000 });
console.log('coniques ok');

await browser.close();
