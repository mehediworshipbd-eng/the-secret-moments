#!/usr/bin/env bash
# Update the live site from GitHub main. Run on the server:
#   bash ~/domains/thesecretmoments.com/app/laravel/deploy/update.sh
# Steps: database backup, new code, packages, migrations, caches. Uploaded photos and .env are never touched.
set -euo pipefail
cd "$(dirname "$0")/.."
# Hostinger turns proc_open off; Composer and Laravel need it on the command line only
PHP="php -d disable_functions="
OLD=$(git rev-parse --short HEAD)
bash deploy/backup-db.sh
trap '$PHP artisan up || true; echo "UPDATE FAILED. Previous code version: $OLD"' ERR
$PHP artisan down --retry=30
git fetch --quiet origin main
git merge --ff-only --quiet origin/main
$PHP "$(readlink -f "$(command -v composer)")" install --no-dev --optimize-autoloader --no-interaction --quiet
$PHP artisan migrate --force
$PHP artisan cache:clear
$PHP artisan optimize
$PHP artisan up
echo "Updated $OLD -> $(git rev-parse --short HEAD)"
