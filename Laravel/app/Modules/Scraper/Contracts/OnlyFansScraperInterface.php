<?php

namespace App\Modules\Scraper\Contracts;

interface OnlyFansScraperInterface
{
    /**
     * Scrape a single profile by username.
     *
     * @return array<string, mixed>
     */
    public function scrapeProfile(string $username, ?string $html = null) : array;

    /**
     * Return a small static list of usernames to scrape.
     *
     * @return array<int, string>
     */
    public function searchProfilesToScrape() : array;
}
