<?php

namespace App\Modules\Scraper\Contracts;

use Symfony\Component\DomCrawler\Crawler;

interface ProfileParserInterface
{
    /**
     * Parse profile data from HTML content.
     *
     * @return array<string, mixed>
     */
    public function parseProfile(string $username, string $html, string $url) : array;

    /**
     * Extract name from HTML.
     */
    public function extractName(Crawler $crawler) : ?string;

    /**
     * Extract bio from HTML.
     */
    public function extractBio(Crawler $crawler) : ?string;

    /**
     * Extract likes count from HTML.
     */
    public function extractLikes(Crawler $crawler, string $html) : ?int;

    /**
     * Extract followers count from HTML.
     */
    public function extractFollowers(Crawler $crawler, string $html) : ?int;
}
