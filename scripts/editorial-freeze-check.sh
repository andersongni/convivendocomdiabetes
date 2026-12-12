#!/usr/bin/env bash
# Prova o congelamento editorial (D-1) no WordPress local/CI.
# Local: sem WP-CLI — usa php + wp-load.php no container Compose.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"

CHECKSUM_FILE="${CCD_CHECKSUM_FILE:-backup-local-20261211-2355-checksums.txt}"
if [ ! -f "${CHECKSUM_FILE}" ]; then
  echo "[freeze-check] FAIL: checksums ausentes: ${CHECKSUM_FILE}"
  exit 1
fi

PHP_SRC="${ROOT}/scripts/_tmp-editorial-freeze-check.php"
REMOTE_PHP="/tmp/ccd-editorial-freeze-check.php"
cleanup() { rm -f "${PHP_SRC}"; }
trap cleanup EXIT

# Git Bash no Windows converte /tmp/...; desliga a conversao para docker.
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'

run_php() {
  # stdin evita problemas de path do Git Bash/Windows com docker cp.
  if [ -n "${WP_NAME:-}" ]; then
    docker exec -i "${WP_NAME}" sh -c "cat > '${REMOTE_PHP}'" < "${PHP_SRC}"
    docker exec -i "${WP_NAME}" php "${REMOTE_PHP}"
  else
    docker compose exec -T wordpress sh -c "cat > '${REMOTE_PHP}'" < "${PHP_SRC}"
    docker compose exec -T wordpress php "${REMOTE_PHP}"
  fi
}

mysql_q() {
  docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -B "$MYSQL_DATABASE"'
}

echo "[freeze-check] snapshot options ccd_seo_* ..."
OPTS_BEFORE="$(printf '%s\n' \
  "SELECT option_name, option_value FROM wp_options WHERE option_name IN ('ccd_seo_editorial','ccd_seo_boost','ccd_seo_content','ccd_seo_content_state') ORDER BY option_name;" \
  | mysql_q 2>/dev/null | tr -d '\r' || true)"
echo "[freeze-check] options before:"
echo "${OPTS_BEFORE:-<none>}"

cat > "${PHP_SRC}" <<'PHP'
<?php
require '/var/www/html/wp-load.php';

if ( ! function_exists( 'ccd_editorial_writes_allowed' ) ) {
	fwrite( STDERR, "FAIL: ccd_editorial_writes_allowed missing\n" );
	exit( 1 );
}
if ( ccd_editorial_writes_allowed() ) {
	fwrite( STDERR, "FAIL: writes unexpectedly allowed\n" );
	exit( 1 );
}
if ( defined( 'CCD_EDITORIAL_WRITES_ALLOW' ) ) {
	fwrite( STDERR, "FAIL: CCD_EDITORIAL_WRITES_ALLOW must not be defined\n" );
	exit( 1 );
}

$opts_snapshot = array();
foreach ( array( 'ccd_seo_editorial', 'ccd_seo_boost', 'ccd_seo_content', 'ccd_seo_content_state' ) as $k ) {
	$opts_snapshot[ $k ] = get_option( $k, null );
}

$post_id = wp_insert_post(
	array(
		'post_title'   => 'CCD freeze check ' . gmdate( 'c' ),
		'post_content' => '<p>Freeze check body.</p>',
		'post_status'  => 'draft',
		'post_type'    => 'post',
		'post_name'    => 'ccd-freeze-check-' . wp_generate_password( 8, false ),
	),
	true
);
if ( is_wp_error( $post_id ) ) {
	fwrite( STDERR, 'FAIL: insert post: ' . $post_id->get_error_message() . "\n" );
	exit( 1 );
}
$post_id = (int) $post_id;

wp_update_post(
	array(
		'ID'           => $post_id,
		'post_content' => '<p>Freeze check body updated.</p>',
	)
);

$desc  = (string) get_post_meta( $post_id, '_yoast_wpseo_metadesc', true );
$focus = (string) get_post_meta( $post_id, '_yoast_wpseo_focuskw', true );
if ( $desc !== '' || $focus !== '' ) {
	fwrite( STDERR, "FAIL: post got automatic SEO meta (desc/focus)\n" );
	exit( 1 );
}

if ( function_exists( 'ccd_seo_editorial_apply' ) ) {
	ccd_seo_editorial_apply( true );
}
if ( function_exists( 'ccd_seo_boost_apply' ) ) {
	ccd_seo_boost_apply( true );
}
if ( function_exists( 'ccd_seo_ensure_post' ) ) {
	ccd_seo_ensure_post( $post_id, true );
}
if ( function_exists( 'ccd_seo_content_backfill_step' ) ) {
	ccd_seo_content_backfill_step( 20 );
}

foreach ( $opts_snapshot as $k => $before ) {
	$after = get_option( $k, null );
	if ( $after !== $before ) {
		fwrite( STDERR, "FAIL: option changed: {$k}\n" );
		exit( 1 );
	}
}

$upload = wp_upload_bits(
	'ccd-freeze-check.png',
	null,
	base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' )
);
if ( ! empty( $upload['error'] ) ) {
	fwrite( STDERR, 'FAIL: upload_bits: ' . $upload['error'] . "\n" );
	exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$att_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'ccd-freeze-check',
		'post_content'   => '',
		'post_status'    => 'inherit',
	),
	$upload['file'],
	$post_id,
	true
);
if ( is_wp_error( $att_id ) ) {
	fwrite( STDERR, 'FAIL: insert attachment: ' . $att_id->get_error_message() . "\n" );
	exit( 1 );
}
$att_id = (int) $att_id;
if ( function_exists( 'wp_generate_attachment_metadata' ) ) {
	$meta = wp_generate_attachment_metadata( $att_id, $upload['file'] );
	if ( is_array( $meta ) ) {
		wp_update_attachment_metadata( $att_id, $meta );
	}
}
do_action( 'add_attachment', $att_id );
do_action( 'edit_attachment', $att_id );
if ( function_exists( 'ccd_seo_ensure_attachment_alt' ) ) {
	ccd_seo_ensure_attachment_alt( $att_id );
}

$alt = (string) get_post_meta( $att_id, '_wp_attachment_image_alt', true );
if ( $alt !== '' ) {
	fwrite( STDERR, "FAIL: attachment got automatic alt\n" );
	exit( 1 );
}

if ( function_exists( 'ccd_seo_editorial_apply' ) ) {
	ccd_seo_editorial_apply( false );
}
if ( function_exists( 'ccd_seo_boost_apply' ) ) {
	ccd_seo_boost_apply( false );
}

foreach ( $opts_snapshot as $k => $before ) {
	$after = get_option( $k, null );
	if ( $after !== $before ) {
		fwrite( STDERR, "FAIL: option changed after controlled calls: {$k}\n" );
		exit( 1 );
	}
}

wp_delete_post( $post_id, true );
wp_delete_attachment( $att_id, true );

echo "post_id={$post_id}\n";
echo "att_id={$att_id}\n";
echo "FREEZE_CHECK_OK\n";
PHP

echo "[freeze-check] running controlled writes..."
OUT="$(run_php)"
echo "${OUT}"
echo "${OUT}" | grep -q 'FREEZE_CHECK_OK'

echo "[freeze-check] recomputing checksums..."
CUR="$(printf '%s\n' \
"SELECT 'posts_count', COUNT(*) FROM wp_posts
UNION ALL SELECT 'posts_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', ID, post_title, MD5(IFNULL(post_content,'')), MD5(IFNULL(post_excerpt,'')), post_date, post_modified, post_status) ORDER BY ID SEPARATOR '#')) FROM wp_posts
UNION ALL SELECT 'yoast_meta_count', COUNT(*) FROM wp_postmeta WHERE meta_key LIKE '\_yoast_wpseo\_%'
UNION ALL SELECT 'yoast_meta_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', post_id, meta_key, MD5(IFNULL(meta_value,''))) ORDER BY meta_id SEPARATOR '#')) FROM wp_postmeta WHERE meta_key LIKE '\_yoast_wpseo\_%'
UNION ALL SELECT 'alt_count', COUNT(*) FROM wp_postmeta WHERE meta_key = '_wp_attachment_image_alt'
UNION ALL SELECT 'alt_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', post_id, MD5(IFNULL(meta_value,''))) ORDER BY meta_id SEPARATOR '#')) FROM wp_postmeta WHERE meta_key = '_wp_attachment_image_alt'
UNION ALL SELECT 'term_desc_count', COUNT(*) FROM wp_term_taxonomy WHERE description <> ''
UNION ALL SELECT 'term_desc_hash', MD5(GROUP_CONCAT(CONCAT_WS('|', term_taxonomy_id, taxonomy, MD5(IFNULL(description,''))) ORDER BY term_taxonomy_id SEPARATOR '#')) FROM wp_term_taxonomy;" \
| mysql_q 2>/dev/null | tr -d '\r')"

fail=0
while IFS=$'\t' read -r key expected; do
  key="$(printf '%s' "${key}" | tr -d '\r')"
  expected="$(printf '%s' "${expected}" | tr -d '\r')"
  [ -n "${key}" ] || continue
  case "${key}" in
    \#*) continue ;;
  esac
  got="$(printf '%s\n' "${CUR}" | awk -v k="${key}" -F'\t' '$1==k{print $2; exit}')"
  if [ "${got}" != "${expected}" ]; then
    echo "[freeze-check] FAIL checksum ${key}: expected=${expected} got=${got}"
    fail=1
  else
    echo "[freeze-check] OK ${key}=${got}"
  fi
done < <(grep -E '^(posts_count|posts_hash|yoast_meta_count|yoast_meta_hash|alt_count|alt_hash|term_desc_count|term_desc_hash)' "${CHECKSUM_FILE}" | tr -d '\r')

if [ "${fail}" -ne 0 ]; then
  exit 1
fi

echo "[freeze-check] OK"
