const { test, expect } = require('@playwright/test');
const sqlite3 = require('sqlite3').verbose();
const path = require('path');

/**
 * Database Validation Tests
 *
 * Tests that validate database state changes during Profile Resource actions
 */

test.describe('Database State Validation', () => {
  let db;

  test.beforeAll(() => {
    // Connect to the SQLite database
    const dbPath = path.join(process.cwd(), 'database', 'database.sqlite');
    db = new sqlite3.Database(dbPath);
  });

  test.afterAll(() => {
    if (db) {
      db.close();
    }
  });

  test('🗄️ Job Creation in Database', async ({ page }) => {
    console.log('🔍 Testing job creation in database...');

    // Clear existing jobs for clean test
    await clearJobsTable();

    // Trigger an action
    await page.goto('/admin/profiles');
    await page.waitForLoadState('networkidle');

    const discoverButton = page.locator('button').filter({ hasText: 'Scrap 10 New Profiles' });
    await discoverButton.click();
    await page.locator('button').filter({ hasText: 'Start Discovery' }).click();

    // Wait for job to be created
    await page.waitForTimeout(2000);

    // Query database for jobs
    const jobs = await queryJobs();
    expect(jobs.length).toBeGreaterThan(0);

    // Verify job structure
    const job = jobs[0];
    expect(job.queue).toBe('profile_scraper');
    expect(job.payload).toContain('DiscoverNewProfilesJob');

    console.log('✅ Job found in database with correct structure');
  });

  test('📊 Profile Data Updates', async ({ page }) => {
    console.log('🔍 Testing profile data updates...');

    // Create a test profile
    await page.goto('/admin/profiles/create');
    await page.waitForLoadState('networkidle');

    const testUsername = `test-db-${Date.now()}`;
    await page.locator('input[name="username"]').fill(testUsername);
    await page.locator('input[name="name"]').fill('Test DB Profile');
    await page.locator('button[type="submit"]').click();

    await page.waitForURL('**/admin/profiles');

    // Verify profile was created
    const profilesBefore = await queryProfiles();
    const createdProfile = profilesBefore.find(p => p.username === testUsername);
    expect(createdProfile).toBeTruthy();
    expect(createdProfile.scraped_at).toBeNull();

    // Trigger scraping
    await page.goto('/admin/profiles');
    const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });
    await scrapeButton.click();
    await page.locator('button').filter({ hasText: 'Start Scraping' }).click();

    // Wait for job completion
    await expect(page.locator('text=Scraping Completed')).toBeVisible({ timeout: 30000 });

    // Verify profile was updated
    const profilesAfter = await queryProfiles();
    const updatedProfile = profilesAfter.find(p => p.username === testUsername);
    expect(updatedProfile).toBeTruthy();
    expect(updatedProfile.scraped_at).toBeTruthy();

    console.log('✅ Profile data updated after scraping');
  });

  test('🔢 Job Statistics Tracking', async ({ page }) => {
    console.log('🔍 Testing job statistics tracking...');

    await clearJobsTable();

    // Trigger multiple jobs
    await page.goto('/admin/profiles');
    await page.waitForLoadState('networkidle');

    // Job 1: Discover
    const discoverButton = page.locator('button').filter({ hasText: 'Scrap 10 New Profiles' });
    await discoverButton.click();
    await page.locator('button').filter({ hasText: 'Start Discovery' }).click();

    // Job 2: Scrape (if profiles exist)
    const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });
    if (await scrapeButton.isVisible()) {
      await scrapeButton.click();
      await page.locator('button').filter({ hasText: 'Start Scraping' }).click();
    }

    // Wait for jobs to be created
    await page.waitForTimeout(3000);

    // Query job statistics
    const jobStats = await queryJobStatistics();

    expect(jobStats.total_jobs).toBeGreaterThanOrEqual(1);
    expect(jobStats.profile_scraper_jobs).toBe(jobStats.total_jobs);

    console.log(`✅ Job statistics: ${jobStats.total_jobs} total jobs, ${jobStats.profile_scraper_jobs} in profile_scraper queue`);
  });

  test('📋 Batch Processing Records', async ({ page }) => {
    console.log('🔍 Testing batch processing records...');

    // Create multiple profiles
    const profileCount = 3;
    for (let i = 0; i < profileCount; i++) {
      await page.goto('/admin/profiles/create');
      await page.waitForLoadState('networkidle');

      await page.locator('input[name="username"]').fill(`batch-test-${i}-${Date.now()}`);
      await page.locator('input[name="name"]').fill(`Batch Test Profile ${i}`);
      await page.locator('button[type="submit"]').click();
      await page.waitForURL('**/admin/profiles');
    }

    // Trigger batch scraping
    await page.goto('/admin/profiles');
    const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });
    await scrapeButton.click();
    await page.locator('button').filter({ hasText: 'Start Scraping' }).click();

    // Wait for completion
    await expect(page.locator('text=Scraping Completed')).toBeVisible({ timeout: 60000 });

    // Verify all profiles were updated
    const profiles = await queryProfiles();
    const batchProfiles = profiles.filter(p => p.username.includes('batch-test-'));

    expect(batchProfiles.length).toBe(profileCount);

    // Check that all have scraped_at timestamps
    const scrapedCount = batchProfiles.filter(p => p.scraped_at !== null).length;
    expect(scrapedCount).toBe(profileCount);

    console.log(`✅ Batch processing: ${scrapedCount}/${profileCount} profiles updated`);
  });

  test('⚠️ Failed Job Handling', async ({ page }) => {
    console.log('🔍 Testing failed job handling...');

    await clearFailedJobsTable();

    // Trigger a job that might fail
    await page.goto('/admin/profiles');
    const discoverButton = page.locator('button').filter({ hasText: 'Scrap 10 New Profiles' });
    await discoverButton.click();
    await page.locator('button').filter({ hasText: 'Start Discovery' }).click();

    // Wait for potential failure
    await page.waitForTimeout(10000);

    // Check for failed jobs in database
    const failedJobs = await queryFailedJobs();

    // Either no failed jobs (success) or proper failed job records
    if (failedJobs.length > 0) {
      const failedJob = failedJobs[0];
      expect(failedJob.queue).toBe('profile_scraper');
      expect(failedJob.exception).toBeTruthy();
      console.log('✅ Failed job properly recorded in database');
    } else {
      console.log('✅ No failed jobs - job processing successful');
    }
  });

  test('📈 Performance Metrics', async ({ page }) => {
    console.log('🔍 Testing performance metrics...');

    const startTime = Date.now();

    // Create and process profiles
    await page.goto('/admin/profiles/create');
    await page.waitForLoadState('networkidle');

    const perfUsername = `perf-test-${Date.now()}`;
    await page.locator('input[name="username"]').fill(perfUsername);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/admin/profiles');

    // Trigger scraping
    await page.goto('/admin/profiles');
    const scrapeButton = page.locator('button').filter({ hasText: 'Scrape All Profiles' });
    await scrapeButton.click();
    await page.locator('button').filter({ hasText: 'Start Scraping' }).click();

    // Wait for completion
    await expect(page.locator('text=Scraping Completed')).toBeVisible({ timeout: 45000 });

    const endTime = Date.now();
    const duration = (endTime - startTime) / 1000;

    // Verify reasonable performance
    expect(duration).toBeLessThan(45); // Should complete within 45 seconds

    console.log(`✅ Performance test completed in ${duration} seconds`);
  });
});

/**
 * Database Helper Functions
 */

function clearJobsTable() {
  return new Promise((resolve, reject) => {
    db.run('DELETE FROM jobs', (err) => {
      if (err) reject(err);
      else resolve();
    });
  });
}

function clearFailedJobsTable() {
  return new Promise((resolve, reject) => {
    db.run('DELETE FROM failed_jobs', (err) => {
      if (err) reject(err);
      else resolve();
    });
  });
}

function queryJobs() {
  return new Promise((resolve, reject) => {
    db.all('SELECT * FROM jobs ORDER BY created_at DESC', (err, rows) => {
      if (err) reject(err);
      else resolve(rows);
    });
  });
}

function queryProfiles() {
  return new Promise((resolve, reject) => {
    db.all('SELECT * FROM profiles ORDER BY created_at DESC', (err, rows) => {
      if (err) reject(err);
      else resolve(rows);
    });
  });
}

function queryJobStatistics() {
  return new Promise((resolve, reject) => {
    const query = `
      SELECT
        COUNT(*) as total_jobs,
        SUM(CASE WHEN queue = 'profile_scraper' THEN 1 ELSE 0 END) as profile_scraper_jobs
      FROM jobs
    `;
    db.get(query, (err, row) => {
      if (err) reject(err);
      else resolve(row);
    });
  });
}

function queryFailedJobs() {
  return new Promise((resolve, reject) => {
    db.all('SELECT * FROM failed_jobs ORDER BY failed_at DESC', (err, rows) => {
      if (err) reject(err);
      else resolve(rows);
    });
  });
}
