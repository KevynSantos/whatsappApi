#!/usr/bin/env bash
set -euo pipefail

sudo apt update
sudo apt install -y python3 python3-pip python3-venv xvfb

python3 -m venv .venv
. .venv/bin/activate

pip install --upgrade pip
pip install -r requirements.txt
playwright install chromium
sudo .venv/bin/playwright install-deps chromium

cp -n .env.example .env || true

echo "Instalacao concluida. Edite .env se precisar e rode: ./scripts/run-with-xvfb.sh"
