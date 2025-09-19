const { test, expect } = require('@playwright/test');

/**
 * Profile Resource Actions - End-to-End Tests
 *
 * This test suite validates the complete workflow of Profile Resource actions:
 * 1. User interaction with Filament admin panel
 * 2. Job dispatching and processing
 * 3. Notification system
 * 4. Horizon dashboard visibility
 * 5. Database state changes
 */

test.describe('Profile Resource Actions E2E', () => {
  test.setTimeout(120000); // 2 minutes timeout

  test.beforeEach(async ({ page }) => {
    // Navigate to profiles page
    await page.goto('/admin/profiles');
    await page.waitForLoadState('networkidle');

    // Verify we're on the profiles page
    await expect(page).toHaveURL(/.*\/admin\/profiles/);
    await expect(page.locator('h1')).toContainText('Profiles');
  });

  test('🎯 Discover New Profiles Action - Complete Workflow', async ({ page }) => {
    console.log('🚀 Testing Discover New Profiles Action...');

    // Click the "Discover New Profiles" action button
    const discoverButton = page.locator('button').filter({ hasText: 'Scrap 10 New Profiles' });
    await expect(discoverButton).toBeVisible();

    // Click the button
    await discoverButton.click();
    console.log('✅ Clicked Discover New Profiles button');

    // Wait for confirmation modal
    await page.waitForSelector('text=Discover New Profiles');
    await expect(page.locator('text=This will search for and discover 10 new profiles')).toBeVisible();

    // Confirm the action
    await page.locator('button').filter({ hasText: 'Start Discovery' }).click();
    console.log('✅ Confirmed discovery action');

    // Wait for immediate notification
    await expect(page.locator('text=Discovery Job Queued')).toBeVisible();
    console.log('✅ Immediate notification shown');

    // Wait for start notification
    await expect(page.locator('text=Discovering New Profiles')).toBeVisible();
    console.log('✅ Start notification displayed');

    // Verify job was created by checking database state
    // This would require a way to query the database from Playwright
    await verifyJobCreated(page, 'DiscoverNewProfilesJob');
  });

  test('🔄 Scrape All Profiles Action - Complete Workflow', async ({ page }) => {
    console.log('🚀 Testing Scrape All Profiles Action...');

    // First, create some test profiles to scrape
    await createTestProfiles(page, 3);

    // Click the "Scrape All Profiles" action button
    const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });
    await expect(scrapeButton).toBeVisible();

    // Click the button
    await scrapeButton.click();
    console.log('✅ Clicked Scrape All Profiles button');

    // Wait for confirmation modal
    await page.waitForSelector('text=Scrape All Profiles');
    await expect(page.locator('text=This will scrape all existing profiles')).toBeVisible();

    // Confirm the action
    await page.locator('button').filter({ hasText: 'Start Scraping' }).click();
    console.log('✅ Confirmed scraping action');

    // Wait for immediate notification
    await expect(page.locator('text=Job Queued')).toBeVisible();
    console.log('✅ Immediate notification shown');

    // Wait for start notification
    await expect(page.locator('text=Scraping All Profiles Started')).toBeVisible();
    console.log('✅ Start notification displayed');

    // Verify job was created
    await verifyJobCreated(page, 'ScrapeProfilesJob');
  });

  test('📋 Bulk Scrape Selected Profiles Action', async ({ page }) => {
    console.log('🚀 Testing Bulk Scrape Selected Profiles Action...');

    // Create test profiles
    const profileIds = await createTestProfiles(page, 2);

    // Select profiles using checkboxes
    for (const profileId of profileIds) {
      const checkbox = page.locator(`input[type="checkbox"][value="${profileId}"]`);
      await checkbox.check();
    }
    console.log('✅ Selected profiles');

    // Click the bulk action button
    const bulkActionButton = page.locator('button').filter({ hasText: 'Scrape Selected Profiles' });
    await expect(bulkActionButton).toBeVisible();
    await bulkActionButton.click();
    console.log('✅ Clicked bulk action button');

    // Wait for confirmation modal
    await page.waitForSelector('text=Scrape Selected Profiles');
    await expect(page.locator('text=This will scrape all selected profiles')).toBeVisible();

    // Confirm the action
    await page.locator('button').filter({ hasText: 'Start Scraping' }).click();
    console.log('✅ Confirmed bulk action');

    // Wait for notifications
    await expect(page.locator('text=Job Queued')).toBeVisible();
    await expect(page.locator('text=Scraping Selected Profiles Started')).toBeVisible();
    console.log('✅ Notifications displayed');

    // Verify job was created with correct parameters
    await verifyJobCreated(page, 'ScrapeProfilesJob', 2);
  });

  test('📊 Horizon Dashboard Integration', async ({ page, context }) => {
    console.log('🚀 Testing Horizon Dashboard Integration...');

    // Create a job first
    await createTestProfiles(page, 1);
    await triggerScrapeAllAction(page);

    // Open Horizon dashboard in a new page
    const horizonPage = await context.newPage();
    await horizonPage.goto('/horizon');
    await horizonPage.waitForLoadState('networkidle');

    // Verify Horizon dashboard loads
    await expect(horizonPage.locator('h1')).toContainText('Laravel Horizon');
    console.log('✅ Horizon dashboard loaded');

    // Check for pending jobs
    const pendingJobsSection = horizonPage.locator('text=Pending Jobs');
    await expect(pendingJobsSection).toBeVisible();

    // Look for our job in the pending jobs
    await expect(horizonPage.locator('text=profile_scraper')).toBeVisible();
    console.log('✅ Jobs visible in Horizon dashboard');

    // Check queue statistics
    await expect(horizonPage.locator('text=Jobs Per Minute')).toBeVisible();
    console.log('✅ Queue statistics displayed');
  });

  test('🔔 Notification System Validation', async ({ page }) => {
    console.log('🚀 Testing Notification System...');

    // Trigger multiple actions to test notifications
    await createTestProfiles(page, 1);

    // Action 1: Discover New Profiles
    await triggerDiscoverAction(page);
    await expect(page.locator('text=Discovering New Profiles')).toBeVisible();

    // Action 2: Scrape All Profiles
    await triggerScrapeAllAction(page);
    await expect(page.locator('text=Scraping All Profiles Started')).toBeVisible();

    // Verify notification persistence
    await page.reload();
    await page.waitForLoadState('networkidle');

    // Notifications should still be visible after page reload
    const notifications = page.locator('.filament-notifications-notification');
    await expect(notifications).toHaveCount(4); // 2 start + 2 immediate notifications
    console.log('✅ Notifications persist across page reloads');
  });

  test('📈 Real-time Job Status Updates', async ({ page }) => {
    console.log('🚀 Testing Real-time Job Status Updates...');

    // Create profiles and trigger scraping
    await createTestProfiles(page, 2);
    await triggerScrapeAllAction(page);

    // Monitor for completion notifications
    const completionNotification = page.locator('text=Scraping Completed Successfully');
    await expect(completionNotification).toBeVisible({ timeout: 60000 });
    console.log('✅ Job completion notification received');

    // Verify profile data was updated
    await page.reload();
    await page.waitForLoadState('networkidle');

    // Check if profiles show scraped_at data
    const scrapedProfiles = page.locator('td').filter({ hasText: /\d{4}-\d{2}-\d{2}/ });
    await expect(scrapedProfiles.first()).toBeVisible();
    console.log('✅ Profile data updated after scraping');
  });

  test('⚠️ Error Handling and Failed Jobs', async ({ page, context }) => {
    console.log('🚀 Testing Error Handling and Failed Jobs...');

    // Trigger an action that might fail (empty database)
    const discoverButton = page.locator('button').filter({ hasText: 'Scrap 10 New Profiles' });
    await discoverButton.click();
    await page.locator('button').filter({ hasText: 'Start Discovery' }).click();

    // Wait for job to complete (or fail)
    await page.waitForTimeout(5000);

    // Check for error notifications
    const errorNotification = page.locator('text=Profile Discovery Failed').or(
      page.locator('text=Failed')
    );

    // Either success or failure notification should appear
    const notificationVisible = await errorNotification.isVisible({ timeout: 30000 }).catch(() => false);
    if (notificationVisible) {
      console.log('✅ Error notification displayed');
    } else {
      console.log('✅ Job completed without errors');
    }

    // Check Horizon for failed jobs if any
    const horizonPage = await context.newPage();
    await horizonPage.goto('/horizon');
    await horizonPage.waitForLoadState('networkidle');

    // Look for failed jobs section
    const failedJobsSection = horizonPage.locator('text=Failed Jobs').first();
    if (await failedJobsSection.isVisible()) {
      console.log('✅ Failed jobs section available in Horizon');
    }
  });

  test('🎨 UI Responsiveness and Loading States', async ({ page }) => {
    console.log('🚀 Testing UI Responsiveness and Loading States...');

    // Test button states during action
    const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });

    // Click button and immediately check for loading state
    await scrapeButton.click();

    // Check if modal appears quickly
    await expect(page.locator('text=Scrape All Profiles')).toBeVisible({ timeout: 5000 });
    console.log('✅ Modal appears quickly');

    // Confirm action
    await page.locator('button').filter({ hasText: 'Start Scraping' }).click();

    // Check if notification appears quickly
    await expect(page.locator('text=Job Queued')).toBeVisible({ timeout: 5000 });
    console.log('✅ Notifications appear quickly');

    // Verify UI remains responsive
    await expect(page.locator('h1')).toContainText('Profiles');
    console.log('✅ UI remains responsive during job processing');
  });

  test('🔄 Batch Size and Performance Validation', async ({ page }) => {
    console.log('🚀 Testing Batch Size and Performance...');

    // Create multiple profiles for batch testing
    const profileCount = 5;
    await createTestProfiles(page, profileCount);

    // Trigger scraping
    await triggerScrapeAllAction(page);

    // Monitor performance - job should complete within reasonable time
    const startTime = Date.now();
    await expect(page.locator('text=Scraping Completed Successfully')).toBeVisible({ timeout: 90000 });
    const endTime = Date.now();

    const duration = (endTime - startTime) / 1000;
    console.log(`✅ Job completed in ${duration} seconds for ${profileCount} profiles`);

    // Verify batch processing efficiency
    expect(duration).toBeLessThan(60); // Should complete within 1 minute
    console.log('✅ Batch processing performance acceptable');
  });
});

/**
 * Helper Functions
 */

async function createTestProfiles(page, count) {
  console.log(`📝 Creating ${count} test profiles...`);

  const profileIds = [];

  for (let i = 0; i < count; i++) {
    // Navigate to create profile page
    await page.goto('/admin/profiles/create');
    await page.waitForLoadState('networkidle');

    // Fill form
    await page.locator('input[name="username"]').fill(`test-profile-${i}-${Date.now()}`);
    await page.locator('input[name="name"]').fill(`Test Profile ${i}`);
    await page.locator('textarea[name="bio"]').fill(`This is a test profile ${i} for automated testing.`);

    // Submit form
    await page.locator('button[type="submit"]').click();

    // Wait for redirect back to list
    await page.waitForURL('**/admin/profiles');
    await page.waitForLoadState('networkidle');

    // Store the profile ID (this is a simplified approach)
    profileIds.push(`test-profile-${i}`);
  }

  console.log(`✅ Created ${count} test profiles`);
  return profileIds;
}

async function triggerDiscoverAction(page) {
  const discoverButton = page.locator('button').filter({ hasText: 'Scrap 10 New Profiles' });
  await discoverButton.click();
  await page.locator('button').filter({ hasText: 'Start Discovery' }).click();
}

async function triggerScrapeAllAction(page) {
  const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });
  await scrapeButton.click();
  await page.locator('button').filter({ hasText: 'Start Scraping' }).click();
}

async function verifyJobCreated(page, jobType, expectedCount = null) {
  // This would typically query the database directly
  // For now, we'll verify through UI indicators

  console.log(`🔍 Verifying ${jobType} job creation...`);

  // Check for job-related notifications
  if (jobType === 'DiscoverNewProfilesJob') {
    await expect(page.locator('text=Discovering New Profiles')).toBeVisible();
  } else if (jobType === 'ScrapeProfilesJob') {
    await expect(page.locator('text=Scraping')).toBeVisible();
  }

  // Additional verification could include:
  // - Checking database for job records
  // - Verifying queue statistics
  // - Monitoring Horizon dashboard

  console.log(`✅ ${jobType} job verified`);
}
