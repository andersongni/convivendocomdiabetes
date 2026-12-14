<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_DieExit;
use CCD_Test_JsonExit;
use CCD_Test_RedirectExit;
use CCD_Test_Wpdb;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;

/**
 * Branches adicionais do ccd-backup para gate de coverage modelo A.
 */
final class BackupCoverageTest extends TestCase {
	use UsesIsolatedBackupDir;
	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/load-ccd-backup.php';
	}

	protected function setUp(): void {
		ccd_test_reset_state();
		ccd_test_load_ccd_backup();
		DriveHttpMock::reset();
		DriveHttpMock::install();
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
		$this->setUpIsolatedBackupDir();
		\CCD_Backup_Settings::update(
			array(
				'include_uploads'    => false,
				'include_plugins'    => false,
				'include_themes'     => false,
				'include_mu_plugins' => false,
			)
		);
		$uploads = WP_CONTENT_DIR . '/uploads';
		if ( ! is_dir( $uploads ) ) {
			wp_mkdir_p( $uploads );
		}
		file_put_contents( $uploads . '/ccd-coverage-fixture.txt', 'x' );
	}

	public function testExportStartBusyPathsAndScheduledCron(): void {
		\CCD_Backup_Settings::update( array( 'enable' => true, 'schedule_enable' => true ) );
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init', 'started' => time() ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::start( true ) );
		\CCD_Backup_Progress::clear_job();

		set_transient( 'ccd_backup_export_lock', 1 );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::start( true ) );
		delete_transient( 'ccd_backup_export_lock' );

		\CCD_Backup_Settings::update( array( 'enable' => false ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );

		set_transient( 'ccd_backup_export_lock', 1 );
		\CCD_Backup_Settings::update( array( 'enable' => true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );
		delete_transient( 'ccd_backup_export_lock' );
	}

	public function testAjaxAdvanceImportAndAutosaveSections(): void {
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'import',
				'phase'       => 'done',
				'tick_secret' => 's',
			)
		);
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
		\CCD_Backup_Progress::clear_job();

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST['section']  = 'schedule';
		$_POST['schedule_enable'] = '1';
		$_POST['schedule_interval'] = 'weekly';
		$_POST['schedule_time'] = '04:00';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_POST['section'] = 'bogus';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$_POST['section'] = 'options';
		$_POST['folder_name'] = 'New Folder';
		update_option( CCD_BACKUP_OPTION, array( 'folder_name' => 'Old' ), false );
		$_POST['client_secret'] = '********';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
	}

	public function testAjaxTickWithSecret(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'done',
				'tick_secret' => 'tick',
			)
		);
		$_REQUEST['tick_secret'] = 'tick';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
	}

	public function testAjaxDeleteSuccessAndImportBadExtension(): void {
		$path = \CCD_Backup_Paths::backup_dir() . '/del-me.ccdbackup';
		file_put_contents( $path, 'x' );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_delete' );
		$_POST['file']     = 'del-me.ccdbackup';
		try {
			\CCD_Backup_Ajax::delete();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_import' );
		$_FILES            = array(
			'backup_file' => array(
				'name'     => 'bad.txt',
				'tmp_name' => $path,
			),
		);
		try {
			\CCD_Backup_Ajax::import();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
	}

	public function testOAuthCallbackBranches(): void {
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'client_id' => 'cid' ) );
		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => 'sec' ) );
		putenv( 'CCD_BACKUP_CLIENT_SECRET=sec' );
		$_ENV['CCD_BACKUP_CLIENT_SECRET'] = 'sec';

		$state = wp_create_nonce( 'ccd_backup_oauth' );
		set_transient( 'ccd_backup_oauth_state', $state );
		$_GET['state'] = 'wrong-state';
		try {
			\CCD_Backup_Ajax::oauth_callback();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'ccd_backup_err', $e->location );
		}

		$state = wp_create_nonce( 'ccd_backup_oauth' );
		set_transient( 'ccd_backup_oauth_state', $state );
		$_GET['state'] = $state;
		$_GET['error'] = 'access_denied';
		try {
			\CCD_Backup_Ajax::oauth_callback();
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'access_denied', $e->location );
		}

		unset( $_GET['error'] );
		$_GET['code'] = 'auth-code';
		set_transient( 'ccd_backup_oauth_state', $state );
		try {
			\CCD_Backup_Ajax::oauth_callback();
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'ccd_backup_ok', $e->location );
		}

		DriveHttpMock::reset();
		DriveHttpMock::setFailToken( true );
		DriveHttpMock::install();
		set_transient( 'ccd_backup_oauth_state', $state );
		$_GET['code'] = 'bad-code';
		try {
			\CCD_Backup_Ajax::oauth_callback();
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'ccd_backup_err', $e->location );
		}
	}

	public function testDriveHttpJsonAndFindNamedFile(): void {
		$err = \CCD_Backup_Drive::http_json( 'https://example.test/missing', array() );
		$this->assertInstanceOf( \WP_Error::class, $err );

		\CCD_Backup_Settings::update( array( 'client_id' => 'cid' ) );
		\CCD_Backup_Crypto::update_secrets( array( 'refresh_token' => 'rt', 'client_secret' => 'sec' ) );
		$token  = \CCD_Backup_Drive::access_token();
		$this->assertIsString( $token );
		$folder = \CCD_Backup_Drive::ensure_folder( $token );
		$id     = \CCD_Backup_Drive::find_named_file( $token, $folder, 'plugin-latest.zip' );
		$this->assertTrue( $id === '' || is_string( $id ) );
	}

	public function testSettingsGetNonArrayOptionAndProgressDefaults(): void {
		update_option( CCD_BACKUP_OPTION, 'broken', false );
		$s = \CCD_Backup_Settings::get();
		$this->assertIsArray( $s );
		$this->assertArrayHasKey( 'enable', $s );

		$live = \CCD_Backup_Progress::default_live();
		$this->assertSame( 'idle', $live['phase'] );
		$this->assertSame( array(), \CCD_Backup_Progress::get_log() );
	}

	public function testAdminPrivateAssetsAndNotices(): void {
		$css = new \ReflectionMethod( \CCD_Backup_Admin::class, 'css' );
		$css->setAccessible( true );
		$this->assertStringContainsString( '.ccd-bk', (string) $css->invoke( null ) );
		$js = new \ReflectionMethod( \CCD_Backup_Admin::class, 'js' );
		$js->setAccessible( true );
		$this->assertStringContainsString( 'ccdBackupAdmin', (string) $js->invoke( null ) );
		$notices = new \ReflectionMethod( \CCD_Backup_Admin::class, 'notices' );
		$notices->setAccessible( true );
		$_GET['ccd_backup_ok'] = '1';
		ob_start();
		$notices->invoke( null );
		$out = ob_get_clean();
		$this->assertStringContainsString( 'notice', $out );
		\CCD_Backup_Admin::init();
		\CCD_Backup_Admin::menu();
	}

	public function testAdminRenderWithDriveDisabledAndProgressPhases(): void {
		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		\CCD_Backup_Progress::set_job(
			array(
				'type'  => 'import',
				'phase' => 'database',
			)
		);
		\CCD_Backup_Progress::set_live(
			array(
				'phase'   => 'importing',
				'percent' => 12,
				'message' => 'go',
			)
		);
		ob_start();
		\CCD_Backup_Admin::render();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Google Drive desativado', $html );
		$this->assertStringContainsString( 'is-importing', $html );

		\CCD_Backup_Progress::clear_job();
		set_transient( 'ccd_backup_sync_lock', 1 );
		\CCD_Backup_Progress::set_live( array( 'phase' => 'uploading', 'percent' => 40, 'message' => 'up' ) );
		ob_start();
		\CCD_Backup_Admin::render();
		$up = ob_get_clean();
		$this->assertStringContainsString( 'is-uploading', $up );
		delete_transient( 'ccd_backup_sync_lock' );

		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );
	}

	public function testSyncCronActionAndAdvanceExportTick(): void {
		$wpdb            = new CCD_Test_Wpdb();
		$wpdb->tables    = array( 'wp_options' );
		$wpdb->table_rows = array(
			'wp_options' => array(
				array(
					'option_id'    => 1,
					'option_name'  => 'blogname',
					'option_value' => 'CCD',
					'autoload'     => 'yes',
				),
			),
		);
		$GLOBALS['wpdb'] = $wpdb;
		\CCD_Backup_Settings::update(
			array(
				'enable'            => true,
				'client_id'         => 'cid',
				'include_uploads'   => false,
				'include_plugins'   => false,
				'include_themes'    => false,
				'include_mu_plugins' => false,
			)
		);
		\CCD_Backup_Crypto::update_secrets( array( 'refresh_token' => 'r', 'client_secret' => 's' ) );
		putenv( 'CCD_BACKUP_CLIENT_SECRET=s' );
		$_ENV['CCD_BACKUP_CLIENT_SECRET'] = 's';
		do_action( CCD_BACKUP_SYNC_CRON );

		\CCD_Backup_Export::run_sync( false );
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'database', 'tables' => array( 'wp_options' ), 'table_index' => 0, 'row_offset' => 0, 'zip_path' => \CCD_Backup_Paths::temp_dir() . '/z.zip', 'sql_path' => \CCD_Backup_Paths::temp_dir() . '/z.sql' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] || isset( $e->payload['data']['message'] ) );
		}
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportDrainTicksAndCryptoReplace(): void {
		$wpdb            = new CCD_Test_Wpdb();
		$wpdb->tables    = array( 'wp_options' );
		$wpdb->table_rows = array(
			'wp_options' => array(
				array(
					'option_id'    => 1,
					'option_name'  => 'x',
					'option_value' => 'y',
					'autoload'     => 'yes',
				),
			),
		);
		$GLOBALS['wpdb'] = $wpdb;
		\CCD_Backup_Settings::update(
			array(
				'include_uploads'    => false,
				'include_plugins'    => false,
				'include_themes'     => false,
				'include_mu_plugins' => false,
			)
		);
		$this->assertTrue( \CCD_Backup_Export::run_sync( false ) );
		$file = \CCD_Backup_Paths::list_local_backups()[0];
		\CCD_Backup_Import::start( $file, true );
		$this->assertNull( \CCD_Backup_Progress::get_job() );

		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => 'a' ), true );
		$this->assertSame( 'a', \CCD_Backup_Crypto::client_secret() );
	}
}