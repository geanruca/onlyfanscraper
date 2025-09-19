<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class ProfileSeeder extends Seeder
{
    public function run() : void
    {
        //took some random profiles for now, I'll adding a client to get profiles at the end
        $usernames = [
            'nitatv',
            'oftv',
            'paigeuncaged',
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
