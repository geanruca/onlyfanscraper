<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Profile;
use Illuminate\Console\Command;

/**
 * Command to search and display OnlyFans profiles using Laravel Scout
 *
 * This command demonstrates the full-text search capabilities and provides
 * various search options including filters and popular profiles.
 */
class SearchProfiles extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'scraper:search-profiles
                            {query? : Search query (username, name, bio)}
                            {--limit=10 : Number of results to show}
                            {--popular : Show popular profiles only}
                            {--recent : Show recently scraped profiles}
                            {--min-likes= : Minimum likes filter}
                            {--min-followers= : Minimum followers filter}
                            {--verified : Show only verified profiles}
                            {--public : Show only public profiles}';

    /**
     * The console command description.
     */
    protected $description = 'Search OnlyFans profiles using full-text search with Laravel Scout';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 OnlyFans Profile Search');
        $this->info('========================');

        $query = $this->argument('query');
        $limit = (int) $this->option('limit');

        if ($this->option('popular')) {
            $this->showPopularProfiles($limit);
        } elseif ($this->option('recent')) {
            $this->showRecentProfiles($limit);
        } elseif ($query) {
            $this->performSearch($query, $limit);
        } else {
            $this->showHelp();
        }
    }

    /**
     * Perform full-text search with filters
     */
    private function performSearch(string $query, int $limit): void
    {
        $this->info("🔎 Searching for: '{$query}'");

        $filters = [];

        if ($this->option('min-likes')) {
            $filters['min_likes'] = (int) $this->option('min-likes');
        }

        if ($this->option('min-followers')) {
            $filters['min_followers'] = (int) $this->option('min-followers');
        }

        if ($this->option('verified')) {
            $filters['verified'] = true;
        }

        if ($this->option('public')) {
            $filters['is_public'] = true;
        }

        $results = Profile::searchProfiles($query, $filters, $limit);
        $collection = $results->get();

        $this->info("📊 Found {$collection->count()} results:");
        $this->newLine();

        if ($collection->count() === 0) {
            $this->warn('No profiles found matching your criteria.');
            return;
        }

        $this->displayResults($collection);
    }

    /**
     * Show popular profiles
     */
    private function showPopularProfiles(int $limit): void
    {
        $this->info("🌟 Popular Profiles (high likes/followers)");

        $profiles = Profile::getPopularProfiles($limit);

        $this->info("📊 Found {$profiles->count()} popular profiles:");
        $this->newLine();

        $this->displayResults($profiles);
    }

    /**
     * Show recently scraped profiles
     */
    private function showRecentProfiles(int $limit): void
    {
        $this->info("🕒 Recently Scraped Profiles (last 24 hours)");

        $profiles = Profile::getRecentlyScraped(24, $limit);

        $this->info("📊 Found {$profiles->count()} recently scraped profiles:");
        $this->newLine();

        $this->displayResults($profiles);
    }

    /**
     * Display search results in a formatted table
     */
    private function displayResults($profiles): void
    {
        $tableData = [];

        foreach ($profiles as $profile) {
            $tableData[] = [
                'Username' => '@' . $profile->username,
                'Name' => $profile->name ?? 'N/A',
                'Likes' => number_format($profile->likes ?? 0),
                'Followers' => number_format($profile->followers ?? 0),
                'Verified' => ($profile->verified ?? false) ? '✅' : '❌',
                'Public' => ($profile->is_public ?? true) ? '🌐' : '🔒',
                'Last Scraped' => $profile->scraped_at?->diffForHumans() ?? 'Never',
            ];
        }

        $this->table(
            ['Username', 'Name', 'Likes', 'Followers', 'Verified', 'Public', 'Last Scraped'],
            $tableData
        );

        // Show bio snippets for search results
        if (method_exists($profiles, 'first') && $profiles->first()) {
            $this->newLine();
            $this->info('📝 Bio snippets:');
            foreach ($profiles as $profile) {
                if ($profile->bio) {
                    $bioSnippet = strlen($profile->bio) > 100
                        ? substr($profile->bio, 0, 100) . '...'
                        : $profile->bio;
                    $this->line("  <comment>@{$profile->username}:</comment> {$bioSnippet}");
                }
            }
        }
    }

    /**
     * Show help and usage examples
     */
    private function showHelp(): void
    {
        $this->info('📖 Usage Examples:');
        $this->newLine();

        $this->line('  🔍 <comment>Search by username/name/bio:</comment>');
        $this->line('     php artisan scraper:search-profiles "hot girls"');
        $this->newLine();

        $this->line('  🌟 <comment>Show popular profiles:</comment>');
        $this->line('     php artisan scraper:search-profiles --popular');
        $this->newLine();

        $this->line('  🕒 <comment>Show recently scraped:</comment>');
        $this->line('     php artisan scraper:search-profiles --recent');
        $this->newLine();

        $this->line('  🎯 <comment>Advanced search with filters:</comment>');
        $this->line('     php artisan scraper:search-profiles "model" --min-likes=10000 --verified --public');
        $this->newLine();

        $this->line('  📊 <comment>Limit results:</comment>');
        $this->line('     php artisan scraper:search-profiles --popular --limit=5');
        $this->newLine();

        $this->info('🔧 Available Options:');
        $this->line('  --popular      : Show high-profile accounts only');
        $this->line('  --recent       : Show recently scraped profiles');
        $this->line('  --min-likes    : Filter by minimum likes');
        $this->line('  --min-followers: Filter by minimum followers');
        $this->line('  --verified     : Show verified profiles only');
        $this->line('  --public       : Show public profiles only');
        $this->line('  --limit        : Number of results (default: 10)');
    }
}
