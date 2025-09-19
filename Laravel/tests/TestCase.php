<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    // Use RefreshDatabase for most tests, but can be overridden in specific test classes
    // For better performance, consider DatabaseTransactions for tests that don't modify schema
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp() : void
    {
        parent::setUp();

        // Performance optimizations
        App::setLocale('en');

        // Disable Vite for faster tests
        $this->withoutVite();

        // Disable exception handling for better error visibility in tests
        $this->withoutExceptionHandling();

        // Disable middleware that can slow down tests
        $this->withoutMiddleware([
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Foundation\Http\Middleware\TrimStrings::class,
            \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        ]);

        // Clear caches between tests for consistency
        Cache::clear();
        Queue::fake();
    }

    /**
     * Use DatabaseTransactions trait for faster tests that don't need full database refresh
     * Override this in test classes that need it: use DatabaseTransactions instead of RefreshDatabase
     */
    protected function useDatabaseTransactions() : bool
    {
        return false;
    }
}
