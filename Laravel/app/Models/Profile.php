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
            'username'         => $this->username,
            'name'             => $this->name,
            'bio'              => $this->bio,
            'page_title'       => $this->page_title,
            'meta_description' => $this->meta_description,
        ];
    }
}
