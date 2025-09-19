<?php

namespace App\Services\Profile;

use App\Models\Profile;
use Laravel\Scout\Builder;

/**
 * Service responsible for profile search operations
 * Follows Single Responsibility Principle
 */
class ProfileSearchService
{
    /**
     * Search profiles by query string and filters
     *
     * @param string $query
     * @param array<string, mixed> $filters
     * @param int $limit
     * @return Builder
     */
    public function searchWithFilters(string $query = '', array $filters = [], int $limit = 50): Builder
    {
        $search = Profile::search($query);

        $this->applyFilters($search, $filters);

        return $search->take($limit);
    }

    /**
     * Apply filters to search query
     *
     * @param Builder $search
     * @param array<string, mixed> $filters
     * @return void
     */
    private function applyFilters(Builder $search, array $filters): void
    {
        if (!empty($filters['min_likes'])) {
            $search->where('likes', '>=', $filters['min_likes']);
        }

        if (!empty($filters['min_followers'])) {
            $search->where('followers', '>=', $filters['min_followers']);
        }

        if (!empty($filters['verified'])) {
            $search->where('verified', $filters['verified']);
        }

        if (!empty($filters['is_public'])) {
            $search->where('is_public', $filters['is_public']);
        }
    }
}
