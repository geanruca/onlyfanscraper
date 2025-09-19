<?php

namespace App\Modules\Frontend\Controllers;

use App\Modules\Scraper\Contracts\OnlyFansScraperInterface;

use function count;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScraperController
{
    public function __construct(
        private OnlyFansScraperInterface $scraper,
    ) {
    }

    /**
     * Scrape a profile via API endpoint.
     */
    public function scrapeProfile(Request $request) : JsonResponse
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'html'     => 'nullable|string',
        ]);

        $username = $request->input('username');
        $html     = $request->input('html');

        $result = $this->scraper->scrapeProfile($username, $html);

        return response()->json($result);
    }

    /**
     * Get available usernames to scrape.
     */
    public function getAvailableProfiles() : JsonResponse
    {
        $profiles = $this->scraper->searchProfilesToScrape();

        return response()->json([
            'profiles' => $profiles,
            'count'    => count($profiles),
        ]);
    }
}
