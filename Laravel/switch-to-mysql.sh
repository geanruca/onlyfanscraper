#!/bin/bash

echo "Switching to MySQL database..."

# Update .env file
sed -i 's/DB_CONNECTION=sqlite/DB_CONNECTION=mysql/' .env
sed -i 's/# DB_HOST=127.0.0.1/DB_HOST=127.0.0.1/' .env
sed -i 's/# DB_PORT=3306/DB_PORT=3306/' .env
sed -i 's/# DB_DATABASE=laravel/DB_DATABASE=onlyfans_api/' .env
sed -i 's/# DB_USERNAME=root/DB_USERNAME=onlyfans_user/' .env
sed -i 's/# DB_PASSWORD=/DB_PASSWORD=password123/' .env

# Update database config
sed -i "s/'default' => env('DB_CONNECTION', 'sqlite'),/'default' => env('DB_CONNECTION', 'mysql'),/" config/database.php

# Clear and cache config
php artisan config:clear
php artisan config:cache

echo "Switched to MySQL. Please ensure MySQL is running and the database/user exists."
echo "Run 'php artisan migrate' to set up the database tables."
