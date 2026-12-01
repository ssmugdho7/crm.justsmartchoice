const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE });
  try {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    const fixture = 'https://form-retention.test';
    await page.route(fixture + '/**', async request => {
      const url = new URL(request.request().url());
      if (url.pathname.endsWith('/sc-form-retention.js')) {
        return request.fulfill({ path: path.resolve(__dirname, '../assets/js/sc-form-retention.js'), contentType: 'application/javascript' });
      }
      if (url.pathname === '/admin/staff/change_language/spanish') {
        return request.fulfill({
          contentType: 'text/html',
          body: '<meta http-equiv="refresh" content="0;url=/admin/edit/17?tab=profile&amp;lang=es">',
        });
      }
      const failure = request.request().method() === 'POST' && url.pathname === '/admin/edit/17';
      return request.fulfill({ contentType: 'text/html', body: `<!doctype html><meta charset="utf-8"><script defer src="/sc-form-retention.js"></script>
        ${failure ? '<p class="alert-danger">Correct the required field</p>' : ''}
        <a href="?tab=profile&lang=es">Español</a>
        <a href="/admin/staff/change_language/spanish">Admin language</a>
        <a href="/admin/edit/18?tab=profile&lang=es">Other record</a>
        <form id="profile" method="post">
          <input name="company" value="Saved company">
          <textarea name="note">${failure ? 'Draft &amp; details' : ''}</textarea>
          <select name="region"><option value="FL">Florida</option><option value="GA">Georgia</option></select>
          <select name="trades[]" multiple><option value="roof">Roof</option><option value="paint">Paint</option></select>
          <input type="checkbox" name="notification" ${failure ? '' : 'checked'}>
          <input type="radio" name="contact" value="phone" checked><input type="radio" name="contact" value="email">
          <input type="password" name="password"><input name="otp" autocomplete="one-time-code">
          <button type="submit">Submit</button><button type="reset">Clear</button>
        </form>` });
    });
    async function completeFields() {
      await page.locator('[name=company]').fill('');
      await page.locator('[name=note]').fill('Draft & details');
      await page.locator('[name=region]').selectOption('GA');
      await page.locator('[name="trades[]"]').selectOption(['roof', 'paint']);
      await page.locator('[name=notification]').uncheck();
      await page.locator('[value=email]').check();
      await page.locator('[name=password]').fill('fixture-only');
      await page.locator('[name=otp]').fill('123456');
    }
    async function verifyFields() {
      assert.equal(await page.locator('[name=company]').inputValue(), '');
      assert.equal(await page.locator('[name=note]').inputValue(), 'Draft & details');
      assert.equal(await page.locator('[name=region]').inputValue(), 'GA');
      assert.deepEqual(await page.locator('[name="trades[]"]').evaluate(el => Array.from(el.selectedOptions, o => o.value)), ['roof', 'paint']);
      assert.equal(await page.locator('[name=notification]').isChecked(), false);
      assert.equal(await page.locator('[value=email]').isChecked(), true);
      assert.equal(await page.locator('[name=password]').inputValue(), '');
      assert.equal(await page.locator('[name=otp]').inputValue(), '');
    }
    const formUrl = fixture + '/admin/edit/17?tab=profile';
    for (const link of ['Español', 'Admin language']) {
      await page.goto(formUrl);
      await completeFields();
      await page.getByRole('link', { name: link, exact: true }).click();
      await page.waitForURL('**/admin/edit/17?tab=profile&lang=es');
      await page.waitForLoadState('domcontentloaded');
      await verifyFields();
    }
    await page.goto(formUrl);
    await completeFields();
    await page.getByRole('button', { name: 'Submit' }).click();
    await page.getByText('Correct the required field').waitFor();
    await verifyFields();
    await page.getByRole('link', { name: 'Español', exact: true }).click();
    await page.waitForURL('**/admin/edit/17?tab=profile&lang=es');
    await page.waitForLoadState('domcontentloaded');
    await verifyFields();
    await page.getByRole('link', { name: 'Other record' }).click();
    assert.equal(await page.locator('[name=company]').inputValue(), 'Saved company');
    assert.equal(await page.locator('[name=note]').inputValue(), '');
    await page.locator('[name=company]').fill('Successful submission');
    await page.getByRole('button', { name: 'Submit' }).click();
    assert.equal(await page.locator('[name=company]').inputValue(), 'Saved company');
    console.log('PASS language switches before and after server validation, record isolation, successful submission, and sensitive field exclusions');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
