#!/usr/bin/env bash
# Emite checksums editoriais (mesma fórmula de scripts/editorial-freeze-check.sh).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'

COMPOSE=(docker compose)
if [ -n "${COMPOSE_FILE:-}" ]; then
  COMPOSE=(docker compose -f "${COMPOSE_FILE}")
fi
if [ -n "${COMPOSE_PROJECT_NAME:-}" ]; then
  COMPOSE+=(-p "${COMPOSE_PROJECT_NAME}")
fi

mysql_q() {
  "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -B "$MYSQL_DATABASE"'
}

mysql_q <<'SQL'
SELECT 'posts_count', COUNT(*) FROM wp_posts
UNION ALL SELECT 'posts_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', ID, post_title, MD5(IFNULL(post_content,'')), MD5(IFNULL(post_excerpt,'')), post_date, post_modified, post_status) ORDER BY ID SEPARATOR '#')) FROM wp_posts
UNION ALL SELECT 'yoast_meta_count', COUNT(*) FROM wp_postmeta WHERE meta_key LIKE '\_yoast_wpseo\_%'
UNION ALL SELECT 'yoast_meta_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', post_id, meta_key, MD5(IFNULL(meta_value,''))) ORDER BY meta_id SEPARATOR '#')) FROM wp_postmeta WHERE meta_key LIKE '\_yoast_wpseo\_%'
UNION ALL SELECT 'alt_count', COUNT(*) FROM wp_postmeta WHERE meta_key = '_wp_attachment_image_alt'
UNION ALL SELECT 'alt_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', post_id, MD5(IFNULL(meta_value,''))) ORDER BY meta_id SEPARATOR '#')) FROM wp_postmeta WHERE meta_key = '_wp_attachment_image_alt'
UNION ALL SELECT 'term_desc_count', COUNT(*) FROM wp_term_taxonomy WHERE description <> ''
UNION ALL SELECT 'term_desc_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', term_taxonomy_id, taxonomy, MD5(IFNULL(description,''))) ORDER BY term_taxonomy_id SEPARATOR '#')) FROM wp_term_taxonomy;
SQL
