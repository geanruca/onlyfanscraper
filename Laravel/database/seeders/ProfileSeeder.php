<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class ProfileSeeder extends Seeder
{
    public function run() : void
    {
        // Seed profiles to serve as entry points for discovery
        // Mix of string and numeric usernames for comprehensive discovery
        $usernames = [
            'nitatv',
            'oftv',
        ];

        foreach ($usernames as $username) {
            Profile::firstOrCreate(
                ['username' => $username],
                [
                    'name'      => ucfirst($username),
                    'bio'       => null,
                    'likes'     => 0,
                    'followers' => 0,
                    'id'        => Uuid::uuid4()->toString(),
                ],
            );
        }
    }
}
