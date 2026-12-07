// AR02: ΑΡΙΑΔΝΗ in the browser: the years, a search typed in capitals without accents, a protocol, a file, a month
// of the register, the state. Read-only, no sign-in.
const { test, expect } = require('@playwright/test');
const path = require('path');
const fs = require('fs');

async function shot(page, name) {
  for (const [env, dir] of [['EVIDENCE', path.join(__dirname, '..', '..', 'docs', 'reports', 'img', process.env.EVIDENCE || '')],
    ['MANUAL', path.join(__dirname, '..', '..', 'docs', 'manual', 'img')]]) {
    if (!process.env[env]) continue;
    fs.mkdirSync(dir, { recursive: true });
    await page.screenshot({ path: path.join(dir, `${name}.png`), fullPage: false });
  }
}

test('the archive: years, search, a protocol and its file, a month, the state', async ({ page, request }) => {
  await page.goto('/');
  await expect(page.locator('#years .year-row').first()).toBeVisible();
  const year = await page.locator('#years .year-row').first().getAttribute('data-year');
  await shot(page, 'home');

  // a word of a subject of that year, typed in capitals without accents
  await page.goto(`/${year}/register/${(await page.goto(`/${year}`), await page.locator('#months a').first().getAttribute('href')).split('/').pop()}`);
  const subject = (await page.locator('#register tbody tr td:nth-child(4)').first().textContent()).trim();
  const word = subject.split(/\s+/).find((w) => w.length >= 5) || subject.split(/\s+/)[0];
  await shot(page, 'month');
  await page.goto('/');
  await page.locator('#q').fill(word.normalize('NFD').replace(/\p{Mn}/gu, '').toUpperCase());
  await page.locator('#search-form button[type=submit]').click();
  await expect(page.locator('#result-count')).toHaveText(/\d+ (αποτέλεσμα|αποτελέσματα)/);
  await expect(page.locator('#results tbody tr').first()).toBeVisible();
  await shot(page, 'search');

  await page.locator('#results tbody tr a').first().click();
  await expect(page.locator('h1')).toContainText('Πρωτόκολλο');
  await expect(page.locator('#fields')).toContainText('Θέμα');
  await shot(page, 'protocol');
  const file = page.locator('#files a').first();
  if (await file.count()) {
    const response = await request.get(await file.getAttribute('href'));
    expect(response.status()).toBe(200);
    expect(response.headers()['content-disposition']).toMatch(/filename\*=UTF-8''/);
  }

  await page.goto('/status');
  await expect(page.locator('#archive-ready')).toContainText('διαθέσιμος');
  await shot(page, 'status');
});

test('nothing can be sent to it: every form only reads', async ({ request }) => {
  expect((await request.post('/search', { data: { q: 'x' } })).status()).toBe(405);
});
