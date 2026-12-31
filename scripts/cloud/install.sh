#!/usr/bin/env bash
# Idempotent Cloud Agent install: deps + Docker image warmup. No dump import.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

echo "[cloud-install] repo=$ROOT"
bash "$ROOT/scripts/cloud/prepare-files.sh"

echo "[cloud-install] composer install"
composer install --no-interaction --prefer-dist --no-progress

echo "[cloud-install] e2e npm ci + Playwright Chromium"
(
  cd e2e
  npm ci --no-fund --no-audit
  npx playwright install --with-deps chromium
)

if command -v docker >/dev/null 2>&1; then
  sudo service docker start >/dev/null 2>&1 || true
  for i in $(seq 1 30); do
    if sudo docker info >/dev/null 2>&1; then
      sudo chmod 666 /var/run/docker.sock 2>/dev/null || true
      echo "[cloud-install] warming Docker images"
      sudo docker compose pull db redis mailpit || true
      sudo docker compose build wordpress
      break
    fi
    sleep 1
  done
fi

echo "[cloud-install] done"
