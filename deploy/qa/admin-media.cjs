const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
  const browser = await chromium.launch();
  // Only the disposable, network-isolated Compose environment uses this CA.
  const baseURL = 'https://qa.invalid';
  const page = await browser.newPage({baseURL,ignoreHTTPSErrors:true});
  page.setDefaultTimeout(15000);
  page.on('pageerror', e => console.log('JS',e.message.slice(0,150)));
  page.on('response', r => {
    const path = new URL(r.url()).pathname;
    if (r.status() >= 400 || r.request().method() === 'POST') console.log(path,r.status());
  });
  const settings = async () => (await (await page.request.get('/api/v1/settings')).json()).data;
  const wait = async (fn,label) => {
    for(let i=0;i<40;i++){
      if(await fn()) return;
      await page.waitForTimeout(750);
    }
    throw Error(label);
  };
  try {
    const old = await settings();
    assert.equal(old.favicon,null);
    assert.equal(old.hero.image,null);
    assert.deepEqual(old.contacts.gallery,[]);
    assert.deepEqual(old.about.images,[]);
    assert.ok(!JSON.stringify(old).includes('old-tbilisi.jpg'));
    await page.goto('/');
    await page.goto('/admin/login');
    await page.locator('input[type=email]').fill('qa@example.test');
    await page.locator('input[type=password]').fill(process.env.QA_ADMIN_PASSWORD);
    await page.locator('form button[type=submit]').first().click();
    await page.waitForURL(url=>!url.pathname.includes('login'));
    await page.goto('/admin/settings/1/edit');
    await page.waitForLoadState('networkidle');
    const tab = label=>page.getByText(label,{exact:true}).first().click();
    const field = key=>page.locator('input[id$=".'+key+'"]').first();
    await tab('Мессенджеры');
    await field('telegram_username').fill('');
    await field('telegram_url').fill('');
    await tab('Главная');
    const buffer = fs.readFileSync('/test/hero.png');
    assert.ok(buffer.length>2800000);
    const upload = async (label,name,buffer) => {
      const root = page.locator('.fi-fo-field').filter({hasText:label}).last();
      await root.locator('.filepond--browser').waitFor({state:'attached'});
      await page.waitForLoadState('networkidle');
      const chooser = root.locator('input.filepond--browser');
      await root.locator('.filepond--label-action').waitFor();
      const response = page.waitForResponse(r=>new URL(r.url()).pathname.endsWith('/upload-file'));
      await chooser.setInputFiles({name,mimeType:'image/png',buffer});
      assert.equal((await response).status(),200);
      await root.locator('[data-filepond-item-state="processing-complete"]').waitFor({state:'attached'});
      await page.waitForLoadState('networkidle');
      console.log('uploaded',name);
    };
    await upload('Фоновое фото Hero','hero-new.png',buffer);
    await upload('Логотип сайта','logo-new.png',buffer);
    const icon = fs.readFileSync('/test/favicon.png');
    await upload('Favicon','favicon.png',icon);
    await page.getByRole('button',{name:'Сохранить',exact:true}).first().click();
    let current;
    await wait(async()=>{
      current=await settings();
      return current.hero.image && current.hero.image!==old.hero.image && current.site_logo && current.site_logo!==old.site_logo;
    },'settings did not persist');
    assert.equal(current.messengers.telegram_username,'');
    assert.equal(current.messengers.telegram_url,'');
    for(const url of [current.hero.image,current.site_logo]){
      assert.equal(new URL(url).origin,baseURL);
      const res=await page.request.get(url);
      assert.equal(res.status(),200);
      assert.equal((await res.body()).toString('ascii',8,12),'WEBP');
    }
    await page.reload();
    await page.locator('.filepond--item').first().waitFor({state:'attached'});
    await wait(async()=>{
      await page.goto('/');
      return page.evaluate(urls=>urls.every(url=>[...document.images].some(img=>img.src===url && img.naturalWidth>0)),[current.hero.image,current.site_logo]);
    },'home images missing');
    console.log('ADMIN_MEDIA_OK: logo and hero persisted and decoded on home');
    const checkIcon = async (expected) => {
      await wait(async()=>{
        await page.goto('/');
        const hrefs = await page.locator('link[rel="icon"]').evaluateAll(nodes=>nodes.map(n=>n.href));
        return hrefs.length === 1 && hrefs[0] === expected;
      },'unexpected browser icon '+expected);
      const manifest = await (await page.request.get('/manifest.webmanifest')).json();
      assert.equal(new URL(manifest.icons[0].src,baseURL).href,expected);
      assert.equal((await page.request.get(expected)).status(),200);
      if(expected.endsWith('.webp')){
        assert.equal(await page.locator('link[rel="apple-touch-icon"]').getAttribute('href'),expected);
        assert.equal((await (await page.request.get(expected)).body()).toString('ascii',8,12),'WEBP');
      }
    };
    assert.ok(current.favicon?.endsWith('.webp'));
    assert.equal((await (await page.request.get(current.favicon)).body()).toString('ascii',8,12),'WEBP');
    await checkIcon(current.favicon);
    await page.setViewportSize({width:390,height:844});
    await checkIcon(current.favicon);
    const removeIcon = async () => {
      await page.goto('/admin/settings/1/edit');
      await page.waitForLoadState('networkidle');
      const root = page.locator('.fi-fo-field').filter({hasText:'Favicon'}).last();
      await root.locator('.filepond--action-remove-item').click();
      await root.locator('.filepond--item').waitFor({state:'detached'});
      await page.waitForLoadState('networkidle');
    };
    const save = async () => page.getByRole('button',{name:'Сохранить',exact:true}).first().click();
    await removeIcon();
    await upload('Favicon','replacement.png',icon);
    await save();
    let replaced;
    await wait(async()=>{
      replaced = (await settings()).favicon;
      return replaced && replaced !== current.favicon;
    },'replacement did not persist');
    await checkIcon(replaced);
    await removeIcon();
    await save();
    await wait(async()=> (await settings()).favicon === null,'removal did not persist');
    await checkIcon(baseURL+'/icon.svg');
    const end = await settings();
    assert.equal(end.site_logo,current.site_logo);
    assert.equal(end.hero.image,current.hero.image);
    console.log('FAVICON_OK desktop upload, mobile replacement, removal and fallback');
  } catch(error){
    console.log('page',new URL(page.url()).pathname);
    console.log(await page.locator('.filepond--file-status, .fi-no-notification-body').allTextContents());
    console.log(await page.locator('.fi-fo-field-wrp-error-message,.fi-fo-field-error-message,.fi-no-notification-title').allTextContents());
    console.log(await page.locator('input[type=file]').evaluateAll(xs=>xs.map(x=>[x.id,x.closest(".fi-fo-field")?.innerText.slice(0,50)])));
    throw error;
  } finally {await browser.close();}
})().catch(e=>{console.error(e.message.slice(0,800));process.exitCode=1;});
