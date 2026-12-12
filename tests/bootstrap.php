<?php
/**
 * Bootstrap PHPUnit: stubs minimos do WordPress + carrega helpers CCD.
 */

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/stubs/');
define('WPINC', 'wp-includes');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);

$root = dirname(__DIR__);
if (!defined('WP_CONTENT_DIR')) {
	define('WP_CONTENT_DIR', $root . '/wordpress/wp-content');
}

require_once __DIR__ . '/stubs/wp-stubs.php';

require_once $root . '/wordpress/wp-content/mu-plugins/ccd-editorial-freeze-lib.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-a11y.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-migration-option.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-seo-boost.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-seo-content.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-plugin-hygiene.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-login-url.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-category-urls.php';
require_once $root . '/wordpress/wp-content/mu-plugins/seo-editorial/content.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-seo-editorial.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-page-cache-lib.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-page-cache.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-breadcrumb.php';
require_once $root . '/wordpress/wp-content/mu-plugins/ccd-search.php';

// ccd-backup (contrato Drive/loopback/stale job) — só constantes + classes sob teste.
if ( ! defined( 'CCD_BACKUP_VERSION' ) ) {
	define( 'CCD_BACKUP_VERSION', '1.0.0' );
}
if ( ! defined( 'CCD_BACKUP_OPTION' ) ) {
	define( 'CCD_BACKUP_OPTION', 'ccd_backup_settings' );
}
if ( ! defined( 'CCD_BACKUP_STATUS_LOG' ) ) {
	define( 'CCD_BACKUP_STATUS_LOG', 'ccd_backup_status_log' );
}
if ( ! defined( 'CCD_BACKUP_LIVE' ) ) {
	define( 'CCD_BACKUP_LIVE', 'ccd_backup_live_progress' );
}
if ( ! defined( 'CCD_BACKUP_JOB' ) ) {
	define( 'CCD_BACKUP_JOB', 'ccd_backup_job' );
}
if ( ! defined( 'CCD_BACKUP_STATUS_MAX' ) ) {
	define( 'CCD_BACKUP_STATUS_MAX', 8 );
}
if ( ! defined( 'CCD_BACKUP_FORMAT' ) ) {
	define( 'CCD_BACKUP_FORMAT', 'ccdbackup' );
}
if ( ! defined( 'CCD_BACKUP_FORMAT_VERSION' ) ) {
	define( 'CCD_BACKUP_FORMAT_VERSION', 1 );
}
require_once $root . '/wordpress/wp-content/plugins/ccd-backup/includes/class-ccd-backup-settings.php';
require_once $root . '/wordpress/wp-content/plugins/ccd-backup/includes/class-ccd-backup-paths.php';
require_once $root . '/wordpress/wp-content/plugins/ccd-backup/includes/class-ccd-backup-progress.php';
require_once $root . '/wordpress/wp-content/plugins/ccd-backup/includes/class-ccd-backup-export.php';
require_once $root . '/wordpress/wp-content/plugins/ccd-backup/includes/class-ccd-backup-import.php';
