<?php

namespace Tests\Unit\Models;

use App\Models\Profile;
use Tests\ModelTestCase;
use Carbon\Carbon;

/**
 * Test suite for Profile model
 * Following TDD principles and SOLID design
 */
class ProfileTest extends ModelTestCase
{
    protected string $modelClass = Profile::class;

    /**
     * Test that Profile model has correct fillable attributes
     */
    public function test_has_correct_fillable_attributes(): void
    {
        $expectedFillable = [
            'username',
            'name',
            'bio',
            'likes',
            'followers',
            'posts',
            'verified',
            'is_public',
            'is_private',
            'page_title',
            'meta_description',
            'scraped_at',
            'method',
        ];

        $this->assertEquals($expectedFillable, (new Profile)->getFillable());
    }

    /**
     * Test that Profile model has correct cast attributes
     */
    public function test_has_correct_casts(): void
    {
        $this->assertHasCast('likes', 'integer');
        $this->assertHasCast('followers', 'integer');
        $this->assertHasCast('posts', 'integer');
        $this->assertHasCast('verified', 'boolean');
        $this->assertHasCast('is_public', 'boolean');
        $this->assertHasCast('is_private', 'boolean');
        $this->assertHasCast('scraped_at', 'datetime');
    }

    /**
     * Test that Profile model uses required traits
     */
    public function test_uses_required_traits(): void
    {
        $this->assertUsesTrait(\Illuminate\Database\Eloquent\Factories\HasFactory::class);
        $this->assertUsesTrait(\Illuminate\Database\Eloquent\Concerns\HasUuids::class);
        $this->assertUsesTrait(\Laravel\Scout\Searchable::class);
    }

    /**
     * Test that Profile model has searchable array method
     */
    public function test_has_to_searchable_array_method(): void
    {
        $profile = $this->createModel([
            'username' => 'testuser',
            'name' => 'Test User',
            'bio' => 'Test bio',
            'likes' => 1000,
            'followers' => 500,
            'posts' => 10,
            'verified' => true,
            'is_public' => true,
            'scraped_at' => now(),
        ]);

        $searchableArray = $profile->toSearchableArray();

        $this->assertIsArray($searchableArray);
        $this->assertArrayHasKey('username', $searchableArray);
        $this->assertArrayHasKey('name', $searchableArray);
        $this->assertArrayHasKey('bio', $searchableArray);
        $this->assertArrayHasKey('likes', $searchableArray);
        $this->assertArrayHasKey('followers', $searchableArray);
        $this->assertArrayHasKey('posts', $searchableArray);
        $this->assertArrayHasKey('verified', $searchableArray);
        $this->assertArrayHasKey('is_public', $searchableArray);
    }

    /**
     * Test isPopular method
     */
    public function test_is_popular_method(): void
    {
        // Test popular profile (high likes)
        $popularProfile = $this->makeModel([
            'likes' => 15000,
            'followers' => 1000,
        ]);
        $this->assertTrue($popularProfile->isPopular());

        // Test popular profile (high followers)
        $popularProfile2 = $this->makeModel([
            'likes' => 1000,
            'followers' => 15000,
        ]);
        $this->assertTrue($popularProfile2->isPopular());

        // Test non-popular profile
        $regularProfile = $this->makeModel([
            'likes' => 1000,
            'followers' => 500,
        ]);
        $this->assertFalse($regularProfile->isPopular());
    }

    /**
     * Test wasRecentlyScraped method
     */
    public function test_was_recently_scraped_method(): void
    {
        // Test recently scraped profile
        $recentProfile = $this->makeModel([
            'scraped_at' => now()->subHours(12),
        ]);
        $this->assertTrue($recentProfile->wasRecentlyScraped());

        // Test old profile
        $oldProfile = $this->makeModel([
            'scraped_at' => now()->subHours(48),
        ]);
        $this->assertFalse($oldProfile->wasRecentlyScraped());

        // Test profile with null scraped_at
        $newProfile = $this->makeModel([
            'scraped_at' => null,
        ]);
        $this->assertFalse($newProfile->wasRecentlyScraped());
    }

    /**
     * Test wasRecentlyScraped method with custom hours
     */
    public function test_was_recently_scraped_with_custom_hours(): void
    {
        // Test with 1 hour threshold
        $recentProfile = $this->makeModel([
            'scraped_at' => now()->subMinutes(30),
        ]);
        $this->assertTrue($recentProfile->wasRecentlyScraped(1));

        // Test with 1 hour threshold (too old)
        $oldProfile = $this->makeModel([
            'scraped_at' => now()->subHours(2),
        ]);
        $this->assertFalse($oldProfile->wasRecentlyScraped(1));
    }

    /**
     * Test getEngagementScore method
     */
    public function test_get_engagement_score_method(): void
    {
        $profile = $this->makeModel([
            'likes' => 1500,
            'followers' => 800,
        ]);

        $this->assertEquals(2300, $profile->getEngagementScore());
    }

    /**
     * Test model follows Single Responsibility Principle
     * by having focused methods rather than multiple responsibilities
     */
    public function test_follows_single_responsibility(): void
    {
        $reflection = new \ReflectionClass(Profile::class);
        $methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);

        // Filter out inherited and magic methods
        $profileMethods = array_filter($methods, function ($method) {
            return !$method->isStatic()
                && !str_starts_with($method->getName(), '__')
                && $method->getDeclaringClass()->getName() === Profile::class;
        });

        // Profile should have focused methods, not too many responsibilities
        $this->assertLessThanOrEqual(10, count($profileMethods));
    }
}
