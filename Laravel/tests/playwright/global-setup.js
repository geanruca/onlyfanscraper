const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

async function globalSetup(config) {
  console.log('🔧 Setting up Playwright authentication...');

  // Create auth directory if it doesn't exist
  const authDir = path.join(__dirname, '.auth');
  if (!fs.existsSync(authDir)) {
    fs.mkdirSync(authDir, { recursive: true });
  }

  const browser = await chromium.launch();
  const context = await browser.newContext();

  try {
    console.log('🌐 Launching browser for authentication...');
    const page = await context.newPage();

    // Navigate to the Filament admin panel
    console.log('📍 Navigating to admin panel...');
    await page.goto('http://localhost:8000/admin/login');

    // Wait for the page to load
    await page.waitForLoadState('networkidle');

    // Check if we're already logged in (auto-login middleware might handle this)
    const currentUrl = page.url();
    if (currentUrl.includes('/admin') && !currentUrl.includes('/login')) {
      console.log('✅ Already logged in via auto-login middleware');
    } else {
      // Try to login manually if needed
      console.log('🔐 Attempting manual login...');

      // Look for login form
      const emailField = page.locator('input[type="email"], input[name="email"], input[placeholder*="email"]').first();
      const passwordField = page.locator('input[type="password"], input[name="password"]').first();
      const loginButton = page.locator('button[type="submit"], button:has-text("Sign in"), button:has-text("Login")').first();

      if (await emailField.count() > 0) {
        // Fill login form
        await emailField.fill('admin@example.com');
        await passwordField.fill('password');

        // Click login button
        await loginButton.click();

        // Wait for navigation or success
        await page.waitForLoadState('networkidle');

        console.log('✅ Login completed');
      } else {
        console.log('ℹ️  No login form found, assuming auto-login is working');
      }
    }

    // Verify we're in the admin panel
    const adminUrl = page.url();
    if (!adminUrl.includes('/admin')) {
      throw new Error(`Not in admin panel. Current URL: ${adminUrl}`);
    }

    console.log('🎯 Successfully authenticated and in admin panel');

    // Save authentication state
    await context.storageState({ path: path.join(authDir, 'user.json') });
    console.log('💾 Authentication state saved');

  } catch (error) {
    console.error('❌ Authentication setup failed:', error.message);
    throw error;
  } finally {
    await browser.close();
  }
}

module.exports = globalSetup;
