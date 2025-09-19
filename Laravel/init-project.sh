#!/bin/bash

# OnlyFans Profile Scraper - Project Initialization Script
# This script initializes the project, installs dependencies, and starts all necessary services

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Project root directory
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_ROOT"

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Function to check if a command exists
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Function to check if a service is running
service_running() {
    pgrep -f "$1" >/dev/null 2>&1
}

# Function to check if a port is in use
port_in_use() {
    lsof -Pi :$1 -sTCP:LISTEN -t >/dev/null 2>&1
}

# Function to kill process using a specific port
kill_process_on_port() {
    local port=$1
    local process_name=$2

    if port_in_use "$port"; then
        print_warning "Port $port is already in use. Stopping existing $process_name process..."

        # Get the process ID using the port
        local pid=$(lsof -ti:$port)

        if [ ! -z "$pid" ]; then
            print_status "Killing process $pid on port $port..."
            kill -9 $pid 2>/dev/null || true

            # Wait a moment for the process to die
            sleep 2

            # Check if the port is now free
            if port_in_use "$port"; then
                print_error "Failed to free port $port. Please manually stop the process."
                return 1
            else
                print_success "Successfully freed port $port"
            fi
        fi
    fi

    return 0
}

# Function to kill specific processes by name
kill_process_by_name() {
    local process_pattern=$1
    local process_description=$2

    if pgrep -f "$process_pattern" >/dev/null 2>&1; then
        print_warning "Found running $process_description. Stopping it..."

        # Kill all matching processes
        pkill -f "$process_pattern" 2>/dev/null || true

        # Wait for processes to die
        sleep 3

        # Check if processes are still running
        if pgrep -f "$process_pattern" >/dev/null 2>&1; then
            print_warning "Some $process_description processes may still be running. You may need to stop them manually."
        else
            print_success "Successfully stopped $process_description"
        fi
    fi
}

# Function to wait for service to be ready
wait_for_service() {
    local service_name="$1"
    local check_command="$2"
    local max_attempts=30
    local attempt=1

    print_status "Waiting for $service_name to be ready..."

    while [ $attempt -le $max_attempts ]; do
        if eval "$check_command" >/dev/null 2>&1; then
            print_success "$service_name is ready!"
            return 0
        fi

        echo -n "."
        sleep 1
        ((attempt++))
    done

    print_error "$service_name failed to start within $max_attempts seconds"
    return 1
}

print_status "🚀 OnlyFans Profile Scraper - Project Initialization"
echo "=================================================="

# Check if we're in the right directory
if [ ! -f "composer.json" ] || [ ! -f "package.json" ]; then
    print_error "Error: Not in project root directory. Please run this script from the project root."
    exit 1
fi

print_status "📁 Project root: $PROJECT_ROOT"

# 1. Check and install system dependencies
print_status "🔧 Checking system dependencies..."

# Check PHP
if ! command_exists php; then
    print_error "PHP is not installed. Please install PHP 8.1+ and try again."
    exit 1
fi

PHP_VERSION=$(php -r "echo PHP_VERSION;")
print_success "PHP version: $PHP_VERSION"

# Check Composer
if ! command_exists composer; then
    print_error "Composer is not installed. Please install Composer and try again."
    exit 1
fi

COMPOSER_VERSION=$(composer --version | head -n1)
print_success "Composer: $COMPOSER_VERSION"

# Check Node.js
if ! command_exists node; then
    print_error "Node.js is not installed. Please install Node.js 16+ and try again."
    exit 1
fi

NODE_VERSION=$(node --version)
print_success "Node.js: $NODE_VERSION"

# Check npm
if ! command_exists npm; then
    print_error "npm is not installed. Please install npm and try again."
    exit 1
fi

NPM_VERSION=$(npm --version)
print_success "npm: $NPM_VERSION"

# Database setup - SQLite by default, MySQL as option
print_status "Checking database options..."
print_success "Database: Using SQLite (default) with option to switch to MySQL"

# 2. Install PHP dependencies
print_status "📦 Installing PHP dependencies..."
if [ ! -d "vendor" ]; then
    composer install --no-interaction --optimize-autoloader
    print_success "PHP dependencies installed"
else
    print_success "PHP dependencies already installed"
fi

# 3. Install Node.js dependencies
print_status "📦 Installing Node.js dependencies..."
if [ ! -d "node_modules" ]; then
    npm install
    print_success "Node.js dependencies installed"
else
    print_success "Node.js dependencies already installed"
fi

# Install laravel-vite-plugin if not present
if ! npm list laravel-vite-plugin >/dev/null 2>&1; then
    print_status "📦 Installing Laravel Vite plugin..."
    npm install --save-dev laravel-vite-plugin@^0.8.0
    print_success "Laravel Vite plugin installed"
fi

# Install axios if not present
if ! npm list axios >/dev/null 2>&1; then
    print_status "📦 Installing axios..."
    npm install axios@^1.6.0
    print_success "axios installed"
fi

# 4. Setup environment file
print_status "⚙️  Setting up environment..."
if [ ! -f ".env" ]; then
    if [ -f ".env.example" ]; then
        cp .env.example .env
        print_success ".env file created from .env.example"

        # Generate application key
        php artisan key:generate
        print_success "Application key generated"
    else
        print_error ".env.example file not found. Please create .env file manually."
        exit 1
    fi
else
    print_success ".env file already exists"
fi

# 5. Setup database
print_status "🗄️  Setting up database..."

# Database type selection
echo ""
echo "Select database type:"
echo "1) SQLite (default - recommended for quick setup)"
echo "2) MySQL (requires MySQL server setup)"
echo "3) Skip database setup (use existing)"
echo ""
read -p "Enter your choice (1/2/3): " -n 1 -r
echo

case $REPLY in
    1)
        print_status "Setting up SQLite database..."
        if [ ! -f "database/database.sqlite" ]; then
            touch database/database.sqlite
            print_success "SQLite database file created"
        else
            print_success "SQLite database file already exists"
        fi

        # Ensure SQLite configuration in .env
        sed -i 's/DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
        sed -i 's/DB_DATABASE=.*/# DB_DATABASE=laravel/' .env
        ;;
    2)
        print_status "Setting up MySQL database..."
        print_warning "MySQL setup requires MySQL server to be running"

        # Check if MySQL is available
        if command_exists mysql; then
            print_success "MySQL client found"

            # Try to connect to MySQL
            if mysql -u root -e "SELECT 1;" 2>/dev/null; then
                print_success "MySQL connection successful"

                # Create database
                mysql -u root -e "CREATE DATABASE IF NOT EXISTS onlyfans_api;" 2>/dev/null || {
                    print_warning "Could not create database automatically. Please create 'onlyfans_api' database manually."
                }

                # Update .env for MySQL
                sed -i 's/DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
                sed -i 's/# DB_DATABASE=.*/DB_DATABASE=onlyfans_api/' .env
                sed -i 's/# DB_USERNAME=.*/DB_USERNAME=root/' .env
                sed -i 's/# DB_PASSWORD=.*/DB_PASSWORD=/' .env
            else
                print_error "Cannot connect to MySQL. Please ensure MySQL server is running."
                print_warning "Falling back to SQLite..."
                touch database/database.sqlite
                sed -i 's/DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
            fi
        else
            print_error "MySQL client not found. Installing MySQL client..."
            if command_exists apt-get; then
                sudo apt-get update && sudo apt-get install -y mysql-client
            elif command_exists yum; then
                sudo yum install -y mysql
            fi

            if command_exists mysql; then
                print_success "MySQL client installed. Please restart this script."
            else
                print_error "Could not install MySQL client. Falling back to SQLite..."
                touch database/database.sqlite
            fi
        fi
        ;;
    3)
        print_success "Skipping database setup - using existing configuration"
        ;;
    *)
        print_warning "Invalid choice. Using SQLite as default..."
        if [ ! -f "database/database.sqlite" ]; then
            touch database/database.sqlite
            print_success "SQLite database file created"
        fi
        ;;
esac

# Clear and cache config before running migrations
php artisan config:clear
php artisan cache:clear

# Run database migrations
print_status "Running database migrations..."
if php artisan migrate --force; then
    print_success "Database migrations completed"
else
    print_error "Database migrations failed. Please check your database configuration."
    exit 1
fi

# Seed the database (optional)
read -p "Do you want to seed the database with sample data? (y/N): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    if php artisan db:seed --force; then
        print_success "Database seeded with sample data"
    else
        print_warning "Database seeding failed, but continuing..."
    fi
fi

# 6. Clear and cache Laravel config
print_status "🧹 Clearing and caching Laravel configuration..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

php artisan config:cache
php artisan route:cache
php artisan view:cache

print_success "Laravel caches cleared and rebuilt"

# 7. Configure queues (using database instead of Redis)
print_status "🔄 Configuring queue system..."
print_success "Using database queues (no Redis required)"

# 8. Start Laravel Horizon
print_status "🌅 Starting Laravel Horizon..."
kill_process_by_name "php.*horizon" "Laravel Horizon"

# Start Horizon
php artisan horizon &
HORIZON_PID=$!

# Wait for Horizon to start
wait_for_service "Laravel Horizon" "pgrep -f 'php.*horizon'"

# Save PID for cleanup
echo $HORIZON_PID > .horizon.pid

# 9. Start Laravel development server
print_status "🌐 Starting Laravel development server..."
if kill_process_on_port 8000 "Laravel development server"; then
    php artisan serve --host=127.0.0.1 --port=8000 &
    SERVER_PID=$!

    # Wait for server to start
    wait_for_service "Laravel server" "curl -s http://127.0.0.1:8000 > /dev/null"

    # Save PID for cleanup
    echo $SERVER_PID > .server.pid
else
    print_error "Cannot start Laravel server - port 8000 is still in use"
    exit 1
fi

# 10. Build frontend assets (optional)
read -p "Do you want to build frontend assets? (y/N): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    print_status "🏗️  Building frontend assets..."
    if npm run build 2>/dev/null; then
        print_success "Frontend assets built successfully"
    else
        print_warning "Frontend build failed, but continuing setup..."
        print_warning "You can build assets later with: npm run build"
        print_warning "This won't affect the core scraping functionality"
    fi
fi

# 11. Create storage link
print_status "🔗 Creating storage link..."
php artisan storage:link
print_success "Storage link created"

# 12. Display service information
echo ""
echo "=================================================="
print_success "🎉 PROJECT INITIALIZATION COMPLETE!"
echo "=================================================="
echo ""
echo "🌐 Services running:"
echo "   📡 Laravel Server: http://127.0.0.1:8000"
echo "   📊 Horizon Dashboard: http://127.0.0.1:8000/horizon"
echo "   🗄️  Database Queues: Active (using $(php artisan tinker --execute="echo config('database.default');" | tail -1))"
echo ""
echo "👤 Admin access:"
echo "   📧 Email: admin@example.com"
echo "   🔑 Password: password"
echo ""
echo "📁 Project location: $PROJECT_ROOT"
echo ""

# 13. Instructions for use
echo "=================================================="
print_status "📖 HOW TO USE THE SCRAPER:"
echo "=================================================="
echo ""
echo "1️⃣  Open browser and go to: http://127.0.0.1:8000/admin"
echo "2️⃣  Login with admin credentials"
echo "3️⃣  Navigate to 'Profiles' section"
echo "4️⃣  Click 'Scrap 10 New Profiles' action"
echo "5️⃣  Monitor progress in Horizon dashboard"
echo "6️⃣  Check results in database and notifications"
echo ""
echo "🔧 Manual commands:"
echo "   • Run discovery: php bin/scrape-to-get-profiles --count=10 --json"
echo "   • Clear cache: php artisan cache:clear"
echo "   • Stop services: ./stop-services.sh"
echo "   • Database switch: ./switch-to-mysql.sh or ./switch-to-sqlite.sh"
echo ""

# 14. Cleanup instructions
cat << 'EOF'

==================================================
🧹 CLEANUP INSTRUCTIONS:
==================================================

To stop all services:
1. Press Ctrl+C in terminals running the services, OR
2. Run: pkill -f "php.*serve" && pkill -f "php.*horizon"

To restart services:
• Run: ./init-project.sh

Database Management:
• Switch to MySQL: ./switch-to-mysql.sh
• Switch to SQLite: ./switch-to-sqlite.sh
• MySQL Setup Guide: README-MYSQL-SETUP.md

==================================================
EOF

print_success "Setup complete! Happy scraping! 🚀"
