import { Page } from '@playwright/test';

const TEST_PASSWORD = process.env.OJS_TEST_PASSWORD || 'testpass123';
const JOURNAL_PATH = process.env.OJS_JOURNAL_PATH || 'testjournal';
const PLUGIN_DISPLAY_NAME = 'Academic Certificate Manager for OJS';

/**
 * Login to OJS 3.5 LTS with the given credentials.
 */
async function login(page: Page, username: string, password: string = TEST_PASSWORD) {
  await page.goto('index.php/index/login', { waitUntil: 'networkidle' });

  await page.waitForSelector('input[name="username"]', { timeout: 10000 });

  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);

  // Submit the form via JavaScript (Playwright click on OJS buttons can be unreliable)
  await page.evaluate(() => {
    const forms = document.querySelectorAll('form');
    for (const form of forms) {
      if (form.querySelector('input[name="username"]')) {
        form.submit();
        return;
      }
    }
  });

  await page.waitForNavigation({ timeout: 15000 }).catch(() => {});
  await page.waitForLoadState('domcontentloaded');
}

export async function loginAsAdmin(page: Page) {
  await login(page, process.env.OJS_ADMIN_USER || 'testadmin');
}

export async function loginAsReviewer(page: Page) {
  await login(page, process.env.OJS_REVIEWER_USER || 'testreviewer');
}

export async function loginAsEditor(page: Page) {
  await login(page, process.env.OJS_EDITOR_USER || 'testeditor');
}

export async function loginAsAuthor(page: Page) {
  await login(page, process.env.OJS_AUTHOR_USER || 'testauthor');
}

/**
 * Navigate to the plugin management page in OJS 3.5 LTS.
 */
export async function navigateToPlugins(page: Page) {
  await page.goto(
    `index.php/${JOURNAL_PATH}/management/settings/website#plugins`,
    { waitUntil: 'domcontentloaded', timeout: 15000 }
  );

  await page.waitForSelector(`text=${PLUGIN_DISPLAY_NAME}`, { state: 'attached', timeout: 15000 });
}

/**
 * Find Academic Certificate Manager for OJS in the plugin list and return its row locator.
 */
export async function findPluginRow(page: Page) {
  return page.locator(`tr:has-text("${PLUGIN_DISPLAY_NAME}")`).first();
}

/**
 * Enable Academic Certificate Manager for OJS if not already enabled.
 */
export async function enablePlugin(page: Page) {
  await navigateToPlugins(page);

  const pluginRow = await findPluginRow(page);
  const toggle = pluginRow.locator('input[type="checkbox"]').first();

  if (await toggle.isChecked()) {
    return;
  }

  await toggle.click();
  await page.waitForSelector('text=has been enabled', { timeout: 10000 }).catch(() => {});
  await page.waitForTimeout(1000);

  const confirmButton = page.locator('.pkpModalConfirmButton, button:has-text("OK"), button.ok').first();
  if (await confirmButton.isVisible({ timeout: 3000 }).catch(() => false)) {
    await confirmButton.click();
    await page.waitForTimeout(2000);
  }
}

/**
 * Target OJS version for this suite is 3.5 LTS.
 */
export async function detectOjsVersion(_page: Page): Promise<string> {
  return '3.5';
}
