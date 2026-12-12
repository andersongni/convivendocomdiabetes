#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'
# Garante compose do projeto principal
unset COMPOSE_FILE COMPOSE_PROJECT_NAME || true

bash scripts/editorial-checksums.sh | tee local-snapshots/main-after-3b-checksums.txt
echo "---- vs before 3b ----"
diff -u \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/main-before-3b-checksums.txt) \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/main-after-3b-checksums.txt)
echo "MAIN_CHECKSUMS_UNCHANGED"
curl -sL -o /dev/null -w "MAIN_HTTP=%{http_code}\n" "http://localhost:8080/"
docker compose exec -T wordpress printenv CCD_LOCAL_SAFE_MODE CCD_BACKUP_DRIVE_DISABLE || true
docker compose ps
echo "---- volumes ----"
docker volume ls --format '{{.Name}}' | grep -E 'ccd-restore_|convivendocomdiabetes_' || true
