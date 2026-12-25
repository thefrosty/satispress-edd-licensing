// @ts-check
const { AxeBuilder } = require('@axe-core/playwright')
const { expect, test: base } = require('@thefrosty/wp-utilities-dev/e2e')

const USERNAME = process.env.WP_USERNAME || 'admin'
const PASSWORD = process.env.WP_PASSWORD || 'password'

const WCAG_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

/**
 * `test` that's logged in as an administrator.
 */
const test = base.extend({
  page: async ({ page }, use) => {
    await page.goto('/wp-login.php')
    await page.getByLabel('Username or Email Address').fill(USERNAME)
    await page.getByLabel('Password', { exact: true }).fill(PASSWORD)
    await page.getByRole('button', { name: 'Log In' }).click()
    await page.waitForURL(/wp-admin/)
    await use(page)
  }
})

/**
 * Check a part of the page against WCAG 2.2 A and AA.
 * @param {import('@playwright/test').Page} page
 * @param {string} selector
 */
const expectAccessible = async (page, selector) => {
  const { violations } = await new AxeBuilder({ page }).include(selector).withTags(WCAG_TAGS).analyze()
  const summary = violations.map(({ help, id, nodes }) => ({ help, id, targets: nodes.map(({ target }) => target.join(' ')) }))

  expect(summary).toEqual([])
}

test('the license page is accessible and has a field for the key', async ({ page }) => {
  await page.goto('/wp-admin/options-general.php?page=satispress-edd-licensing')

  await expect(page.getByRole('textbox', { name: 'SatisPress EDD Licensing License' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Activate License', exact: true })).toBeVisible()
  await expectAccessible(page, 'form')
})

/**
 * Open a product in the block editor.
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 * @returns {Promise<import('@playwright/test').Locator>} The "Composer (SatisPress)" box.
 */
const openProduct = async (page, name) => {
  await page.goto('/wp-admin/edit.php?post_type=download')
  await page.getByRole('link', { name, exact: true }).click()

  // The editor greets new users with a dialog.
  await page.addLocatorHandler(page.getByRole('dialog', { name: /Welcome/ }), async (dialog) => {
    await dialog.getByRole('button', { name: 'Close' }).click()
  })

  return page.getByRole('region', { name: 'Composer (SatisPress)' })
}

test('the download box is accessible and explains the slug @desktop-only', async ({ page }) => {
  const box = await openProduct(page, 'Premium Plugin')
  await expect(box.getByLabel('Serve with Composer')).toBeChecked()
  await expect(box.getByLabel('Package type')).toHaveValue('plugin')
  await expect(box.getByLabel('Package slug')).toHaveAccessibleDescription(/Leave empty to use the download slug/)
  await expect(box.getByText(/Customers can install version 1\.2\.0 with Composer/)).toBeVisible()
  await expectAccessible(page, 'div#satispress_edd_composer')
})

test('a product without a version says what is missing @desktop-only', async ({ page }) => {
  const message = /set its version number in the licensing settings/
  const box = await openProduct(page, 'Unversioned Plugin')
  await expect(box.getByText(message)).toBeVisible()
  await expectAccessible(page, 'div#satispress_edd_composer')

  // Saving shows it in the editor too, and it goes away when the product isn't served.
  const notice = page.getByRole('region', { name: 'Editor content' }).getByText(message)
  const checkbox = box.getByLabel('Serve with Composer')
  const save = async (excerpt) => {
    await page.evaluate((value) => window.wp.data.dispatch('core/editor').editPost({ excerpt: value }), excerpt)
    await page.getByRole('button', { name: 'Save', exact: true }).click()
  }

  await save('Served')
  await expect(notice).toBeVisible()

  await checkbox.uncheck()
  await save('Not served')
  await expect(notice).toBeHidden()
  await expect(box.getByText(message)).toBeHidden()

  await checkbox.check()
  await save('Served again')
  await expect(notice).toBeVisible()
})
