import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import assert from 'node:assert/strict';
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
try{
 for(const [lang,name] of [['lt','Be padažo'],['en','Mustard']]){
 const page=await browser.newPage({viewport:{width:375,height:820}});
 page.setDefaultTimeout(4000);
 await page.goto('http://127.0.0.1:8092/menu.php?lang='+lang);
 await page.locator('.product-open').first().click();
 const d=page.locator('dialog[open]');
 for(const group of await d.locator('fieldset[data-min="1"]').all())await group.locator('input:not(:disabled)').first().check();
 const more=d.locator('.other-sauces');
 assert.equal(await more.locator('label').count(),3);
 assert(!await more.locator('label').first().isVisible());
 if(lang==='en')await more.locator('summary').click();
 await d.locator('label').filter({hasText:name}).locator('input').check();
 if(lang==='en'){
 await more.locator('summary').click();
 await more.locator('summary').filter({hasText:name}).waitFor();
 }
 await d.locator('.modal-add').click();
 await page.locator('dialog[open]').waitFor({state:'hidden'});
 await page.locator('.floating-cart').waitFor();
 if(!page.url().includes('menu.php') || await page.innerText('[data-cart-count]')!=='1')throw Error('Menu cart update failed');
 const first=await page.innerText('.floating-cart span');
 const scroll=await page.evaluate(()=>scrollY);
 await page.locator('.product-open').first().click();
 await d.locator('[name=item_note]').fill('Second portion');
 await d.locator('.modal-add').click();
 await page.locator('dialog[open]').waitFor({state:'hidden'});
 assert.equal(await page.innerText('[data-cart-count]'),'2');
 assert.notEqual(await page.innerText('.floating-cart span'),first);
 assert.equal(await page.evaluate(()=>scrollY),scroll);
 await page.locator('.floating-cart').click();
 await page.waitForURL('**/cart.php');
 assert.equal(await page.locator('tbody tr').count(),2);
 assert((await page.locator('tbody tr').last().innerText()).includes('Second portion'));
 assert((await page.innerText('body')).toLowerCase().includes(name.toLowerCase()));
 assert.equal(await page.locator('.cart-actions a,.cart-actions button').count(),2);
 assert((await page.locator('.cart-next').boundingBox()).height>=60);
 await page.getByRole('link',{name:lang==='lt'?'Tęsti užsakymą':'Continue order'}).click();
 await page.waitForURL('**/checkout.php');
 await page.locator('#customer_phone').waitFor();
 console.log('PASS',name,'two cart actions and direct checkout');
 }
}finally{await browser.close()}
