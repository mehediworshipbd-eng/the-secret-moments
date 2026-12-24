#!/usr/bin/env bash
# Update the live site from GitHub main. Run on the server:
#   bash ~/domains/thesecretmoments.com/app/laravel/deploy/update.sh
# Steps: database backup, new code, packages, migrations, caches. Uploaded photos and .env are never touched.
set -euo pipefail
cd "$(dirname "$0")/.."
OLD=$(git rev-parse --short HEAD)
bash deploy/backup-db.sh
trap 'php artisan up || true; echo "UPDATE FAILED. Previous code version: $OLD"' ERR
php artisan down --retry=30
git fetch --quiet origin main
git merge --ff-only --quiet origin/main
composer install --no-dev --optimize-autoloader --no-interaction --quiet
php artisan migrate --force
php artisan cache:clear
php artisan optimize
php artisan up
echo "Updated $OLD -> $(git rev-parse --short HEAD)"
