#!/bin/bash

echo "Switching back to SQLite database..."

# Update .env file
sed -i 's/DB_CONNECTION=mysql/DB_CONNECTION=sqlite/' .env
sed -i 's/DB_HOST=127.0.0.1/# DB_HOST=127.0.0.1/' .env
sed -i 's/DB_PORT=3306/# DB_PORT=3306/' .env
sed -i 's/DB_DATABASE=onlyfans_api/# DB_DATABASE=laravel/' .env
sed -i 's/DB_USERNAME=onlyfans_user/# DB_USERNAME=root/' .env
sed -i 's/DB_PASSWORD=password123/# DB_PASSWORD=/' .env

# Update database config
sed -i "s/'default' => env('DB_CONNECTION', 'mysql'),/'default' => env('DB_CONNECTION', 'sqlite'),/" config/database.php

# Clear and cache config
php artisan config:clear
php artisan config:cache

echo "Switched back to SQLite. You can continue development while setting up MySQL separately."
