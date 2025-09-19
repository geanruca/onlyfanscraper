<?php

namespace Tests\Unit\Services;

use App\Models\Profile;
use App\Services\Profile\ProfileSearchService;
use Tests\ServiceTestCase;
use Laravel\Scout\Builder;

/**
 * Test suite for ProfileSearchService
 * Following TDD principles and SOLID design
 */
class ProfileSearchServiceTest extends ServiceTestCase
{
    protected string $serviceClass = ProfileSearchService::class;

    /**
     * Test that service can be instantiated
     */
    public function test_can_be_instantiated(): void
    {
        $this->assertInstanceOf(ProfileSearchService::class, $this->service);
    }

    /**
     * Test that service has searchWithFilters method
     */
    public function test_has_search_with_filters_method(): void
    {
        $this->assertServiceHasMethod('searchWithFilters');
    }

    /**
     * Test searchWithFilters method returns Builder instance
     */
    public function test_search_with_filters_returns_builder(): void
    {
        $result = $this->service->searchWithFilters();

        $this->assertInstanceOf(Builder::class, $result);
    }

    /**
     * Test searchWithFilters method with query string
     */
    public function test_search_with_filters_with_query(): void
    {
        $query = 'test user';
        $result = $this->service->searchWithFilters($query);

        $this->assertInstanceOf(Builder::class, $result);
        // Note: We can't easily test the actual query without mocking Scout
        // but we can verify the method exists and returns correct type
    }

    /**
     * Test searchWithFilters method with filters
     */
    public function test_search_with_filters_with_filters(): void
    {
        $filters = [
            'min_likes' => 1000,
            'min_followers' => 500,
            'verified' => true,
            'is_public' => true,
        ];

        $result = $this->service->searchWithFilters('', $filters);

        $this->assertInstanceOf(Builder::class, $result);
    }

    /**
     * Test searchWithFilters method with limit
     */
    public function test_search_with_filters_with_limit(): void
    {
        $limit = 25;
        $result = $this->service->searchWithFilters('', [], $limit);

        $this->assertInstanceOf(Builder::class, $result);
    }

    /**
     * Test that service follows Single Responsibility Principle
     */
    public function test_follows_single_responsibility(): void
    {
        $this->assertFollowsSingleResponsibility(5);
    }

    /**
     * Test that service has focused responsibility
     */
    public function test_has_focused_responsibility(): void
    {
        $reflection = new \ReflectionClass(ProfileSearchService::class);
        $methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);

        // Filter out inherited methods
        $serviceMethods = array_filter($methods, function ($method) {
            return !$method->isStatic()
                && $method->getDeclaringClass()->getName() === ProfileSearchService::class;
        });

        // Service should have few public methods (focused responsibility)
        $this->assertLessThanOrEqual(3, count($serviceMethods));
    }
}
