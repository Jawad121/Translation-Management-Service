#!/bin/bash

echo "========================================="
echo "Translation Management System - Setup Test"
echo "========================================="
echo ""

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    echo "❌ Error: artisan file not found. Please run this script from the project root."
    exit 1
fi

echo "✓ Project directory verified"

# Check PHP version
echo ""
echo "Checking PHP version..."
php -v | head -n 1

# Check if database is configured
echo ""
echo "Checking database configuration..."
if grep -q "DB_DATABASE=transaltions_system" .env; then
    echo "✓ Database configured in .env"
else
    echo "⚠ Warning: Database not configured properly in .env"
fi

# Check if migrations are run
echo ""
echo "Checking database tables..."
php artisan db:show 2>/dev/null || echo "⚠ Unable to connect to database. Make sure MySQL is running."

# List available routes
echo ""
echo "API Routes:"
echo "==========="
php artisan route:list --path=api | head -n 20

# Show migration status
echo ""
echo "Migration Status:"
echo "================="
php artisan migrate:status

echo ""
echo "========================================="
echo "Setup Instructions:"
echo "========================================="
echo ""
echo "1. Make sure MySQL is running"
echo "2. Create database: CREATE DATABASE transaltions_system;"
echo "3. Run migrations: php artisan migrate"
echo "4. Populate test data: php artisan translations:populate 10000"
echo "5. Start server: php artisan serve"
echo "6. Test API: http://localhost:8000/api/export?language=en"
echo ""
echo "For full documentation, see API_DOCUMENTATION.md"
echo "========================================="
