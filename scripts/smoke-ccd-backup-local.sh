#!/usr/bin/env bash
# Smoke local: valida .ccdbackup mais recente sem HTTP ao Google/Drive.
# Requer WordPress Compose no ar. Não restaura e não sobe Drive.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"

export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'

PHP_SRC="${ROOT}/scripts/_tmp-smoke-ccd-backup.php"
REMOTE_PHP="/tmp/ccd-smoke-ccd-backup.php"
cleanup() { rm -f "${PHP_SRC}"; }
trap cleanup EXIT

cat > "${PHP_SRC}" <<'PHP'
<?php
define( 'WP_USE_THEMES', false );
require '/var/www/html/wp-load.php';

if ( ! class_exists( 'CCD_Backup_Settings' ) ) {
	fwrite( STDERR, "FAIL: ccd-backup inativo/ausente\n" );
	exit( 2 );
}

$drive = CCD_Backup_Settings::drive_allowed();
echo 'drive_allowed=' . ( $drive ? '1' : '0' ) . "\n";
if ( $drive ) {
	fwrite( STDERR, "FAIL: Drive deveria estar desligado no local\n" );
	exit( 1 );
}

$dir = CCD_Backup_Paths::backup_dir();
$files = glob( $dir . '/*.ccdbackup' ) ?: array();
usort(
	$files,
	static function ( $a, $b ) {
		return filemtime( $b ) <=> filemtime( $a );
	}
);
if ( ! $files ) {
	fwrite( STDERR, "FAIL: nenhum .ccdbackup em {$dir}\n" );
	exit( 1 );
}
$path = $files[0];
$size = filesize( $path );
$hash = hash_file( 'sha256', $path );
echo 'file=' . basename( $path ) . "\n";
echo "size={$size}\n";
echo "sha256={$hash}\n";

if ( ! class_exists( 'ZipArchive' ) ) {
	fwrite( STDERR, "FAIL: ZipArchive ausente\n" );
	exit( 1 );
}
$zip = new ZipArchive();
if ( true !== $zip->open( $path ) ) {
	fwrite( STDERR, "FAIL: zip open\n" );
	exit( 1 );
}
$manifest = $zip->getFromName( 'manifest.json' );
$sql_stat = $zip->statName( 'database.sql' );
$entries  = $zip->numFiles;
if ( $manifest === false ) {
	fwrite( STDERR, "FAIL: manifest.json ausente\n" );
	exit( 1 );
}
$m = json_decode( $manifest, true );
if ( ! is_array( $m ) || ( $m['format'] ?? '' ) !== 'ccdbackup' ) {
	fwrite( STDERR, "FAIL: manifest inválido\n" );
	exit( 1 );
}
if ( $sql_stat === false || (int) $sql_stat['size'] < 100 ) {
	fwrite( STDERR, "FAIL: database.sql ausente/pequeno\n" );
	exit( 1 );
}
$fh = $zip->getStream( 'database.sql' );
$head = $fh ? (string) fread( $fh, 40 ) : '';
if ( is_resource( $fh ) ) {
	fclose( $fh );
}
if ( strpos( $head, '-- CCD Backup SQL dump' ) !== 0 ) {
	fwrite( STDERR, "FAIL: database.sql header\n" );
	exit( 1 );
}
$zip->close();

echo "entries={$entries}\n";
echo 'database_sql_size=' . (int) $sql_stat['size'] . "\n";
echo "manifest_ok=1\n";
echo "OK\n";
PHP

docker compose exec -T wordpress sh -c "cat > '${REMOTE_PHP}'" < "${PHP_SRC}"
docker compose exec -T wordpress php "${REMOTE_PHP}"
