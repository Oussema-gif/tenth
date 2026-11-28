import { chromium } from '@playwright/test';
import { mkdir } from 'node:fs/promises';

const output = new URL('../Documentation/images/',import.meta.url).pathname;
const baseURL = process.env.TENTH_BROWSER_URL || 'http://127.0.0.1:8765';
await mkdir(output,{recursive:true});
const browser=await chromium.launch();
const page=await browser.newPage({baseURL,viewport:{width:1440,height:1000},reducedMotion:'reduce'});
page.on('pageerror',e=>console.error('Browser:',e.message));
const save=async (name, url) => {
  await page.goto(url);
  await page.locator('h1').first().waitFor();
  await page.evaluate(()=>document.fonts.ready);
  await page.screenshot({path:output+name+'.png'});
  console.log(name, await page.locator('h1').first().textContent());
};
const role=async (role) => {
  await page.goto('/demo');
  const status=await page.evaluate(async role=>{
    const raw=document.cookie.split('; ').find(s=>s.startsWith('XSRF-TOKEN='));
    const res=await fetch('/api/demo',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-XSRF-TOKEN':decodeURIComponent(raw?.slice(11)||'')},body:JSON.stringify({role})});
    return res.status;
  },role);
  if(status!==200) throw new Error('Demo switch for '+role+' returned '+status);
};
try {
  await save('home-desktop','/');
  await page.setViewportSize({width:390,height:844});
  await save('home-mobile','/');
  await page.setViewportSize({width:1440,height:1000});
  await role('owner');
  await save('merchant-dashboard','/dashboard');
  await save('card-designer','/programs/new');
  await save('rewards','/rewards');
  await page.evaluate(()=>{localStorage.setItem('tenth.theme','dark');localStorage.setItem('tenth.locale','ar');});
  await save('merchant-arabic-dark','/dashboard');
  await page.evaluate(()=>{localStorage.setItem('tenth.theme','light');localStorage.setItem('tenth.locale','en');});
  await role('customer');
  await page.setViewportSize({width:390,height:844});
  await save('customer-wallet','/wallet');
  await role('staff');
  await save('staff-scanner','/scanner');
  await role('admin');
  await page.setViewportSize({width:1440,height:1000});
  await save('operator-console','/admin');
} finally { await browser.close(); }
