# OFTV Scraping Test Suite

This test suite demonstrates the OFTV (OnlyFans TV) scraping functionality implemented through Filament actions.

## Overview

The test suite includes comprehensive demonstrations of:

1. **Profile Discovery**: Scraping new profiles from OFTV
2. **Batch Processing**: Processing profiles in chunks of 10
3. **Job Queue Management**: Using Laravel Horizon for background processing
4. **Database Storage**: Verifying scraped data is properly stored
5. **User Interface**: Testing Filament admin panel actions

## Test Files

### `profile-resource-actions.spec.js`
Full Playwright test suite that covers:
- Profile Resource page loading
- Action visibility and functionality
- Bulk action processing
- Database verification
- Complete OFTV scraping workflow

### `demo-oftv-scraping.js`
Interactive demonstration script that:
- Guides through manual testing
- Shows UI interactions
- Demonstrates job queuing
- Verifies system components

### `global-setup.js`
Authentication setup for Playwright tests.

## Prerequisites

1. **Laravel Application Running**:
   ```bash
   cd /home/gerar/code/onlyfansapi/Laravel
   php artisan serve
   ```

2. **Filament Admin User**:
   - Create an admin user in your Laravel application
   - Note the email and password for testing

3. **Laravel Horizon** (Optional but recommended):
   ```bash
   php artisan horizon
   ```

4. **Database**: Ensure your database is set up and migrations are run

## Running the Tests

### Option 1: Interactive Demo (Recommended for First Time)

```bash
cd /home/gerar/code/onlyfansapi/Laravel
node tests/playwright/demo-oftv-scraping.js
```

This will:
- Open a browser window
- Guide you through manual login
- Demonstrate all scraping actions
- Show real-time feedback

### Option 2: Automated Playwright Tests

1. **Install Playwright Browsers**:
   ```bash
   cd /home/gerar/code/onlyfansapi/Laravel
   npx playwright install
   ```

2. **Update Authentication**:
   Edit `tests/playwright/global-setup.js` with your admin credentials:
   ```javascript
   await page.fill('input[name="email"]', 'your-admin@example.com');
   await page.fill('input[name="password"]', 'your-admin-password');
   ```

3. **Run Tests**:
   ```bash
   npm run test:playwright:profile-actions
   ```

## What the Tests Demonstrate

### 1. Profile Discovery Action
- Triggers `DiscoverNewProfilesJob`
- Searches OFTV for new profiles
- Queues job to `profile_scraper` queue
- Shows real-time notifications

### 2. Bulk Scraping Action
- Selects profiles from the table
- Splits selection into chunks of 10
- Creates `ScrapeProfilesJob` for each chunk
- Uses Laravel's batch processing
- Provides progress notifications

### 3. Database Integration
- Verifies profiles are stored correctly
- Checks `scraped_at` timestamps
- Validates profile data fields

### 4. Queue Management
- Monitors Horizon dashboard
- Tracks active jobs
- Shows batch processing status

## Expected Results

When tests pass, you should see:

1. **UI Interactions**:
   - Action buttons are visible and clickable
   - Confirmation modals appear correctly
   - Success notifications display

2. **Job Processing**:
   - Jobs appear in Horizon dashboard
   - Batch processing notifications
   - Progress updates

3. **Database Updates**:
   - New profiles added to database
   - `scraped_at` timestamps updated
   - Profile data populated

## Troubleshooting

### Common Issues

1. **Login Fails**:
   - Verify admin user credentials
   - Check if Laravel app is running on correct port
   - Ensure Filament is properly installed

2. **Actions Not Visible**:
   - Check user permissions
   - Verify Filament resources are registered
   - Ensure actions are properly defined

3. **Jobs Not Processing**:
   - Start Laravel Horizon: `php artisan horizon`
   - Check queue configuration
   - Verify database connections

4. **Database Empty**:
   - Run migrations: `php artisan migrate`
   - Seed test data if needed
   - Check OFTV connectivity

### Debug Mode

Run with debug output:
```bash
DEBUG=true npm run test:playwright:profile-actions
```

## Integration with Existing Tests

These tests complement the existing OFTV extraction tests in `tests/TestTools/`:

- `test-oftv-extraction.php`: Low-level OFTV scraping verification
- `profile-resource-actions.spec.js`: High-level UI workflow testing
- `demo-oftv-scraping.js`: Interactive demonstration

## Architecture Overview

```
┌─────────────────┐    ┌──────────────────┐    ┌─────────────────┐
│   Filament UI   │───▶│  Laravel Jobs    │───▶│   Playwright    │
│                 │    │                  │    │   Browser       │
│ • Profile       │    │ • DiscoverNew    │    │                 │
│   Resource      │    │   ProfilesJob    │    │ • Actions       │
│                 │    │                  │    │ • Navigation    │
│ • Actions       │    │ • ScrapeProfiles │    │ • Verification  │
│ • Bulk Actions  │    │   Job            │    │                 │
└─────────────────┘    └──────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌──────────────────┐    ┌─────────────────┐
│   Database      │    │   Horizon Queue  │    │   Test Results  │
│                 │    │                  │    │                 │
│ • Profile       │    │ • Batch Jobs     │    │ • Screenshots   │
│   Storage       │    │ • Progress       │    │ • Videos        │
│                 │    │ • Notifications  │    │ • Reports       │
└─────────────────┘    └──────────────────┘    └─────────────────┘
```

This test suite provides end-to-end validation of the OFTV scraping system, ensuring reliability and proper integration between all components.
