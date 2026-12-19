import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8091/';
assert.equal(await (await fetch(base+'__test_environment')).text(),'balsiu_kebabai_test');
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
try {
 const page=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});
 const errors=[];page.on('pageerror',error=>errors.push(error.message));
 await page.goto(base+'menu.php',{waitUntil:'load'});
 const card=page.locator('.product-open[aria-label*="Klasikinis"]').first();
 await card.click();
 const dialog=page.locator('.product-dialog[open]');
 const form=dialog.locator('.configuration-form[data-ordering-enabled="1"]');
 assert.equal(await form.count(),1);
 const imageOption=form.locator('input[data-image*="vistiena_kebabas_lavase"]:not([disabled])').first();
 assert.equal(await imageOption.count(),1);
 const expectedSrcset=await imageOption.getAttribute('data-image-srcset');
 assert(expectedSrcset?.includes('vistiena_kebabas_lavase-640.webp'));
 await imageOption.check();
 const image=dialog.locator('.dialog-image');
 await image.evaluate(img=>img.decode());
 assert((await image.evaluate(img=>img.currentSrc)).includes('vistiena_kebabas_lavase-'));
 assert((await image.evaluate(img=>img.currentSrc)).includes('.webp'));
 assert.equal(await image.locator('xpath=..').locator('source').getAttribute('srcset'),expectedSrcset);
 assert(await form.locator('.modal-add').isVisible());
 assert.deepEqual(errors,[]);
 console.log('PASS ordering dialog, responsive option image, and add-to-cart control');
} finally {await browser.close();}
