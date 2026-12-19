import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import assert from 'node:assert/strict';
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
try{
 const page=await browser.newPage({viewport:{width:375,height:820}});
 page.setDefaultTimeout(3500);
 await page.goto('http://127.0.0.1:8092/menu.php?lang=lt');
 assert.equal(await page.locator('[data-sauce-serving]').count(),7);
 await page.locator('[data-dialog="product-16"]').first().click();
 const d=page.locator('dialog[open]');
 const group=d.locator('[data-sauce-serving]');
 assert(await group.getByLabel('Ant patiekalo').isChecked());
 for(const g of await d.locator('fieldset[data-min="1"]').all())await g.locator('input:not(:disabled)').first().check();
 await group.getByLabel('Atskirame indelyje').check();
 await d.locator('.modal-add').click();
 await page.locator('.floating-cart').click();
 await page.waitForURL('**/cart.php');
 await page.getByText('Redaguoti',{exact:true}).click();
 await group.waitFor();
 assert(await group.getByLabel('Atskirame indelyje').isChecked());
 await d.getByLabel('Be padažo',{exact:true}).check();
 assert(await group.isHidden());
 await d.locator('.modal-add').click();
 await d.waitFor({state:'hidden'});
 const text=(await page.innerText('body')).toLowerCase();
 assert(text.includes('be padažo') && !text.includes('padažo pateikimas'));
 console.log('PASS seven plates, default, separate cup, cart edit and no sauce');
}finally{await browser.close()}
