<?php
/**
 * Carrega o plugin ccd-backup sob coverage (não no bootstrap pré-PCOV).
 * Pode ser chamado de novo após ccd_test_reset_state() para repor hooks.
 */
declare(strict_types=1);

function ccd_test_load_ccd_backup(): void {
	static $booted = false;
	$root = dirname( __DIR__ );

	if ( ! $booted ) {
		require_once $root . '/wordpress/wp-content/plugins/ccd-backup/ccd-backup.php';
		$booted = true;
		return;
	}

	// Hooks limpos pelo reset: re-registrar o que bootstrap.php registra uma vez.
	if ( ! defined( 'CCD_BACKUP_CRON_HOOK' ) || ! class_exists( 'CCD_Backup_Ajax', false ) ) {
		return;
	}

	add_filter( 'cron_schedules', array( 'CCD_Backup_Cron', 'register_schedules' ), 9999 );
	add_action( CCD_BACKUP_CRON_HOOK, array( 'CCD_Backup_Cron', 'run_scheduled_backup' ) );
	add_action( CCD_BACKUP_SYNC_CRON, array( 'CCD_Backup_Drive', 'sync_pending_backups' ) );
	add_action(
		'init',
		static function () {
			CCD_Backup_Crypto::maybe_migrate_legacy();
			CCD_Backup_Cron::maybe_align_sync_cron();
		},
		30
	);
	add_action(
		'admin_init',
		static function () {
			if ( ! get_option( 'ccd_backup_cron_bootstrapped' ) ) {
				CCD_Backup_Cron::reschedule_backup_cron();
				CCD_Backup_Cron::reschedule_sync_cron();
				update_option( 'ccd_backup_cron_bootstrapped', 1, false );
			}
		}
	);
	CCD_Backup_Ajax::init();
	CCD_Backup_Admin::init();
}

ccd_test_load_ccd_backup();
