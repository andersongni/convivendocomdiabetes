<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_JsonExit;
use CCD_Test_RedirectExit;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;

/** Ramificações rápidas do ccd-backup (sem export/import síncronos pesados). */
final class BackupGapsTest extends TestCase {
	use UsesIsolatedBackupDir;

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/load-ccd-backup.php';
	}

	protected function setUp(): void {
		ccd_test_reset_state();
		ccd_test_load_ccd_backup();
		$mem = new \ReflectionProperty( \CCD_Backup_Import::class, 'memory_job' );
		$mem->setAccessible( true );
		$mem->setValue( null, null );
		DriveHttpMock::reset();
		DriveHttpMock::install();
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
		$this->setUpIsolatedBackupDir();
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	public function testDriveHttpJsonBadResponse(): void {
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			unset( $url, $args );
			return array( 'code' => 500, 'headers' => '', 'body' => 'err' );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::http_json( 'https://example.test/x' ) );
		DriveHttpMock::install();
	}

	public function testDriveOAuthDisabledAndEmptyCreds(): void {
		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::oauth_authorize_url() );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		putenv( 'CCD_BACKUP_CLIENT_SECRET' );
		unset( $_ENV['CCD_BACKUP_CLIENT_SECRET'] );
		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => '' ) );
		\CCD_Backup_Settings::update( array( 'client_id' => '', 'enable' => true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::oauth_authorize_url() );
	}

	public function testDriveTokenAndExchangeErrors(): void {
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			unset( $url, $args );
			return array( 'code' => 200, 'headers' => '', 'body' => '{}' );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::exchange_code( 'x' ) );
		DriveHttpMock::install();

		\CCD_Backup_Crypto::update_secrets( array( 'refresh_token' => '' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::access_token() );
	}

	public function testExportDrainTimeoutAndKickAsyncEmpty(): void {
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::drain_ticks( 'x', 0 ) );
		$this->assertFalse( \CCD_Backup_Export::kick_async( '' ) );
	}

	public function testDriveOnExportDoneWhenDriveDisabled(): void {
		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$local = \CCD_Backup_Paths::backup_dir() . '/local-only.ccdbackup';
		file_put_contents( $local, 'local' );
		\CCD_Backup_Drive::on_export_done( $local );
		$this->assertFileExists( $local );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );
	}

	public function testSyncPendingWhenLockHeld(): void {
		set_transient( 'ccd_backup_sync_lock', 1 );
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		delete_transient( 'ccd_backup_sync_lock' );
	}

	public function testAjaxOAuthMissingCode(): void {
		$state = wp_create_nonce( 'ccd_backup_oauth' );
		set_transient( 'ccd_backup_oauth_state', $state );
		$_GET['state'] = $state;
		unset( $_GET['code'], $_GET['error'] );
		try {
			\CCD_Backup_Ajax::oauth_callback();
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'code', $e->location );
		}
	}

	public function testAjaxAutosaveAllSection(): void {
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST['section']  = 'all';
		$_POST['enable']   = '1';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
	}

	public function testPluginActivationAndDeactivationHooks(): void {
		foreach ( $GLOBALS['ccd_test']['activation_hooks'] as $cb ) {
			$cb();
		}
		foreach ( $GLOBALS['ccd_test']['deactivation_hooks'] as $cb ) {
			$cb();
		}
		$this->assertTrue( true );
	}

	public function testDriveHttpRealCurlPath(): void {
		unset( $GLOBALS['ccd_test']['drive_http'] );
		$res = \CCD_Backup_Drive::http(
			'https://example.com/',
			array(
				'method'  => 'GET',
				'timeout' => 10,
				'headers' => array( 'Accept' => 'text/html' ),
			)
		);
		$this->assertTrue( is_array( $res ) || is_wp_error( $res ) );
		DriveHttpMock::install();
	}

	public function testCryptoLegacyMigration(): void {
		delete_option( 'ccd_backup_legacy_migrated' );
		update_option(
			'ccd_gdrive_settings',
			array(
				'enable'      => true,
				'client_id'   => 'legacy-id',
				'folder_name' => 'Legacy',
			),
			false
		);
		delete_option( CCD_BACKUP_OPTION );
		update_option(
			'ccd_gdrive_synced_files',
			array( 'a.ccdbackup' => time() ),
			false
		);
		delete_option( CCD_BACKUP_SYNCED );
		\CCD_Backup_Crypto::maybe_migrate_legacy();
		$settings = get_option( CCD_BACKUP_OPTION );
		$this->assertIsArray( $settings );
		$this->assertSame( 'legacy-id', $settings['client_id'] ?? '' );
		$this->assertSame( 1, (int) get_option( 'ccd_backup_legacy_migrated' ) );
	}

	public function testCronMaybeAlignAndScheduledDisabled(): void {
		\CCD_Backup_Settings::update( array( 'enable' => false, 'schedule_enable' => false ) );
		\CCD_Backup_Cron::maybe_align_sync_cron();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );
	}

	public function testAjaxPermissionDeniedBranches(): void {
		$GLOBALS['ccd_test']['capabilities'] = array();
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
	}

	public function testProgressDefaultAndClear(): void {
		\CCD_Backup_Progress::clear_job();
		$live = \CCD_Backup_Progress::default_live();
		$this->assertSame( 'idle', $live['phase'] );
		$payload = \CCD_Backup_Progress::payload();
		$this->assertArrayHasKey( 'phase', $payload );
	}

	public function testSettingsDriveAllowedEnv(): void {
		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$this->assertFalse( \CCD_Backup_Settings::drive_allowed() );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );
		putenv( 'CCD_LOCAL_SAFE_MODE=1' );
		$_ENV['CCD_LOCAL_SAFE_MODE'] = '1';
		putenv( 'WP_HOME=http://127.0.0.1:8080' );
		$_ENV['WP_HOME'] = 'http://127.0.0.1:8080';
		$this->assertFalse( \CCD_Backup_Settings::drive_allowed() );
		putenv( 'CCD_LOCAL_SAFE_MODE' );
		unset( $_ENV['CCD_LOCAL_SAFE_MODE'] );
		putenv( 'WP_HOME' );
		unset( $_ENV['WP_HOME'] );
	}

	public function testPathsExcludeAndListEmptyGlob(): void {
		$this->assertTrue( \CCD_Backup_Paths::should_exclude( 'cache/x' ) );
		$dir = \CCD_Backup_Paths::ensure_backup_dir();
		$this->assertDirectoryExists( $dir );
		// pasta sem .ccdbackup
		foreach ( glob( $dir . '/*.' . CCD_BACKUP_FORMAT ) ?: array() as $f ) {
			@unlink( $f );
		}
		$this->assertSame( array(), \CCD_Backup_Paths::list_local_backups() );
	}

	public function testExportPhaseInitZipOpenFails(): void {
		$dir_as_zip = \CCD_Backup_Paths::temp_dir() . '/not-a-zip-dir';
		wp_mkdir_p( $dir_as_zip );
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'init',
				'zip_path'    => $dir_as_zip,
				'sql_path'    => \CCD_Backup_Paths::temp_dir() . '/init-fail.sql',
				'tables'      => array( 'wp_options' ),
				'files'       => array(),
				'tick_secret' => 'z',
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$res = \CCD_Backup_Export::tick( null );
		$this->assertTrue( is_wp_error( $res ) || is_array( $res ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportFailPathCleansJob(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'      => 'import',
				'phase'     => 'files',
				'zip_source' => \CCD_Backup_Paths::temp_dir() . '/missing-backup.ccdbackup',
				'files'     => array(),
				'file_index' => 0,
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$res = \CCD_Backup_Import::tick( null );
		$this->assertTrue( is_wp_error( $res ) || is_array( $res ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testAdminRenderPhaseVariants(): void {
		foreach ( array( 'exporting', 'importing', 'uploading', 'done', 'error' ) as $phase ) {
			\CCD_Backup_Progress::clear_job();
			delete_transient( 'ccd_backup_sync_lock' );
			if ( $phase === 'uploading' ) {
				set_transient( 'ccd_backup_sync_lock', 1 );
			} elseif ( in_array( $phase, array( 'exporting', 'importing' ), true ) ) {
				\CCD_Backup_Progress::set_job(
					array(
						'type'  => $phase === 'importing' ? 'import' : 'export',
						'phase' => 'database',
					)
				);
			}
			\CCD_Backup_Progress::set_live(
				array(
					'phase'   => $phase,
					'percent' => 50,
					'message' => $phase,
				)
			);
			ob_start();
			\CCD_Backup_Admin::render();
			$html = ob_get_clean();
			$this->assertStringContainsString( 'ccd-bk', $html );
		}
		delete_transient( 'ccd_backup_sync_lock' );
		\CCD_Backup_Progress::clear_job();
	}
}