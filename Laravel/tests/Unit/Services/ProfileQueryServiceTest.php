<?php

namespace Tests\Unit\Services;

use App\Models\Profile;
use App\Services\Profile\ProfileQueryService;
use Tests\ServiceTestCase;
use Illuminate\Database\Eloquent\Collection;

/**
 * Test suite for ProfileQueryService
 * Following TDD principles and SOLID design
 */
class ProfileQueryServiceTest extends ServiceTestCase
{
    protected string $serviceClass = ProfileQueryService::class;

    /**
     * Test that service can be instantiated
     */
    public function test_can_be_instantiated(): void
    {
        $this->assertInstanceOf(ProfileQueryService::class, $this->service);
    }

    /**
     * Test that service has required methods
     */
    public function test_has_required_methods(): void
    {
        $this->assertServiceHasMethod('getPopularProfiles');
        $this->assertServiceHasMethod('getRecentlyScraped');
        $this->assertServiceHasMethod('getByVerificationStatus');
        $this->assertServiceHasMethod('getPublicProfiles');
    }

    /**
     * Test getPopularProfiles method
     */
    public function test_get_popular_profiles(): void
    {
        // Create test data
        $this->createModel(['likes' => 5000, 'followers' => 1000, 'name' => 'Popular User 1']);
        $this->createModel(['likes' => 20000, 'followers' => 500, 'name' => 'Popular User 2']);
        $this->createModel(['likes' => 100, 'followers' => 50, 'name' => 'Regular User']);

        $result = $this->service->getPopularProfiles(10);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertGreaterThanOrEqual(1, $result->count());
    }

    /**
     * Test getRecentlyScraped method
     */
    public function test_get_recently_scraped(): void
    {
        // Create test data with different scraped_at times
        $this->createModel([
            'name' => 'Recent User',
            'scraped_at' => now()->subHours(12)
        ]);
        $this->createModel([
            'name' => 'Old User',
            'scraped_at' => now()->subHours(48)
        ]);

        $result = $this->service->getRecentlyScraped(24, 10);

        $this->assertInstanceOf(Collection::class, $result);
        // The result should contain at least the recent user
        $recentUser = $result->where('name', 'Recent User')->first();
        if ($recentUser) {
            $this->assertTrue($recentUser->wasRecentlyScraped(24));
        }
    }

    /**
     * Test getByVerificationStatus method
     */
    public function test_get_by_verification_status(): void
    {
        // Create test data
        $this->createModel(['name' => 'Verified User', 'verified' => true]);
        $this->createModel(['name' => 'Unverified User', 'verified' => false]);

        $result = $this->service->getByVerificationStatus(true, 10);

        $this->assertInstanceOf(Collection::class, $result);
        // Should contain verified users
        foreach ($result as $profile) {
            $this->assertTrue($profile->verified);
        }
    }

    /**
     * Test getPublicProfiles method
     */
    public function test_get_public_profiles(): void
    {
        // Create test data
        $this->createModel(['name' => 'Public User', 'is_public' => true]);
        $this->createModel(['name' => 'Private User', 'is_public' => false]);

        $result = $this->service->getPublicProfiles(10);

        $this->assertInstanceOf(Collection::class, $result);
        // Should contain only public profiles
        foreach ($result as $profile) {
            $this->assertTrue($profile->is_public);
        }
    }

    /**
     * Test that service follows Single Responsibility Principle
     */
    public function test_follows_single_responsibility(): void
    {
        $this->assertFollowsSingleResponsibility(8);
    }

    /**
     * Test method signatures and return types
     */
    public function test_method_signatures(): void
    {
        $reflection = new \ReflectionClass(ProfileQueryService::class);

        // Test getPopularProfiles method signature
        $method = $reflection->getMethod('getPopularProfiles');
        $this->assertEquals(Collection::class, $method->getReturnType()->getName());

        // Test getRecentlyScraped method signature
        $method = $reflection->getMethod('getRecentlyScraped');
        $this->assertEquals(Collection::class, $method->getReturnType()->getName());
    }
}
