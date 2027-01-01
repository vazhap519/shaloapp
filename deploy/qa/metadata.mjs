// The same isolated fixture and production build as tour-journey.cjs.
import assert from "node:assert/strict";
const base = "http://127.0.0.1:3101";
async function read(path) {
  const response = await fetch(base + path, { redirect: "error" });
  assert.equal(response.status, 200, path);
  return response.text();
}
const sitemap = await read("/sitemap.xml");
const urls = Array.from(sitemap.matchAll(/<loc>([^<]+)<\/loc>/g), m => m[1]);
assert.equal(new Set(urls).size, urls.length);
assert.ok(!urls.includes(base + "/saved"));
for (const path of ["/videos", "/tours/test0", "/blog", "/contacts"]) {
  assert.ok(urls.includes(base + path), path);
  const html = await read(path);
  assert.ok(html.includes('rel="canonical" href="' + base + path + '"'), path);
  assert.match(html, /<html[^>]*lang="ru"/);
}
assert.ok((await read("/robots.txt")).includes("Sitemap: " + base + "/sitemap.xml"));
assert.match(await read("/saved"), /noindex/);
assert.equal((await fetch(base + "/missing-page-qa")).status, 404);
console.log(urls.length, "unique sitemap URLs, canonical links, robots and 404 passed");
