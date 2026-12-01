#!/usr/bin/env bash
set -euo pipefail

# Production deploy — run on the SERVER after sync (or via push.sh).
#
# Usage:
#   APP_ROOT=/var/www/call APP_USER=www-data APP_GROUP=www-data ./deploy/cloud/deploy.sh
#
# Optional env vars:
#   SKIP_NPM_BUILD=1   Skip npm (use synced build/ from local)
#   REMOTE_DEPLOY=1    Required safety flag when push.sh runs this over SSH

APP_ROOT="${APP_ROOT:-$(pwd)}"
APP_USER="${APP_USER:-www-data}"
APP_GROUP="${APP_GROUP:-www-data}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"

if [[ "$APP_ROOT" == *"lampp/htdocs"* && "${REMOTE_DEPLOY:-0}" != "1" && "${ALLOW_LOCAL_DEPLOY:-0}" != "1" ]]; then
  echo "[ERROR] deploy.sh is for the production server."
  echo "        From local machine use: ./deploy/cloud/push.sh"
  echo "        To force local run: ALLOW_LOCAL_DEPLOY=1 ./deploy/cloud/deploy.sh"
  exit 1
fi

cd "$APP_ROOT"

if [[ ! -f "index.php" || ! -f "core/artisan" ]]; then
  echo "[ERROR] APP_ROOT is not valid: $APP_ROOT"
  exit 1
fi

echo "[1/7] Install PHP dependencies"
cd core
COMPOSER_ALLOW_SUPERUSER=1 "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "[2/7] Ensure .env exists"
if [[ ! -f .env ]]; then
  cp .env.example .env
  echo "[WARN] core/.env created from template. Update it before going live."
fi

echo "[3/7] Run DB migrations"
"$PHP_BIN" artisan migrate --force

cd "$APP_ROOT"

HAS_BUILD=0
if [[ -f "build/manifest.json" ]]; then
  HAS_BUILD=1
fi

if [[ "${SKIP_NPM_BUILD:-0}" == "1" || "$HAS_BUILD" == "1" ]]; then
  echo "[4/7] Frontend build skipped (using synced build/)"
  if [[ "$HAS_BUILD" != "1" ]]; then
    echo "[WARN] build/manifest.json not found. Run npm run build locally and sync again."
  fi
else
  echo "[4/7] Build frontend assets on server"
  if [[ -f "core/package-lock.json" ]]; then
    cd core
    "$NPM_BIN" ci
    "$NPM_BIN" run build
    cd "$APP_ROOT"
  else
    echo "[INFO] core/package-lock.json not found, skipping asset build."
  fi
fi

echo "[5/7] Set writable permissions"
chown -R "$APP_USER":"$APP_GROUP" core/storage core/bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX core/storage core/bootstrap/cache

echo "[6/7] Clear and rebuild Laravel caches"
cd core
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan route:clear
"$PHP_BIN" artisan view:clear
"$PHP_BIN" artisan route:trans:clear 2>/dev/null || true

"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache
# Route cache breaks localized URLs (/fa). Keep routes uncached.
"$PHP_BIN" artisan route:clear
"$PHP_BIN" artisan route:trans:clear 2>/dev/null || true

if "$PHP_BIN" artisan list | grep -q "queue:restart"; then
  echo "[7/8] Restart queue workers"
  "$PHP_BIN" artisan queue:restart || true
else
  echo "[7/8] Queue restart skipped"
fi

echo "[8/8] Restart mobile WebSocket hub (if supervisor is available)"
if command -v supervisorctl >/dev/null 2>&1; then
  supervisorctl reread >/dev/null 2>&1 || true
  supervisorctl update >/dev/null 2>&1 || true
  supervisorctl restart call-mobile-ws >/dev/null 2>&1 \
    || supervisorctl start call-mobile-ws >/dev/null 2>&1 \
    || echo "[WARN] call-mobile-ws not registered yet. Run: APP_ROOT=$APP_ROOT bash deploy/cloud/setup-mobile-ws.sh"
else
  echo "[INFO] supervisorctl not found; start hub manually: php artisan mobile:ws-hub"
fi

# If hub binary/config missing, attempt one-shot installer when root
if [[ "${EUID:-$(id -u)}" -eq 0 && -f "$APP_ROOT/deploy/cloud/setup-mobile-ws.sh" ]]; then
  if ! supervisorctl status call-mobile-ws >/dev/null 2>&1; then
    echo "[8b/8] First-time mobile WS setup"
    APP_ROOT="$APP_ROOT" DOMAIN="${MOBILE_WS_DOMAIN:-garcon.pro}" bash "$APP_ROOT/deploy/cloud/setup-mobile-ws.sh" || true
  fi
fi

echo "[DONE] Deployment tasks completed."
