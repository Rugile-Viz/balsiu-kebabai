import {demoAccess} from './demo-access.mjs';
import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8091/';
assert.equal(await (await fetch(base+'__test_environment')).text(),'balsiu_kebabai_test');
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
const admin=await browser.newPage();
const guest=await browser.newPage();
const accounts=demoAccess().accounts;
async function login(page,user){
 await page.goto(base+'admin/login.php');
 await page.fill('#username',user.username);
 await page.fill('#password',user.password);
 await page.click('button[type=submit]');
}
async function contacts(values){
 await admin.goto(base+'admin/settings.php');
 for(const [key,value] of Object.entries(values))await admin.fill('#'+key,value);
 await admin.click('form.admin-form button.btn');
 assert.equal(await admin.locator('main [role=alert]').count(),0);
}
try{
 admin.setDefaultTimeout(5000);
 await login(admin,accounts.ADMIN);
 await admin.goto(base+'admin/settings.php');
 const saved=await admin.locator('#business_name,#business_phone,#business_address').evaluateAll(nodes=>Object.fromEntries(nodes.map(n=>[n.id,n.value])));
 assert.equal(Object.keys(saved).length,3);
 try{
  await contacts({business_name:'Testas & Co',business_address:'Bandymo g. 12',business_phone:'0 600 00000'});
  for(const lang of ['lt','en']){
   await guest.goto(base+'index.php?lang='+lang);
   assert.equal(await guest.innerText('h1'),'Testas & Co');
   assert.equal(await guest.locator('a[href="tel:+37060000000"]').count(),1);
   const map=await guest.locator('a[href*="google.com/maps"]').first().getAttribute('href');
   assert.equal(new URL(map).searchParams.get('query'),'Bandymo g. 12');
  }
  console.log('PASS contacts, map and brand LT/EN');
 }finally{await contacts(saved);}
 await guest.goto(base+'menu.php?lang=lt');
 const id=(await guest.locator('button.product-open').first().getAttribute('data-dialog')).split('-')[1];
 const target='product_allergens-'+id;
 await admin.goto(base+'admin/products.php');
 await admin.locator('a[href$="target='+target+'"]').click();
 assert.equal(await admin.inputValue('#target'),target);
 console.log('PASS product allergen editor link');
 const box=admin.locator('.allergen-checks input:not(:checked)').first();
 const key=await box.inputValue();
 const label=(await box.locator('..').innerText()).trim();
 const save=()=>admin.click('button[value=save_allergens]');
 try{
  await box.check();
  await save();
  await guest.reload();
  await guest.click('[data-dialog="product-'+id+'"]');
  await guest.click('#product-'+id+' .allergen-trigger');
  const popup=guest.locator('#product-'+id+'-allergens');
  assert((await popup.innerText()).includes(label));
  assert(await popup.locator('.allergen-review').isVisible());
  console.log('PASS saved allergen and visible review notice');
 }finally{
  await admin.goto(base+'admin/relations.php?target='+target);
  await admin.uncheck('.allergen-checks input[value="'+key+'"]');
  await save();
 }
 const staff=await browser.newPage();
 staff.setDefaultTimeout(5000);
 await login(staff,accounts.STAFF);
 const stockURL=base+'admin/availability.php';
 await staff.goto(stockURL);
 const cabbage=staff.locator('.stock-row').filter({hasText:'Kopūstai'});
 assert(await cabbage.locator('.AVAILABLE').isDisabled());
 try{
  await cabbage.locator('.OUT').click();
  assert.equal(await staff.locator('.stock-confirm li').count(),5);
  await staff.click('button[name=confirm]');
  for(const [lang,name] of [['lt','Kopūstai'],['en','Cabbage']]){
   await guest.goto(base+'menu.php?lang='+lang);
   for(const selector of ['.product-card','.product-dialog']){
    assert.equal(await guest.locator(selector+' .stock-notice').filter({hasText:name}).count(),5);
   }
  }
 }finally{
  await staff.goto(stockURL);
  if(await cabbage.locator('.AVAILABLE').isEnabled())await cabbage.locator('.AVAILABLE').click();
  await cabbage.locator('.AVAILABLE:disabled').waitFor();
 }
 await guest.goto(base+'menu.php?lang=lt');
 assert.equal(await guest.locator('.stock-notice').count(),0);
 console.log('PASS five salad notices in LT/EN cards and dialogs and restoration');
 const row=staff.locator('.stock-row').filter({hasText:'Falafeliai'});
 const before=await row.locator('[aria-pressed=true]').getAttribute('value');
 const change=async status=>{
  await staff.goto(stockURL);
  if(await row.locator('[aria-pressed=true]').getAttribute('value')===status)return;
  const control=row.locator('button[value="'+status+'"]');
  await control.click();
  if(status!=='OUT')await row.locator('button[value="'+status+'"]:disabled').waitFor();
  if(status==='OUT'){
   assert.equal(await staff.locator('.stock-confirm li').count(),3);
   await staff.click('button[name=confirm]');
  }
 };
 try{
  await staff.context().grantPermissions(['clipboard-write','clipboard-read'],{origin:base});
  await staff.fill('#availability-search','Falafeliai');
  await staff.evaluate(()=>window.stockTest=true);
  for(const status of ['LOW','AVAILABLE','LOW']){
   await row.locator('button.'+status).click();
   await row.locator('button.'+status+':disabled').waitFor();
   assert(await staff.evaluate(()=>window.stockTest));
   assert.equal(await staff.inputValue('#availability-search'),'Falafeliai');
   assert.equal((await staff.innerText('#needs')).includes('Falafeliai'),status==='LOW');
  }
  console.log('PASS inline changes without navigation or search reset');
  await staff.reload();
  assert((await staff.innerText('#needs')).includes('Falafeliai'));
  await guest.reload();
  const cards=guest.locator('.product-card').filter({hasText:/falafel/i});
  assert.equal(await cards.count(),3);
  await staff.bringToFront();
  await staff.click('#copy-stock');
  await staff.waitForFunction(()=>document.querySelector('#copy-result').textContent.includes('nukopijuotas'));
  assert((await staff.evaluate(()=>navigator.clipboard.readText())).includes('Falafeliai'));
  await staff.screenshot({path:'storage/stock-wide.png'});
  await row.locator('button.OUT').click();
  await staff.getByRole('link',{name:'Atšaukti'}).click();
  assert.equal(await row.locator('[aria-pressed=true]').getAttribute('value'),'LOW');
  await change('OUT');
  await staff.reload();
  assert((await staff.innerText('#needs')).includes('Falafeliai'));
  const chips=staff.locator('#needs .stock-pill');
  assert(await chips.filter({hasText:'Falafeliai'}).evaluate(el=>el.classList.contains('OUT')));
  assert(!/Pasibaigė|Baigiasi/.test(await staff.innerText('#needs')));
  await guest.reload();
  assert.equal(await cards.count(),0);
  await guest.goto(base+'menu.php?lang=en');
  assert.equal(await cards.count(),0);
  await chips.filter({hasText:'Falafeliai'}).click();
  await row.locator('button.AVAILABLE:disabled').waitFor();
  assert.equal(await row.locator('[aria-pressed=true]').getAttribute('value'),'AVAILABLE');
  assert.equal(await chips.filter({hasText:'Falafeliai'}).count(),0);
  console.log('PASS cancel preview and restore from restock list');
  await guest.reload();
  assert.equal(await cards.count(),3);
  for(const width of [320,390,1100]){
   await staff.setViewportSize({width,height:780});
   if(width===390)await staff.screenshot({path:'storage/stock-mobile.png'});
   assert(await staff.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  }
  assert.equal((await staff.goto(base+'admin/resources.php')).status(),403);
  await admin.goto(base+'admin/resources.php');
  await admin.click('.stock-picker summary');
  await admin.setViewportSize({width:360,height:800});
  await admin.getByRole('link',{name:'Vanduo',exact:true}).click();
  await admin.click('#resource-category');
  assert(await admin.evaluate(()=>document.querySelector('#categories').getBoundingClientRect().top>=document.querySelector('#resource-category').getBoundingClientRect().bottom && document.documentElement.scrollWidth<=innerWidth));
  await admin.locator('#categories button').filter({hasText:'Gėrimai ir priedai'}).click();
  const notice=admin.locator('input[name=notice_only]');
  const original=await notice.isChecked();
  try{
   await notice.check();
   await admin.fill('#resource-en','');
   await admin.click('form.admin-form button.btn');
   await admin.reload();
   assert(await notice.isChecked());
  }finally{
   await notice.setChecked(original);
   await admin.click('form.admin-form button.btn');
  }
  await admin.click('.stock-picker summary');
  await admin.fill('#resource-search','Falafeliai');
  await admin.getByRole('link',{name:'Falafeliai',exact:true}).click();
  const boxes=admin.locator('input[name="products[]"]:checked');
  assert.equal(await boxes.count(),3);
  const targetId=await boxes.first().getAttribute('value');
  const box=admin.locator('input[name="products[]"][value="'+targetId+'"]');
  async function toggle(){
   await admin.locator('.stock-links summary').first().click();
   await box.click();
   await admin.click('form.admin-form button.btn');
  }
  try{
   await toggle();
   assert.equal(await boxes.count(),2);
  }finally{if(!await box.isChecked())await toggle();}
  assert.equal(await boxes.count(),3);
  console.log('PASS stock preview, restock, OFF LT/EN, mobile, permissions and ADMIN links');
 }finally{await change(before);}
}finally{await browser.close();}
