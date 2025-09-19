<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 * @method static \Illuminate\Database\Eloquent\Builder<static> where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder<static> whereIn($column, $values, $boolean = 'and', $not = false)
 * @method static static updateOrCreate(array<string, mixed> $attributes, array<string, mixed> $values = [])
 * @method static \Illuminate\Database\Eloquent\Collection<int, static> pluck($column, $key = null)
 * @method static int count($columns = '*')
 * @method static int sum($column)
 */
class Profile extends Model
{
    use HasFactory;
    use HasUuids;
    use Searchable;

    // Model properties are handled by Laravel's Eloquent automatically

    protected $fillable = [
        'username',
        'name',
        'bio',
        'likes',
        'followers',
        'posts',
        'verified',
        'is_public',
        'is_private',
        'page_title',
        'meta_description',
        'scraped_at',
        'method',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'likes'      => 'integer',
        'followers'  => 'integer',
        'posts'      => 'integer',
        'verified'   => 'boolean',
        'is_public'  => 'boolean',
        'is_private' => 'boolean',
        'scraped_at' => 'datetime',
    ];


    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray() : array
    {
        return [
            'id'               => $this->id,
            'username'         => $this->username,
            'name'             => $this->name,
            'bio'              => $this->bio,
            'page_title'       => $this->page_title,
            'meta_description' => $this->meta_description,
            'likes'            => $this->likes,
            'followers'        => $this->followers,
            'posts'            => $this->posts,
            'verified'         => $this->verified,
            'is_public'        => $this->is_public,
            'scraped_at'       => $this->scraped_at?->timestamp,
        ];
    }

    /**
     * Search profiles by various criteria
     *
     * @param string $query
     * @param array<string, mixed> $filters
     * @param int $limit
     * @return \Laravel\Scout\Builder
     */
    public static function searchProfiles(string $query = '', array $filters = [], int $limit = 50)
    {
        $search = self::search($query);

        // Apply filters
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

        return $search->take($limit);
    }

    /**
     * Get popular profiles (high likes/followers)
     *
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getPopularProfiles(int $limit = 20)
    {
        return self::where('likes', '>', 10000)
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
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getRecentlyScraped(int $hours = 24, int $limit = 20)
    {
        return self::where('scraped_at', '>', now()->subHours($hours))
            ->orderBy('scraped_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
