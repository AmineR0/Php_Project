const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
  const browser = await chromium.launch({headless:true});
  const root = process.env.SILLAGE_TEST_URL || 'http://127.0.0.1:8767/';
  fs.mkdirSync('visual-artifacts', {recursive:true});
  try {
    const page = await browser.newPage({viewport:{width:1440,height:1000}, colorScheme:'light'});
    await page.addInitScript(() => {
      try { localStorage.setItem('sillage-tour-v3-done','1'); } catch {}
    });
    const checkWidth = async label => {
      const width = await page.evaluate(() => ({
        viewport:document.documentElement.clientWidth, actual:document.documentElement.scrollWidth
      }));
      assert(width.actual <= width.viewport + 1, `${label}: horizontal overflow ${JSON.stringify(width)}`);
    };
    await page.goto(root);
    await page.locator('.login form').waitFor();
    assert(await page.evaluate(() => getComputedStyle(document.body).backgroundColor === 'rgb(245, 246, 248)'));
    await checkWidth('login desktop');
    await page.screenshot({path:'visual-artifacts/login.png',fullPage:true});
    await page.getByLabel('Adresse e-mail').fill('admin@example.test');
    await page.getByLabel('Mot de passe').fill('Sillage-demo1');
    await page.getByRole('button',{name:'Se connecter'}).click();
    await page.locator('.metrics').waitFor();
    for(const [route,name] of [['home','dashboard'],['leads','leads'],['board','pipeline'],['settings','settings'],['agenda','agenda'],['analytics','analytics'],['users','users'],['import','import']]){
      await page.goto(root+'?p='+route);
      await page.locator('.content').waitFor();
      await checkWidth(name+' desktop');
      await page.screenshot({path:`visual-artifacts/${name}.png`,fullPage:true});
    }
    await page.goto(root);
    await page.locator('.theme-toggle').click();
    await page.waitForFunction(() => document.documentElement.dataset.theme === 'dark');
    await checkWidth('dark dashboard');
    await page.screenshot({path:'visual-artifacts/dashboard-dark.png',fullPage:true});
    await page.setViewportSize({width:390,height:844});
    await page.locator('.theme-toggle').click();
    await page.waitForFunction(() => document.documentElement.dataset.theme === 'light');
    for(const [route,name] of [['home','dashboard'],['leads','leads'],['board','pipeline'],['settings','settings'],['agenda','agenda']]){
      await page.goto(root+'?p='+route);
      await checkWidth(name+' mobile');
      await page.screenshot({path:`visual-artifacts/${name}-mobile.png`,fullPage:true});
    }
    await page.goto(root);
    await page.locator('.chat-launch').click();
    assert(await page.locator('.chat-panel').isVisible());
    await page.getByRole('button',{name:'Statistiques',exact:true}).click();
    await page.locator('.chat-bubble').filter({hasText:'Leads actifs'}).waitFor();
    await page.locator('.router-settings summary').click();
    await page.locator('.router-form input').fill('invalid');
    await page.locator('.router-form button[type=submit]').click();
    await page.locator('.chat-status').filter({hasText:'invalide'}).waitFor();
    await checkWidth('mobile assistant');
    await page.locator('.chat-close').click();
    console.log('Responsive layout, theme and assistant checks passed.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
