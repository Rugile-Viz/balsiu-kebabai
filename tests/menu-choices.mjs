import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import assert from 'node:assert/strict';
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
try{
 const page=await browser.newPage();
 page.setDefaultTimeout(3000);
 await page.goto('http://127.0.0.1:8092/menu.php?lang=lt');
 for(const id of [27,45,46,32,33,35,36,47,16,18,19,20,21,23,44]){
  const modal=page.locator('#product-'+id);
  assert.equal(await modal.locator('fieldset:has(.other-sauces) label').count(),8,'sauce list '+id);
 }
 const hot=page.locator('#product-27');
 await page.locator('[data-dialog="product-27"]').first().click();
 assert.deepEqual(await hot.locator('fieldset > label span').allTextContents(),['Kečupas','Garstyčių','Be padažo']);
 assert.equal(await hot.locator('.other-sauces label:visible').count(),0);
 await hot.locator('label').filter({hasText:'Kečupas'}).click();
 await hot.locator('.modal-add').click();
 await hot.waitFor({state:'hidden'});
 for(const id of [37,48]){
  const modal=page.locator('#product-'+id);
  await page.locator('[data-dialog="product-'+id+'"]').first().click();
  assert.equal(await modal.getByText('Grietinėlė',{exact:true}).count(),id===37?1:0);
  if(id===37)await modal.locator('input[type=radio]').first().check();
  await modal.locator('label').filter({hasText:'Cukrus'}).click();
  await modal.locator('.modal-add').click();
  await modal.waitFor({state:'hidden'});
 }
 await page.locator('.floating-cart').click();
 const text=(await page.innerText('body')).toLowerCase();
 assert(text.includes('kečupas') && text.split('cukrus').length>=3);
 console.log('PASS sauces, hot dog priority, coffee and tea sugar, cart');
}finally{await browser.close()}
