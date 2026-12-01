#!/usr/bin/env bash
set -euo pipefail

# One-shot server setup for the Garcon ASR microservice (faster-whisper).
# Run ON the server after code is synced, or via:
#   ssh root@HOST 'bash -s' < deploy/cloud/setup-asr.sh
#
# Usage on server:
#   APP_ROOT=/var/www/garcon bash deploy/cloud/setup-asr.sh
#
# Env knobs (all optional):
#   ASR_TOKEN         shared secret clients must send as X-ASR-Token
#   ASR_MODEL         faster-whisper model (default: small; medium needs ~3GB RAM)
#   HF_ENDPOINT       HuggingFace mirror for Iran, defaults to hf-mirror.com

APP_ROOT="${APP_ROOT:-/var/www/garcon}"
ASR_DIR="$APP_ROOT/deploy/asr"
ENV_FILE="$ASR_DIR/.env"
VENV_DIR="$ASR_DIR/.venv"
SUPERVISOR_SRC="$APP_ROOT/deploy/cloud/supervisor-asr.conf"
SUPERVISOR_DST="/etc/supervisor/conf.d/garcon-asr.conf"
ASR_TOKEN="${ASR_TOKEN:-$(head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n')}"
ASR_MODEL="${ASR_MODEL:-small}"

if [[ ! -f "$ASR_DIR/app.py" ]]; then
  echo "[ERROR] app.py not found at $ASR_DIR"
  exit 1
fi
if ! command -v python3 >/dev/null; then
  echo "[ERROR] python3 not installed (apt install python3 python3-venv python3-pip)"
  exit 1
fi

echo "[1/6] Ensure .env for the ASR service"
touch "$ENV_FILE"
set_env() {
  local key="$1" val="$2"
  if grep -q "^${key}=" "$ENV_FILE"; then
    sed -i "s|^${key}=.*|${key}=${val}|" "$ENV_FILE"
  else
    printf '%s=%s\n' "$key" "$val" >>"$ENV_FILE"
  fi
}
set_env ASR_MODEL "$ASR_MODEL"
set_env ASR_DEVICE cpu
set_env ASR_COMPUTE_TYPE int8
set_env ASR_TOKEN "$ASR_TOKEN"
set_env ASR_PORT 8092
# HuggingFace is often unreachable from Iranian IPs; default to the mirror.
set_env HF_ENDPOINT "${HF_ENDPOINT:-https://hf-mirror.com}"

echo "[2/6] Create venv + install requirements"
python3 -m venv "$VENV_DIR"
set +u
# shellcheck disable=SC1091
source "$VENV_DIR/bin/activate"
set -u
pip install --upgrade pip >/dev/null
pip install -r "$ASR_DIR/requirements.txt"

echo "[3/6] Pre-download model '$ASR_MODEL' (runs once, ~500MB for small)"
set -a
# shellcheck disable=SC1091
source "$ENV_FILE"
set +a
python - <<PY
from faster_whisper import WhisperModel
WhisperModel("${ASR_MODEL}", device="cpu", compute_type="int8")
print("model cached OK")
PY

echo "[4/6] Install supervisor program"
if [[ ! -f "$SUPERVISOR_SRC" ]]; then
  echo "[ERROR] $SUPERVISOR_SRC missing"
  exit 1
fi
cp "$SUPERVISOR_SRC" "$SUPERVISOR_DST"
supervisorctl reread
supervisorctl update
supervisorctl restart garcon-asr || true

echo "[5/6] Health check"
sleep 3
curl -fsS http://127.0.0.1:8092/health || echo "[WARN] service not answering yet; check: supervisorctl status garcon-asr"

echo "[6/6] Done. Client token (keep secret):"
echo "  ASR_TOKEN=$ASR_TOKEN"
echo "Smoke test:"
echo "  curl -s -H 'X-ASR-Token: <token>' -F audio=@sample.wav https://garcon.pro/asr/v1/transcribe"
