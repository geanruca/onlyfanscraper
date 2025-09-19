<?php

namespace Tests\Modules\Frontend\Unit;

use App\Modules\Frontend\Controllers\ScraperController;
use App\Modules\Scraper\Contracts\OnlyFansScraperInterface;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class ScraperControllerTest extends TestCase
{
    private ScraperController $controller;
    /** @var \Mockery\MockInterface */
    private $mockScraper;

    protected function setUp() : void
    {
        parent::setUp();

        $this->mockScraper = Mockery::mock(OnlyFansScraperInterface::class);
        /** @phpstan-ignore argument.type */
        $this->controller  = new ScraperController($this->mockScraper);
    }

    protected function tearDown() : void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_scrape_profile_with_valid_request() : void
    {
        $request = Request::create('/scrape', 'POST', [
            'username' => 'testuser',
        ]);

        $expectedResult = [
            'username'  => 'testuser',
            'name'      => 'Test User',
            'bio'       => 'Test bio',
            'likes'     => 1000,
            'followers' => 500,
        ];

        /** @phpstan-ignore method.notFound */
        $this->mockScraper
            ->shouldReceive('scrapeProfile')
            ->with('testuser', null)
            ->once()
            ->andReturn($expectedResult);

        $response = $this->controller->scrapeProfile($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $this->assertSame($expectedResult, $response->getData(true));
    }

    public function test_scrape_profile_with_html_parameter() : void
    {
        $html    = '<html>Test HTML</html>';
        $request = Request::create('/scrape', 'POST', [
            'username' => 'testuser',
            'html'     => $html,
        ]);

        $expectedResult = [
            'username'  => 'testuser',
            'name'      => 'Test User',
            'bio'       => 'Test bio',
            'likes'     => 1000,
            'followers' => 500,
        ];

        /** @phpstan-ignore method.notFound */
        $this->mockScraper
            ->shouldReceive('scrapeProfile')
            ->with('testuser', $html)
            ->once()
            ->andReturn($expectedResult);

        $response = $this->controller->scrapeProfile($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $this->assertSame($expectedResult, $response->getData(true));
    }

    public function test_scrape_profile_validates_required_username() : void
    {
        $request = Request::create('/scrape', 'POST', []);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->controller->scrapeProfile($request);
    }

    public function test_scrape_profile_validates_username_max_length() : void
    {
        $request = Request::create('/scrape', 'POST', [
            'username' => str_repeat('a', 256), // Exceeds 255 character limit
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->controller->scrapeProfile($request);
    }

    public function test_scrape_profile_validates_html_is_string() : void
    {
        $request = Request::create('/scrape', 'POST', [
            'username' => 'testuser',
            'html'     => 123, // Should be string
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->controller->scrapeProfile($request);
    }

    public function test_get_available_profiles_returns_list() : void
    {
        $expectedProfiles = ['onlyfans', 'example', 'demoaccount'];

        /** @phpstan-ignore method.notFound */
        $this->mockScraper
            ->shouldReceive('searchProfilesToScrape')
            ->once()
            ->andReturn($expectedProfiles);

        $response = $this->controller->getAvailableProfiles();

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertArrayHasKey('profiles', $data);
        $this->assertArrayHasKey('count', $data);
        $this->assertSame($expectedProfiles, $data['profiles']);
        $this->assertSame(3, $data['count']);
    }

    public function test_get_available_profiles_handles_empty_list() : void
    {
        /** @phpstan-ignore method.notFound */
        $this->mockScraper
            ->shouldReceive('searchProfilesToScrape')
            ->once()
            ->andReturn([]);

        $response = $this->controller->getAvailableProfiles();

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);

        $data = $response->getData(true);
        $this->assertSame([], $data['profiles']);
        $this->assertSame(0, $data['count']);
    }
}
