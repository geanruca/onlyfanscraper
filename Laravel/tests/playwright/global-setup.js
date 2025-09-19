const { chromium } = require('@playwright/test');

/**
 * Global setup for Playwright tests
 * Handles authentication and creates a storage state file
 */
async function globalSetup() {
  const browser = await chromium.launch();
  const context = await browser.newContext();
  const page = await context.newPage();

  try {
    console.log('🔐 Setting up authentication...');

    // Navigate to Filament login page
    await page.goto('/admin/login');

    // Wait for the login form to load
    await page.waitForSelector('input[name="email"]', { timeout: 10000 });

    // Fill in login credentials (adjust these based on your test user)
    await page.fill('input[name="email"]', 'test@example.com');
    await page.fill('input[name="password"]', 'password');

    // Click the login button
    await page.click('button[type="submit"]');

    // Wait for successful login (adjust selector based on your success indicator)
    await page.waitForURL('**/admin**', { timeout: 30000 });

    // Verify we're logged in by checking for a dashboard element
    await page.waitForSelector('.fi-sidebar, .filament-sidebar', { timeout: 10000 });

    console.log('✅ Authentication successful');

    // Save the authentication state
    await context.storageState({ path: './tests/playwright/.auth/user.json' });

  } catch (error) {
    console.error('❌ Authentication failed:', error.message);
    throw error;
  } finally {
    await browser.close();
  }
}

module.exports = globalSetup;
