const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

/**
 * Verification script to check OFTV scraping system setup
 */
async function verifyOFTVSetup() {
  console.log('🔍 OFTV SCRAPING SYSTEM VERIFICATION');
  console.log('=====================================\n');

  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();

  let checks = {
    laravelRunning: false,
    filamentAccessible: false,
    profileResourceExists: false,
    actionsVisible: false,
    databaseConnected: false,
    horizonAccessible: false
  };

  try {
    // Check 1: Laravel application running
    console.log('1️⃣ Checking Laravel application...');
    try {
      await page.goto('http://localhost:8000', { timeout: 5000 });
      const title = await page.title();
      if (title && title.length > 0) {
        checks.laravelRunning = true;
        console.log('   ✅ Laravel application is running');
      }
    } catch (error) {
      console.log('   ❌ Laravel application not accessible');
      console.log('   ℹ️ Make sure to run: php artisan serve');
    }

    // Check 2: Filament admin accessible
    console.log('\n2️⃣ Checking Filament admin panel...');
    try {
      await page.goto('http://localhost:8000/admin/login', { timeout: 5000 });
      const hasLoginForm = await page.locator('input[name="email"], input[type="email"]').isVisible();
      if (hasLoginForm) {
        checks.filamentAccessible = true;
        console.log('   ✅ Filament admin panel accessible');
      }
    } catch (error) {
      console.log('   ❌ Filament admin panel not accessible');
    }

    // Check 3: Profile Resource exists (requires login, so we'll check URL structure)
    console.log('\n3️⃣ Checking Profile Resource...');
    // This would require authentication, so we'll note it for manual verification
    console.log('   ℹ️ Profile Resource check requires authentication');
    console.log('   🔗 Expected URL: http://localhost:8000/admin/profiles');

    // Check 4: Horizon dashboard
    console.log('\n4️⃣ Checking Laravel Horizon...');
    try {
      await page.goto('http://localhost:8000/horizon', { timeout: 5000 });
      const hasHorizon = await page.locator('.horizon-dashboard, .dashboard').isVisible();
      if (hasHorizon) {
        checks.horizonAccessible = true;
        console.log('   ✅ Laravel Horizon dashboard accessible');
      } else {
        console.log('   ⚠️ Laravel Horizon dashboard loaded but may need authentication');
      }
    } catch (error) {
      console.log('   ❌ Laravel Horizon not accessible');
      console.log('   ℹ️ Make sure to run: php artisan horizon');
    }

    // Check 5: Database connectivity (via Laravel)
    console.log('\n5️⃣ Checking database connectivity...');
    // This would require Laravel's database check, so we'll provide guidance
    console.log('   ℹ️ Database check via Laravel command:');
    console.log('   🔗 Run: php artisan tinker --execute="DB::connection()->getPdo(); echo \'Database connected\';"');

    // Check 6: Queue configuration
    console.log('\n6️⃣ Checking queue configuration...');
    console.log('   ℹ️ Queue configuration in config/queue.php:');
    console.log('   🔗 Check: profile_scraper queue configuration');

    // Check 7: Required files exist
    console.log('\n7️⃣ Checking required files...');
    const requiredFiles = [
      'app/Modules/Frontend/Filament/Resources/ProfileResource.php',
      'app/Jobs/DiscoverNewProfilesJob.php',
      'app/Jobs/ScrapeProfilesJob.php',
      'tailwind.config.js',
      'postcss.config.js'
    ];

    let filesExist = true;
    for (const file of requiredFiles) {
      const filePath = path.join(process.cwd(), file);
      if (fs.existsSync(filePath)) {
        console.log(`   ✅ ${file} exists`);
      } else {
        console.log(`   ❌ ${file} missing`);
        filesExist = false;
      }
    }

    // Summary
    console.log('\n📊 VERIFICATION SUMMARY');
    console.log('=======================');
    console.log(`Laravel Running: ${checks.laravelRunning ? '✅' : '❌'}`);
    console.log(`Filament Accessible: ${checks.filamentAccessible ? '✅' : '❌'}`);
    console.log(`Horizon Accessible: ${checks.horizonAccessible ? '✅' : '❌'}`);
    console.log(`Required Files: ${filesExist ? '✅' : '❌'}`);

    const allChecks = Object.values(checks).filter(Boolean).length;
    const totalChecks = Object.keys(checks).length;

    console.log(`\n🎯 Overall Status: ${allChecks}/${totalChecks} checks passed`);

    if (allChecks === totalChecks) {
      console.log('\n🎉 System is ready for OFTV scraping!');
      console.log('🚀 Run the demo: node tests/playwright/demo-oftv-scraping.js');
      console.log('🧪 Run tests: npm run test:playwright:profile-actions');
    } else {
      console.log('\n⚠️ Some components need attention before running tests');
      console.log('📖 Check the README.md for setup instructions');
    }

  } catch (error) {
    console.error('❌ Verification failed:', error.message);
  } finally {
    await browser.close();
  }
}

// Export for use in other scripts
module.exports = { verifyOFTVSetup };

// Run if called directly
if (require.main === module) {
  verifyOFTVSetup().catch(console.error);
}
