<?php

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Profile>
 */
class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition() : array
    {
        return [
            'username'         => $this->faker->unique()->userName(),
            'name'             => $this->faker->name(),
            'bio'              => $this->faker->sentence(),
            'likes'            => $this->faker->numberBetween(0, 1000000),
            'followers'        => $this->faker->numberBetween(0, 1000000),
            'posts'            => $this->faker->numberBetween(0, 10000),
            'verified'         => $this->faker->boolean(20), // 20% chance of being verified
            'is_public'        => $this->faker->boolean(80), // 80% chance of being public
            'is_private'       => $this->faker->boolean(20), // 20% chance of being private
            'page_title'       => $this->faker->sentence(3),
            'meta_description' => $this->faker->sentence(),
            'method'           => $this->faker->randomElement(['manual', 'scraper', 'api']),
            'scraped_at'       => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }

    /**
     * Indicate that the profile is verified.
     */
    public function verified() : static
    {
        return $this->state(fn (array $attributes) => [
            'verified' => true,
        ]);
    }

    /**
     * Indicate that the profile is public.
     */
    public function public() : static
    {
        return $this->state(fn (array $attributes) => [
            'is_public'  => true,
            'is_private' => false,
        ]);
    }

    /**
     * Indicate that the profile is private.
     */
    public function private() : static
    {
        return $this->state(fn (array $attributes) => [
            'is_public'  => false,
            'is_private' => true,
        ]);
    }

    /**
     * Indicate that the profile was scraped recently.
     */
    public function recentlyScraped() : static
    {
        return $this->state(fn (array $attributes) => [
            'scraped_at' => now()->subMinutes(5),
        ]);
    }

    /**
     * Indicate that the profile was scraped long ago.
     */
    public function oldScraped() : static
    {
        return $this->state(fn (array $attributes) => [
            'scraped_at' => now()->subDays(30),
        ]);
    }
}
