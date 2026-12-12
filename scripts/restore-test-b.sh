#!/usr/bin/env bash
# Teste B — restore .ccdbackup no projeto descartável ccd-restore.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'
export COMPOSE_FILE=docker-compose.restore.yml
export COMPOSE_PROJECT_NAME=ccd-restore
COMPOSE=(docker compose -p ccd-restore -f docker-compose.restore.yml)

CCD="local-snapshots/localhost-2026-12-12-032720.ccdbackup"
EXPECTED_SHA="05aced54f53490cac30670e965d37fa1c480ea4871a3fb935b0fea52a2676185"

echo "== confirm volumes before up =="
docker volume ls --format '{{.Name}}' | grep -E 'ccd-restore_|convivendocomdiabetes_' || true

SIZE="$(wc -c < "${CCD}" | tr -d ' ')"
SHA="$(sha256sum "${CCD}" | awk '{print $1}')"
echo "CCD_SIZE=${SIZE}"
echo "CCD_SHA256=${SHA}"
if [ "${SHA}" != "${EXPECTED_SHA}" ]; then
  echo "FAIL: SHA-256 mismatch" >&2
  exit 1
fi

echo "== up ccd-restore =="
"${COMPOSE[@]}" up -d
# wait healthy
for i in $(seq 1 60); do
  if "${COMPOSE[@]}" exec -T db sh -c 'mysqladmin ping -h localhost -uroot -p"$MYSQL_ROOT_PASSWORD" --silent' >/dev/null 2>&1; then
    break
  fi
  sleep 2
done
# wait apache
for i in $(seq 1 90); do
  code="$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8081/ || true)"
  if [ "${code}" != "000" ]; then
    echo "WP_HTTP=${code}"
    break
  fi
  sleep 2
done

echo "== bootstrap DB (SQL stripped) so plugin can load =="
bash scripts/restore-helpers.sh prep-sql
bash scripts/restore-helpers.sh import-sql
bash scripts/restore-helpers.sh set-urls

echo "== ensure plugin active + sync import class =="
# Host plugin code → volume (restore monta host ro; volume precisa da classe Import atualizada)
"${COMPOSE[@]}" exec -T wordpress sh -c '
  mkdir -p /var/www/html/wp-content/plugins/ccd-backup/includes
  tar -C /host-wordpress/wp-content/plugins/ccd-backup -cf - . | tar -C /var/www/html/wp-content/plugins/ccd-backup -xf -
  echo PLUGIN_SYNC_OK
'
"${COMPOSE[@]}" exec -T wordpress php <<'PHP'
<?php
define('WP_USE_THEMES', false);
require '/var/www/html/wp-load.php';
$plugins = get_option('active_plugins', array());
if (!is_array($plugins)) { $plugins = array(); }
if (!in_array('ccd-backup/ccd-backup.php', $plugins, true)) {
  $plugins[] = 'ccd-backup/ccd-backup.php';
  update_option('active_plugins', array_values($plugins));
  echo "ACTIVATED\n";
} else {
  echo "ALREADY_ACTIVE\n";
}
if (!class_exists('CCD_Backup_Import')) {
  require_once WP_CONTENT_DIR . '/plugins/ccd-backup/ccd-backup.php';
}
echo 'DRIVE=' . (CCD_Backup_Settings::drive_allowed() ? '1' : '0') . "\n";
echo 'SAFE=' . (function_exists('ccd_local_safe_mode_active') && ccd_local_safe_mode_active() ? '1' : '0') . "\n";
echo 'HAS_RUN_SYNC=' . (method_exists('CCD_Backup_Import', 'run_sync') ? '1' : '0') . "\n";
PHP

# Place ccdbackup inside container backups di
"${COMPOSE[@]}" exec -T wordpress sh -c 'mkdir -p /var/www/html/wp-content/ccd-backups && cp /restore-artifacts/localhost-2026-12-12-032720.ccdbackup /var/www/html/wp-content/ccd-backups/ && ls -la /var/www/html/wp-content/ccd-backups/*.ccdbackup'

echo "== run_sync import (real plugin path) =="
START=$(date +%s)
"${COMPOSE[@]}" exec -T wordpress php <<'PHP'
<?php
define('WP_USE_THEMES', false);
@set_time_limit(0);
@ini_set('memory_limit', '-1');
require '/var/www/html/wp-load.php';
if (!class_exists('CCD_Backup_Import')) {
  require_once WP_CONTENT_DIR . '/plugins/ccd-backup/ccd-backup.php';
}
$path = '/var/www/html/wp-content/ccd-backups/localhost-2026-12-12-032720.ccdbackup';
echo "START_IMPORT\n";
$t0 = microtime(true);
$r = CCD_Backup_Import::run_sync($path);
$elapsed = round(microtime(true) - $t0, 2);
if (is_wp_error($r)) {
  echo 'FAIL code=' . $r->get_error_code() . ' msg=' . $r->get_error_message() . " elapsed={$elapsed}s\n";
  $job = CCD_Backup_Progress::get_job();
  if (is_array($job)) {
    echo 'JOB phase=' . ($job['phase'] ?? '') . ' message=' . ($job['message'] ?? '') . "\n";
  }
  exit(1);
}
echo "IMPORT_OK elapsed={$elapsed}s\n";
echo 'HOME_OPT=' . get_option('home') . "\n";
echo 'SITE_OPT=' . get_option('siteurl') . "\n";
echo 'HOME_URL=' . home_url('/') . "\n";
$log = CCD_Backup_Progress::get_log();
foreach (array_slice($log, -8) as $entry) {
  echo 'LOG ' . ($entry['message'] ?? '') . "\n";
}
PHP
END=$(date +%s)
echo "WALL_SECONDS=$((END-START))"

echo "== post-checks =="
bash scripts/editorial-checksums.sh | tee local-snapshots/restore-test-b-checksums.txt
diff -u \
  <(grep -E '^(posts_|yoast_|alt_|term_)' backup-local-20261211-2355-checksums.txt) \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/restore-test-b-checksums.txt) \
  && echo CHECKSUMS_MATCH_SNAPSHOT || echo CHECKSUMS_DIFFER_FROM_SNAPSHOT_NOTE

# .ccdbackup may be newer than SQL snapshot — compare to main live if needed
env -u COMPOSE_FILE -u COMPOSE_PROJECT_NAME bash scripts/editorial-checksums.sh \
  > local-snapshots/main-during-3b-checksums.txt || true
export COMPOSE_FILE=docker-compose.restore.yml COMPOSE_PROJECT_NAME=ccd-restore

SLUG="$(bash scripts/restore-helpers.sh sample-slug | tr -d '\r')"
echo "SLUG=${SLUG}"
curl -s -o local-snapshots/restore-b-home.html -w "HOME_HTTP=%{http_code} SIZE=%{size_download}\n" "http://127.0.0.1:8081/"
curl -s -o local-snapshots/restore-b-post.html -w "POST_HTTP=%{http_code} SIZE=%{size_download}\n" "http://127.0.0.1:8081/${SLUG}/"

"${COMPOSE[@]}" exec -T wordpress sh -c '
  echo -n "UPLOAD_SAMPLE=";
  find /var/www/html/wp-content/uploads -type f \( -name "*.jpg" -o -name "*.png" -o -name "*.webp" -o -name "*.jpeg" \) 2>/dev/null | head -3;
  echo -n "UPLOAD_COUNT=";
  find /var/www/html/wp-content/uploads -type f 2>/dev/null | wc -l;
  echo -n "DRIVE_ALLOWED=";
  php -r "define(\"WP_USE_THEMES\",false); require \"/var/www/html/wp-load.php\"; echo CCD_Backup_Settings::drive_allowed()?\"1\":\"0\";"
  echo
'

# Grep recent PHP logs for googleapis (best-effort)
"${COMPOSE[@]}" logs wordpress --tail 200 2>/dev/null | grep -iE 'googleapis|oauth|drive.google' && echo "WARN: google mention in logs" || echo "NO_GOOGLE_IN_RECENT_LOGS"

curl -sL -o /dev/null -w "MAIN_HTTP=%{http_code}\n" "http://localhost:8080/"
echo "TEST_B_DONE"
