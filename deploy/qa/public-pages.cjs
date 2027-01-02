const assert = require("node:assert/strict");
const { chromium } = require("playwright-core");

(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH });
  try {
    const page = await browser.newPage({ baseURL: "http://127.0.0.1:3101" });
    await page.route("**/*", (route) =>
      new URL(route.request().url()).origin === "http://127.0.0.1:3101"
        ? route.continue()
        : route.abort(),
    );
    const titles = new Set();
    for (const path of ["/", "/tours/test0", "/contacts", "/videos", "/blog", "/about"]) {
      const response = await page.goto(path);
      assert.equal(response.status(), 200, path);
      const title = (await page.title()).trim();
      assert.ok(title && !titles.has(title), path);
      titles.add(title);
      assert.equal(await page.locator("h1").count(), 1, path);
      assert.equal(await page.locator("img:not([alt])").count(), 0, path);
      assert.equal(await page.getByRole("button", { name: "", exact: true }).count(), 0, path);
      if (path === "/") {
        await page.evaluate(() => document.fonts.ready);
        const loaded = await page.evaluate(() =>
          Array.from(document.fonts).filter(f => f.status === "loaded").map(f => f.family),
        );
        for (const family of ["Inter Variable", "Plus Jakarta Sans Variable"])
          assert.ok(loaded.some(name => name.includes(family)), family);
      }
      console.log(path, "PASS");
    }
  } finally {
    await browser.close();
  }
})();
