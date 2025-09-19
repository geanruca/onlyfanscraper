const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

/**
 * Demo script to showcase OFTV scraping functionality through Filament actions
 */
async function demonstrateOFTVScraping() {
  console.log('🎬 OFTV SCRAPING DEMONSTRATION');
  console.log('==============================\n');

  const browser = await chromium.launch({
    headless: false, // Set to true for headless mode
    args: [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-dev-shm-usage',
    ]
  });

  const context = await browser.newContext({
    viewport: { width: 1920, height: 1080 },
    userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
  });

  const page = await context.newPage();

  try {
    console.log('🌐 Step 1: Navigating to Filament admin panel...');
    await page.goto('http://localhost:8000/admin/login');

    // Wait for login form
    await page.waitForSelector('input[name="email"], input[type="email"]', { timeout: 10000 });

    console.log('🔐 Step 2: Please log in manually to the Filament admin panel...');
    console.log('   - Email: [your-admin-email]');
    console.log('   - Password: [your-admin-password]');
    console.log('   - Press Enter when logged in...\n');

    // Wait for user to complete login manually
    await page.waitForURL('**/admin**', { timeout: 120000 });

    console.log('✅ Login successful!');

    // Navigate to Profiles page
    console.log('📋 Step 3: Navigating to Profile Resource...');
    await page.goto('http://localhost:8000/admin/profiles');
    await page.waitForSelector('.fi-page-header h1, .filament-page-header h1', { timeout: 10000 });

    const pageTitle = await page.locator('.fi-page-header h1, .filament-page-header h1').textContent();
    console.log(`📄 Current page: ${pageTitle}`);

    // Demonstrate the "Scrap 10 New Profiles" action
    console.log('\n🎯 Step 4: Demonstrating "Scrap 10 New Profiles" action...');

    const discoverButton = page.locator('button, [role="button"]').filter({ hasText: /scrap 10 new profiles/i });

    if (await discoverButton.isVisible()) {
      console.log('✅ "Scrap 10 New Profiles" action found');

      await discoverButton.click();
      console.log('🖱️ Clicked "Scrap 10 New Profiles" button');

      // Wait for modal
      await page.waitForSelector('.fi-modal, .filament-modal', { timeout: 5000 });
      console.log('📋 Confirmation modal appeared');

      // Show modal content
      const modalTitle = await page.locator('.fi-modal h2, .filament-modal h2').textContent();
      const modalDescription = await page.locator('.fi-modal p, .filament-modal p').textContent();

      console.log(`📝 Modal Title: ${modalTitle}`);
      console.log(`📝 Modal Description: ${modalDescription}`);

      console.log('⏳ Action will dispatch DiscoverNewProfilesJob to Horizon queue...');
      console.log('📊 Job will search for new profiles on OFTV and add them to database');

      // Don't actually click confirm to avoid triggering real jobs during demo
      console.log('ℹ️ Skipping confirmation click for demo purposes');

    } else {
      console.log('❌ "Scrap 10 New Profiles" action not found');
    }

    // Demonstrate bulk action
    console.log('\n🎯 Step 5: Demonstrating "Scrape Selected Profiles" bulk action...');

    const profileRows = page.locator('tbody tr');
    const profileCount = await profileRows.count();

    console.log(`📊 Found ${profileCount} profiles in database`);

    if (profileCount > 0) {
      // Select first profile
      const firstCheckbox = page.locator('tbody tr:first-child input[type="checkbox"]').first();
      await firstCheckbox.check();
      console.log('☑️ Selected first profile');

      // Wait for bulk actions
      await page.waitForSelector('.fi-bulk-actions, .filament-bulk-actions', { timeout: 5000 });

      const bulkActionsButton = page.locator('button').filter({ hasText: /bulk actions/i });
      await bulkActionsButton.click();
      console.log('🖱️ Opened bulk actions menu');

      const scrapeBulkAction = page.locator('[role="menuitem"], [role="option"]').filter({ hasText: /scrape selected profiles/i });

      if (await scrapeBulkAction.isVisible()) {
        console.log('✅ "Scrape Selected Profiles" bulk action found');

        await scrapeBulkAction.click();
        console.log('🖱️ Clicked "Scrape Selected Profiles" bulk action');

        // Wait for modal
        await page.waitForSelector('.fi-modal, .filament-modal', { timeout: 5000 });

        const bulkModalTitle = await page.locator('.fi-modal h2, .filament-modal h2').textContent();
        const bulkModalDescription = await page.locator('.fi-modal p, .filament-modal p').textContent();

        console.log(`📝 Bulk Modal Title: ${bulkModalTitle}`);
        console.log(`📝 Bulk Modal Description: ${bulkModalDescription}`);

        console.log('⏳ Bulk action will:');
        console.log('   - Split selected profiles into chunks of 10');
        console.log('   - Create separate ScrapeProfilesJob for each chunk');
        console.log('   - Dispatch all jobs to profile_scraper queue');
        console.log('   - Send notifications for each batch completion');

        console.log('ℹ️ Skipping confirmation click for demo purposes');

      } else {
        console.log('❌ "Scrape Selected Profiles" bulk action not found');
      }

    } else {
      console.log('ℹ️ No profiles available for bulk action demonstration');
    }

    // Show current database state
    console.log('\n📊 Step 6: Current Database State...');

    // Count total profiles
    const totalProfiles = await profileRows.count();
    console.log(`📈 Total profiles in database: ${totalProfiles}`);

    // Check for recently scraped profiles
    const currentYear = new Date().getFullYear();
    const recentProfiles = page.locator('tbody tr').filter({ hasText: new RegExp(currentYear.toString()) });
    const recentCount = await recentProfiles.count();
    console.log(`🆕 Recently scraped profiles (${currentYear}): ${recentCount}`);

    // Show queue status if Horizon is accessible
    console.log('\n⚙️ Step 7: Checking Queue Status...');
    try {
      await page.goto('http://localhost:8000/horizon');
      await page.waitForSelector('.horizon-dashboard, .dashboard', { timeout: 5000 });

      console.log('✅ Horizon dashboard accessible');

      const activeJobs = page.locator('[data-queue*="profile_scraper"], .queue-item').filter({ hasText: /profile/i });
      const jobCount = await activeJobs.count();

      if (jobCount > 0) {
        console.log(`🚀 Active profile scraping jobs: ${jobCount}`);
      } else {
        console.log('ℹ️ No active profile scraping jobs');
      }

    } catch (error) {
      console.log('ℹ️ Horizon dashboard not accessible');
    }

    console.log('\n🎉 DEMONSTRATION COMPLETE!');
    console.log('==============================');
    console.log('✅ Showcased OFTV scraping capabilities:');
    console.log('   • Profile discovery from OFTV');
    console.log('   • Batch processing with chunks of 10');
    console.log('   • Job queuing with Horizon');
    console.log('   • Progress notifications');
    console.log('   • Database storage verification');

  } catch (error) {
    console.error('❌ Demonstration failed:', error.message);
    console.error(error.stack);
  } finally {
    console.log('\n🔚 Closing browser...');
    await browser.close();
  }
}

// Run the demonstration
if (require.main === module) {
  demonstrateOFTVScraping().catch(console.error);
}

module.exports = { demonstrateOFTVScraping };
