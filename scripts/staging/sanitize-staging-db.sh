#!/usr/bin/env bash
# Sanitize local WordPress DB into a staging-ready dump (no PII/secrets).
# Uses PHP serialize-safe URL rewrite — NEVER SQL REPLACE on option_value.
# Runs inside docker network against a throwaway schema.
set -euo pipefail

STAGING_URL="${1:?staging url}"
OUT="${2:-local-snapshots/staging-data/staging-sanitized.sql}"
RAW="${3:-local-snapshots/staging-data/local-raw.sql}"

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

echo "[sanitize] creating throwaway schema ccd_stg_sanitize..."
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS ccd_stg_sanitize; CREATE DATABASE ccd_stg_sanitize CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"'

echo "[sanitize] importing raw dump..."
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" ccd_stg_sanitize' < "$RAW"

echo "[sanitize] copying PHP sanitizer into db network via wordpress..."
docker compose exec -T wordpress mkdir -p /tmp/ccd-staging
docker compose cp scripts/staging/sanitize-staging-apply.php wordpress:/tmp/ccd-staging/sanitize-staging-apply.php

echo "[sanitize] applying serialize-safe deletions/rewrites..."
# WORDPRESS_DB_* in wordpress container points at main DB; pass throwaway explicitly.
DB_PASS="$(docker compose exec -T db bash -lc 'printf %s "$MYSQL_ROOT_PASSWORD"')"
docker compose exec -T wordpress php /tmp/ccd-staging/sanitize-staging-apply.php \
  --host=db --user=root --pass="$DB_PASS" --db=ccd_stg_sanitize \
  --staging-url="$STAGING_URL"

echo "[sanitize] counting..."
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -B ccd_stg_sanitize' <<'SQL' | tee local-snapshots/staging-data/sanitize-counts.txt
SELECT 'posts', COUNT(*) FROM wp_posts WHERE post_status='publish';
SELECT 'users', COUNT(*) FROM wp_users;
SELECT 'comments', COUNT(*) FROM wp_comments;
SELECT 'noptin_subscribers', COUNT(*) FROM wp_noptin_subscribers;
SELECT 'options', COUNT(*) FROM wp_options;
SELECT 'theme_mods_len', LENGTH(option_value) FROM wp_options WHERE option_name='theme_mods_empowerwp';
SELECT 'has_nav', IF(option_value LIKE '%nav_menu_locations%','yes','no') FROM wp_options WHERE option_name='theme_mods_empowerwp';
SELECT 'WPLANG', option_value FROM wp_options WHERE option_name='WPLANG';
SQL

echo "[sanitize] dumping sanitized..."
docker compose exec -T db bash -lc 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --quick --default-character-set=utf8mb4 ccd_stg_sanitize' \
  | node -e "const fs=require('fs');const w=fs.createWriteStream(process.argv[1]);process.stdin.pipe(w);" "$OUT"

echo "[sanitize] drop throwaway schema..."
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS ccd_stg_sanitize;"'

echo "[sanitize] done -> $OUT"
wc -c "$OUT" || true
