import { expect, test, type Page } from '@playwright/test';

async function mutation(page: Page, endpoint: string, body: Record<string, unknown>, method = 'POST') {
  return page.evaluate(async ({ endpoint, body, method }) => {
    const xsrf = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='));
    const response = await fetch('/api/'+endpoint, {
      method,
      headers: {'Content-Type':'application/json','Accept':'application/json','X-XSRF-TOKEN':decodeURIComponent(xsrf?.split('=')[1] || '')},
      body:JSON.stringify(body),
    });
    return {status: response.status, data: await response.json()};
  }, { endpoint, body, method });
}

test('new merchant, enrollment, award and one-time redemption', async ({ page, browser, baseURL }) => {
  const password = 'BrowserTest-local-only@321';
  const run = Date.now();
  const merchant = 'Playwright Coffee ' + run;
  await page.goto('/register');
  await expect(page.getByRole('heading',{level:1})).toBeVisible();
  await page.locator('[name=name]').fill('Local Operator');
  await page.getByLabel('Business name').fill(merchant);
  await page.getByLabel('Email',{exact:true}).fill('shop-'+run+'@example.invalid');
  await page.getByLabel('Password',{exact:true}).fill(password);
  await page.getByRole('button',{name:'Create account'}).click();
  await expect(page).toHaveURL(/onboarding/);
  await page.getByLabel('Business category').fill('Coffee shop');
  await page.getByRole('button',{name:'Continue',exact:true}).click();
  await page.getByLabel('Branch name').fill('Counter');
  await page.getByLabel('Address').fill('12 Sample Street');
  await page.getByRole('button',{name:'Continue to card designer'}).click();
  await expect(page.getByRole('heading',{level:1})).toBeVisible();
  await page.getByLabel('Program name').fill('Coffee Club');
  await page.getByLabel('Target',{exact:true}).fill('2');
  await page.getByLabel('Reward',{exact:true}).fill('House coffee');
  await page.getByText('Earning rules and eligibility').click();
  await page.getByLabel('Maximum award per visit').fill('2');
  await page.locator('select[name=status]').selectOption('active');
  await page.getByRole('button',{name:'Save changes'}).click();
  await expect(page.getByRole('heading',{name:'Your program is saved.'})).toBeVisible();
  await page.getByRole('link',{name:'Finish setup'}).click();
  await expect(page.getByRole('heading',{name:'Your program is live.'})).toBeVisible();
  const state = await (await page.request.get('/api/state')).json();
  expect(state.business.category).toBe('Coffee shop');
  expect(state.branches[0].name).toBe('Counter');
  const program = state.programs[0];
  const branch = state.branches[0].id;
  const customerContext = await browser.newContext({baseURL});
  const customer = await customerContext.newPage();
  try {
    await customer.goto('/join/'+program.public_id);
    await expect(customer.getByRole('heading',{name:'Coffee Club'})).toBeVisible();
    expect((await mutation(customer,'register',{name:'Regular',email:'member-'+run+'@example.invalid',password})).status).toBe(200);
    await customer.reload();
    await customer.getByRole('button',{name:/join|add to wallet/i}).click();
    await expect(customer).toHaveURL(/wallet/);
    const wallet = await (await customer.request.get('/api/state')).json();
    expect(wallet.cards[0].balance).toBe(0);
    await page.goto('/scanner');
    await expect(page.getByRole('heading',{name:'Scanner'})).toBeVisible();
    const code = wallet.cards[0].code;
    await page.getByLabel('Manual entry').fill(code);
    await page.getByRole('button',{name:'Look up'}).click();
    await page.getByLabel('Amount',{exact:true}).fill('2');
    await page.getByRole('button',{name:'Review'}).click();
    await page.getByRole('button',{name:'Confirm'}).click();
    await expect(page.getByRole('heading',{name:'Reward unlocked'})).toBeVisible();
    await customer.reload();
    const earned = await (await customer.request.get('/api/state')).json();
    expect(earned.rewards).toHaveLength(1);
    const token = await mutation(customer,'rewards/'+earned.rewards[0].id+'/token',{});
    expect(token.status).toBe(200);
    await page.getByRole('button',{name:'Redeem reward',exact:true}).click();
    await page.getByLabel('Manual entry').fill(token.data.token);
    await page.getByRole('button',{name:'Review'}).click();
    await expect(page.getByRole('heading',{name:'House coffee'})).toBeVisible();
    await page.getByRole('button',{name:'Confirm'}).click();
    await expect(page.getByRole('heading',{name:'Reward redeemed.'})).toBeVisible();
    const repeated = await mutation(page,'redeem',{token:token.data.token,branch_id:branch,idempotency_key:'replay-'+run});
    expect(repeated.status).toBeGreaterThanOrEqual(400);
  } finally {
    await customerContext.close();
  }
});

test('marketing presentation remains usable across six widths with reduced motion', async ({ page }) => {
  await page.emulateMedia({ reducedMotion:'reduce' });
  await page.goto('/');
  await expect(page.getByRole('heading',{level:1})).toBeVisible();
  for (const width of [360,390,768,1024,1440,1920]) {
    await page.setViewportSize({width,height:900});
    expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  }
  await page.locator('footer select').selectOption('ar');
  await expect(page.locator('html')).toHaveAttribute('dir','rtl');
  await page.locator('footer select').selectOption('fr');
  await expect(page.locator('html')).toHaveAttribute('lang','fr');
});
