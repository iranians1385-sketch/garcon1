#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
TARGETS=(
  "$ROOT/storage"
  "$ROOT/bootstrap/cache"
)
for t in "${TARGETS[@]}"; do
  chown -R prdr:daemon "$t" || chown -R "$USER:daemon" "$t"
  find "$t" -type d -exec chmod 2775 {} \;
  find "$t" -type f -exec chmod 664 {} \;
done
# Sticky + ACL on compiled views so both Apache and CLI can rewrite
chmod 2775 "$ROOT/storage/framework/views"
if command -v setfacl >/dev/null; then
  setfacl -R -m u:daemon:rwx -m u:prdr:rwx -m d:u:daemon:rwx -m d:u:prdr:rwx -m d:g::rwx "$ROOT/storage/framework/views"
fi
echo "Storage permissions fixed for Apache (daemon) + CLI."
