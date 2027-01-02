// The same isolated fixture and production build as tour-journey.cjs.
import assert from "node:assert/strict";
const base = "http://127.0.0.1:" + (process.env.QA_PORT || "3101");
async function read(path) {
  const response = await fetch(base + path, { redirect: "error" });
  assert.equal(response.status, 200, path);
  return response.text();
}
const sitemap = await read("/sitemap.xml");
const urls = Array.from(sitemap.matchAll(/<loc>([^<]+)<\/loc>/g), m => m[1]);
assert.equal(new Set(urls).size, urls.length);
assert.ok(!urls.includes(base + "/saved"));
for (const path of ["", "/videos", "/tours/test0", "/blog", "/contacts", "/terms", "/privacy", "/about",
  ...["kazbegi", "kakheti", "svaneti", "tbilisi", "vardzia-borjomi"].map(slug => "/directions/" + slug)]) {
  assert.ok(urls.includes(base + path), path);
}
const links = new Set();
const titles = new Set();
const descriptions = new Set();
for (const url of urls) {
  const { origin, pathname } = new URL(url);
  assert.equal(origin, base);
  const html = await read(pathname);
  assert.deepEqual(Array.from(html.matchAll(/<link rel="canonical" href="([^"]+)"/g), m => m[1]), [url]);
  assert.ok(html.includes('property="og:url" content="' + url + '"'), pathname);
  assert.match(html, /<html[^>]*lang="ru"/);
  assert.doesNotMatch(html, /name="robots"[^>]*noindex/i);
  assert.equal(html.match(/<h1[ >]/g)?.length, 1, pathname);
  const title = html.match(/<title>([^<]+)<\/title>/)?.[1].trim();
  const description = html.match(/<meta name="description" content="([^"]+)"/)?.[1].trim();
  assert.ok(title && !titles.has(title), pathname + " title");
  assert.ok(description && !descriptions.has(description), pathname + " description");
  for (const [, href] of html.matchAll(/<a [^>]*?href="([^"]+)"/g)) {
    const target = new URL(href, url);
    if (target.origin === base && target.pathname !== pathname) links.add(target.pathname);
  }
  for (const [image] of html.matchAll(/<img [^>]*>/g)) assert.match(image, / alt="/, pathname);
  titles.add(title);
  descriptions.add(description);
  for (const [, json] of html.matchAll(/<script[^>]*type="application\/ld\+json"[^>]*>(.*?)<\/script>/gs)) {
    JSON.parse(json);
  }
}
for (const url of urls) {
  assert.ok(links.has(new URL(url).pathname), "Missing internal link to " + url);
}
for (const path of links) {
  if (!urls.includes(base + path) && path !== "/") await read(path);
}
for (const path of ["/tours/test1", "/tours/test2"]) {
  assert.ok(!urls.includes(base + path), path);
}
assert.match(await read("/tours/test1"), /name="robots"[^>]*noindex/i);
const alias = await read("/tours/test2");
assert.ok(alias.includes('rel="canonical" href="' + base + '/tours/test0"'));
assert.ok(alias.includes('property="og:url" content="' + base + '/tours/test0"'));
assert.ok((await read("/robots.txt")).includes("Sitemap: " + base + "/sitemap.xml"));
assert.match(await read("/saved"), /noindex/);
assert.equal((await fetch(base + "/missing-page-qa")).status, 404);
console.log(urls.length, "unique sitemap URLs, canonical links, robots and 404 passed");
