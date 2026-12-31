#!/usr/bin/env bash
# Export local MySQL + uploads into gitignored artifacts for Cloud Agent.
# Does not change the live localhost database.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

OUT_DIR="local-snapshots/cloud-data"
RAW="$OUT_DIR/local-raw.sql"
OUT="$OUT_DIR/sanitized.sql"
UPLOADS_TGZ="$OUT_DIR/uploads.tgz"
SITE_URL="${CCD_CLOUD_SITE_URL:-http://localhost:8080}"

mkdir -p "$OUT_DIR"

echo "[cloud-export] dumping live local DB (read-only for the app schema)"
if ! docker compose exec -T db mysqladmin ping -h localhost --silent >/dev/null 2>&1; then
  echo "[cloud-export] MySQL local nao esta pronto. Suba o stack com: docker compose up -d"
  exit 1
fi
docker compose exec -T db bash -lc 'mysqldump --protocol=TCP -h127.0.0.1 -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --default-character-set=utf8mb4 "$MYSQL_DATABASE"' > "$RAW"

echo "[cloud-export] sanitizing into throwaway schema ccd_cloud_sanitize"
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS ccd_cloud_sanitize; CREATE DATABASE ccd_cloud_sanitize CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"'
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" ccd_cloud_sanitize' < "$RAW"
docker compose exec -T wordpress mkdir -p /tmp/ccd-cloud
docker compose cp scripts/cloud/sanitize-cloud-apply.php wordpress:/tmp/ccd-cloud/sanitize-cloud-apply.php
DB_PASS="$(docker compose exec -T db bash -lc 'printf %s "$MYSQL_ROOT_PASSWORD"')"
docker compose exec -T wordpress php /tmp/ccd-cloud/sanitize-cloud-apply.php \
  --host=db --user=root --pass="$DB_PASS" --db=ccd_cloud_sanitize \
  --site-url="$SITE_URL"
docker compose exec -T db bash -lc 'mysqldump --protocol=TCP -h127.0.0.1 -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --quick --default-character-set=utf8mb4 ccd_cloud_sanitize' > "$OUT"
docker compose exec -T db bash -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS ccd_cloud_sanitize;"'

echo "[cloud-export] packing uploads"
if [ -d wordpress/wp-content/uploads ]; then
  tar -czf "$UPLOADS_TGZ" -C wordpress/wp-content/uploads .
else
  echo "[cloud-export] uploads dir missing; skip tarball"
fi

rm -f "$RAW"
echo "[cloud-export] wrote $OUT"
ls -lh "$OUT" "$UPLOADS_TGZ" 2>/dev/null || ls -lh "$OUT"
