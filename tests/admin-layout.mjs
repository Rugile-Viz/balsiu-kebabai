import {demoAccess} from './demo-access.mjs';
import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import fs from 'node:fs';
const base='http://127.0.0.1:8091/';
if(await(await fetch(base+'__test_environment')).text()!=='balsiu_kebabai_test')throw Error('Isolated server required');
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
const context=await browser.newContext();const page=await context.newPage();const errors=[];
page.on('pageerror',e=>errors.push(e.message));
const check=(ok,label)=>{if(!ok)throw Error(label);console.log('PASS '+label);};
try{
 await page.goto(base+'menu.php');check(await page.locator('link[href*="/css/admin.css"],script[src$="/js/admin.js"]').count()===0,'Public menu excludes new admin assets');
 const demo=demoAccess();
 await page.goto(base+'admin/login.php');await page.locator('#username').fill(demo.accounts.ADMIN.username);await page.locator('#password').fill(demo.accounts.ADMIN.password);await page.locator('button[type=submit]').click();
 await page.goto(base+'admin/products.php');check(await page.locator('link[href*="/css/admin.css"]').count()===1,'Admin stylesheet loaded');
 const all=await page.locator('[data-admin-row]').count();await page.locator('#product-search').fill('Klasikinis');
 check(await page.locator('[data-admin-row]:visible').count()>0 && await page.locator('[data-admin-row]:visible').count()<all,'Product text search filters rows');
 await page.locator('#product-search').fill('no-matching-product-abc');check(await page.locator('[data-admin-row]:visible').count()===0,'Empty search result handled');await page.locator('#product-search').fill('');
 const option=await page.locator('#product-category option').nth(1).getAttribute('value');await page.locator('#product-category').selectOption(option);
 check(await page.locator('[data-admin-row]:visible').count()>0 && await page.locator(`[data-admin-row]:visible:not([data-category="${option}"])`).count()===0,'Category filter works');
 await page.locator('#product-category').selectOption('');
 for(const width of [375,1440]){await page.setViewportSize({width,height:900});check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Product admin fits '+width);await page.screenshot({path:`storage/admin-products-${width}.png`,fullPage:true});}
 await page.locator('a[href*="product-edit.php"]').first().click();
 await page.locator('#information').waitFor({timeout:4000});
 check(await page.locator('fieldset').count()===4,'Product edit has four separate sections');check(await page.locator('#name_en').isVisible() && await page.locator('#description_en').isVisible(),'LT/EN fields retained');
 check(await page.locator('a[href*="lang=lt"]').count()>0 && await page.locator('a[href*="lang=en"]').count()>0,'Existing LT and EN previews retained');
 await page.goto(base+'admin/catalog.php?kind=modifier_groups');check(await page.locator('#max_selected').inputValue()==='1','Single-choice group starts with sensible maximum');
 check(await page.locator('#sort_order').getAttribute('type')==='number','Numeric catalog controls');await page.locator('#catalog-search').fill('no-matching-group-abc');check(await page.locator('[data-admin-row]:visible').count()===0,'Catalog search works');
 await page.goto(base+'admin/availability.php');check(await page.locator('.stock-row .stock-toggle').count()>0,'Staff sees stock controls');
 await page.locator('#availability-search').fill('no-matching-option-abc');check(await page.locator('[data-admin-row]:visible').count()===0,'Availability search works');
 await page.goto(base+'admin/hours.php');
 check(await page.locator('.hours-day').count()===7 && await page.locator('.hours-day[aria-current=date]').count()===1,'Seven weekdays and today');
 for(const field of ['opens','closes']){
  const slots=await page.locator('#'+field+' option').evaluateAll(options=>options.map(o=>o.value).filter(Boolean));
  check(slots.length===48 && slots.every((s,i)=>s===String(Math.floor(i/2)).padStart(2,'0')+(i%2?':30':':00')),field+' half hours');
 }
 await page.setViewportSize({width:375,height:800});
 check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Mobile hours fit');
 check(errors.length===0,'No browser JavaScript errors');
}finally{await browser.close();}
