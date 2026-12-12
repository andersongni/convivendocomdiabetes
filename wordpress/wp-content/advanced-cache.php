<?php
/**
 * Cache HTML cedo (antes dos plugins) para visitantes deslogados.
 * Ativado com define('WP_CACHE', true) no wp-config.
 */

if (!defined('ABSPATH')) {
	exit;
}

if (PHP_SAPI === 'cli' || (defined('WP_CLI') && WP_CLI)) {
	return;
}

/**
 * Staging Basic auth must run before any cache HIT (advanced-cache exits early).
 * Duplicated lightly here because mu-plugins are not loaded yet.
 */
$ccd_stg_raw = getenv( 'CCD_STAGING_SAFE_MODE' );
if ( $ccd_stg_raw === false || $ccd_stg_raw === '' ) {
	$ccd_stg_raw = isset( $_ENV['CCD_STAGING_SAFE_MODE'] ) ? (string) $_ENV['CCD_STAGING_SAFE_MODE'] : '';
}
$ccd_stg_raw = strtolower( trim( (string) $ccd_stg_raw ) );
if ( $ccd_stg_raw === '1' || $ccd_stg_raw === 'true' || $ccd_stg_raw === 'yes' ) {
	$ccd_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( ! preg_match( '#^/(ccdhealth|ccdready)(/|$)#', $ccd_uri ) ) {
		$ccd_user = getenv( 'CCD_STAGING_HTTP_USER' );
		if ( $ccd_user === false || $ccd_user === '' ) {
			$ccd_user = isset( $_ENV['CCD_STAGING_HTTP_USER'] ) ? (string) $_ENV['CCD_STAGING_HTTP_USER'] : '';
		}
		$ccd_pass = getenv( 'CCD_STAGING_HTTP_PASS' );
		if ( $ccd_pass === false || $ccd_pass === '' ) {
			$ccd_pass = isset( $_ENV['CCD_STAGING_HTTP_PASS'] ) ? (string) $_ENV['CCD_STAGING_HTTP_PASS'] : '';
		}
		if ( $ccd_user !== '' && $ccd_pass !== '' ) {
			$ccd_ru = isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) $_SERVER['PHP_AUTH_USER'] : '';
			$ccd_rp = isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) $_SERVER['PHP_AUTH_PW'] : '';
			if ( ! hash_equals( $ccd_user, $ccd_ru ) || ! hash_equals( $ccd_pass, $ccd_rp ) ) {
				header( 'WWW-Authenticate: Basic realm="CCD Staging"' );
				header( 'HTTP/1.1 401 Unauthorized' );
				header( 'X-Robots-Tag: noindex, nofollow', true );
				header( 'Cache-Control: no-store' );
				echo 'Authentication required';
				exit;
			}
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

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
	return;
}

if (!empty($_GET)) {
	return;
}

foreach ($_COOKIE as $name => $value) {
	if (
		strpos($name, 'wordpress_logged_in_') === 0
		|| strpos($name, 'comment_author_') === 0
		|| strpos($name, 'woocommerce_') === 0
	) {
		return;
	}
}

$host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : 'localhost';
$uri  = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
$path = (string) parse_url($uri, PHP_URL_PATH);
$path = rtrim($path, '/');
if ($path === '/login' || $path === '/wp-login.php') {
	return;
}
// Sitemaps/XML: nunca pelo page cache (Content-Type HTML quebraria o GSC).
if ($path !== '' && (substr($path, -4) === '.xml' || substr($path, -4) === '.xsl' || strpos($path, 'sitemap') !== false)) {
	return;
}
$key  = md5($host . '|' . $uri);
$file = WP_CONTENT_DIR . '/cache/ccd-page/' . $key . '.html';

if (!is_readable($file)) {
	return;
}

$mtime = filemtime($file);
$ttl   = defined('CCD_PAGE_CACHE_TTL') ? (int) CCD_PAGE_CACHE_TTL : 3600;
if ($mtime === false || (time() - $mtime) > $ttl) {
	return;
}

$html = file_get_contents($file);
if ($html === false) {
	return;
}

// Não servir HTML gravado com visão de usuário logado (posts private/draft).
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
// Browser revalida; Cloudflare/edge pode honrar s-maxage (ver docs/PERFORMANCE.md).
header('Cache-Control: public, max-age=0, s-maxage=3600, must-revalidate');
echo $html;
exit;
