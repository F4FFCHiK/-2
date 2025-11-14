#!/bin/bash

export PATH="/Applications/XAMPP/xamppfiles/bin:$PATH"

echo "=== RESTful API Setup ==="
echo ""

DB_HOST="localhost"
DB_USER="root"
DB_PASS=""
DB_NAME="api_db"
PORT=8000

if [ -f ".env" ]; then
    source .env
fi

echo "Checking MySQL connection..."
if ! mysql -h "$DB_HOST" -u "$DB_USER" ${DB_PASS:+-p"$DB_PASS"} -e "SELECT 1" > /dev/null 2>&1; then
    echo "Error: Cannot connect to MySQL. Please check your credentials in config/Database.php"
    exit 1
fi

echo "Creating database and tables..."
mysql -h "$DB_HOST" -u "$DB_USER" ${DB_PASS:+-p"$DB_PASS"} < sql/schema.sql

if [ $? -eq 0 ]; then
    echo "Database setup completed successfully!"
else
    echo "Error: Database setup failed"
    exit 1
fi

echo ""
echo "API Key: test_api_key_12345"
echo ""
echo "Starting PHP development server on port $PORT..."
echo "API available at: http://localhost:$PORT/api/reviews"
echo ""
echo "Press Ctrl+C to stop the server"
echo ""

php -S localhost:$PORT

