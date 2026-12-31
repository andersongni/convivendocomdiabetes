<?php
/**
 * Modelo de wp-config para Cloud Agent.
 * O install copia/gera wordpress/wp-config.php (gitignored) a partir deste arquivo
 * e preenche salts. Nao usar em producao nem no localhost Windows.
 */

define( 'DB_NAME', getenv( 'WORDPRESS_DB_NAME' ) ?: 'convivend62e9f3c_ccd' );
define( 'DB_USER', getenv( 'WORDPRESS_DB_USER' ) ?: 'wordpress' );
define( 'DB_PASSWORD', getenv( 'WORDPRESS_DB_PASSWORD' ) ?: 'wordpress' );
define( 'DB_HOST', getenv( 'WORDPRESS_DB_HOST' ) ?: 'db:3306' );

define( 'WP_HOME', getenv( 'WP_HOME' ) ?: 'http://localhost:8080' );
define( 'WP_SITEURL', getenv( 'WP_SITEURL' ) ?: 'http://localhost:8080' );

define( 'FORCE_SSL_ADMIN', false );
define( 'COOKIE_DOMAIN', false );
define( 'ADMIN_COOKIE_PATH', '/' );
define( 'COOKIEPATH', '/' );
define( 'SITECOOKIEPATH', '/' );

define( 'FS_METHOD', 'direct' );
define( 'DISABLE_WP_CRON', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', false );

if ( getenv( 'WP_REDIS_HOST' ) ) {
	define( 'WP_REDIS_HOST', getenv( 'WP_REDIS_HOST' ) );
	define( 'WP_REDIS_PORT', (int) ( getenv( 'WP_REDIS_PORT' ) ?: 6379 ) );
	define( 'WP_REDIS_PREFIX', 'ccd_' );
	define( 'WP_REDIS_MAXTTL', 86400 );
}

if ( getenv( 'CCD_RECAPTCHA_SITE_KEY' ) ) {
	define( 'CCD_RECAPTCHA_SITE_KEY', getenv( 'CCD_RECAPTCHA_SITE_KEY' ) );
}
if ( getenv( 'CCD_RECAPTCHA_SECRET_KEY' ) ) {
	define( 'CCD_RECAPTCHA_SECRET_KEY', getenv( 'CCD_RECAPTCHA_SECRET_KEY' ) );
}

define( 'WP_CACHE', true );
define( 'CCD_PAGE_CACHE_TTL', 3600 );
define( 'WP_POST_REVISIONS', 3 );
define( 'AUTOSAVE_INTERVAL', 300 );
define( 'EMPTY_TRASH_DAYS', 7 );
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'DISALLOW_FILE_EDIT', true );

define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY',         '%%CCD_CLOUD_AUTH_KEY%%' );
define( 'SECURE_AUTH_KEY',  '%%CCD_CLOUD_SECURE_AUTH_KEY%%' );
define( 'LOGGED_IN_KEY',    '%%CCD_CLOUD_LOGGED_IN_KEY%%' );
define( 'NONCE_KEY',        '%%CCD_CLOUD_NONCE_KEY%%' );
define( 'AUTH_SALT',        '%%CCD_CLOUD_AUTH_SALT%%' );
define( 'SECURE_AUTH_SALT', '%%CCD_CLOUD_SECURE_AUTH_SALT%%' );
define( 'LOGGED_IN_SALT',   '%%CCD_CLOUD_LOGGED_IN_SALT%%' );
define( 'NONCE_SALT',       '%%CCD_CLOUD_NONCE_SALT%%' );

$table_prefix = 'wp_';

define( 'WP_DEBUG', false );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
