<?php

/**
 * Test Profile Data Scraping
 * Tests the scrapeProfilesData method with specific usernames
 */

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 PROFILE DATA SCRAPING TEST\n";
echo "==============================\n\n";

echo "🎯 Testing profile data scraping for first 2 profiles in database\n\n";

// Get the first 2 profiles from database (nitatv and oftv specifically)
$firstTwoProfiles = ['nitatv', 'oftv'];

if (empty($firstTwoProfiles)) {
    echo "❌ No profiles found in database. Please run seeders first.\n";
    exit(1);
}

echo "📋 Selected profiles for detailed scraping:\n";
foreach ($firstTwoProfiles as $i => $username) {
    echo "   " . ($i + 1) . ". @{$username}\n";
}
echo "\n";

echo "🔄 Initializing profile discovery service...\n";

/** @var \App\Modules\Scraper\Services\NewProfileDiscovery $discovery */
$discovery = $app->make(\App\Modules\Scraper\Services\NewProfileDiscovery::class);

echo "🚀 Starting detailed profile data scraping...\n";
echo "⏳ This will visit each profile and collect detailed information...\n\n";

$startTime = time();

try {
    // Scrape detailed data for the first 2 profiles
    $results = $discovery->scrapeProfilesData($firstTwoProfiles);

    $elapsed = time() - $startTime;

    echo "\n✅ Profile data scraping completed!\n";
    echo "⏱️  Total time: {$elapsed} seconds\n";
    echo "📊 Results: " . count($results) . " profiles updated\n\n";

    if (!empty($results)) {
        echo "📋 Detailed profile data collected:\n\n";

        foreach ($results as $i => $profileData) {
            echo "👤 Profile " . ($i + 1) . ": @" . ($profileData['username'] ?? 'unknown') . "\n";
            echo "   📛 Name: " . ($profileData['name'] ?? 'Not found') . "\n";
            echo "   📝 Bio: " . (isset($profileData['bio']) ? substr($profileData['bio'], 0, 100) . (strlen($profileData['bio']) > 100 ? '...' : '') : 'Not found') . "\n";
            echo "   👥 Followers: " . ($profileData['followers'] ?? 0) . "\n";
            echo "   ❤️ Likes: " . ($profileData['likes'] ?? 0) . "\n";
            echo "   📱 Posts: " . ($profileData['posts'] ?? 0) . "\n";
            echo "   ✅ Verified: " . (isset($profileData['verified']) && $profileData['verified'] ? 'Yes' : 'No') . "\n";
            echo "   🔒 Private: " . (isset($profileData['is_private']) && $profileData['is_private'] ? 'Yes' : 'No') . "\n";
            echo "   🌐 Public: " . (isset($profileData['is_public']) && $profileData['is_public'] ? 'Yes' : 'No') . "\n";
            echo "\n";
        }

        // Verify data was saved to database
        echo "💾 Verifying data was saved to database...\n";
        foreach ($firstTwoProfiles as $username) {
            $profile = \App\Models\Profile::where('username', $username)->first();

            if ($profile) {
                echo "✅ @{$username} updated in database:\n";
                echo "   - Name: " . ($profile->name ?? 'null') . "\n";
                echo "   - Followers: " . ($profile->followers ?? 0) . "\n";
                echo "   - Likes: " . ($profile->likes ?? 0) . "\n";
                echo "   - Scraped at: " . ($profile->scraped_at ? $profile->scraped_at->format('Y-m-d H:i:s') : 'null') . "\n";
                echo "   - Method: " . ($profile->method ?? 'null') . "\n";
                echo "\n";
            } else {
                echo "❌ @{$username} not found in database\n";
            }
        }

    } else {
        echo "❌ No profile data was collected\n";
        echo "🔍 Possible reasons:\n";
        echo "   - Profiles may be private or blocked\n";
        echo "   - Cloudflare protection active\n";
        echo "   - Network connectivity issues\n";
        echo "   - Invalid session cookie\n\n";
    }

} catch (\Exception $e) {
    echo "\n❌ Profile data scraping failed!\n";
    echo "📄 Error: " . $e->getMessage() . "\n";
    echo "🔍 Check Laravel logs for more details: storage/logs/laravel.log\n";
}

echo "\n==========================\n";
echo "🧪 PROFILE DATA SCRAPING TEST COMPLETE\n";
echo "==========================\n\n";

echo "📊 Summary:\n";
echo "   - Tested profiles: " . implode(', ', $firstTwoProfiles) . "\n";
echo "   - Scraping method: playwright-batch-scraper.js\n";
echo "   - Data collected: name, bio, followers, likes, posts, verification status\n";
echo "   - Database storage: Automatic update with detailed profile data\n\n";

echo "🎯 Next steps:\n";
echo "   - Use the scrapeProfilesData() method in your application\n";
echo "   - Pass arrays of usernames to collect detailed profile data\n";
echo "   - Data is automatically stored in the Profile Eloquent model\n\n";
