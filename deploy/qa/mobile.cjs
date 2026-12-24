const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
const script = require('node:fs').readFileSync('/test/node_modules/web-vitals/dist/web-vitals.iife.js','utf8');
(async () => {
  const browser = await chromium.launch();
  try {
    for (const width of [320,390]) {
      const page = await browser.newPage({ viewport: {width, height: 844}, isMobile: true, hasTouch: true });
      await page.addInitScript({content: script + '\n;window.metrics={}; for(const key of ["LCP","CLS","INP"]) webVitals["on"+key](m=>window.metrics[key]=m.value,{reportAllChanges:true});'});
      const response = await page.goto('http://edge/');
      assert.equal(response.status(),200);
      assert.equal(await page.locator('a[href*="t.me/geotours_ge"]').count(),0);
      // The clean VPS has no tours. Seeded search is covered by tour-journey.cjs.
      assert.equal(await page.getByLabel('Поиск туров').count(), 0);
      await page.locator('#tours a[href="#request"]').tap({timeout:10000});
      await page.waitForURL('**/#request', {timeout:10000});
      const field = page.locator('#request #lead-wishes');
      await field.tap({timeout:10000});
      await field.fill('Тбилиси');
      assert.equal(await field.inputValue(), 'Тбилиси');
      await page.waitForTimeout(1500);
      console.log(width, await page.evaluate(()=>window.metrics));
      assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth));
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
