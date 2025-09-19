<?php

namespace App\Services\Profile;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service responsible for profile query operations
 * Follows Single Responsibility Principle
 */
class ProfileQueryService
{
    /**
     * Get popular profiles based on likes and followers
     *
     * @param int $limit
     * @return Collection
     */
    public function getPopularProfiles(int $limit = 20): Collection
    {
        return Profile::where('likes', '>', 10000)
            ->orWhere('followers', '>', 10000)
            ->orderByRaw('(likes + followers) DESC')
            ->limit($limit)
            ->get();
    }

    /**
     * Get recently scraped profiles
     *
     * @param int $hours
     * @param int $limit
     * @return Collection
     */
    public function getRecentlyScraped(int $hours = 24, int $limit = 20): Collection
    {
        return Profile::where('scraped_at', '>', now()->subHours($hours))
            ->orderBy('scraped_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get profiles by verification status
     *
     * @param bool $verified
     * @param int $limit
     * @return Collection
     */
    public function getByVerificationStatus(bool $verified = true, int $limit = 50): Collection
    {
        return Profile::where('verified', $verified)
            ->orderBy('followers', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get public profiles
     *
     * @param int $limit
     * @return Collection
     */
    public function getPublicProfiles(int $limit = 50): Collection
    {
        return Profile::where('is_public', true)
            ->orderBy('followers', 'desc')
            ->limit($limit)
            ->get();
    }
}
