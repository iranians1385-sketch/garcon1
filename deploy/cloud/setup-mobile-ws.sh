#!/usr/bin/env bash
set -euo pipefail

# One-shot server setup for mobile realtime WebSocket hub.
# Run ON the server after code is synced, or via:
#   ssh root@HOST 'bash -s' < deploy/cloud/setup-mobile-ws.sh
#
# Usage on server:
#   APP_ROOT=/var/www/garcon bash deploy/cloud/setup-mobile-ws.sh

APP_ROOT="${APP_ROOT:-/var/www/garcon}"
DOMAIN="${DOMAIN:-garcon.pro}"
ENV_FILE="$APP_ROOT/core/.env"
SUPERVISOR_SRC="$APP_ROOT/deploy/cloud/supervisor-mobile-ws.conf"
SUPERVISOR_DST="/etc/supervisor/conf.d/call-mobile-ws.conf"

if [[ ! -f "$APP_ROOT/core/artisan" ]]; then
  echo "[ERROR] artisan not found at $APP_ROOT/core/artisan"
  exit 1
fi

echo "[1/5] Ensure .env realtime keys"
touch "$ENV_FILE"
set_env() {
  local key="$1" val="$2"
  if grep -q "^${key}=" "$ENV_FILE"; then
    sed -i "s|^${key}=.*|${key}=${val}|" "$ENV_FILE"
  else
    printf '\n%s=%s\n' "$key" "$val" >> "$ENV_FILE"
  fi
}

set_env MOBILE_REALTIME true
set_env MOBILE_WS_HOST 127.0.0.1
set_env MOBILE_WS_PORT 8091
set_env MOBILE_WS_PATH /mobile-ws
set_env MOBILE_WS_PUBLIC_URL "wss://${DOMAIN}/mobile-ws"
set_env MOBILE_WS_TOKEN_TTL 3600
set_env MOBILE_WS_POLL_MS 1000
set_env MOBILE_WS_KEEP_DAYS 7
set_env FCM_ENABLED false

echo "[2/5] Migrate outbox table"
cd "$APP_ROOT/core"
php artisan migrate --force --path=database/migrations/2026_08_11_000001_create_mobile_alert_outbox_table.php || php artisan migrate --force
php artisan config:clear
php artisan config:cache

echo "[3/5] Install supervisor program"
if ! command -v supervisorctl >/dev/null 2>&1; then
  echo "  supervisor missing — installing…"
  export DEBIAN_FRONTEND=noninteractive
  apt-get update -qq
  apt-get install -y -qq supervisor
  systemctl enable supervisor >/dev/null 2>&1 || true
  systemctl start supervisor >/dev/null 2>&1 || service supervisor start || true
fi

mkdir -p /etc/supervisor/conf.d
mkdir -p "$APP_ROOT/core/storage/logs"
chown -R www-data:www-data "$APP_ROOT/core/storage" "$APP_ROOT/core/bootstrap/cache" 2>/dev/null || true

if [[ -f "$SUPERVISOR_SRC" ]]; then
  # Rewrite paths to APP_ROOT in case template differs
  sed "s|/var/www/garcon|${APP_ROOT}|g; s|/var/www/call|${APP_ROOT}|g" "$SUPERVISOR_SRC" > "$SUPERVISOR_DST"
else
  cat > "$SUPERVISOR_DST" <<EOF
[program:call-mobile-ws]
command=php -d error_reporting="E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED" ${APP_ROOT}/core/artisan mobile:ws-hub
directory=${APP_ROOT}/core
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=${APP_ROOT}/core/storage/logs/mobile-ws.log
stopwaitsecs=10
EOF
fi

if command -v supervisorctl >/dev/null 2>&1; then
  supervisorctl reread
  supervisorctl update
  supervisorctl restart call-mobile-ws || supervisorctl start call-mobile-ws
  supervisorctl status call-mobile-ws || true
else
  echo "[WARN] supervisorctl still missing — starting hub in background"
  nohup php "$APP_ROOT/core/artisan" mobile:ws-hub >> "$APP_ROOT/core/storage/logs/mobile-ws.log" 2>&1 &
fi

echo "[4/5] Ensure nginx /mobile-ws location"
NGINX_CHANGED=0
for conf in /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*; do
  [[ -f "$conf" ]] || continue
  if grep -q "server_name.*${DOMAIN}" "$conf" 2>/dev/null || grep -q "root ${APP_ROOT}" "$conf" 2>/dev/null; then
    if ! grep -q 'location /mobile-ws' "$conf"; then
      # Insert before first location ~ \.php$
      if grep -q 'location ~ \\.php\$' "$conf"; then
        awk -v block='
    # Mobile realtime alerts
    location /mobile-ws {
        proxy_pass http://127.0.0.1:8091;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 86400;
        proxy_send_timeout 86400;
    }
' '
          /location ~ \\.php\$/ && !done {
            print block
            done=1
          }
          { print }
        ' "$conf" > "${conf}.tmp" && mv "${conf}.tmp" "$conf"
        NGINX_CHANGED=1
        echo "  patched $conf"
      fi
    else
      echo "  already has /mobile-ws: $conf"
    fi
  fi
done

if [[ "$NGINX_CHANGED" == "1" ]]; then
  nginx -t && systemctl reload nginx
fi

echo "[5/5] Health check"
ss -lntp | grep 8091 || netstat -lntp 2>/dev/null | grep 8091 || echo "[WARN] port 8091 not listening yet"
curl -s -o /dev/null -w "http_upgrade_probe:%{http_code}\n" -H "Connection: Upgrade" -H "Upgrade: websocket" "http://127.0.0.1:8091/" || true

echo "[DONE] Mobile WS setup finished for $APP_ROOT"
