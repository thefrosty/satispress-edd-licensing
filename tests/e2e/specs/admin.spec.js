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

test('the download box is accessible and explains the slug @desktop-only', async ({ page }) => {
  await page.goto('/wp-admin/edit.php?post_type=download')
  await page.getByRole('link', { name: 'Premium Plugin', exact: true }).click()

  // The editor greets new users with a dialog.
  await page.addLocatorHandler(page.getByRole('dialog', { name: /Welcome/ }), async (dialog) => {
    await dialog.getByRole('button', { name: 'Close' }).click()
  })

  const box = page.getByRole('region', { name: 'Composer (SatisPress)' })
  await expect(box.getByLabel('Serve with Composer')).toBeChecked()
  await expect(box.getByLabel('Package type')).toHaveValue('plugin')
  await expect(box.getByLabel('Package slug')).toHaveAccessibleDescription(/Leave empty to use the download slug/)
  await expectAccessible(page, 'div#satispress_edd_composer')
})
