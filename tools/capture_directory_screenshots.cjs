/* Capture real Anar interfaces on a disposable, offline WordPress demo. */
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

(async () => {
  const base = process.env.ANAR_DEMO_URL || 'http://127.0.0.1:8196';
  if (!['127.0.0.1', 'localhost'].includes(new URL(base).hostname)) throw new Error('Use a disposable local demo.');
  const credentials = JSON.parse(fs.readFileSync(process.env.ANAR_DEMO_CREDENTIALS, 'utf8'));
  const output = path.resolve(__dirname, '../.wordpress-org');
  const browser = await chromium.launch({ channel: 'msedge', headless: true });
  const errors = [];
  try {
    for (const locale of ['en_US', 'fa_IR']) {
      const suffix = locale === 'fa_IR' ? '-fa_IR' : '';
      const context = await browser.newContext({ viewport: { width: 1600, height: 1180 }, deviceScaleFactor: 1 });
      const page = await context.newPage();
      page.on('pageerror', error => errors.push(error.message));
      await page.route('**/*', route => {
        const url = new URL(route.request().url());
        return ['127.0.0.1', 'localhost'].includes(url.hostname) || url.protocol === 'data:' ? route.continue() : route.abort();
      });
      await page.goto(`${base}/wp-login.php?demo_locale=${locale}`);
      await page.locator('#user_login').fill(credentials.username);
      await page.locator('#user_pass').fill(credentials.password);
      await Promise.all([page.waitForURL('**/wp-admin/**'), page.locator('#wp-submit').click()]);
      const admin = async section => {
        await page.goto(`${base}/wp-admin/admin.php?page=anar-login-settings&section=${section}&demo_locale=${locale}`);
        await page.locator(`.anar-tab[data-panel="${section}"]:visible`).waitFor();
        await page.evaluate(() => document.fonts.ready);
      };
      const frame = async number => {
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.screenshot({ animations: 'disabled', path: path.join(output, `screenshot-${number}${suffix}.png`) });
      };
      await admin('sms');
      if (locale === 'en_US') await page.locator('[data-connection-group="sms"] [data-provider-region]').selectOption('international');
      await frame(1);
      await page.locator('[data-connection-category="messengers"]').click();
      await page.locator('[data-connection-group="messengers"] [data-provider-card]').filter({ has: page.locator('input[value="whatsapp"]') }).click();
      await page.locator('[data-provider="whatsapp"]:visible').waitFor();
      await frame(2);
      await admin('general');
      const socials = page.locator('.anar-card').filter({ has: page.locator('input[name*="[social_accounts][github]"]') }).last();
      await socials.locator('details').filter({ has: page.locator('summary', { hasText: 'GitHub' }) }).locator('summary').click();
      await socials.screenshot({ animations: 'disabled', path: path.join(output, `screenshot-3${suffix}.png`) });
      await admin('display');
      const appearance = page.locator('.anar-card').filter({ has: page.locator('#anar-otp-input-style') });
      await appearance.locator('details > summary').click();
      await appearance.screenshot({ animations: 'disabled', path: path.join(output, `screenshot-4${suffix}.png`) });
      await context.clearCookies();
      await page.setViewportSize({ width: 1280, height: 920 });
      await page.goto(`${base}/?pagename=qa-popup&demo_locale=${locale}`);
      await page.locator('.anar-login-button').click();
      await page.locator('.anar-modal .anar-login-card').waitFor();
      await page.evaluate(() => document.fonts.ready);
      await page.screenshot({ animations: 'disabled', path: path.join(output, `screenshot-5${suffix}.png`) });
      await page.route('**/anar-login/v1/auth/request', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ message: locale === 'fa_IR' ? 'کد تأیید ارسال شد.' : 'Verification code sent.', resend_after: 60, masked_identity: locale === 'fa_IR' ? '+98912•••4567' : '+447700•••123' }) }));
      await page.locator('.anar-modal [name="identity"]').fill(locale === 'fa_IR' ? '+989121234567' : '+447700900123');
      await page.locator('.anar-modal .anar-form--identity [type="submit"]').click();
      await page.locator('.anar-modal .anar-form--code:not([hidden])').waitFor();
      await page.locator('.anar-modal .anar-code-input').fill('24');
      await page.screenshot({ animations: 'disabled', path: path.join(output, `screenshot-6${suffix}.png`) });
      console.log(`${locale}: six screenshots captured from WordPress`);
      await context.close();
    }
  } finally {
    await browser.close();
  }
  if (errors.length) throw new Error(errors.join('\n'));
})().catch(error => { console.error(error.message); process.exitCode = 1; });
