<?php

namespace App\Modules\Frontend\Resources;

use function array_key_exists;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request) : array
    {
        $data = [
            'username'   => $this->resource['username'],
            'name'       => $this->resource['name'],
            'bio'        => $this->resource['bio'],
            'likes'      => $this->resource['likes'],
            'followers'  => $this->resource['followers'],
            'scraped_at' => now()->toISOString(),
        ];

        // Preserve any additional fields
        foreach ($this->resource as $key => $value) {
            if (!array_key_exists($key, $data)) {
                $data[$key] = $value;
            }
        }

        return $data;
    }
}
