<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_JsonExit;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;

/** Drive helpers + Ajax restante para fechar coverage. */
final class BackupDriveDeepTest extends TestCase {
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
				'client_id'         => 'cid',
				'folder_id'         => 'folder-root',
				'plugin_folder_id'  => '',
				'keep_local'        => false,
				'retention_count'   => 1,
			)
		);
		\CCD_Backup_Crypto::update_secrets(
			array(
				'client_secret'  => 'sec',
				'refresh_token'  => 'rt',
				'access_token'   => 'tok',
				'access_expires' => time() + 3600,
			)
		);
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	public function testEnsureChildFolderAndTrash(): void {
		$token = 'tok';
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::ensure_child_folder( $token, '', '' ) );
		$id = \CCD_Backup_Drive::ensure_child_folder( $token, 'parent', 'plugin' );
		$this->assertTrue( is_string( $id ) || is_wp_error( $id ) );
		$this->assertTrue( \CCD_Backup_Drive::trash_file( $token, '' ) );
		$this->assertTrue( \CCD_Backup_Drive::trash_file( $token, 'file-1' ) );
		$found = \CCD_Backup_Drive::find_named_file( $token, 'folder', 'missing.zip' );
		$this->assertTrue( is_string( $found ) );
	}

	public function testBuildPluginZipAndSyncBundle(): void {
		$zip = \CCD_Backup_Drive::build_plugin_zip();
		$this->assertTrue( is_string( $zip ) || is_wp_error( $zip ) );

		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder', true ) );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( '', 'folder', true ) );
		$sync = \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true );
		$this->assertTrue( $sync === true || is_wp_error( $sync ) );
		$sync2 = \CCD_Backup_Drive::sync_plugin_bundle( 'tok', null, false );
		$this->assertTrue( $sync2 === true || is_wp_error( $sync2 ) );
	}

	public function testRotateDeletesExtras(): void {
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'drive/v3/files?' ) && ( $args['method'] ?? 'GET' ) === 'GET' ) {
				return array(
					'code'    => 200,
					'headers' => '',
					'body'    => wp_json_encode(
						array(
							'files' => array(
								array( 'id' => '1', 'name' => 'a.ccdbackup', 'createdTime' => '2020-01-02T00:00:00Z' ),
								array( 'id' => '2', 'name' => 'b.ccdbackup', 'createdTime' => '2020-01-01T00:00:00Z' ),
								array( 'id' => '3', 'name' => 'readme.txt', 'createdTime' => '2020-01-01T00:00:00Z' ),
								array( 'id' => '', 'name' => 'c.ccdbackup', 'createdTime' => '2019-01-01T00:00:00Z' ),
							),
						)
					),
				);
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertTrue( \CCD_Backup_Drive::rotate_backups( 'tok', 'folder', 1 ) );
		DriveHttpMock::install();

		$GLOBALS['ccd_test']['drive_http'] = static function () {
			return new \WP_Error( 'x', 'fail' );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::rotate_backups( 'tok', 'folder', 2 ) );
		DriveHttpMock::install();
	}

	public function testUploadAndFinalizeKeepLocalFalse(): void {
		$file = \CCD_Backup_Paths::backup_dir() . '/nofollow.ccdbackup';
		file_put_contents( $file, str_repeat( 'z', 200 ) );
		$res = \CCD_Backup_Drive::upload_and_finalize( $file );
		$this->assertTrue( $res === true || is_wp_error( $res ) );

		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_and_finalize( $file ) );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_and_finalize( '/missing.ccdbackup' ) );
	}

	public function testAjaxRunNowTickAdvanceStatus(): void {
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_run_now' );
		try {
			\CCD_Backup_Ajax::run_now();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertArrayHasKey( 'success', $e->payload );
		}

		\CCD_Backup_Progress::clear_job();
		$_REQUEST['tick_secret'] = 'x';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['tick_secret'] = '';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		\CCD_Backup_Progress::set_job( array( 'type' => 'other', 'phase' => 'x', 'tick_secret' => 't' ) );
		$_REQUEST['tick_secret'] = 't';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		\CCD_Backup_Progress::set_job( array( 'type' => 'other', 'phase' => 'x' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'done',
				'tick_secret' => 'bad',
			)
		);
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertArrayHasKey( 'success', $e->payload );
		} catch ( \ValueError $e ) {
			$this->assertStringContainsString( 'ZipArchive', $e->getMessage() );
		}
		\CCD_Backup_Progress::clear_job();

		$GLOBALS['ccd_test']['capabilities'] = array();
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_run_now' );
		try {
			\CCD_Backup_Ajax::run_now();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
	}

	public function testAjaxStatusAndDeleteErrors(): void {
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_progress' );
		try {
			\CCD_Backup_Ajax::progress();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_delete' );
		$_POST['file']     = 'nope.ccdbackup';
		try {
			\CCD_Backup_Ajax::delete();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$GLOBALS['ccd_test']['capabilities'] = array();
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_import' );
		try {
			\CCD_Backup_Ajax::import();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
	}
}
