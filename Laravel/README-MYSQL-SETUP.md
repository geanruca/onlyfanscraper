# MySQL Setup Guide

## ✅ Current Status
Your application is currently configured to use SQLite and is working. The database configuration has been updated to support MySQL when you're ready to switch.

## Option 1: Quick MySQL Setup (Recommended)
Run the setup script to automatically configure MySQL:
```bash
./setup-mysql.sh
```

This will:
- Start MySQL service
- Secure the installation
- Create database `onlyfans_api`
- Create user `onlyfans_user` with password `password123`
- Grant necessary privileges

## Option 2: Manual Setup
If you prefer to set up MySQL manually:

1. Start MySQL service:
```bash
sudo systemctl start mysql
```

2. Secure MySQL (optional but recommended):
```bash
sudo mysql_secure_installation
```

3. Create database and user:
```bash
sudo mysql -u root -p
```
Then run these SQL commands:
```sql
CREATE DATABASE onlyfans_api;
CREATE USER 'onlyfans_user'@'localhost' IDENTIFIED BY 'password123';
GRANT ALL PRIVILEGES ON onlyfans_api.* TO 'onlyfans_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## Option 3: Use Your Existing MySQL Setup
If you already have MySQL configured, just update the `.env` file with your existing credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

## Option 4: Docker MySQL Setup
If you prefer using Docker for MySQL:

```bash
# Run MySQL in Docker
docker run --name onlyfans-mysql -e MYSQL_ROOT_PASSWORD=password123 -e MYSQL_DATABASE=onlyfans_api -e MYSQL_USER=onlyfans_user -e MYSQL_PASSWORD=password123 -p 3306:3306 -d mysql:8.0

# Update .env file
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=onlyfans_api
DB_USERNAME=onlyfans_user
DB_PASSWORD=password123
```

## Switching to MySQL
Once MySQL is properly set up, switch to MySQL by running:
```bash
./switch-to-mysql.sh
```

## After Setup
Once MySQL is configured and you've switched to it, run the migrations:
```bash
php artisan migrate
php artisan horizon
```

## Troubleshooting
- If you get "Access denied" errors, make sure the MySQL user has proper privileges
- If MySQL is not running, start it with `sudo systemctl start mysql`
- For production, consider using environment variables instead of hardcoding passwords
- Make sure to clear Laravel's config cache after changing database settings: `php artisan config:clear && php artisan config:cache`

## What Was Removed
The `UsesReadWriteConnections` trait has been completely removed from the project. The application now uses standard Laravel database connections without read/write separation.
