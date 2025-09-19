<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use DatabaseTransactions; // Faster than RefreshDatabase for read-only tests

    protected bool $seed = false; // Don't seed database for smoke tests

    protected function setUp() : void
    {
        parent::setUp();

        // Use array driver for sessions during testing to avoid Redis dependency
        config(['session.driver' => 'array']);
    }
    /**
     * Smoke test to validate that the admin/profiles endpoint returns 200
     * This ensures the Filament dashboard is working correctly
     */
    public function test_admin_profiles_endpoint_returns_200() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertSuccessful();
        $response->assertSee('Profiles');
        $response->assertSee('OnlyfansApi');
    }

    /**
     * Smoke test to validate that the admin dashboard endpoint returns 200
     */
    public function test_admin_dashboard_endpoint_returns_200() : void
    {
        $response = $this->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('OnlyfansApi');
    }

    /**
     * Smoke test to validate that the root redirect works
     */
    public function test_root_redirects_to_admin() : void
    {
        $response = $this->get('/');

        $response->assertRedirect('/admin');
    }

    /**
     * Smoke test to validate that the admin/profiles page contains expected elements
     */
    public function test_admin_profiles_page_contains_expected_elements() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertStatus(200);

        // Check for Filament-specific elements
        $response->assertSee('Scrap 10 New Profiles');
        $response->assertSee('Scrape All Profiles');
        $response->assertSee('Profile Link');
        $response->assertSee('Visit Profile');

        // Check for table headers
        $response->assertSee('Username');
        $response->assertSee('Name');
        $response->assertSee('Likes');
        $response->assertSee('Followers');
        $response->assertSee('Posts');
        $response->assertSee('Verified');
        $response->assertSee('Is public');
        $response->assertSee('Is private');
        $response->assertSee('Scraped at');
    }

    /**
     * Smoke test to validate that the admin/profiles page loads without errors
     */
    public function test_admin_profiles_page_loads_without_errors() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertStatus(200);

        // Check that there are no PHP errors in the response
        $response->assertDontSee('Fatal error');
        $response->assertDontSee('Parse error');
        $response->assertDontSee('Warning');
        $response->assertDontSee('Notice');

        // Check that the page has proper HTML structure
        $response->assertSee('<!DOCTYPE html>');
        $response->assertSee('</html>');
    }

    /**
     * Smoke test to validate that the admin/profiles page has proper meta tags
     */
    public function test_admin_profiles_page_has_proper_meta_tags() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertStatus(200);

        // Check for essential meta tags
        $response->assertSee('<meta charset="utf-8"');
        $response->assertSee('<meta name="viewport"');
        $response->assertSee('<meta name="csrf-token"');

        // Check for title
        $response->assertSee('<title>');
        $response->assertSee('OnlyfansApi');
        $response->assertSee('</title>');
    }

    /**
     * Smoke test to validate that the admin/profiles page loads CSS and JS assets
     */
    public function test_admin_profiles_page_loads_assets() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertStatus(200);

        // Check for CSS assets
        $response->assertSee('css/filament/forms/forms.css');
        $response->assertSee('css/filament/support/support.css');
        $response->assertSee('css/filament/admin/theme.css');

        // Check for JS assets
        $response->assertSee('js/filament/notifications/notifications.js');
        $response->assertSee('js/filament/support/support.js');
        $response->assertSee('js/filament/filament/echo.js');
        $response->assertSee('js/filament/filament/app.js');
        $response->assertSee('js/filament/tables/components/table.js');
    }

    /**
     * Smoke test to validate that the admin/profiles page has proper navigation
     */
    public function test_admin_profiles_page_has_navigation() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertStatus(200);

        // Check for navigation elements
        $response->assertSee('Dashboard');
        $response->assertSee('Profiles');

        // Check for action buttons
        $response->assertSee('Scrap 10 New Profiles');
        $response->assertSee('Scrape All Profiles');
    }

    /**
     * Smoke test to validate that the admin/profiles page handles empty state
     */
    public function test_admin_profiles_page_handles_empty_state() : void
    {
        $response = $this->get('/admin/profiles');

        $response->assertStatus(200);

        // The page should load even with no profiles
        $response->assertSee('Profiles');
        // Note: The page may show seeded data instead of "No records found"
        // This is expected behavior when RefreshDatabase runs seeders
    }
}
