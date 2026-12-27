#!/bin/sh
# Runs the Creator video desk on Mac or Linux. Needs PHP 8.3+ and Composer.
set -e
cd "$(dirname "$0")"
command -v php >/dev/null || { echo "PHP 8.3 or newer is needed: https://www.php.net/downloads"; exit 1; }
[ -f vendor/autoload.php ] || composer install --no-interaction
[ -f .env ] || { cp .env.example .env; php artisan key:generate --force; }
[ -f database/database.sqlite ] || { touch database/database.sqlite; php artisan migrate --seed --force; }
echo "Creator video desk is at http://127.0.0.1:8000  (Ctrl+C to stop)"
cd public
exec php -d upload_max_filesize=100M -d post_max_size=110M -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
