import {chromium} from './audit-tools/node_modules/playwright/index.mjs';
const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
const check=(ok,label)=>{if(!ok)throw Error(label);console.log('PASS '+label);};
try{
 const url='http://localhost/balsiu-kebabai/';await page.goto(url);
 const titles=await page.locator('.product-card h3').allTextContents();
 check(JSON.stringify(titles)===JSON.stringify(['Kebabas lavaše','Kebabas lėkštėje','Skrudintos bulvytės','Koldūnai su kiauliena']),'Four specified featured products');
 check(await page.locator('.opening-hours>div').count()===7,'Seven days shown');
 check((await page.locator('.contact-details').innerText()).includes('Balsių g. 12') && (await page.locator('a[href="tel:+37063722914"]').count())===1,'Owner supplied address and callable phone');
 check((await page.locator('.maps-link').getAttribute('href')).includes('google.com/maps/search/?api=1&query='),'Google Maps address link');
 for(const width of [375,1440]){
  await page.setViewportSize({width,height:950});await page.evaluate(async()=>{await Promise.all([...document.images].map(i=>{i.loading='eager';return i.decode().catch(()=>{});}));});
  check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Homepage fits '+width);
  await page.screenshot({path:'storage/home-'+width+'.png',fullPage:true});
 }
 await page.locator('.product-open').first().click();check(await page.locator('dialog[open]').isVisible(),'Homepage opens menu configuration modal');
 await page.keyboard.press('Escape');await page.goto(url+'menu.php');check(await page.locator('.product-card').count()>=26,'Shared cards retain full menu');
 check(errors.length===0,'No JavaScript errors');
}finally{await browser.close();}
