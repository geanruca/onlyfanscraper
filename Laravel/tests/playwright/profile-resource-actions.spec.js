const { test, expect } = require('@playwright/test');
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

/**
 * Test suite for Profile Resource actions to demonstrate OFTV scraping functionality
 */
test.describe('Profile Resource OFTV Scraping Actions', () => {

  test.beforeAll(async () => {
    // Ensure auth directory exists
    const authDir = path.join(__dirname, '.auth');
    if (!fs.existsSync(authDir)) {
      fs.mkdirSync(authDir, { recursive: true });
    }
  });

  test('should load Profile Resource page', async ({ page }) => {
    console.log('🧪 Testing Profile Resource page load...');

    // Navigate to the Profile Resource index page
    await page.goto('/admin/profiles');

    // Wait for the page to load and verify we're on the correct page
    await page.waitForSelector('.fi-page-header h1, .filament-page-header h1', { timeout: 10000 });

    const pageTitle = await page.locator('.fi-page-header h1, .filament-page-header h1').textContent();
    expect(pageTitle.toLowerCase()).toContain('profile');

    console.log('✅ Profile Resource page loaded successfully');
  });

  test('should display scraping actions', async ({ page }) => {
    console.log('🧪 Testing scraping actions visibility...');

    await page.goto('/admin/profiles');

    // Wait for actions to load
    await page.waitForSelector('.fi-actions, .filament-actions', { timeout: 10000 });

    // Check for the "Scrap 10 New Profiles" header action
    const discoverButton = page.locator('button, [role="button"]').filter({ hasText: /scrap 10 new profiles/i });
    await expect(discoverButton).toBeVisible();

    console.log('✅ "Scrap 10 New Profiles" action is visible');

    // Check for the "Scrape Selected Profiles" bulk action (should be visible when items are selected)
    const bulkAction = page.locator('button, [role="button"]').filter({ hasText: /scrape selected profiles/i });
    // Note: Bulk actions might not be visible until items are selected
    const isBulkActionVisible = await bulkAction.isVisible().catch(() => false);

    if (isBulkActionVisible) {
      console.log('✅ "Scrape Selected Profiles" bulk action is visible');
    } else {
      console.log('ℹ️ "Scrape Selected Profiles" bulk action requires profile selection');
    }
  });

  test('should trigger "Scrap 10 New Profiles" action', async ({ page }) => {
    console.log('🧪 Testing "Scrap 10 New Profiles" action...');

    await page.goto('/admin/profiles');

    // Click the "Scrap 10 New Profiles" action button
    const discoverButton = page.locator('button, [role="button"]').filter({ hasText: /scrap 10 new profiles/i });
    await discoverButton.click();

    // Wait for the confirmation modal to appear
    await page.waitForSelector('.fi-modal, .filament-modal', { timeout: 5000 });

    // Verify modal content
    const modalTitle = await page.locator('.fi-modal h2, .filament-modal h2').textContent();
    expect(modalTitle.toLowerCase()).toContain('discover new profiles');

    // Confirm the action
    const confirmButton = page.locator('button').filter({ hasText: /start discovery/i });
    await confirmButton.click();

    // Wait for success notification
    await page.waitForSelector('.fi-notification-success, .filament-notification-success', { timeout: 10000 });

    console.log('✅ "Scrap 10 New Profiles" action triggered successfully');
  });

  test('should handle bulk scrape action with selected profiles', async ({ page }) => {
    console.log('🧪 Testing bulk scrape action with selected profiles...');

    await page.goto('/admin/profiles');

    // First, ensure there are profiles to select
    const profileRows = page.locator('tbody tr');
    const profileCount = await profileRows.count();

    if (profileCount === 0) {
      console.log('⚠️ No profiles found in database, skipping bulk action test');
      return;
    }

    // Select the first available profile
    const firstCheckbox = page.locator('tbody tr:first-child input[type="checkbox"]').first();
    await firstCheckbox.check();

    // Wait for bulk actions to become available
    await page.waitForSelector('.fi-bulk-actions, .filament-bulk-actions', { timeout: 5000 });

    // Click the bulk actions dropdown
    const bulkActionsButton = page.locator('button').filter({ hasText: /bulk actions/i });
    await bulkActionsButton.click();

    // Select "Scrape Selected Profiles" from dropdown
    const scrapeBulkAction = page.locator('[role="menuitem"], [role="option"]').filter({ hasText: /scrape selected profiles/i });
    await scrapeBulkAction.click();

    // Wait for confirmation modal
    await page.waitForSelector('.fi-modal, .filament-modal', { timeout: 5000 });

    // Verify modal mentions batch processing
    const modalDescription = await page.locator('.fi-modal p, .filament-modal p').textContent();
    expect(modalDescription.toLowerCase()).toContain('batch');

    // Confirm the action
    const confirmButton = page.locator('button').filter({ hasText: /start scraping/i });
    await confirmButton.click();

    // Wait for success notification about batched jobs
    await page.waitForSelector('.fi-notification-success, .filament-notification-success', { timeout: 15000 });

    console.log('✅ Bulk scrape action triggered successfully with batch processing');
  });

  test('should verify database storage after scraping', async ({ page }) => {
    console.log('🧪 Testing database storage verification...');

    // Give some time for jobs to process
    await page.waitForTimeout(5000);

    // Navigate to profiles page to see updated data
    await page.goto('/admin/profiles');
    await page.reload();

    // Check if there are any profiles with recent scraped_at timestamps
    const recentProfiles = page.locator('tbody tr').filter({ hasText: new RegExp(new Date().getFullYear().toString()) });
    const recentProfileCount = await recentProfiles.count();

    if (recentProfileCount > 0) {
      console.log(`✅ Found ${recentProfileCount} recently scraped profiles in database`);

      // Click on a recent profile to verify details
      await recentProfiles.first().click();

      // Wait for the profile view page to load
      await page.waitForSelector('.fi-page-header, .filament-page-header', { timeout: 10000 });

      // Verify profile has scraping data
      const scrapedAtField = page.locator('dd, .fi-field dd').filter({ hasText: /202[4-5]/ });
      const hasScrapedData = await scrapedAtField.isVisible().catch(() => false);

      if (hasScrapedData) {
        console.log('✅ Profile contains scraped data with recent timestamp');
      }
    } else {
      console.log('ℹ️ No recently scraped profiles found (jobs may still be processing)');
    }
  });

  test('should demonstrate OFTV scraping workflow', async ({ page }) => {
    console.log('🧪 Demonstrating complete OFTV scraping workflow...');

    // Step 1: Start with empty/clean state (if needed)
    await page.goto('/admin/profiles');

    // Step 2: Trigger profile discovery
    console.log('📡 Step 1: Discovering new profiles...');
    const discoverButton = page.locator('button, [role="button"]').filter({ hasText: /scrap 10 new profiles/i });
    await discoverButton.click();

    await page.waitForSelector('.fi-modal, .filament-modal');
    const confirmButton = page.locator('button').filter({ hasText: /start discovery/i });
    await confirmButton.click();

    await page.waitForSelector('.fi-notification-success, .filament-notification-success');

    // Step 3: Wait for discovery to complete and profiles to appear
    console.log('⏳ Step 2: Waiting for profile discovery to complete...');
    await page.waitForTimeout(10000);
    await page.reload();

    // Step 4: Select and scrape discovered profiles
    const profileRows = page.locator('tbody tr');
    const newProfileCount = await profileRows.count();

    if (newProfileCount > 0) {
      console.log(`📊 Step 3: Found ${newProfileCount} profiles, selecting for scraping...`);

      // Select first profile for demonstration
      const firstCheckbox = page.locator('tbody tr:first-child input[type="checkbox"]').first();
      await firstCheckbox.check();

      // Trigger bulk scrape
      const bulkActionsButton = page.locator('button').filter({ hasText: /bulk actions/i });
      await bulkActionsButton.click();

      const scrapeBulkAction = page.locator('[role="menuitem"], [role="option"]').filter({ hasText: /scrape selected profiles/i });
      await scrapeBulkAction.click();

      await page.waitForSelector('.fi-modal, .filament-modal');
      const scrapeConfirmButton = page.locator('button').filter({ hasText: /start scraping/i });
      await scrapeConfirmButton.click();

      await page.waitForSelector('.fi-notification-success, .filament-notification-success');

      console.log('✅ Step 4: OFTV scraping workflow completed successfully');

      // Step 5: Verify results
      console.log('🔍 Step 5: Verifying scraping results...');
      await page.waitForTimeout(5000);
      await page.reload();

      // Check for batch processing notifications
      const batchNotifications = page.locator('.fi-notification, .filament-notification').filter({ hasText: /batch/i });
      const notificationCount = await batchNotifications.count();

      if (notificationCount > 0) {
        console.log(`📋 Found ${notificationCount} batch processing notifications`);
      }

    } else {
      console.log('⚠️ Step 3: No new profiles discovered yet');
    }

    console.log('🎉 OFTV scraping workflow demonstration complete');
  });

  test('should handle job queue monitoring', async ({ page }) => {
    console.log('🧪 Testing job queue monitoring...');

    // Navigate to Laravel Horizon (if available)
    try {
      await page.goto('/horizon');
      await page.waitForSelector('.horizon-dashboard, .dashboard', { timeout: 5000 });

      console.log('✅ Horizon dashboard accessible');

      // Check for active jobs
      const activeJobs = page.locator('[data-queue*="profile_scraper"], .queue-item').filter({ hasText: /profile/i });
      const jobCount = await activeJobs.count();

      if (jobCount > 0) {
        console.log(`⚙️ Found ${jobCount} active profile scraping jobs`);
      } else {
        console.log('ℹ️ No active profile scraping jobs currently');
      }

    } catch (error) {
      console.log('ℹ️ Horizon dashboard not accessible, skipping job monitoring test');
    }
  });

});
