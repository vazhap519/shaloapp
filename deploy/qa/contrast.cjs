// Run against the local tour-fixtures build, with the same browser as tour-journey.
const assert = require("node:assert/strict");
const { chromium } = require("playwright-core");

(async () => {
  const baseURL = "http://127.0.0.1:" + (process.env.QA_PORT || "3101");
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH });
  const failures = [];
  try {
    for (const width of [390, 1440]) {
      const page = await browser.newPage({ baseURL, viewport: { width, height: 900 } });
      await page.route("**/*", route =>
        new URL(route.request().url()).origin === baseURL ? route.continue() : route.abort(),
      );
      for (const path of ["/", "/tours/test0", "/contacts", "/about", "/videos", "/blog"]) {
        const response = await page.goto(path);
        assert.equal(response.status(), 200, path);
        if (path.startsWith("/tours/")) {
          await page.locator("#booking-card button[type=submit]:enabled").waitFor();
        }
        await page.addScriptTag({ path: require.resolve("axe-core/axe.min.js") });
        const issues = await page.evaluate(async () => {
          await document.fonts.ready;
          const result = await window.axe.run(document, {
            runOnly: { type: "rule", values: ["color-contrast"] },
          });
          if (!result.passes.length && !result.violations.length) {
            throw new Error("No contrast checks completed");
          }
          return result.violations.flatMap(rule =>
            rule.nodes.map(node => ({ target: node.target, reason: node.failureSummary })),
          );
        });
        console.log(width, path, issues.length);
        if (issues.length) failures.push({ width, path, issues });
      }
      await page.close();
    }
  } finally {
    await browser.close();
  }
  assert.deepEqual(failures, []);
})();
