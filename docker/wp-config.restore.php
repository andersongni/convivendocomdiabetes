<?php
/**
 * wp-config para o ambiente descartável de restore (Item 3b).
 * Montado só em docker-compose.restore.yml — não altera o localhost:8080.
 */

define( 'DB_NAME', getenv( 'WORDPRESS_DB_NAME' ) ?: 'ccd_restore' );
define( 'DB_USER', getenv( 'WORDPRESS_DB_USER' ) ?: 'wordpress' );
define( 'DB_PASSWORD', getenv( 'WORDPRESS_DB_PASSWORD' ) ?: 'wordpress' );
define( 'DB_HOST', getenv( 'WORDPRESS_DB_HOST' ) ?: 'db' );

define( 'WP_HOME', getenv( 'WP_HOME' ) ?: 'http://127.0.0.1:8081' );
define( 'WP_SITEURL', getenv( 'WP_SITEURL' ) ?: 'http://127.0.0.1:8081' );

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
	define( 'WP_REDIS_PREFIX', 'ccd_restore_' );
	define( 'WP_REDIS_MAXTTL', 86400 );
}

define( 'WP_CACHE', false );
define( 'WP_POST_REVISIONS', 3 );
define( 'AUTOSAVE_INTERVAL', 300 );
define( 'EMPTY_TRASH_DAYS', 7 );
define( 'WP_MEMORY_LIMIT', '512M' );
define( 'DISALLOW_FILE_EDIT', true );

define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY',         'restore-only-auth-key-not-for-production-0001' );
define( 'SECURE_AUTH_KEY',  'restore-only-secure-auth-key-not-prod-0002' );
define( 'LOGGED_IN_KEY',    'restore-only-logged-in-key-not-prod-0003' );
define( 'NONCE_KEY',        'restore-only-nonce-key-not-for-prod-0004' );
define( 'AUTH_SALT',        'restore-only-auth-salt-not-for-prod-0005' );
define( 'SECURE_AUTH_SALT', 'restore-only-secure-auth-salt-not-p-0006' );
define( 'LOGGED_IN_SALT',   'restore-only-logged-in-salt-not-p-0007' );
define( 'NONCE_SALT',       'restore-only-nonce-salt-not-for-p-0008' );

$table_prefix = 'wp_';

define( 'WP_DEBUG', false );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
