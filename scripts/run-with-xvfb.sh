#!/usr/bin/env bash
set -euo pipefail

if [ -f .env ]; then
  set -a
  . ./.env
  set +a
fi

export APP_HOST="${APP_HOST:-0.0.0.0}"
export APP_PORT="${APP_PORT:-8000}"
export DISPLAY="${DISPLAY:-:99}"

if ! pgrep -f "Xvfb ${DISPLAY}" >/dev/null 2>&1; then
  Xvfb "${DISPLAY}" -screen 0 1280x900x24 >/tmp/whatsapp-api-xvfb.log 2>&1 &
fi

if [ -f .venv/bin/activate ]; then
  . .venv/bin/activate
fi

uvicorn app.main:app --host "${APP_HOST}" --port "${APP_PORT}"
