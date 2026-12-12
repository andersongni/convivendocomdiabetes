#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
unset COMPOSE_FILE COMPOSE_PROJECT_NAME || true

bash scripts/editorial-checksums.sh | tee local-snapshots/main-after-baseline-2-checksums.txt
echo "---- vs before ----"
diff -u \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/main-before-baseline-2-checksums.txt) \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/main-after-baseline-2-checksums.txt)
echo "CHECKSUMS_UNCHANGED"
echo "---- vs snapshot ----"
diff -u \
  <(grep -E '^(posts_|yoast_|alt_|term_)' backup-local-20261211-2355-checksums.txt) \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/main-after-baseline-2-checksums.txt)
echo "CHECKSUMS_MATCH_SNAPSHOT"
curl -sL -o /dev/null -w "MAIN_HTTP=%{http_code}\n" "http://127.0.0.1:8080/"
docker compose exec -T wordpress printenv CCD_LOCAL_SAFE_MODE
docker compose ps -a --format '{{.Service}} {{.Status}}' | grep -i cron || echo "wp-cron: not running"
