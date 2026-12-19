import {chromium} from './audit-tools/node_modules/playwright/index.mjs';
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
try{
 for(const width of [375,1280]){
  await page.setViewportSize({width,height:900});await page.goto('http://127.0.0.1:8091/admin/login.php');
  if(!await page.locator('#username').isVisible() || !await page.locator('#password').isVisible())throw Error('Login fields');
  if(!await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1))throw Error('Overflow '+width);
  await page.screenshot({path:'storage/staff-login-'+width+'.png',fullPage:true});
 }
 if(errors.length)throw Error(errors.join(', '));console.log('PASS employee login mobile/desktop layout and no JS errors');
}finally{await browser.close();}
