<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_DieExit;
use CCD_Test_JsonExit;
use CCD_Test_RedirectExit;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;

final class BackupDriveAjaxAdminTest extends TestCase {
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
				'enable'            => true,
				'client_id'         => 'client',
				'folder_id'         => '',
				'keep_local'        => true,
				'retention_count'   => 1,
				'plugin_folder_id'  => '',
			)
		);
		\CCD_Backup_Crypto::update_secrets(
			array(
				'refresh_token'  => 'ref',
				'access_token'   => '',
				'access_expires' => 0,
				'client_secret'  => 'sec',
			)
		);
		putenv( 'CCD_BACKUP_CLIENT_SECRET=sec' );
		$_ENV['CCD_BACKUP_CLIENT_SECRET'] = 'sec';
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	public function testDriveOAuthAndHttpLayers(): void {
		$this->assertIsString( \CCD_Backup_Drive::redirect_uri() );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( 'tok', '/nope', 'folder' ) );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		$url = \CCD_Backup_Drive::oauth_authorize_url();
		$this->assertIsString( $url );
		$this->assertTrue( \CCD_Backup_Drive::exchange_code( 'code' ) );
		$token = \CCD_Backup_Drive::access_token();
		$this->assertIsString( $token );
		$this->assertSame( 'test@example.com', \CCD_Backup_Drive::fetch_account_email( $token ) );
		$folder = \CCD_Backup_Drive::ensure_folder( $token );
		$this->assertIsString( $folder );

		\CCD_Backup_Drive::mark_synced( 'a.ccdbackup', 'id1', 10, 20 );
		$file = \CCD_Backup_Paths::backup_dir() . '/a.ccdbackup';
		file_put_contents( $file, str_repeat( 'a', 10 ) );
		touch( $file, 20 );
		$this->assertTrue( \CCD_Backup_Drive::local_is_synced( $file ) );
		\CCD_Backup_Drive::update_upload_progress( $file, 1, 10, true );
		// Synced files are excluded from pending.
		$this->assertSame( array(), \CCD_Backup_Drive::collect_pending_backups() );

		$pending = \CCD_Backup_Paths::backup_dir() . '/pending.ccdbackup';
		file_put_contents( $pending, str_repeat( 'p', 12 ) );
		$found = \CCD_Backup_Drive::collect_pending_backups();
		$this->assertNotEmpty( $found );
		$this->assertContains( $pending, $found );
	}

	public function testDriveUploadRotateAndPluginBundle(): void {
		$token  = \CCD_Backup_Drive::access_token();
		$folder = \CCD_Backup_Drive::ensure_folder( $token );
		$file   = \CCD_Backup_Paths::backup_dir() . '/sync.ccdbackup';
		file_put_contents( $file, str_repeat( 'b', 50 ) );
		$this->assertSame( '', \CCD_Backup_Drive::find_remote_backup( $token, $folder, basename( $file ), 50 ) );
		$this->assertIsString( \CCD_Backup_Drive::upload_file( $token, $file, $folder ) );
		$this->assertTrue( \CCD_Backup_Drive::rotate_backups( $token, $folder, 1 ) );
		$this->assertIsString( \CCD_Backup_Drive::ensure_child_folder( $token, $folder, 'plugin' ) );
		$built = \CCD_Backup_Drive::build_plugin_zip();
		if ( ! is_wp_error( $built ) ) {
			$this->assertIsString( $built );
			$bundle = \CCD_Backup_Drive::sync_plugin_bundle( $token, $folder, true );
			$this->assertTrue( $bundle === true || is_wp_error( $bundle ) );
		}
		$this->assertTrue( \CCD_Backup_Drive::upload_and_finalize( $file ) );
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		\CCD_Backup_Drive::on_export_done( $file );
		\CCD_Backup_Drive::unmark_synced( basename( $file ) );
		\CCD_Backup_Drive::trash_file( $token, 'remote-1' );
	}

	public function testAjaxHandlers(): void {
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_progress' );
		try {
			\CCD_Backup_Ajax::progress();
			$this->fail( 'expected json exit' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$GLOBALS['ccd_test']['capabilities'] = array();
		try {
			\CCD_Backup_Ajax::progress();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		$GLOBALS['ccd_test']['capabilities']['export'] = true;

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_run_now' );
		try {
			\CCD_Backup_Ajax::run_now();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['tick_secret'] = 'missing';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_import' );
		$_FILES            = array();
		try {
			\CCD_Backup_Ajax::import();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_delete' );
		$_POST['file']     = 'nope.ccdbackup';
		try {
			\CCD_Backup_Ajax::delete();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST['section']  = 'options';
		$_POST['enable']   = '1';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
	}

	public function testAdminRenderAndAssets(): void {
		\CCD_Backup_Admin::menu();
		ob_start();
		\CCD_Backup_Admin::assets( 'other' );
		\CCD_Backup_Admin::assets( 'toplevel_page_ccd-backup' );
		\CCD_Backup_Admin::render();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'CCD Backup', $html );

		$_GET['ccd_backup_ok']           = '1';
		$_GET['ccd_backup_disconnected'] = '1';
		$_GET['ccd_backup_err']          = 'state';
		ob_start();
		$ref = new \ReflectionMethod( \CCD_Backup_Admin::class, 'render' );
		// notices() covered via render paths with GET flags already set above.
		\CCD_Backup_Admin::render();
		$with_notices = ob_get_clean();
		$this->assertStringContainsString( 'notice', $with_notices );

		$GLOBALS['ccd_test']['capabilities'] = array();
		try {
			\CCD_Backup_Admin::render();
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertNotSame( '', $e->message_text );
		}
	}

	public function testAdminRenderHistoryTableWithLocalBackups(): void {
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
		$synced = \CCD_Backup_Paths::backup_dir() . '/hist-synced.ccdbackup';
		$pend   = \CCD_Backup_Paths::backup_dir() . '/hist-pending.ccdbackup';
		file_put_contents( $synced, str_repeat( 's', 20 ) );
		file_put_contents( $pend, str_repeat( 'p', 15 ) );
		touch( $synced, 1000 );
		\CCD_Backup_Drive::mark_synced( 'hist-synced.ccdbackup', 'drv1', 20, 1000 );

		ob_start();
		\CCD_Backup_Admin::render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'ccd-bk-table', $html );
		$this->assertStringContainsString( 'hist-synced.ccdbackup', $html );
		$this->assertStringContainsString( 'hist-pending.ccdbackup', $html );
		$this->assertStringContainsString( 'No Drive', $html );
		$this->assertStringContainsString( 'Pendente sync', $html );
		$this->assertStringContainsString( 'ccd_backup_download', $html );
		$this->assertStringContainsString( 'ccd-backup-delete', $html );
	}

	public function testAdminPostHandlers(): void {
		\CCD_Backup_Settings::update( array( 'client_id' => 'cid' ) );
		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => 'sec' ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_connect' );
		$_POST['client_id']   = 'cid';
		$_POST['client_secret'] = 'sec';
		try {
			\CCD_Backup_Ajax::connect();
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'accounts.google.com', $e->location );
		}

		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_disconnect' );
		$_GET['_wpnonce']      = $_REQUEST['_wpnonce'];
		try {
			\CCD_Backup_Ajax::disconnect();
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'ccd_backup_disconnected', $e->location );
		}

		$_GET['file']         = 'missing.ccdbackup';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_download' );
		try {
			\CCD_Backup_Ajax::download();
			$this->fail( 'expected wp_die' );
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertStringContainsString( 'Backup', $e->message_text );
		}
	}
}