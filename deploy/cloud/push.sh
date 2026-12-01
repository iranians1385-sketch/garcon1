#!/usr/bin/env bash
set -euo pipefail

# Build locally, sync (with build/), and deploy on server — one command.
#
# Usage:
#   ./deploy/cloud/push.sh
#   ./deploy/cloud/push.sh root@your-server:/var/www/call
#
# Optional env vars:
#   SKIP_BUILD=1     Use existing build/ (do not run npm run build)
#   SKIP_DEPLOY=1    Only build + sync (do not SSH to server)
#   DRY_RUN=1        Preview rsync changes
#   REMOTE=...       Same as first argument
#
# Save your server in deploy/cloud/target (one line) to skip typing it each time.

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"

REMOTE="${1:-${REMOTE:-}}"
if [[ -z "$REMOTE" && -f "$SCRIPT_DIR/target" ]]; then
  REMOTE="$(tr -d '[:space:]' < "$SCRIPT_DIR/target")"
fi

if [[ -z "$REMOTE" ]]; then
  echo "Usage: $0 user@host:/remote/path"
  echo "Example: $0 root@195.177.255.121:/var/www/call"
  echo
  echo "Or save the destination in: deploy/cloud/target"
  exit 1
fi

cd "$APP_ROOT"

if [[ "${SKIP_BUILD:-0}" != "1" ]]; then
  echo "[1/3] Build frontend (npm run build → build/)"
  if [[ ! -f "core/package-lock.json" ]]; then
    echo "[ERROR] core/package-lock.json not found."
    exit 1
  fi
  cd core
  npm run build
  cd "$APP_ROOT"
else
  echo "[1/3] Skip build (SKIP_BUILD=1)"
  if [[ ! -f "build/manifest.json" ]]; then
    echo "[ERROR] build/manifest.json not found. Run without SKIP_BUILD=1 first."
    exit 1
  fi
fi

echo "[2/3] Sync to $REMOTE"
SKIP_DEPLOY_HINT=1 EXCLUDE_NODE=1 "$SCRIPT_DIR/sync-to-server.sh" "$REMOTE"

if [[ "${SKIP_DEPLOY:-0}" == "1" ]]; then
  echo "[DONE] Sync finished (SKIP_DEPLOY=1)."
  exit 0
fi

REMOTE_HOST="${REMOTE%:*}"
REMOTE_PATH="${REMOTE#*:}"

if [[ -z "$REMOTE_HOST" || -z "$REMOTE_PATH" || "$REMOTE_HOST" == "$REMOTE" ]]; then
  echo "[ERROR] Invalid REMOTE format. Use user@host:/path"
  exit 1
fi

echo "[3/3] Deploy on server ($REMOTE_HOST)"
ssh "$REMOTE_HOST" "cd '$REMOTE_PATH' && REMOTE_DEPLOY=1 SKIP_NPM_BUILD=1 APP_ROOT=\$PWD APP_USER=www-data APP_GROUP=www-data ./deploy/cloud/deploy.sh"

echo
echo "[DONE] Push completed."
