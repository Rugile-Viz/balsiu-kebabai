import {demoAccess} from './demo-access.mjs';
// Headless application verification, using only the isolated test server.
import {chromium} from '../storage/audit-tools/node_modules/playwright/index.mjs';
import fs from 'node:fs';
import path from 'node:path';
const base='http://127.0.0.1:8091/';
if(await (await fetch(base+'__test_environment')).text()!=='balsiu_kebabai_test') throw Error('Isolated server required');
const demo=demoAccess();
const dir='storage/audit-browser'; fs.mkdirSync(dir,{recursive:true});
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
const report={widths:[320,375,390,430,768,1024,1440],pages:[],errors:[],cache:[],offline:{}};
const context=await browser.newContext({viewport:{width:390,height:844}});
const page=await context.newPage(); page.on('pageerror',e=>report.errors.push(e.message));
async function inspect(label,url) {
    await page.goto(url); await page.waitForLoadState('networkidle');
    await page.addScriptTag({path:'storage/audit-tools/node_modules/axe-core/axe.min.js'});
    const accessibility=await page.evaluate(async()=>{
        const result=await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}});
        return {violations:result.violations.map(v=>({id:v.id,impact:v.impact,help:v.help,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))})),incomplete:result.incomplete.map(v=>({id:v.id,count:v.nodes.length}))};
    });
    const semantics=await page.evaluate(()=>({duplicateIds:[...new Set([...document.querySelectorAll('[id]')].map(e=>e.id).filter((id,index,all)=>all.indexOf(id)!==index))],brokenLabels:[...document.querySelectorAll('label[for]')].filter(e=>!document.getElementById(e.htmlFor)).map(e=>e.htmlFor),nestedForms:document.querySelectorAll('form form').length,lang:document.documentElement.lang,skipTarget:!!document.getElementById('main-content')}));
    const item={label,url:new URL(url).pathname,...accessibility,semantics,widths:[]};
    for(const width of report.widths) {
        await page.setViewportSize({width,height:900});
        const metrics=await page.evaluate(()=>({viewport:innerWidth,scrollWidth:document.documentElement.scrollWidth,overflow:[...document.querySelectorAll('body *')].filter(e=>{const r=e.getBoundingClientRect();return r.width>0 && r.right>innerWidth+1 && !e.closest('.cart-table-wrap')}).slice(0,10).map(e=>({tag:e.tagName,class:e.className,text:e.textContent.slice(0,60)})),main:document.querySelectorAll('main').length,h1:document.querySelectorAll('h1').length}));
        item.widths.push({width,...metrics});
        await page.screenshot({path:path.join(dir,`${label}-${width}.png`),fullPage:true});
    }
    report.pages.push(item);
}
try {
    await inspect('home',base);
    await page.keyboard.press('Tab');
    report.keyboard={skipLinkFocused:await page.locator('.skip-link').evaluate(e=>e===document.activeElement)};
    await page.keyboard.press('Enter');report.keyboard.target=await page.evaluate(()=>location.hash);
    await inspect('menu',base+'menu.php');
    report.soldOutDisabled=await page.locator('article').filter({hasText:'DEMO išparduotas produktas'}).locator('button').isDisabled();
    await inspect('cart-empty',base+'cart.php');
    await inspect('checkout-empty',base+'checkout.php');
    await page.goto(base+'menu.php');
    await page.locator(`[data-dialog="product-${demo.product.id}"]`).click();
    const form=page.locator('dialog[open]');
    await form.locator(`[name=variant_id][value="${demo.product.variant_id}"]`).check();
    await form.locator(`input[name^=options][value="${demo.product.option_id}"]`).check();
    await form.locator('.modal-add').click();
    await page.locator('dialog[open]').waitFor({state:'hidden'});
    await inspect('cart-filled',base+'cart.php');
    await inspect('checkout-filled',base+'checkout.php');
    report.checkout={variantVisible:await page.locator('.summary-box').innerText().then(t=>t.includes('DEMO mažas')),optionVisible:await page.locator('.summary-box').innerText().then(t=>t.includes('DEMO priedas A')),pausedSubmitDisabled:await page.locator('button[name="place_order"]').isDisabled(),requiredFieldsRejectEmpty:await page.locator('.form-box form').evaluate(f=>!f.checkValidity())};
    await inspect('tracking-pending',demo.orders.PENDING.tracking_url);
    await inspect('tracking-ready',demo.orders.READY.tracking_url);
    await inspect('tracking-not-found',base+'order-success.php?token=bad');
    await inspect('login',base+'admin/login.php');
    await page.locator('#username').fill(demo.accounts.ADMIN.username);
    await page.locator('#password').fill(demo.accounts.ADMIN.password);
    await page.locator('button[type="submit"]').click();
    for(const file of ['index','orders','availability','online','products','product-add','categories','catalog','relations','settings','hours','staff']) await inspect('admin-'+file,base+'admin/'+file+'.php');
    await inspect('admin-order',base+'admin/order.php?id='+demo.orders.PENDING.id);
    await inspect('admin-order-completed',base+'admin/order.php?id='+demo.orders.COMPLETED.id);
    await inspect('admin-product-edit',base+'admin/product-edit.php?id='+demo.product.id);
    await page.goto(base+'checkout.php');
    await page.evaluate(async()=>{await navigator.serviceWorker.ready;});
    await page.reload();
    report.cache=await page.evaluate(async()=>{const result=[];for(const name of await caches.keys()){const cache=await caches.open(name);result.push({name,urls:(await cache.keys()).map(r=>r.url)});}return result;});
    report.dynamicCached=report.cache.flatMap(c=>c.urls).filter(u=>/\.php|\/api\/|\/admin\//.test(u));
    report.manifest=await page.evaluate(async()=>{const r=await fetch('manifest.webmanifest');return {status:r.status,type:r.headers.get('content-type'),data:await r.json()};});
    report.icons=[];
    for(const icon of report.manifest.data.icons) report.icons.push(await page.evaluate(async src=>{const i=new Image();i.src=src;await i.decode();return {src,width:i.naturalWidth,height:i.naturalHeight};},icon.src));
    // Server-disabled submit remains disabled; force only for an adversarial offline transport test.
    await page.locator('#customer_note').fill('DEMO OFFLINE SHOULD NEVER SAVE');
    await page.locator('#customer_phone').fill('000000000');
    await page.locator('[name=pickup_choice][value="30"]').check();
    await page.locator('button[name="place_order"]').evaluate(b=>b.disabled=false);
    await context.setOffline(true);
    const failedPost=page.waitForEvent('requestfailed',{predicate:r=>r.method()==='POST',timeout:10000}).then(r=>({url:r.url(),failure:r.failure()})).catch(e=>({error:e.message}));
    try { await page.locator('button[name="place_order"]').click({timeout:5000}); } catch(e) { report.offline.submitError=e.message.slice(0,250); }
    report.offline.failedPost=await failedPost;
    report.offline.submitUrl=page.url();
    report.offline.falseSuccess=page.url().includes('order-success.php');
    const offlinePage=await context.newPage();
    await offlinePage.goto(base+'menu.php').catch(e=>report.offline.navigationError=e.message);
    report.offline.fallbackText=await offlinePage.locator('body').innerText();
    report.offline.hasOrderForm=await offlinePage.locator('form').count()>0;
    await offlinePage.screenshot({path:path.join(dir,'offline-1440.png'),fullPage:true});
    await context.setOffline(false);
    const guest=await browser.newContext();const response=await guest.request.get(base+'api/orders.php',{maxRedirects:0});
    report.guestApi={status:response.status(),type:response.headers()['content-type'],cache:response.headers()['cache-control']};await guest.close();
} finally {
    fs.writeFileSync(path.join(dir,'report.json'),JSON.stringify(report,null,2));
    await browser.close();
}
console.log(JSON.stringify({pages:report.pages.length,widthChecks:report.pages.reduce((n,p)=>n+p.widths.length,0),overflow:report.pages.flatMap(p=>p.widths.filter(w=>w.scrollWidth>w.width+1).map(w=>({page:p.label,width:w.width,scrollWidth:w.scrollWidth}))),accessibility:report.pages.filter(p=>p.violations.length).map(p=>({page:p.label,violations:p.violations.map(v=>v.id)})),errors:report.errors,dynamicCached:report.dynamicCached,offline:report.offline},null,2));
