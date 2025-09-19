#!/bin/bash

echo "Setting up MySQL for OnlyFans API..."

# Start MySQL service if not running
sudo systemctl start mysql 2>/dev/null || sudo service mysql start 2>/dev/null

# Secure MySQL installation
echo "Securing MySQL installation..."
sudo mysql_secure_installation

# Create database and user
echo "Creating database and user..."
sudo mysql -u root -p << EOF
CREATE DATABASE IF NOT EXISTS onlyfans_api;
CREATE USER IF NOT EXISTS 'onlyfans_user'@'localhost' IDENTIFIED BY 'password123';
GRANT ALL PRIVILEGES ON onlyfans_api.* TO 'onlyfans_user'@'localhost';
FLUSH PRIVILEGES;
EOF

echo "MySQL setup complete!"
echo "Database: onlyfans_api"
echo "User: onlyfans_user"
echo "Password: password123"
echo ""
echo "Please update your .env file with these credentials if desired."
