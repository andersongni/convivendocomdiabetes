<?php
/**
 * Cache HTML cedo (antes dos plugins) para visitantes deslogados.
 * Ativado com define('WP_CACHE', true) no wp-config.
 *
 * Lógica pura em ccd-core (PageCacheEarly, StagingHttpAuth); este drop-in só orquestra I/O.
 */

if (!defined('ABSPATH')) {
	exit;
}

if (PHP_SAPI === 'cli' || (defined('WP_CLI') && WP_CLI)) {
	return;
}

$ccd_core = WP_CONTENT_DIR . '/mu-plugins/ccd-core';
require_once $ccd_core . '/StagingHttpAuth.php';
require_once $ccd_core . '/PageCacheEarly.php';

$ccd_stg_raw = getenv( 'CCD_STAGING_SAFE_MODE' );
if ( $ccd_stg_raw === false || $ccd_stg_raw === '' ) {
	$ccd_stg_raw = isset( $_ENV['CCD_STAGING_SAFE_MODE'] ) ? (string) $_ENV['CCD_STAGING_SAFE_MODE'] : '';
}
if ( \Ccd\StagingHttpAuth::flagEnabled( $ccd_stg_raw ) ) {
	$ccd_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( ! \Ccd\StagingHttpAuth::isHealthPath( $ccd_uri ) ) {
		$ccd_user = getenv( 'CCD_STAGING_HTTP_USER' );
		if ( $ccd_user === false || $ccd_user === '' ) {
			$ccd_user = isset( $_ENV['CCD_STAGING_HTTP_USER'] ) ? (string) $_ENV['CCD_STAGING_HTTP_USER'] : '';
		}
		$ccd_pass = getenv( 'CCD_STAGING_HTTP_PASS' );
		if ( $ccd_pass === false || $ccd_pass === '' ) {
			$ccd_pass = isset( $_ENV['CCD_STAGING_HTTP_PASS'] ) ? (string) $_ENV['CCD_STAGING_HTTP_PASS'] : '';
		}
		$ccd_ru = isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) $_SERVER['PHP_AUTH_USER'] : '';
		$ccd_rp = isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) $_SERVER['PHP_AUTH_PW'] : '';
		if ( ! \Ccd\StagingHttpAuth::isAuthorized( (string) $ccd_user, (string) $ccd_pass, $ccd_ru, $ccd_rp ) ) {
			header( 'WWW-Authenticate: Basic realm="CCD Staging"' );
			header( 'HTTP/1.1 401 Unauthorized' );
			header( 'X-Robots-Tag: noindex, nofollow', true );
			header( 'Cache-Control: no-store' );
			echo 'Authentication required';
			exit;
		}
	}
}

if (
	(defined('DOING_CRON') && DOING_CRON)
	|| (defined('REST_REQUEST') && REST_REQUEST)
	|| (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)
) {
	return;
}

if ( ! \Ccd\PageCacheEarly::shouldAttemptServe( $_GET, $_COOKIE, $_SERVER ) ) {
	return;
}

$host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : 'localhost';
$uri  = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
$key  = \Ccd\PageCacheEarly::cacheKey( $host, $uri );
$file = WP_CONTENT_DIR . '/cache/ccd-page/' . $key . '.html';

if (!is_readable($file)) {
	return;
}

$mtime = filemtime($file);
$ttl   = defined('CCD_PAGE_CACHE_TTL') ? (int) CCD_PAGE_CACHE_TTL : 3600;
if ( ! \Ccd\PageCacheEarly::isFresh( $mtime, time(), $ttl ) ) {
	return;
}

$html = file_get_contents($file);
if ($html === false) {
	return;
}

$private_lib = WP_CONTENT_DIR . '/mu-plugins/ccd-page-cache-lib.php';
if (is_readable($private_lib)) {
	require_once $private_lib;
}
if (function_exists('ccd_page_cache_html_looks_private') && ccd_page_cache_html_looks_private($html)) {
	@unlink($file);
	return;
}

$lib = WP_CONTENT_DIR . '/mu-plugins/ccd-env-urls-lib.php';
if (is_readable($lib)) {
	require_once $lib;
	if (function_exists('ccd_env_url_rewrite')) {
		$html = ccd_env_url_rewrite($html);
	}
}

header('Content-Type: text/html; charset=UTF-8');
header('X-CCD-Cache: HIT');
header('Cache-Control: public, max-age=0, s-maxage=3600, must-revalidate');
echo $html;
exit;
