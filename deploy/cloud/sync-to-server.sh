#!/usr/bin/env bash
set -euo pipefail

# Sync project to cloud server.
# Includes build/ (Vite dist). Skips vendor, node_modules, env, storage, and Laravel cache.
#
# Usage:
#   ./deploy/cloud/sync-to-server.sh user@your-server:/var/www/call
#
# Optional env vars:
#   DRY_RUN=1          Preview changes without copying
#   EXCLUDE_NODE=1     Skip core/node_modules (default: 1)
#   EXCLUDE_NODE=0     Include core/node_modules

if [[ $# -lt 1 ]]; then
  echo "Usage: $0 user@host:/remote/path"
  echo "Example: $0 root@195.177.255.121:/var/www/call"
  exit 1
fi

REMOTE="${1%/}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"

EXCLUDE_NODE="${EXCLUDE_NODE:-1}"

RSYNC_OPTS=(
  -avz
  --delete
  --filter='P storage/'
  --filter='P core/storage/'
  --exclude 'storage/'
  --exclude 'core/storage/'
  --exclude 'vendor/'
  --exclude 'core/vendor/'
  --exclude 'core/.env'
  --exclude 'core/.env.*'
  --exclude '.git/'
  --exclude '.sentry-native/'
  --exclude 'core/De.zip'
  --exclude 'core/bootstrap/cache/*.php'
  --exclude 'mobile/node_modules/'
  --exclude 'mobile/android/build/'
  --exclude 'mobile/android/app/build/'
  --exclude 'mobile/android/.gradle/'
  --exclude 'mobile/.android-sdk/'
  --exclude 'mobile/.jdk/'
  --exclude 'mobile/ios/'
)

if [[ "$EXCLUDE_NODE" == "1" ]]; then
  RSYNC_OPTS+=(--exclude 'core/node_modules/')
fi

if [[ "${DRY_RUN:-0}" == "1" ]]; then
  RSYNC_OPTS+=(--dry-run)
  echo "[DRY RUN] No files will be copied."
fi

echo "Source:      $APP_ROOT"
echo "Destination: $REMOTE"
echo "Includes:    build/ (frontend dist)"
echo "Excludes:    storage/ (protected), core/storage/ (protected)"
echo "             vendor/, core/vendor/, core/.env"
echo "             core/bootstrap/cache/*.php"
[[ "$EXCLUDE_NODE" == "1" ]] && echo "             core/node_modules/"
echo

REMOTE_HOST="${REMOTE%:*}"
REMOTE_PATH="${REMOTE#*:}"

sync_with_tar() {
  if [[ -z "$REMOTE_HOST" || -z "$REMOTE_PATH" || "$REMOTE_HOST" == "$REMOTE" ]]; then
    echo "[ERROR] Invalid REMOTE format. Use user@host:/path"
    exit 1
  fi

  local tar_excludes=(
    --exclude='./storage'
    --exclude='./core/storage'
    --exclude='./vendor'
    --exclude='./core/vendor'
    --exclude='./core/.env'
    --exclude='./core/.env.*'
    --exclude='./.git'
    --exclude='./.sentry-native'
    --exclude='./core/De.zip'
    --exclude='./core/bootstrap/cache/*.php'
    --exclude='./mobile/node_modules'
    --exclude='./mobile/android/build'
    --exclude='./mobile/android/app/build'
    --exclude='./mobile/android/.gradle'
    --exclude='./mobile/.android-sdk'
    --exclude='./mobile/.jdk'
    --exclude='./mobile/ios'
  )

  if [[ "$EXCLUDE_NODE" == "1" ]]; then
    tar_excludes+=(--exclude='./core/node_modules')
  fi

  if [[ "${DRY_RUN:-0}" == "1" ]]; then
    echo "[DRY RUN] tar sync preview (files that would be sent):"
    tar czf - "${tar_excludes[@]}" -C "$APP_ROOT" . | tar tzf - | head -50
    echo "... (truncated)"
    return 0
  fi

  echo "[INFO] Using tar over ssh (Windows fallback)."
  tar czf - "${tar_excludes[@]}" -C "$APP_ROOT" . | ssh "$REMOTE_HOST" "mkdir -p '$REMOTE_PATH' && tar xzf - -C '$REMOTE_PATH'"
}

if command -v rsync >/dev/null 2>&1; then
  if ! rsync "${RSYNC_OPTS[@]}" "$APP_ROOT/" "$REMOTE/"; then
    echo "[WARN] rsync failed; retrying transfer with tar over ssh."
    sync_with_tar
  fi
else
  sync_with_tar
fi

echo
echo "[DONE] Sync finished."
if [[ "${SKIP_DEPLOY_HINT:-0}" != "1" ]]; then
  echo "Deploy on server:"
  echo "  ssh ${REMOTE%:*} \"cd ${REMOTE#*:} && REMOTE_DEPLOY=1 SKIP_NPM_BUILD=1 APP_ROOT=\\\$PWD APP_USER=www-data APP_GROUP=www-data ./deploy/cloud/deploy.sh\""
  echo
  echo "Or from local:"
  echo "  ./deploy/cloud/push.sh $REMOTE"
fi
