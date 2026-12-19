import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import {demoAccess} from './demo-access.mjs';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8091/';
assert.equal(await (await fetch(base+'__test_environment')).text(),'balsiu_kebabai_test');
const {accounts,product}=demoAccess();
assert(!fs.existsSync('storage/demo-access.json'));
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
const page=await browser.newPage();
page.setDefaultTimeout(5000);
try{
 await page.goto(base+'admin/login.php');
 await page.fill('#username',accounts.ADMIN.username);
 await page.fill('#password',accounts.ADMIN.password);
 await page.click('button[type=submit]');
 await page.waitForURL('**/admin/index.php');
 const url=base+'admin/relations.php?target=product_allergens-'+product.id;
 await page.goto(url);
 const review=page.locator('form').filter({has:page.locator('[name=snapshot]')});
 const choose=state=>review.locator('[value="'+state+'"]').click();
 const saved=page.locator('.allergen-checks input:checked');
 assert.equal(await saved.count(),0);
 const box=page.locator('.allergen-checks input').first();
 const save=()=>page.click('button[value=save_allergens]');
 const guest=await browser.newPage();
 async function modal(lang){
  await guest.goto(base+'menu.php?lang='+lang);
  return guest.locator('#product-'+product.id+'-allergens');
 }
 try{
  assert.equal(await (await modal('en')).locator('.allergen-review').count(),1);
  await choose('none');
  assert((await (await modal('en')).textContent()).includes('No declarable allergens'));
  assert((await (await modal('lt')).textContent()).includes('Deklaruotinų alergenų nėra'));
  await box.check();
  await save();
  assert.equal(await (await modal('en')).locator('.allergen-review').count(),1);
  assert.equal(await review.locator('[value=none]').count(),0);
  await choose('assigned');
  assert.equal(await (await modal('en')).locator('.allergen-review').count(),0);
  assert.equal(await (await modal('lt')).locator('.allergen-chip').count(),1);
  console.log('PASS explicit none, review invalidation, verified assignments and LT/EN');
 }finally{
  await page.goto(url);
  if(await box.isChecked()){await box.uncheck();await save();}
  if(await review.locator('[value=pending]').count())await choose('pending');
  assert.equal(await (await modal('en')).locator('.allergen-review').count(),1);
 }
 await page.goto(base+'admin/relations.php');
 for(const width of [1280,360]){
  await page.setViewportSize({width,height:820});
  await page.locator('.allergy-names summary').click();
  await page.locator('#allergy-edit').selectOption({index:1});
  assert(await page.inputValue('.allergy-name-form [name=name]'));
  assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
  await page.locator('.allergy-names summary').click();
  await page.screenshot({path:'storage/allergy-'+width+'.png'});
 }
 await page.selectOption('#allergy-kind','modifier_option_allergens');
 await page.fill('#allergy-query','Česnakinis');
 await page.locator('.allergy-list a:visible').first().click();
 assert((await page.innerText('#editor h2')).includes('Česnakinis'));
 assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
 console.log('PASS allergen names, search, shared sauces and responsive editor');
 await page.goto(base+'admin/relations.php');
 const originalDish=await page.innerText('#editor h2');
 await page.locator('.allergy-related summary').click();
 await page.locator('.allergy-related a').first().click();
 await page.locator('#editor a[href^="?target=product_allergens-"]').first().click();
 assert.equal(await page.innerText('#editor h2'),originalDish);
 const cookies=await page.context().cookies();
 const session=cookies.find(c=>c.name==='PHPSESSID');
 assert(session && session.httpOnly);
 await page.click('.workspace-nav form button');
 await page.waitForURL('**/admin/login.php');
 assert(!(await page.context().cookies()).some(c=>c.value===session.value));
 const previous=await browser.newContext();
 await previous.addCookies(cookies);
 const result=await previous.request.get(base+'admin/products.php',{maxRedirects:0});
 assert.equal(result.status(),303);
 console.log('PASS no plaintext fixture, logout replaces cookie and invalidates old session');
}finally{await browser.close();}
