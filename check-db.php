<?php

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== DATABASE CHECK ===\n\n";

echo "Current profiles in database:\n";
$profiles = \App\Models\Profile::all()->pluck('username')->toArray();
print_r($profiles);

echo "\nTotal profiles: " . count($profiles) . "\n\n";

if (empty($profiles)) {
    echo "No profiles found. Running seeder...\n";
    $seeder = new \Database\Seeders\ProfileSeeder();
    $seeder->run();

    echo "Seeded profiles:\n";
    $profiles = \App\Models\Profile::all()->pluck('username')->toArray();
    print_r($profiles);
    echo "\nTotal profiles after seeding: " . count($profiles) . "\n";
}
