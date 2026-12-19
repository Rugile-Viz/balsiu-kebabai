import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import {demoAccess} from './demo-access.mjs';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8091/';
assert.equal(await (await fetch(base+'__test_environment')).text(),'balsiu_kebabai_test');
const {accounts}=demoAccess();
const {marker}=JSON.parse(fs.readFileSync('storage/checkout-browser-fixture.json'));
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
try {
 const page=await browser.newPage();
 page.setDefaultTimeout(6000);
 page.on('pageerror',e=>console.log(e.message));
 await page.goto(base+'admin/login.php');
 await page.fill('#username',accounts.STAFF.username);
 await page.fill('#password',accounts.STAFF.password);
 await page.click('button[type=submit]');
 await page.waitForURL('**/admin/index.php');
 const card=page.locator('article').filter({hasText:marker});
 await card.waitFor();
 assert.equal(await card.locator('li .kitchen-note').innerText(),'No onions <test>');
 assert(!(await card.innerText()).includes('60000000'));
 for(const width of [375,1024,1280]){
  await page.setViewportSize({width,height:820});
  if(process.env.KITCHEN_SCREENSHOTS) await page.screenshot({path:'storage/kitchen-'+width+'.png'});
  assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
 }
 await card.locator('[name=prep_minutes]').fill('17');
 await page.waitForTimeout(7400);
 assert.equal(await card.locator('[name=prep_minutes]').inputValue(),'17');
 const reject=card.getByRole('button',{name:'Atmesti'});
 page.once('dialog',dialog=>dialog.dismiss());
 await reject.click();
 assert.equal(await card.getAttribute('data-order-status'),'PENDING');
 if(process.env.TEST_REJECTION==='1'){
  page.once('dialog',dialog=>dialog.accept());
  await reject.click();
  await card.waitFor({state:'detached'});
  console.log('PASS reject from staff dashboard');
 }else{
 for(const status of ['PREPARING','READY','COMPLETED']){
  if(status==='COMPLETED')await card.locator('[name=payment_received]').check();
  await card.locator('button:not(.btn-secondary)').click();
  if(status==='COMPLETED')await card.waitFor({state:'detached'});
  else await page.locator('[data-order-status="'+status+'"]').filter({hasText:marker}).waitFor();
 }
 assert(page.url().endsWith('/admin/index.php'));
 console.log('PASS staff kitchen, mobile, refresh, accept, prepare, ready and payment');
 }
}finally{await browser.close()}
