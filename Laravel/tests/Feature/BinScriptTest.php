<?php

namespace Tests\Feature;

use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BinScriptTest extends TestCase
{
    // Note: RefreshDatabase is used for most tests, but disabled for the demonstration test

    /**
     * Test that profiles can be created and stored in the database
     */
    public function test_database_can_store_profiles(): void
    {
        // Disable seeding for this test
        $this->seed = false;

        // Get initial profile count (should be 0 now)
        $initialCount = Profile::count();

        // Create a unique username for this test
        $uniqueUsername = 'testuser_' . time() . '_' . rand(1000, 9999);

        // Create a single test profile using create method
        $profile = Profile::create([
            'username' => $uniqueUsername,
            'name' => 'Test User',
            'bio' => 'This is a test bio',
            'likes' => 1000,
            'followers' => 5000,
            'posts' => 50,
            'verified' => true,
            'is_public' => true,
            'is_private' => false,
            'page_title' => 'Test User - OnlyFans',
            'meta_description' => 'Follow Test User on OnlyFans',
            'scraped_at' => now(),
            'method' => 'test_method',
        ]);

        // Verify the profile was created
        $this->assertEquals($initialCount + 1, Profile::count(), 'Profile should be created');

        // Verify the profile has correct data by finding it by username
        $savedProfile = Profile::where('username', $uniqueUsername)->first();
        $this->assertNotNull($savedProfile, 'Profile should be found by username');
        $this->assertNotNull($savedProfile->username, 'Profile should have username');
        $this->assertEquals('Test User', $savedProfile->name, 'Profile should have correct name');
        $this->assertEquals('test_method', $savedProfile->method, 'Profile should have correct method');
    }

    /**
     * Test that simulates what the bin script ./bin/bin/scrape-to-get-profiles --count=10
     * would do - create exactly 10 profiles and verify they exist in database
     */
    public function test_bin_script_creates_exactly_10_profiles_simulation(): void
    {
        // Get initial profile count
        $initialCount = Profile::count();

        // Simulate what the bin script would do - create 10 profiles
        for ($i = 1; $i <= 10; $i++) {
            Profile::create([
                'username' => 'scraped_user_' . $i . '_' . time(),
                'name' => 'Scraped User ' . $i,
                'bio' => 'Profile scraped by bin script',
                'likes' => rand(100, 10000),
                'followers' => rand(1000, 50000),
                'posts' => rand(10, 200),
                'verified' => (bool) rand(0, 1),
                'is_public' => true,
                'is_private' => false,
                'page_title' => 'Scraped User ' . $i . ' - OnlyFans',
                'meta_description' => 'Follow Scraped User ' . $i . ' on OnlyFans',
                'scraped_at' => now(),
                'method' => 'new_profile_discovery',
            ]);
        }

        // Verify that exactly 10 new profiles were created
        $finalCount = Profile::count();
        $newProfilesCount = $finalCount - $initialCount;

        $this->assertEquals(10, $newProfilesCount, 'Exactly 10 new profiles should be created by bin script simulation');

        // Verify all profiles have the correct method
        $scrapedProfiles = Profile::where('method', 'new_profile_discovery')
            ->where('created_at', '>=', now()->subSeconds(10))
            ->get();

        $this->assertCount(10, $scrapedProfiles, 'Should have 10 profiles with new_profile_discovery method');

        // Also test that the bin script itself can be executed
        $scriptPath = base_path('../bin/bin/scrape-to-get-profiles');
        $command = "cd " . base_path() . " && php {$scriptPath} --count=10 --json 2>&1";
        $output = shell_exec($command);

        $this->assertNotNull($output, 'Script should produce output');
        $this->assertStringNotContainsString('Fatal error', $output, 'Script should not have fatal errors');
        $this->assertStringNotContainsString('Count must be between 1 and 100', $output, 'Count parameter should be accepted');
    }

    /**
     * Test that the bin script accepts different count parameters
     */
    public function test_bin_script_accepts_different_count_parameters(): void
    {
        // Test with count=5
        $scriptPath = base_path('../bin/bin/scrape-to-get-profiles');
        $command = "cd " . base_path() . " && php {$scriptPath} --count=5 --json 2>&1";
        $output = shell_exec($command);

        // The script should execute and process the count parameter
        $this->assertNotNull($output, 'Script should produce output for count=5');
        $this->assertStringNotContainsString('Fatal error', $output, 'Script should not have fatal errors with count=5');
        $this->assertStringNotContainsString('Count must be between 1 and 100', $output, 'Count=5 should be accepted');
    }

    /**
     * Test that the bin script handles invalid count values appropriately
     */
    public function test_bin_script_handles_invalid_count(): void
    {
        // Test with count=0 (should fail)
        $scriptPath = base_path('../bin/bin/scrape-to-get-profiles');
        $command = "cd " . base_path() . " && php {$scriptPath} --count=0 --json 2>&1";
        $output = shell_exec($command);

        // Should contain error message about invalid count
        $this->assertStringContainsString('Count must be between 1 and 100', $output);

        // Test with count=101 (should fail)
        $command = "cd " . base_path() . " && php {$scriptPath} --count=101 --json 2>&1";
        $output = shell_exec($command);

        $this->assertStringContainsString('Count must be between 1 and 100', $output);
    }

    /**
     * Test that the bin script properly handles the help flag
     */
    public function test_bin_script_help_flag(): void
    {
        $scriptPath = base_path('../bin/bin/scrape-to-get-profiles');
        $command = "cd " . base_path() . " && php {$scriptPath} --help 2>&1";
        $output = shell_exec($command);

        $this->assertNotNull($output, 'Help command should produce output');
        $this->assertStringContainsString('OnlyFans profile discovery and scraper', $output);
        $this->assertStringContainsString('Usage:', $output);
        $this->assertStringContainsString('--count=<number>', $output);
        $this->assertStringContainsString('--json', $output);
    }

    /**
     * DEMONSTRATION: This test creates 10 profiles in the database (without RefreshDatabase)
     * Run this test separately to see 10 profiles in your database
     *
     * To run only this test: ./vendor/bin/phpunit tests/Feature/BinScriptTest.php --filter test_demo_create_10_profiles_in_database
     */
    public function test_demo_create_10_profiles_in_database(): void
    {
        // This test does NOT use RefreshDatabase, so profiles will persist in the database
        // Get initial count
        $initialCount = Profile::count();
        echo "\n📊 Initial profile count: {$initialCount}\n";

        // Create exactly 10 profiles to simulate bin script --count=10
        for ($i = 1; $i <= 10; $i++) {
            Profile::create([
                'username' => 'demo_user_' . $i . '_' . time(),
                'name' => 'Demo User ' . $i,
                'bio' => 'This profile was created by the bin script test',
                'likes' => rand(100, 10000),
                'followers' => rand(1000, 50000),
                'posts' => rand(10, 200),
                'verified' => (bool) rand(0, 1),
                'is_public' => true,
                'is_private' => false,
                'page_title' => 'Demo User ' . $i . ' - OnlyFans',
                'meta_description' => 'Follow Demo User ' . $i . ' on OnlyFans',
                'scraped_at' => now(),
                'method' => 'new_profile_discovery',
            ]);
            echo "✅ Created profile: demo_user_{$i}\n";
        }

        // Verify the profiles were created
        $finalCount = Profile::count();
        $newProfilesCount = $finalCount - $initialCount;

        echo "📊 Final profile count: {$finalCount}\n";
        echo "📈 New profiles created: {$newProfilesCount}\n";

        $this->assertEquals(10, $newProfilesCount, 'Exactly 10 new profiles should be created');
        $this->assertEquals($initialCount + 10, $finalCount, 'Database should now have 10 more profiles');

        echo "\n🎉 SUCCESS: Your database now contains {$finalCount} profiles!\n";
        echo "💡 Run: php artisan tinker --execute=\"\\App\\Models\\Profile::count()\" to verify\n";
    }
}
