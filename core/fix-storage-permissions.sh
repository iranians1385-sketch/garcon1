#!/bin/bash
# Fix Laravel storage permissions for XAMPP (Apache runs as "daemon").
# Run once with: sudo bash fix-storage-permissions.sh

set -e

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
WEB_USER="daemon"

echo "Fixing permissions in ${APP_DIR}/storage and bootstrap/cache …"

chown -R "$(whoami):${WEB_USER}" "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"
find "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" -type d -exec chmod 775 {} \;
find "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" -type f -exec chmod 664 {} \;

# Clear stale compiled views so Apache can regenerate them
php "${APP_DIR}/artisan" view:clear

echo "Done. Both your user and Apache (${WEB_USER}) can now write to storage."
