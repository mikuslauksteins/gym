#!/usr/bin/env bash
# Brings the server up to date with the latest version on GitHub.
# Run it on the server, in the app's folder, as the user that owns the files:  ./deploy.sh
set -euo pipefail
umask 002 # files stay writable for the web server group
cd "$(dirname "$0")"

git pull --ff-only

composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

# A copy of the database before any change to its tables, kept for 30 days
mkdir -p storage/backups
if [ -f database/database.sqlite ]; then
    cp database/database.sqlite "storage/backups/database-$(date +%Y%m%d-%H%M%S).sqlite"
    find storage/backups -name 'database-*.sqlite' -mtime +30 -delete
fi
php artisan migrate --force

php artisan optimize
echo "Done."
