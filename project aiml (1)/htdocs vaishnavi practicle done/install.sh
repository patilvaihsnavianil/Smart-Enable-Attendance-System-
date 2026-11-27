#!/bin/bash
#
# Smart Attendance System - Quick Installation Script
# This script automates the basic installation process
#

echo "=========================================="
echo "Smart Attendance System - Installation"
echo "=========================================="
echo ""

# Check if MySQL is installed
if ! command -v mysql &> /dev/null; then
    echo "Error: MySQL is not installed. Please install MySQL first."
    exit 1
fi

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "Error: PHP is not installed. Please install PHP 7.4+ first."
    exit 1
fi

# Get database credentials
echo "Please enter your MySQL credentials:"
read -p "MySQL Host [localhost]: " DB_HOST
DB_HOST=${DB_HOST:-localhost}

read -p "MySQL Username [root]: " DB_USER
DB_USER=${DB_USER:-root}

read -sp "MySQL Password: " DB_PASS
echo ""

read -p "Database Name [attendance_system]: " DB_NAME
DB_NAME=${DB_NAME:-attendance_system}

# Test database connection
echo ""
echo "Testing database connection..."
mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" -e "SELECT 1;" &> /dev/null

if [ $? -ne 0 ]; then
    echo "Error: Failed to connect to MySQL. Please check your credentials."
    exit 1
fi

echo "✓ Database connection successful"

# Create database
echo "Creating database..."
mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" -e "CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

if [ $? -eq 0 ]; then
    echo "✓ Database created: $DB_NAME"
else
    echo "Error: Failed to create database"
    exit 1
fi

# Import schema
echo "Importing database schema..."
mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < schema.sql

if [ $? -eq 0 ]; then
    echo "✓ Schema imported successfully"
else
    echo "Error: Failed to import schema"
    exit 1
fi

# Ask about sample data
read -p "Do you want to import sample data? (y/n) [y]: " IMPORT_SAMPLE
IMPORT_SAMPLE=${IMPORT_SAMPLE:-y}

if [ "$IMPORT_SAMPLE" = "y" ]; then
    echo "Importing sample data..."
    mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < seed.sql
    
    if [ $? -eq 0 ]; then
        echo "✓ Sample data imported successfully"
    else
        echo "Warning: Failed to import sample data"
    fi
fi

# Update configuration file
echo "Updating configuration..."
sed -i "s/define('DB_HOST', 'localhost');/define('DB_HOST', '$DB_HOST');/" config/database.php
sed -i "s/define('DB_NAME', 'attendance_system');/define('DB_NAME', '$DB_NAME');/" config/database.php
sed -i "s/define('DB_USER', 'root');/define('DB_USER', '$DB_USER');/" config/database.php
sed -i "s/define('DB_PASS', '');/define('DB_PASS', '$DB_PASS');/" config/database.php

echo "✓ Configuration updated"

# Create required directories
echo "Creating required directories..."
mkdir -p uploads/face_encodings uploads/student_photos logs reports
chmod -R 777 uploads logs reports

echo "✓ Directories created with proper permissions"

# Get site URL
read -p "Enter your site URL (e.g., http://localhost/attendance-system): " SITE_URL
if [ ! -z "$SITE_URL" ]; then
    sed -i "s|define('SITE_URL', 'http://localhost/attendance-system');|define('SITE_URL', '$SITE_URL');|" config/config.php
    echo "✓ Site URL updated"
fi

echo ""
echo "=========================================="
echo "Installation Complete!"
echo "=========================================="
echo ""
echo "Default Login Credentials:"
echo "--------------------------"
echo "Admin:"
echo "  Username: admin"
echo "  Password: admin123"
echo ""
echo "Teacher:"
echo "  Username: john_teacher"
echo "  Password: admin123"
echo ""
echo "⚠️  IMPORTANT: Change these passwords after first login!"
echo ""
echo "Access your system at: $SITE_URL"
echo ""
echo "For documentation, see README.md"
echo "For API documentation, see API_DOCUMENTATION.md"
echo ""

exit 0
