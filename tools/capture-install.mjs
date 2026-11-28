import { chromium } from '@playwright/test';

const [url, path] = process.argv.slice(2);
const browser = await chromium.launch();
try {
  const page = await browser.newPage({ viewport:{width:1440,height:1000} });
  await page.goto(url);
  await page.getByRole('heading',{name:'Set up Tenth.'}).waitFor();
  await page.getByText('System requirements',{exact:true}).click();
  await page.screenshot({path});
} finally {
  await browser.close();
}
