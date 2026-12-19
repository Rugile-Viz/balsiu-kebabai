import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8091/';
assert.equal(await (await fetch(base+'__test_environment')).text(),'balsiu_kebabai_test');
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
try {
 const page=await browser.newPage({hasTouch:true,reducedMotion:'reduce'});
 page.setDefaultTimeout(5000);
 const errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 for(const [width,lang] of [[320,'lt'],[390,'en'],[768,'lt']]){
  await page.setViewportSize({width,height:760});
  await page.goto(base+'menu.php?lang='+lang);
  assert.equal(await page.locator('dialog input,.modal-add,.floating-cart,a[href$="cart.php"]').count(),0);
  const cards=page.locator('.product-open').filter({hasNotText:'DEMO'});
  assert.equal(await cards.count(),27);
  assert.equal(await page.locator('.product-info-dialog .allergen-trigger').count(),await page.locator('.product-info-dialog').count());
  for(let i=0;i<(width===390?27:1);i++){
   await cards.nth(i).tap();
   const parent=page.locator('.product-info-dialog[open]');
   const trigger=parent.locator('.allergen-trigger');
   assert.equal((await trigger.innerText()).trim().replace(/\s+/g,' '),lang==='en'?'ⓘ Allergens':'ⓘ Alergenai');
   await trigger.tap();
   const popup=parent.locator('.allergen-popup[open]');
   assert(await popup.isVisible());
   assert(await popup.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
   const names=await popup.locator('.allergen-chip:visible').allTextContents();
   assert.equal(names.length,new Set(names).size);
   if(i===0){
    assert(names.includes(lang==='en'?'Mustard':'Garstyčios'));
    assert(names.includes(lang==='en'?'Milk':'Pienas'));
    if(width===390)await page.screenshot({path:'storage/allergen-popup.png'});
   }
   if(!names.length)assert(await popup.locator('.allergen-review').isVisible());
   await popup.locator('.allergen-dismiss').tap();
   assert(await parent.isVisible());
   assert.equal(await popup.count(),0);
   await parent.locator('.dialog-close').tap();
  }
  assert(await page.locator('.category-chips a').count()>1);
  await page.locator('.category-chips a').last().click();
  assert(page.url().includes('#category-'));
  await page.locator('.product-open').first().click();
  const dialog=page.locator('dialog[open]');
  await dialog.waitFor();
  assert(await dialog.locator('.info-price-row').count()>0);
  assert(await dialog.locator('.allergen-chip').count()>0);
  assert(await dialog.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
  assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
  if(width===390)await page.screenshot({animations:'disabled',path:'storage/menu-only.png'});
  await dialog.locator('.product-info-close').click();
  assert.equal(await page.locator('dialog[open]').count(),0);
  await page.locator('.product-open').first().click();
  await dialog.locator('.dialog-close').click();
  assert.equal(await page.locator('dialog[open]').count(),0);
  await page.waitForSelector('body:not(.dialog-open)');
  console.log('PASS menu-only',width,lang);
 }
 await page.evaluate(()=>navigator.serviceWorker.ready.then(()=>true));
 const urls=await page.evaluate(async()=>Promise.all((await caches.keys()).map(async key=>(await (await caches.open(key)).keys()).map(r=>r.url))));
 assert(!urls.flat().some(url=>url.includes('.php')));
 await page.context().setOffline(true);
 await page.goto(base+'menu.php');
 assert((await page.locator('body').innerText()).length>20);
 assert.equal(await page.locator('form').count(),0);
 assert.deepEqual(errors,[]);
 console.log('PASS worker ready, static cache and offline fallback');
}finally{await browser.close();}

