<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run() : void
    {
        // Create default admin user if it doesn't exist
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'              => 'Default Admin',
                'email'             => 'admin@example.com',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $this->command->info('Default admin user created/verified: admin@example.com / password');
    }
}
