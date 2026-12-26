const { chromium } = require("playwright-core");
const assert = require("node:assert/strict");
const baseURL = "http://127.0.0.1:3101";
(async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROME_PATH,
  });
  try {
    for (const [width, height] of [
      [390, 844],
      [1440, 900],
      [320, 640],
      [768, 1024],
      [844, 390],
    ]) {
      const page = await browser.newPage({
        baseURL,
        viewport: { width, height },
        hasTouch: width < 1024,
        isMobile: width < 768,
      });
      page.setDefaultTimeout(7000);
      const posts = [];
      const errors = [];
      page.on("pageerror", (e) => errors.push(e.message.slice(0, 120)));
      await page.route("**/*", (route) => {
        const request = route.request();
        const url = new URL(request.url());
        if (url.origin !== baseURL) return route.abort();
        if (url.pathname === "/api/v1/inquiries") {
          posts.push(request.postDataJSON());
          return route.fulfill({
            status: 201,
            json: { message: "Заявка принята" },
          });
        }
        return route.continue();
      });
      async function visit(path) {
        const response = await page.goto(path, { timeout: 90000 });
        assert.equal(response.status(), 200, path);
        await page.waitForTimeout(600);
        await page.evaluate(() => document.fonts.ready);
        const dimensions = await page.evaluate(() => [
          innerWidth,
          document.documentElement.scrollWidth,
        ]);
        assert.deepEqual(
          dimensions,
          [width, width],
          path + " overflow " + dimensions,
        );
      }
      async function shot(label) {
        if (process.env.SHOTS)
          await page.screenshot({
            path: process.env.SHOTS + "/" + width + label + ".jpg",
            quality: 72,
          });
      }
      try {
        await visit("/");
        await shot("home");
        if (width < 1024) {
          const menu = page.getByLabel("Открыть меню");
          await menu.click();
          await page.getByLabel("Мобильное меню").waitFor();
          await page.keyboard.press("Escape");
          await menu.waitFor();
        }
        const filters = page.getByRole("group", {
          name: "Фильтр туров по категориям",
        });
        await filters.getByText("Однодневные").click();
        await filters.getByText("Винные").click();
        await page.getByText("Найдено: 1").waitFor();
        assert.match(
          await page.locator("#tours article").innerText(),
          /Кахетия/,
        );
        await filters.getByText("Винные").click();
        await page.getByText("Найдено: 2").waitFor();
        await filters.getByText("Все туры").click();
        const sort = page.getByLabel("Сортировка по цене");
        await sort.selectOption("desc");
        assert.match(
          await page.locator("#tours article").first().innerText(),
          /Тбилиси/,
        );
        await sort.selectOption("asc");
        assert.match(
          await page.locator("#tours article").first().innerText(),
          /Казбеги/,
        );
        await page.locator("main form select").first().selectOption("Казбеги");
        await page.getByText("Найдено: 1").waitFor();
        assert.equal(
          await page.getByLabel("Регион", { exact: true }).inputValue(),
          "Казбеги",
        );
        await page.getByText("Сбросить", { exact: true }).click();
        assert.equal(await sort.inputValue(), "default");
        const search = page.getByLabel("Поиск туров");
        await search.fill("несуществующий");
        await page
          .getByText("По выбранным параметрам туры не найдены")
          .waitFor();
        await page.getByText("Сбросить", { exact: true }).click();
        await page.getByLabel("Максимальная цена").fill("90");
        await page.getByText("Найдено: 1").waitFor();
        await search.fill("КАЗБЕГИ");
        await page.locator("#tours article").first().scrollIntoViewIfNeeded();
        await shot("list");
        const direct = width < 768;
        await page
          .locator("#tours article")
          .getByText(direct ? "Забронировать" : "Подробнее", { exact: true })
          .click();
        await page.waitForURL(
          direct ? "**/tours/test0#booking-card" : "**/tours/test0",
          { timeout: 60000 },
        );
        await page.locator("#booking-card").waitFor({ timeout: 30000 });
        await shot("detail");
        await page
          .getByRole("button", { name: "В избранное: Казбеги и Гергети" })
          .click();
        await page.getByRole("button", { name: "Поделиться туром" }).click();
        const share = page.getByRole("dialog", { name: "Поделиться туром" });
        await share.waitFor();
        for (const [name, host, param] of [
          ["WhatsApp", "wa.me", "text"],
          ["Telegram", "t.me", "url"],
          ["Facebook", "www.facebook.com", "u"],
          ["ВКонтакте", "vk.com", "url"],
          ["Одноклассники", "connect.ok.ru", "url"],
          ["Viber", "forward", "text"],
          ["X (Twitter)", "twitter.com", "url"],
        ]) {
          const link = new URL(
            await share
              .getByRole("link", { name, exact: true })
              .getAttribute("href"),
          );
          assert.equal(link.hostname, host);
          assert.ok(
            link.searchParams.get(param)?.endsWith(baseURL + "/tours/test0"),
            name + " unexpected share URL: " + link.href,
          );
        }
        await page.keyboard.press("Escape");
        const related = page
          .getByRole("heading", { name: "Похожие туры" })
          .locator("xpath=ancestor::section");
        assert.equal(await related.locator("article").count(), 2);
        assert.equal(
          await related.locator('a[href="/tours/test0"]').count(),
          0,
        );
        assert.equal(
          await page
            .getByText("Оплачивается отдельно:", { exact: true })
            .count(),
          0,
        );
        assert.equal(
          await page.evaluate(() => document.documentElement.scrollWidth),
          width,
        );
        await page
          .getByLabel("Фотогалерея тура")
          .locator("button")
          .first()
          .click();
        await page.getByRole("dialog").waitFor();
        await page.keyboard.press("ArrowRight");
        await page.keyboard.press("Escape");
        await page.getByRole("dialog").waitFor({ state: "hidden" });
        const card = page.locator("#booking-card");
        await page.locator("#booking-date").selectOption("2030-01-01");
        assert.equal(
          await page.locator('option[value="2020-01-01"]').count(),
          0,
        );
        await page.getByLabel("Увеличить количество участников").click();
        await card.getByText("256,5", { exact: true }).waitFor();
        const draft = async () =>
          new URL(
            await card.locator('a[href*="wa.me"]').getAttribute("href"),
          ).searchParams.get("text");
        assert.match(
          await draft(),
          /01\.01\.2030[\s\S]+Гостей: 3[\s\S]+256,5 ₾/,
        );
        await shot("book");
        const send = card.locator("[type=submit]");
        await send.click();
        await card.getByRole("status").waitFor();
        assert.equal(posts.length, 0);
        await page.fill("#booking-name", "QA");
        await page.fill("#booking-contact", "@qa_test");
        await send.click();
        await card.getByText("Заявка принята").waitFor();
        assert.equal(posts.length, 1);
        assert.equal(posts[0].guests_count, 3);
        assert.equal(posts[0].preferred_date, "2030-01-01");
        assert.ok(posts[0].request_id);
        for (const [slug, unit, total] of [
          ["test1", "за группу", "105,5"],
          ["test2", "за автомобиль", "125,5"],
        ]) {
          await visit("/tours/" + slug);
          await card.getByText("Стоимость " + unit, { exact: true }).waitFor();
          await page.getByLabel("Увеличить количество участников").click();
          await card.getByText(total, { exact: true }).waitFor();
          assert.ok(
            await page.evaluate(
              () => document.documentElement.scrollWidth <= innerWidth,
            ),
          );
        }
        await card.getByText("Минивэн", { exact: true }).click();
        assert.match(await draft(), /Минивэн[\s\S]+230 ₾/);
        await page.getByLabel("Увеличить количество участников").click();
        assert.match(await draft(), /Гостей: 4/);
        await page.getByRole("link", { name: /Избранное и история/ }).click();
        await page.waitForURL("**/saved");
        const sections = page.locator("main section");
        await sections
          .first()
          .getByText("Казбеги и Гергети", { exact: true })
          .first()
          .waitFor();
        assert.equal(await sections.last().locator("article").count(), 3);
        assert.match(
          await sections.last().locator("article").first().innerText(),
          /Тбилиси/,
        );
        await sections
          .first()
          .getByRole("button", { name: /Убрать из избранного/ })
          .click();
        await page.getByText("Очистить историю").click();
        await visit("/saved");
        assert.equal(await sections.locator("article").count(), 0);
        await visit("/contacts");
        await page.fill("#contact-name", "QA");
        await page.fill("#contact-info", "@qa_test");
        await page.uncheck("#contact-consent");
        await page.locator("form [type=submit]").last().click();
        assert.equal(posts.length, 1);
        await page.check("#contact-consent");
        await page.locator("form [type=submit]").last().click();
        await page.getByText("Заявка принята").waitFor();
        assert.ok(posts[1].request_id);
        for (const path of ["/about", "/blog", "/privacy", "/terms"])
          await visit(path);
        assert.deepEqual(errors, []);
        console.log(width, "PASS");
      } catch (e) {
        console.log(
          width,
          page.url(),
          e.stack || e.message,
          errors.slice(0, 2),
        );
        await shot("error");
        process.exitCode = 1;
      } finally {
        await page.close();
      }
    }
  } finally {
    await browser.close();
  }
})();
