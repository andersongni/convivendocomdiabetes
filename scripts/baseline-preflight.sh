#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
unset COMPOSE_FILE COMPOSE_PROJECT_NAME || true

mkdir -p local-snapshots
bash scripts/editorial-checksums.sh | tee local-snapshots/main-before-baseline-2-checksums.txt
echo "---- vs snapshot ----"
diff -u \
  <(grep -E '^(posts_|yoast_|alt_|term_)' backup-local-20261211-2355-checksums.txt) \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/main-before-baseline-2-checksums.txt)
echo "CHECKSUMS_MATCH_SNAPSHOT"

echo "---- compose ----"
docker compose ps
echo "CCD_LOCAL_SAFE_MODE=$(docker compose exec -T wordpress printenv CCD_LOCAL_SAFE_MODE 2>/dev/null || true)"
echo "CCD_BACKUP_DRIVE_DISABLE=$(docker compose exec -T wordpress printenv CCD_BACKUP_DRIVE_DISABLE 2>/dev/null || true)"

docker compose exec -T wordpress php <<'PHP'
<?php
define('WP_USE_THEMES', false);
require '/var/www/html/wp-load.php';
echo 'DISABLE_WP_CRON=' . (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON ? '1' : '0') . PHP_EOL;
echo 'SAFE=' . (function_exists('ccd_local_safe_mode_active') && ccd_local_safe_mode_active() ? '1' : '0') . PHP_EOL;
if (class_exists('CCD_Backup_Settings')) {
  echo 'DRIVE_ALLOWED=' . (CCD_Backup_Settings::drive_allowed() ? '1' : '0') . PHP_EOL;
} else {
  echo "DRIVE_ALLOWED=n/a\n";
}
PHP

curl -sL -o /dev/null -w "MAIN_HTTP=%{http_code}\n" "http://127.0.0.1:8080/"
curl -sL -o /dev/null -w "MAIN_LOCALHOST_HTTP=%{http_code}\n" "http://localhost:8080/"
echo "wp-cron profile:"
docker compose ps -a --format '{{.Service}} {{.Status}}' | grep -i cron || echo "(not running)"
