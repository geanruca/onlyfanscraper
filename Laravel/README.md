# 🚀 OnlyFans Profile Scraper

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12-red.svg" alt="Laravel 12">
  <img src="https://img.shields.io/badge/PHP-8.2+-blue.svg" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Node.js-18+-green.svg" alt="Node.js 18+">
  <img src="https://img.shields.io/badge/License-MIT-yellow.svg" alt="MIT License">
</p>

A comprehensive **OnlyFans profile scraper** with **automatic cookie generation** and advanced anti-bot protection. Features one-click setup, background processing, and a beautiful admin interface.

## ⚡ Quick Start (One-Click Setup)

### 🚀 Installation in 3 Steps

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd onlyfansapi
   ```

2. **Make the setup script executable**
   ```bash
   chmod +x init-project.sh
   ```

3. **Run the auto-setup**
   ```bash
   ./init-project.sh
   ```

**That's it!** 🎉 The script will:
- ✅ Check and install all system dependencies
- ✅ Install PHP and Node.js packages
- ✅ Setup database and run migrations
- ✅ Configure environment variables
- ✅ Start Laravel server, Horizon, and Redis
- ✅ Build frontend assets
- ✅ Provide access URLs and login credentials

## 🖥️ Access Your Application

After running the setup script, you'll get:

### 🌐 Web Interface
- **URL**: http://127.0.0.1:8000
- **Admin Panel**: http://127.0.0.1:8000/admin
- **Horizon Dashboard**: http://127.0.0.1:8000/horizon

### 👤 Default Login Credentials
- **Email**: admin@example.com
- **Password**: password

## 🎯 How to Use the Scraper

### Method 1: Web Interface (Recommended)

1. **Open Admin Panel**
   - Go to http://127.0.0.1:8000/admin
   - Login with admin credentials

2. **Navigate to Profiles**
   - Click "Profiles" in the sidebar
   - View existing scraped profiles

3. **Start Scraping**
   - Click **"Scrap 10 New Profiles"** button
   - The system automatically:
     - Generates fresh session cookies
     - Discovers new OnlyFans profiles
     - Stores complete profile data
     - Shows real-time progress notifications

4. **Monitor Progress**
   - Check notifications (bell icon 🔔)
   - Visit Horizon dashboard for detailed job monitoring
   - View scraped profiles in the database

### Method 2: Command Line

#### Discover New Profiles
```bash
# Discover and store 10 new profiles
php bin/scrape-to-get-profiles --count=10 --json

# Discover 5 profiles with human-readable output
php bin/scrape-to-get-profiles --count=5

# Discover with custom count
php bin/scrape-to-get-profiles --count=25 --json
```

#### Test Cookie Generation
```bash
# Verify cookie generation is working
node cookie-generator.js
```

#### Laravel Tinker (Advanced)
```bash
php artisan tinker

# Manual discovery
>>> app(\App\Modules\Scraper\Services\NewProfileDiscovery::class)->discoverNewProfiles(10)

# Check cookie status
>>> app(\App\Modules\Scraper\Services\CookieManager::class)->getStats()
```

### Method 3: API Endpoints

```bash
# Start profile discovery
curl -X POST http://127.0.0.1:8000/api/scraping/discover \
  -H "Content-Type: application/json" \
  -d '{"count": 10}'

# Get scraping status
curl http://127.0.0.1:8000/api/scraping/status

# Get available profiles
curl http://127.0.0.1:8000/api/profiles
```

## 🧪 Testing

### Automated Test Suite

#### Run All Tests
```bash
# Run complete test suite
./vendor/bin/phpunit

# Run with coverage report
./vendor/bin/phpunit --coverage-html=reports/coverage

# Run specific test groups
./vendor/bin/phpunit --testsuite=Unit
./vendor/bin/phpunit --testsuite=Feature
```

#### Playwright E2E Tests
```bash
# Run all Playwright tests
npm run test:playwright

# Run Playwright tests in UI mode
npm run test:playwright:ui

# Run specific Playwright tests
npm run test:playwright:profile-actions
npm run test:playwright:database

# Run Playwright in debug mode
npm run test:playwright:debug

# Run Playwright with browser visible
npm run test:playwright:headed

# View test reports
npm run test:playwright:report
```

#### Static Analysis
```bash
# Run PHPStan for static analysis
./vendor/bin/phpstan analyse

# Run with memory limit
./vendor/bin/phpstan analyse --memory-limit=2G
```

#### Code Quality
```bash
# Check code style
./vendor/bin/php-cs-fixer fix --dry-run

# Fix code style issues
./vendor/bin/php-cs-fixer fix

# Check for security issues
composer audit
```

### Manual Testing Scenarios

#### 1. Cookie Generation Test
```bash
# Test cookie generation
node cookie-generator.js

# Expected: Success message with session cookie
```

#### 2. Profile Discovery Test
```bash
# Test profile discovery
php bin/scrape-to-get-profiles --count=2 --json

# Check database results
php artisan tinker --execute="echo 'Profiles: ' . \App\Models\Profile::count();"
```

#### 3. Web Interface Test
1. Visit http://127.0.0.1:8000/admin
2. Login with admin@example.com / password
3. Navigate to Profiles section
4. Click "Scrap 10 New Profiles"
5. Verify job appears in Horizon dashboard
6. Check notifications for completion

#### 4. Queue Processing Test
```bash
# Check Redis connectivity
redis-cli ping

# Monitor queue status
php artisan horizon

# Check failed jobs
php artisan queue:failed
```

#### 5. Database Integrity Test
```bash
# Verify database structure
php artisan migrate:status

# Check profile data integrity
php artisan tinker --execute="
\App\Models\Profile::all()->each(function(\$p) {
    echo \$p->username . ': ' . strlen(\$p->name ?? '') . ' chars, ' . (\$p->verified ? 'verified' : 'unverified') . PHP_EOL;
});
"
```

### Performance Testing

#### Load Testing
```bash
# Test with different batch sizes
php bin/scrape-to-get-profiles --count=50 --json

# Monitor memory usage
php artisan tinker --execute="echo 'Memory: ' . memory_get_peak_usage(true) / 1024 / 1024 . ' MB';"
```

#### Stress Testing
```bash
# Run multiple discovery jobs simultaneously
for i in {1..3}; do
    php bin/scrape-to-get-profiles --count=10 --json &
done

# Monitor system resources
top -p $(pgrep -f "php.*horizon" | tr '\n' ',' | sed 's/,$//')
```

### Debugging Tests

#### Enable Debug Mode
```bash
# Enable Laravel debug mode
echo "APP_DEBUG=true" >> .env

# Enable query logging
echo "DB_LOG_QUERIES=true" >> .env

# Enable detailed logging
echo "LOG_LEVEL=debug" >> .env
```

#### Debug Commands
```bash
# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Check system status
php artisan tinker --execute="dd(app(\App\Modules\Scraper\Services\CookieManager::class)->getStats());"

# Monitor logs in real-time
tail -f storage/logs/laravel.log
```

### CI/CD Testing

#### GitHub Actions Example
```yaml
name: Tests
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
      - name: Setup Node.js
        uses: actions/setup-node@v3
        with:
          node-version: '18'
      - name: Install dependencies
        run: |
          composer install
          npm install
      - name: Run tests
        run: ./vendor/bin/phpunit
```

### Test Coverage

#### Coverage Report
```bash
# Generate HTML coverage report
./vendor/bin/phpunit --coverage-html=reports/coverage

# Generate Clover XML report
./vendor/bin/phpunit --coverage-clover=reports/clover.xml

# Minimum coverage check
./vendor/bin/phpunit --coverage-text --min=80
```

### Integration Testing

#### API Integration Tests
```bash
# Test API endpoints
curl -X GET http://127.0.0.1:8000/api/profiles
curl -X POST http://127.0.0.1:8000/api/scraping/discover -d '{"count": 5}'
```

#### Browser Automation Tests
```bash
# Test Filament interface
npx playwright test tests/playwright/profile-resource-actions.spec.js

# Test database interactions
npx playwright test tests/playwright/database-validation.spec.js
```

## 🛠️ Troubleshooting

### Common Issues & Solutions

#### 1. Port Already in Use
```bash
# Check what's using the port
lsof -i :8000

# Kill the process
kill -9 <PID>

# Or let the init script handle it
./init-project.sh
```

#### 2. Redis Connection Failed
```bash
# Start Redis
redis-server --daemonize yes

# Test connection
redis-cli ping

# Restart Horizon
php artisan horizon:terminate
php artisan horizon
```

#### 3. Cookie Generation Fails
```bash
# Test manual cookie generation
node cookie-generator.js

# Check internet connection
curl -I https://onlyfans.com

# Add proxy if needed
echo 'ONLYFANS_PROXIES=http://user:pass@proxy1.com:8080' >> .env
```

#### 4. Database Migration Errors
```bash
# Reset and migrate
php artisan migrate:reset
php artisan migrate

# Check database permissions
ls -la database/
```

#### 5. Vite Build Fails
```bash
# Clear node modules and reinstall
rm -rf node_modules package-lock.json
npm install

# Clear Laravel caches
php artisan view:clear
php artisan config:clear
```

#### 6. Queue Jobs Not Processing
```bash
# Clear failed jobs
php artisan queue:clear

# Restart queue worker
php artisan queue:restart

# Check queue status
php artisan queue:status
```

### Debug Mode

Enable detailed logging for troubleshooting:
```bash
# Add to .env
echo "APP_DEBUG=true" >> .env
echo "LOG_LEVEL=debug" >> .env

# Monitor logs
tail -f storage/logs/laravel.log
```

## 📋 Requirements

### System Requirements
- **PHP**: 8.2 or higher
- **Node.js**: 18.0 or higher
- **Composer**: Latest version
- **SQLite**: Default (or MySQL/PostgreSQL)

### Browser Automation
- **Playwright**: For scraping automation
- **Chrome/Chromium**: Browser for automation

### Optional but Recommended
- **Redis**: For queue processing
- **Supervisor**: For production queue management
- **Residential Proxies**: For enhanced scraping reliability

## 🚀 Advanced Usage

### Custom Configuration

#### Environment Variables
```bash
# Scraping settings
ONLYFANS_DELAY_MIN=1000          # Minimum delay between requests (ms)
ONLYFANS_DELAY_MAX=3000          # Maximum delay between requests (ms)

# Proxy settings
ONLYFANS_PROXIES=http://user:pass@proxy1.com:8080,http://user:pass@proxy2.com:8080

# Debug settings
APP_DEBUG=true
LOG_LEVEL=debug
```

#### Queue Configuration
```bash
# Adjust queue settings in config/horizon.php
'defaults' => [
    'supervisor-1' => [
        'maxProcesses' => 5,      # More workers for heavy scraping
        'balanceMaxShift' => 1,
        'balanceCooldown' => 3,
    ],
],
```

### Production Deployment

#### 1. Environment Setup
```bash
# Production .env settings
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Use Redis for production
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
```

#### 2. Process Management
```bash
# Use Supervisor for production queues
sudo apt-get install supervisor

# Configure supervisor for Horizon
# /etc/supervisor/conf.d/horizon.conf
[program:horizon]
process_name=%(program_name)s
command=php /path/to/artisan horizon
directory=/path/to/project
autostart=true
autorestart=true
```

#### 3. Web Server Configuration
```nginx
# Nginx configuration
server {
    listen 80;
    server_name yourdomain.com;
    root /path/to/public;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### Monitoring & Maintenance

#### Health Checks
```bash
# Application health
curl http://127.0.0.1:8000/health

# Queue status
php artisan horizon:status

# Database status
php artisan tinker --execute="echo \DB::connection()->getPdo() ? 'Connected' : 'Failed';"
```

#### Regular Maintenance
```bash
# Daily maintenance script
#!/bin/bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:clear
php artisan horizon:terminate
php artisan horizon
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/amazing-feature`
3. Commit changes: `git commit -m 'Add amazing feature'`
4. Push to branch: `git push origin feature/amazing-feature`
5. Open a Pull Request

### Development Guidelines
- Follow PSR-12 coding standards
- Add tests for new features
- Update documentation
- Run full test suite before PR

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## ⚠️ Disclaimer

This tool is for educational and research purposes only. Users are responsible for complying with OnlyFans' Terms of Service and applicable laws. The developers are not responsible for any misuse of this software.

---

**🎉 Happy Scraping!** Built with ❤️ using Laravel, Playwright, and modern web technologies.

## 📋 Prerequisites

Before you begin, ensure you have the following installed:

### System Requirements
- **PHP**: 8.2 or higher
- **Node.js**: 18.0 or higher
- **Composer**: Latest stable version
- **npm/yarn**: Latest stable version
- **SQLite** or your preferred database
- **Redis**: For queue processing (optional but recommended)

### Browser Automation
- **Playwright** for browser automation
- **Chrome/Chromium** browser

### Optional (Recommended)
- **Redis Server** for queue processing
- **Supervisor** for managing queue workers
- **Nginx/Apache** for production deployment

## 🚀 Quick Start (One-Click Setup)

### ⚡ Option 1: Auto-Initialization (Recommended)

Run the initialization script that handles everything automatically:

```bash
# Make script executable (first time only)
chmod +x init-project.sh

# Run auto-setup (handles everything!)
./init-project.sh
```

**What the script does:**
- ✅ Checks and installs PHP, Node.js, Redis
- ✅ Installs all PHP & Node.js dependencies
- ✅ Sets up database with migrations
- ✅ Configures environment variables
- ✅ Starts Laravel server, Horizon, and Redis
- ✅ Provides access URLs and login credentials

**Access your application:**
- 🌐 **Web Interface**: http://127.0.0.1:8000/admin
- 📊 **Horizon Dashboard**: http://127.0.0.1:8000/horizon
- 🔑 **Login**: admin@example.com / password

### 🛠️ Option 2: Manual Setup

If you prefer manual installation:

```bash
# 1. Install dependencies
composer install
npm install

# 2. Setup environment
cp .env.example .env
php artisan key:generate

# 3. Setup database
touch database/database.sqlite
php artisan migrate

# 4. Install Playwright browsers
npx playwright install

# 5. Build assets
npm run build

# 6. Start services
php artisan serve &
php artisan horizon &
redis-server --daemonize yes
```

### 🎯 Start Scraping Immediately

Once setup is complete, start scraping:

```bash
# Method 1: Web Interface (Recommended)
# Go to http://127.0.0.1:8000/admin
# Navigate to Profiles → Click "Scrap 10 New Profiles"

# Method 2: Command Line
php bin/scrape-to-get-profiles --count=10 --json

# Method 3: Laravel Tinker
php artisan tinker
>>> app(\App\Modules\Scraper\Services\NewProfileDiscovery::class)->discoverNewProfiles(10)

# Method 4: Test Cookie Generation
node cookie-generator.js
```

## ⚙️ Auto-Initialization Script

### 🚀 What is `init-project.sh`?

The **auto-initialization script** is a comprehensive setup tool that handles the entire project setup automatically:

```bash
# One command sets up everything!
./init-project.sh
```

### ✅ What It Does

#### 🔍 System Checks
- ✅ Verifies PHP 8.1+ installation
- ✅ Checks Composer availability
- ✅ Validates Node.js 16+ presence
- ✅ Confirms npm installation
- ✅ Auto-installs Redis if missing

#### 📦 Dependency Installation
- ✅ Installs PHP dependencies (`composer install`)
- ✅ Installs Node.js packages (`npm install`)
- ✅ Sets up optimized autoloader

#### 🗄️ Database Setup
- ✅ Creates SQLite database file
- ✅ Runs all database migrations
- ✅ Optional database seeding

#### ⚙️ Configuration
- ✅ Creates `.env` from `.env.example`
- ✅ Generates secure application key
- ✅ Clears and rebuilds Laravel caches

#### 🌐 Service Management
- ✅ Starts Redis server (background)
- ✅ Launches Laravel Horizon (background)
- ✅ Starts Laravel development server (background)
- ✅ Saves process IDs for cleanup

#### 🎨 Frontend Assets
- ✅ Builds production assets (optional)
- ✅ Creates storage symbolic links

### 📋 Usage Examples

#### First-Time Setup
```bash
# Make executable (first time only)
chmod +x init-project.sh

# Run full setup
./init-project.sh
```

#### Interactive Mode
```bash
# Script will ask for confirmation on optional steps
./init-project.sh
```

#### Non-Interactive Mode
```bash
# For automated deployments (assumes yes to all prompts)
echo "y" | ./init-project.sh
```

### 🔧 What You Get After Running

```
==================================================
🎉 PROJECT INITIALIZATION COMPLETE!
==================================================

🌐 Services running:
   📡 Laravel Server: http://127.0.0.1:8000
   📊 Horizon Dashboard: http://127.0.0.1:8000/horizon
   🔴 Redis: Running

👤 Admin access:
   📧 Email: admin@example.com
   🔑 Password: password

📁 Project location: /path/to/onlyfansapi

==================================================
📖 HOW TO USE THE SCRAPER:
==================================================

1️⃣  Open browser and go to: http://127.0.0.1:8000/admin
2️⃣  Login with admin credentials
3️⃣  Navigate to 'Profiles' section
4️⃣  Click 'Scrap 10 New Profiles' action
5️⃣  Monitor progress in Horizon dashboard
6️⃣  Check results in database and notifications
```

### 🧹 Cleanup Instructions

```bash
# Stop all services
pkill -f "php.*serve" && pkill -f "php.*horizon"

# Stop Redis
redis-cli shutdown

# Restart services
./init-project.sh
```

### 🐛 Troubleshooting

#### Script Won't Run
```bash
# Check permissions
ls -la init-project.sh

# Make executable
chmod +x init-project.sh
```

#### Services Won't Start
```bash
# Check if ports are in use
lsof -i :8000

# Kill conflicting processes
pkill -f "php.*serve"
```

#### Dependencies Missing
```bash
# Manual dependency installation
composer install
npm install
redis-server --daemonize yes
```

### 💡 Advanced Usage

#### Custom Configuration
```bash
# Edit .env before running script
cp .env.example .env
# Add your custom settings to .env
./init-project.sh
```

#### Development Mode
```bash
# For development with hot reloading
npm run dev &
./init-project.sh
```

The initialization script makes setup **effortless** - just run it and start scraping! 🎉

## 🔧 Configuration

### 🍪 Automatic Cookie Management (No Manual Setup Required!)

**Great News!** The system now handles authentication automatically:

#### ✅ How It Works
- **Zero Configuration**: No manual cookie extraction needed
- **Automatic Generation**: Cookies are generated automatically using Playwright
- **Smart Caching**: Cookies are cached for 1 hour and refreshed automatically
- **Anti-Bot Protection**: Built-in evasion techniques prevent detection

#### 🔧 Optional Enhancements

**Add Residential Proxies for Better Success:**
```bash
# Edit .env file
echo 'ONLYFANS_PROXIES=http://user:pass@proxy1.com:8080,http://user:pass@proxy2.com:8080' >> .env
```

**Manual Cookie Override (Optional):**
```bash
# If you prefer to use your own cookies
echo 'ONLYFANS_SESSION_COOKIE=your_manual_cookie_here' >> .env
```

**The auto-initialization script sets up everything automatically!** 🎉

### Database Configuration

The application supports multiple database backends:

```env
# SQLite (default - easiest setup)
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite

# MySQL/PostgreSQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=onlyfans_api
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### Queue Configuration

For production use, configure Redis and Horizon:

```env
# Redis Configuration
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Queue Settings
QUEUE_CONNECTION=redis
HORIZON_MEMORY=128
HORIZON_TIMEOUT=60
```

## 🎯 Usage

### 🌐 Method 1: Web Interface (Easiest)

1. **Access Admin Panel**
   ```
   URL: http://127.0.0.1:8000/admin
   Email: admin@example.com
   Password: password
   ```

2. **Navigate to Profiles Section**
   - Click "Profiles" in the sidebar menu
   - View the profiles table

3. **Start Discovery - Scrap 10 New Profiles**
   - Look for the action buttons at the top of the profiles table
   - Click the **"Scrap 10 New Profiles"** button
   - The system will automatically:
     - Generate session cookies
     - Discover new profiles from OnlyFans
     - Store them in the database
     - Show success notifications

4. **Scrape Existing Profiles**
   - Select profiles in the table (checkboxes)
   - Click **"Scrape Selected Profiles"** button
   - Monitor progress in notifications

5. **Monitor Progress**
   - Check the bell icon (🔔) for notifications
   - Visit `http://127.0.0.1:8000/horizon` for detailed job monitoring

### 💻 Method 2: Command Line

#### Discover New Profiles (Recommended)
```bash
# Discover and store 10 new profiles
php bin/scrape-to-get-profiles --count=10 --json

# Discover 5 profiles with human-readable output
php bin/scrape-to-get-profiles --count=5

# Custom count
php bin/scrape-to-get-profiles --count=25 --json
```

#### Test Cookie Generation
```bash
# Test if cookie generation is working
node cookie-generator.js
```

#### Laravel Tinker (Advanced)
```bash
php artisan tinker

# Manual discovery
>>> app(\App\Modules\Scraper\Services\NewProfileDiscovery::class)->discoverNewProfiles(10)

# Check cookie manager status
>>> app(\App\Modules\Scraper\Services\CookieManager::class)->getStats()

# Dispatch job manually
>>> \App\Jobs\DiscoverNewProfilesJob::dispatch(10);
```

### 🔌 Method 3: API Endpoints

#### Start Profile Discovery
```bash
curl -X POST http://127.0.0.1:8000/api/scraping/discover \
  -H "Content-Type: application/json" \
  -d '{"count": 10}'
```

#### Get Scraping Status
```bash
curl http://127.0.0.1:8000/api/scraping/status
```

#### Get Available Profiles
```bash
curl http://127.0.0.1:8000/api/profiles
```

#### Get Profile by Username
```bash
curl http://127.0.0.1:8000/api/profiles/username123
```

### 📊 Monitoring & Verification

#### Check Database Results
```bash
# Count total profiles
php artisan tinker --execute="echo 'Total profiles: ' . \App\Models\Profile::count();"

# View recent profiles
php artisan tinker --execute="\App\Models\Profile::latest()->take(5)->get(['username', 'method', 'created_at'])->each(function(\$p) { echo \$p->username . ' (' . \$p->method . ') - ' . \$p->created_at->diffForHumans() . PHP_EOL; });"
```

#### Monitor Logs
```bash
# Real-time log monitoring
tail -f storage/logs/laravel.log

# Search for scraping activity
grep -i "scraper\|discovery\|cookie" storage/logs/laravel.log
```

## 🧪 Testing

### Run Full Test Suite
```bash
# Run all tests
./vendor/bin/phpunit

# Run with coverage report
./vendor/bin/phpunit --coverage-html=reports/coverage

# Run specific test suite
./vendor/bin/phpunit --testsuite=Unit
```

### Static Analysis
```bash
# Run PHPStan
./vendor/bin/phpstan analyse

# Run PHPStan with specific configuration
./vendor/bin/phpstan analyse --memory-limit=2G
```

### Code Quality
```bash
# Fix code style issues
./vendor/bin/php-cs-fixer fix

# Check for code style violations
./vendor/bin/php-cs-fixer fix --dry-run
```

## 🔄 Queue Management

### Start Queue Processing
```bash
# Start Horizon dashboard
php artisan horizon

# Process queues manually
php artisan queue:work --queue=profile_scraper

# Monitor failed jobs
php artisan queue:failed
```

### Horizon Dashboard
Visit `http://localhost:8000/horizon` to monitor:
- Active jobs
- Failed jobs
- Job metrics
- Queue performance

## 🔍 Search Configuration

The application uses Laravel Scout for profile searching:

### Database Driver (Default)
```env
SCOUT_DRIVER=database
```

### Algolia (Production)
```env
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_secret_key
```

## 🏗️ Architecture

### Modular Structure
```
app/
├── Modules/
│   ├── Frontend/          # Admin panel & API controllers
│   ├── ProxyHttp/         # HTTP client & proxy management
│   └── Scraper/           # Scraping logic & browser automation
├── Jobs/                  # Background job processing
├── Models/               # Database models
└── Console/Commands/     # Artisan commands
```

### Key Components

- **Frontend Module**: Filament admin panel, API controllers, dashboard widgets
- **ProxyHttp Module**: HTTP client abstraction, proxy rotation, user agent management
- **Scraper Module**: OnlyFans scraping logic, browser automation, profile parsing
- **Job System**: Asynchronous profile scraping and discovery
- **Search System**: Full-text search with Scout integration

## 🚀 Deployment

### Production Checklist

1. **Environment Variables**:
   - Set `APP_ENV=production`
   - Configure production database
   - Set secure `APP_KEY`
   - Configure production Redis

2. **Dependencies**:
   ```bash
   composer install --optimize-autoloader --no-dev
   npm run build
   ```

3. **Database**:
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

4. **Queue Processing**:
   ```bash
   # Install Supervisor for queue processing
   sudo apt-get install supervisor
   # Configure supervisor for Laravel Horizon
   ```

5. **Web Server**:
   - Configure Nginx/Apache for Laravel
   - Set up SSL certificates
   - Configure proper permissions

### Docker Support

The application includes Docker support for easy deployment:

```bash
# Build and run with Docker
docker-compose up -d

# Run migrations in container
docker-compose exec app php artisan migrate
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/amazing-feature`
3. Commit your changes: `git commit -m 'Add amazing feature'`
4. Push to the branch: `git push origin feature/amazing-feature`
5. Open a Pull Request

### Development Guidelines

- Follow PSR-12 coding standards
- Add tests for new features
- Update documentation
- Run full test suite before submitting PR

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## ⚠️ Disclaimer

This tool is for educational and research purposes only. Users are responsible for complying with OnlyFans' Terms of Service and applicable laws. The developers are not responsible for any misuse of this software.

## 🆘 Troubleshooting

### Common Issues

#### Playwright Browser Installation
```bash
# Reinstall Playwright browsers
npx playwright install --force

# Check browser installation
npx playwright install-deps
```

#### Redis Connection Issues
```bash
# Test Redis connection
redis-cli ping

# Check Redis service status
sudo systemctl status redis-server
```

#### Database Migration Errors
```bash
# Reset and rerun migrations
php artisan migrate:reset
php artisan migrate

# Check database permissions
ls -la database/
```

#### Queue Processing Not Working
```bash
# Clear cache and restart queues
php artisan config:clear
php artisan queue:restart

# Check queue status
php artisan queue:status
```

## 📚 Additional Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Filament Documentation](https://filamentphp.com/docs)
- [Playwright Documentation](https://playwright.dev/)
- [Laravel Horizon Documentation](https://laravel.com/docs/horizon)
- [Laravel Scout Documentation](https://laravel.com/docs/scout)

---

<p align="center">Built with ❤️ using Laravel, Playwright, and modern web technologies</p>
