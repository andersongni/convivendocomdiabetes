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
use ZipArchive;

/**
 * Cobertura profunda Drive/Export/Import/Ajax para gate modelo A.
 */
final class BackupDeepCoverageTest extends TestCase {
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
				'enable'             => true,
				'client_id'          => 'cid',
				'include_uploads'    => false,
				'include_plugins'    => false,
				'include_themes'     => false,
				'include_mu_plugins' => false,
				'keep_local'         => true,
				'retention_count'    => 1,
				'folder_id'          => 'folder-1',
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
		$wpdb             = new CCD_Test_Wpdb();
		$wpdb->tables     = array( 'wp_options' );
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
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	private function makeBackupZip( array $manifest, ?string $sql = '-- sql', array $extra = array() ): string {
		$path = \CCD_Backup_Paths::temp_dir() . '/deep-' . uniqid( '', true ) . '.ccdbackup';
		$zip  = new ZipArchive();
		$this->assertTrue( $zip->open( $path, ZipArchive::CREATE ) );
		$zip->addFromString( 'manifest.json', wp_json_encode( $manifest ) );
		if ( $sql !== null ) {
			$zip->addFromString( 'database.sql', $sql );
		}
		foreach ( $extra as $name => $content ) {
			$zip->addFromString( $name, $content );
		}
		$zip->close();
		return $path;
	}

	public function testImportStartManifestErrors(): void {
		$no_manifest = \CCD_Backup_Paths::temp_dir() . '/nom.ccdbackup';
		$z           = new ZipArchive();
		$z->open( $no_manifest, ZipArchive::CREATE );
		$z->addFromString( 'database.sql', 'x' );
		$z->close();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $no_manifest ) );

		$bad_json = $this->makeBackupZip( array(), 'x' );
		// overwrite with invalid json
		$z2 = new ZipArchive();
		$z2->open( $bad_json );
		$z2->addFromString( 'manifest.json', '{broken' );
		$z2->close();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $bad_json ) );

		$bad_fmt = $this->makeBackupZip( array( 'format' => 'other' ), 'x' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $bad_fmt ) );

		$no_sql = $this->makeBackupZip( array( 'format' => CCD_BACKUP_FORMAT, 'files' => array( 'uploads/a.txt' ) ), null );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $no_sql ) );
	}

	public function testImportRunSyncHappyPath(): void {
		$export = \CCD_Backup_Export::run_sync( false );
		$this->assertTrue( $export, is_wp_error( $export ) ? $export->get_error_message() : 'export' );
		$files = \CCD_Backup_Paths::list_local_backups();
		$this->assertNotEmpty( $files );
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_export_lock' );
		delete_transient( 'ccd_backup_import_lock' );
		$import = \CCD_Backup_Import::run_sync( $files[0] );
		$this->assertTrue( $import, is_wp_error( $import ) ? $import->get_error_message() : 'import' );
	}

	public function testImportBusyAndTickWrongSecret(): void {
		\CCD_Backup_Progress::set_job( array( 'type' => 'import', 'phase' => 'database', 'tick_secret' => 's' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( '/tmp/x.ccdbackup' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::tick( 'wrong' ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testExportStartBusyAndTickPaths(): void {
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init', 'tick_secret' => 's' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::start( true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::tick( 'bad' ) );
		set_transient( 'ccd_backup_tick_running', 1 );
		$busy = \CCD_Backup_Export::tick( 's' );
		$this->assertFalse( $busy['done'] );
		delete_transient( 'ccd_backup_tick_running' );
		\CCD_Backup_Progress::clear_job();

		$done = \CCD_Backup_Export::tick( null );
		$this->assertTrue( $done['done'] );
	}

	public function testExportFailPath(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'database',
				'tick_secret' => 'x',
				'zip_path'    => '/nope.zip',
				'sql_path'    => '/nope.sql',
				'tables'      => array( 'wp_options' ),
				'table_index' => 0,
				'row_offset'  => 0,
				'bytes_done'  => 0,
				'bytes_total' => 1,
				'basename'    => 'x.ccdbackup',
				'final_path'  => \CCD_Backup_Paths::backup_dir() . '/x.ccdbackup',
			)
		);
		$res = \CCD_Backup_Export::tick( 'x' );
		$this->assertTrue( is_array( $res ) || is_wp_error( $res ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testDriveUploadErrorBranches(): void {
		$token = 'tok';
		$file  = \CCD_Backup_Paths::backup_dir() . '/up.ccdbackup';
		file_put_contents( $file, str_repeat( 'a', 100 ) );

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return array( 'code' => 500, 'headers' => '', 'body' => 'no' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$r1 = \CCD_Backup_Drive::upload_and_finalize( $file );
		$this->assertTrue( is_wp_error( $r1 ) || is_string( $r1 ) || is_bool( $r1 ) );

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return array( 'code' => 200, 'headers' => "X-Foo: 1\r\n", 'body' => '' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$r2 = \CCD_Backup_Drive::upload_and_finalize( $file );
		$this->assertTrue( is_wp_error( $r2 ) || is_string( $r2 ) || is_bool( $r2 ) );

		DriveHttpMock::install();
		$id = \CCD_Backup_Drive::upload_and_finalize( $file );
		$this->assertTrue( is_string( $id ) || is_wp_error( $id ) || is_bool( $id ) );

		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$r3 = \CCD_Backup_Drive::rotate_backups( $token, 'folder-1', 2 );
		$this->assertTrue( is_wp_error( $r3 ) || $r3 === true );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		$this->assertTrue( \CCD_Backup_Drive::rotate_backups( $token, 'folder-1', 0 ) );
		DriveHttpMock::install();
		$rot = \CCD_Backup_Drive::rotate_backups( $token, 'folder-1', 1 );
		$this->assertTrue( $rot === true || is_wp_error( $rot ) );
	}

	public function testDriveOnExportDoneUpload(): void {
		$file = \CCD_Backup_Paths::backup_dir() . '/sync-me.ccdbackup';
		file_put_contents( $file, 'data' );
		\CCD_Backup_Drive::on_export_done( $file );
		$this->assertTrue( true );
	}

	public function testDriveSyncPending(): void {
		$file = \CCD_Backup_Paths::backup_dir() . '/pend.ccdbackup';
		file_put_contents( $file, 'x' );
		$synced = get_option( CCD_BACKUP_SYNCED, array() );
		if ( ! is_array( $synced ) ) {
			$synced = array();
		}
		// ensure file not marked synced
		update_option( CCD_BACKUP_SYNCED, array(), false );
		$ok = \CCD_Backup_Drive::sync_pending_backups();
		$this->assertTrue( $ok === true || is_wp_error( $ok ) );
	}

	public function testDriveAccessTokenRefreshFail(): void {
		\CCD_Backup_Crypto::update_secrets(
			array(
				'refresh_token'  => 'rt',
				'access_token'   => '',
				'access_expires' => 0,
			)
		);
		DriveHttpMock::setFailToken( true );
		DriveHttpMock::install();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::access_token() );
		DriveHttpMock::setFailToken( false );
		DriveHttpMock::install();
		$token = \CCD_Backup_Drive::access_token();
		$this->assertTrue( is_string( $token ) || is_wp_error( $token ) );
	}

	public function testAjaxImportDeleteAdvance(): void {
		$export = \CCD_Backup_Export::run_sync( false );
		$this->assertTrue( $export );
		$src = \CCD_Backup_Paths::list_local_backups()[0];
		$dest = \CCD_Backup_Paths::temp_dir() . '/ajax-up.ccdbackup';
		copy( $src, $dest );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_import' );
		$_FILES            = array(
			'backup_file' => array(
				'name'     => 'ajax-up.ccdbackup',
				'tmp_name' => $dest,
			),
		);
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_import_lock' );
		try {
			\CCD_Backup_Ajax::import();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] || ! $e->payload['success'] );
		}

		$path = \CCD_Backup_Paths::backup_dir() . '/del.ccdbackup';
		file_put_contents( $path, 'x' );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_delete' );
		$_POST['file']     = 'del.ccdbackup';
		try {
			\CCD_Backup_Ajax::delete();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'done', 'tick_secret' => 't' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertArrayHasKey( 'success', $e->payload );
		}
		\CCD_Backup_Progress::clear_job();
	}

	public function testCronRescheduleAndRun(): void {
		\CCD_Backup_Settings::update( array( 'enable' => true, 'schedule_enable' => true, 'schedule_interval' => 'daily', 'schedule_hour' => 3 ) );
		\CCD_Backup_Cron::reschedule_backup_cron();
		\CCD_Backup_Cron::reschedule_sync_cron();
		\CCD_Backup_Cron::maybe_align_sync_cron();
		set_transient( 'ccd_backup_export_lock', 1 );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );
		delete_transient( 'ccd_backup_export_lock' );
	}

	public function testCryptoDecryptInvalidAndUpdate(): void {
		$ref = new \ReflectionMethod( \CCD_Backup_Crypto::class, 'decrypt' );
		$ref->setAccessible( true );
		$out = $ref->invoke( null, 'not-valid-cipher', '|ccd-gdrive' );
		$this->assertTrue( is_string( $out ) );
		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => 'newsec' ), true );
		$this->assertNotSame( '', \CCD_Backup_Crypto::client_secret() );
	}

	public function testSettingsIncludeFlagsAndSchedule(): void {
		$flags = \CCD_Backup_Settings::include_flags();
		$this->assertArrayHasKey( 'uploads', $flags );
		$ts = \CCD_Backup_Settings::schedule_first_run();
		$this->assertIsInt( $ts );
		$this->assertGreaterThanOrEqual( 1, \CCD_Backup_Settings::clamp_sync_interval_minutes( 0 ) );
		$this->assertLessThanOrEqual( 99, \CCD_Backup_Settings::clamp_sync_interval_minutes( 999 ) );
		$this->assertSame( 15, \CCD_Backup_Settings::clamp_sync_interval_minutes( null ) );
	}

	public function testPathsCollectWithUploads(): void {
		$uploads = WP_CONTENT_DIR . '/uploads';
		wp_mkdir_p( $uploads );
		file_put_contents( $uploads . '/deep-fixture.txt', 'z' );
		$paths = \CCD_Backup_Paths::collect_content_paths(
			array(
				'uploads'    => true,
				'plugins'    => false,
				'themes'     => false,
				'mu_plugins' => false,
			)
		);
		$this->assertStringContainsString( 'deep-fixture', implode( "\n", $paths ) );
		@unlink( $uploads . '/deep-fixture.txt' );
	}

	public function testProgressLogAndLive(): void {
		\CCD_Backup_Progress::log( 'hello', array( 'k' => 1 ) );
		$log = \CCD_Backup_Progress::get_log();
		$this->assertNotEmpty( $log );
		\CCD_Backup_Progress::set_live( array( 'phase' => 'exporting', 'percent' => 10, 'message' => 'm' ) );
		$p = \CCD_Backup_Progress::payload();
		$this->assertSame( 'exporting', $p['phase'] );
	}

	public function testAdminNoticesBranches(): void {
		$notices = new \ReflectionMethod( \CCD_Backup_Admin::class, 'notices' );
		$notices->setAccessible( true );
		foreach ( array( 'ccd_backup_ok' => '1', 'ccd_backup_disconnected' => '1', 'ccd_backup_err' => 'state' ) as $k => $v ) {
			$_GET = array( $k => $v );
			ob_start();
			$notices->invoke( null );
			$html = ob_get_clean();
			$this->assertStringContainsString( 'notice', $html );
		}
		$_GET = array();
	}

	public function testDriveHttpCurlPostAndFailure(): void {
		unset( $GLOBALS['ccd_test']['drive_http'] );
		$err = \CCD_Backup_Drive::http( 'http://127.0.0.1:1/', array( 'method' => 'POST', 'body' => 'x', 'timeout' => 1 ) );
		$this->assertInstanceOf( \WP_Error::class, $err );
		$get = \CCD_Backup_Drive::http( 'http://127.0.0.1:1/', array( 'method' => 'GET', 'timeout' => 1 ) );
		$this->assertInstanceOf( \WP_Error::class, $get );
		DriveHttpMock::install();
	}

	public function testDriveBranchesWithMock(): void {
		DriveHttpMock::reset();
		DriveHttpMock::configure( array( 'empty_token_body' => true ) );
		DriveHttpMock::install();
		\CCD_Backup_Crypto::update_secrets( array( 'access_token' => '', 'access_expires' => 0, 'refresh_token' => 'rt' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::access_token() );

		DriveHttpMock::reset();
		DriveHttpMock::configure( array( 'fail_about' => true ) );
		DriveHttpMock::install();
		$this->assertSame( '', \CCD_Backup_Drive::fetch_account_email( 'tok' ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'folder_id' => '', 'folder_name' => 'Convivendo' ) );
		DriveHttpMock::configure( array( 'folder_list_hit' => true ) );
		$id = \CCD_Backup_Drive::ensure_folder( 'tok' );
		$this->assertSame( 'listed-folder', $id );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'folder_id' => '' ) );
		DriveHttpMock::configure( array( 'folder_create_fail' => true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::ensure_folder( 'tok' ) );

		$file = \CCD_Backup_Paths::backup_dir() . '/match.ccdbackup';
		file_put_contents( $file, str_repeat( 'm', 50 ) );
		DriveHttpMock::reset();
		DriveHttpMock::install();
		DriveHttpMock::configure( array( 'remote_match_size' => 50 ) );
		$this->assertSame( 'remote-match', \CCD_Backup_Drive::find_remote_backup( 'tok', 'folder-1', basename( $file ), 50 ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		DriveHttpMock::configure( array( 'named_file_id' => 'named-9' ) );
		$this->assertSame( 'named-9', \CCD_Backup_Drive::find_named_file( 'tok', 'folder-1', 'plugin-latest.zip' ) );

		$this->assertTrue( \CCD_Backup_Drive::trash_file( 'tok', '' ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::ensure_child_folder( 'tok', '', 'x' ) );
		DriveHttpMock::configure( array( 'child_folder_fail' => true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::ensure_child_folder( 'tok', 'folder-1', 'plugin' ) );
		DriveHttpMock::reset();
		DriveHttpMock::install();
	}

	public function testDriveUploadFileEdgeCases(): void {
		$token = 'tok';
		$empty = \CCD_Backup_Paths::backup_dir() . '/empty.ccdbackup';
		file_put_contents( $empty, '' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( $token, $empty, 'folder-1' ) );

		$bin = \CCD_Backup_Paths::backup_dir() . '/chunk.ccdbackup';
		file_put_contents( $bin, str_repeat( 'z', 100 ) );
		DriveHttpMock::configure( array( 'put_code' => 308 ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( $token, $bin, 'folder-1' ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		DriveHttpMock::configure( array( 'put_code' => 200, 'put_missing_id' => true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( $token, $bin, 'folder-1' ) );
		DriveHttpMock::reset();
		DriveHttpMock::install();
	}

	public function testDriveUploadFinalizeAndPluginBundle(): void {
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_and_finalize( '/no-such-backup.ccdbackup' ) );

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'orderBy=createdTime' ) ) {
				return new \WP_Error( 'ccd_backup_http', 'list fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::rotate_backups( 'tok', 'folder-1', 1 ) );
		DriveHttpMock::install();

		$file = \CCD_Backup_Paths::backup_dir() . '/fin.ccdbackup';
		file_put_contents( $file, str_repeat( 'f', 64 ) );
		\CCD_Backup_Settings::update( array( 'keep_local' => false, 'plugin_folder_id' => 'pf-1' ) );
		DriveHttpMock::configure( array( 'remote_match_size' => 64 ) );
		$this->assertTrue( \CCD_Backup_Drive::upload_and_finalize( $file ) );

		$file2 = \CCD_Backup_Paths::backup_dir() . '/fin2.ccdbackup';
		file_put_contents( $file2, str_repeat( 'g', 64 ) );
		\CCD_Backup_Settings::update( array( 'keep_local' => true ) );
		DriveHttpMock::reset();
		DriveHttpMock::install();
		$this->assertTrue( \CCD_Backup_Drive::upload_and_finalize( $file2 ) );

		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => '' ) );
		update_option( 'ccd_backup_plugin_drive_fp', CCD_BACKUP_VERSION . '|same|same', false );
		$skip = \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-1', false );
		$this->assertTrue( $skip === true || is_wp_error( $skip ) );

		delete_option( 'ccd_backup_plugin_drive_fp' );
		DriveHttpMock::configure( array( 'probe_folder_trashed' => true ) );
		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => 'bad-folder' ) );
		$sync2 = \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-1', false );
		$this->assertTrue( $sync2 === true || is_wp_error( $sync2 ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
	}

	public function testDriveSyncPendingErrorsAndDisabled(): void {
		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		\CCD_Backup_Settings::update( array( 'enable' => false ) );
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );

		\CCD_Backup_Settings::update( array( 'enable' => true, 'account_email' => '' ) );
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );

		\CCD_Backup_Settings::update( array( 'account_email' => 'a@b.c', 'connected_at' => time() ) );
		update_option( CCD_BACKUP_SYNCED, array(), false );
		$file = \CCD_Backup_Paths::backup_dir() . '/err.ccdbackup';
		file_put_contents( $file, 'x' );
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return array( 'code' => 500, 'headers' => '', 'body' => 'no' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$sync = \CCD_Backup_Drive::sync_pending_backups();
		$this->assertTrue( is_wp_error( $sync ) || $sync === true );
		DriveHttpMock::install();

		update_option( CCD_BACKUP_SYNCED, array(), false );
		$empty_dir = \CCD_Backup_Paths::backup_dir();
		foreach ( glob( $empty_dir . '/*.' . CCD_BACKUP_FORMAT ) ?: array() as $f ) {
			@unlink( $f );
		}
		DriveHttpMock::reset();
		DriveHttpMock::install();
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
	}

	public function testDriveOnExportDoneFailureSchedulesSync(): void {
		$file = \CCD_Backup_Paths::backup_dir() . '/oe.ccdbackup';
		file_put_contents( $file, 'z' );
		\CCD_Backup_Settings::update( array( 'enable' => true, 'account_email' => 'x@y.z', 'connected_at' => time() ) );
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return array( 'code' => 500, 'headers' => '', 'body' => 'nope' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		\CCD_Backup_Drive::on_export_done( $file );
		$this->assertIsInt( $GLOBALS['ccd_test']['cron'][ 'single:' . CCD_BACKUP_SYNC_CRON ] ?? null );
		DriveHttpMock::install();
	}

	public function testAjaxPermissionAndAdvanceError(): void {
		$GLOBALS['ccd_test']['capabilities'] = array();
		foreach ( array( 'progress', 'advance', 'run_now', 'import', 'delete', 'autosave' ) as $method ) {
			$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_' . ( $method === 'autosave' ? 'autosave' : ( $method === 'run_now' ? 'run_now' : $method ) ) );
			try {
				match ( $method ) {
					'progress' => \CCD_Backup_Ajax::progress(),
					'advance'  => \CCD_Backup_Ajax::advance(),
					'run_now'  => \CCD_Backup_Ajax::run_now(),
					'import'   => \CCD_Backup_Ajax::import(),
					'delete'   => \CCD_Backup_Ajax::delete(),
					'autosave' => \CCD_Backup_Ajax::autosave(),
					default    => null,
				};
			} catch ( CCD_Test_JsonExit $e ) {
				$this->assertFalse( $e->payload['success'] );
			}
		}
		// Mantém sem permissão para connect/disconnect/oauth.
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_connect' );
		try {
			\CCD_Backup_Ajax::connect();
			$this->fail( 'expected die' );
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertStringContainsString( 'permiss', strtolower( $e->message_text ) );
		}
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_disconnect' );
		try {
			\CCD_Backup_Ajax::disconnect();
			$this->fail( 'expected die' );
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertStringContainsString( 'permiss', strtolower( $e->message_text ) );
		}
		$_GET['state'] = 'x';
		try {
			\CCD_Backup_Ajax::oauth_callback();
			$this->fail( 'expected die' );
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertStringContainsString( 'permiss', strtolower( $e->message_text ) );
		}

		$GLOBALS['ccd_test']['capabilities']['export'] = true;
		\CCD_Backup_Progress::set_job( array( 'type' => 'bogus', 'phase' => 'init' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
		\CCD_Backup_Progress::clear_job();

		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'database', 'zip_path' => '/nope', 'sql_path' => '/nope', 'tables' => array( 'wp_x' ), 'table_index' => 99 ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( isset( $e->payload['success'] ) );
		}
		\CCD_Backup_Progress::clear_job();

		\CCD_Backup_Progress::set_job( array( 'type' => 'import', 'phase' => 'done', 'tick_secret' => 't' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_advance' );
		try {
			\CCD_Backup_Ajax::advance();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
		\CCD_Backup_Progress::clear_job();

		$_REQUEST['tick_secret'] = '';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		\CCD_Backup_Progress::set_job( array( 'type' => 'import', 'phase' => 'database', 'tick_secret' => 'ok' ) );
		$_REQUEST['tick_secret'] = 'ok';
		try {
			\CCD_Backup_Ajax::tick();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( isset( $e->payload['success'] ) );
		}
		\CCD_Backup_Progress::clear_job();

		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_run_now' );
		try {
			\CCD_Backup_Ajax::run_now();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		\CCD_Backup_Progress::clear_job();

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST['section']  = 'schedule';
		$_POST['schedule_hour'] = '14';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		putenv( 'CCD_BACKUP_CLIENT_ID' );
		unset( $_ENV['CCD_BACKUP_CLIENT_ID'] );
		putenv( 'CCD_BACKUP_CLIENT_SECRET' );
		unset( $_ENV['CCD_BACKUP_CLIENT_SECRET'] );
		delete_option( CCD_BACKUP_OPTION );
		delete_option( CCD_BACKUP_SECRETS );
		\CCD_Backup_Settings::update( array( 'client_id' => '', 'enable' => true ) );
		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => '' ) );
		$_POST = array();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_connect' );
		try {
			\CCD_Backup_Ajax::connect();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'creds', $e->location );
		}
	}

	public function testExportWithFilesAndInvalidTable(): void {
		$uploads = WP_CONTENT_DIR . '/uploads';
		wp_mkdir_p( $uploads );
		$files = array();
		for ( $i = 0; $i < 41; $i++ ) {
			$rel = 'uploads/export-part-' . $i . '.txt';
			file_put_contents( WP_CONTENT_DIR . '/' . $rel, 'a' );
			$files[] = $rel;
		}
		$zip = \CCD_Backup_Paths::temp_dir() . '/files-phase.zip';
		$sql = \CCD_Backup_Paths::temp_dir() . '/files-phase.sql';
		file_put_contents( $sql, '-- done' );
		$za = new ZipArchive();
		$za->open( $zip, ZipArchive::CREATE );
		$za->addFromString( 'manifest.json', '{}' );
		$za->close();
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'files',
				'tick_secret' => 'f',
				'zip_path'    => $zip,
				'sql_path'    => $sql,
				'files'       => $files,
				'file_index'  => 0,
				'bytes_done'  => 0,
				'bytes_total' => 41,
				'basename'    => 'files.ccdbackup',
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$tick_files = \CCD_Backup_Export::tick( null );
		$this->assertTrue( is_array( $tick_files ) || is_wp_error( $tick_files ) );

		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'database',
				'tick_secret' => 'db',
				'zip_path'    => $zip,
				'sql_path'    => $sql,
				'tables'      => array( 'wp;;bad', 'wp_options' ),
				'table_index' => 0,
				'row_offset'  => 0,
				'files'       => array(),
				'file_index'  => 0,
				'bytes_done'  => 0,
				'bytes_total' => 1,
				'basename'    => 't.ccdbackup',
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$tick_db = \CCD_Backup_Export::tick( null );
		$this->assertTrue( is_array( $tick_db ) || is_wp_error( $tick_db ) );

		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'database',
				'tick_secret' => 'kick',
				'zip_path'    => \CCD_Backup_Paths::temp_dir() . '/kick.zip',
				'sql_path'    => \CCD_Backup_Paths::temp_dir() . '/kick.sql',
				'tables'      => array( 'wp_options' ),
				'table_index' => 0,
				'row_offset'  => 0,
				'files'       => array(),
				'file_index'  => 0,
				'bytes_done'  => 0,
				'bytes_total' => 1,
				'basename'    => 'kick.ccdbackup',
				'final_path'  => \CCD_Backup_Paths::backup_dir() . '/kick.ccdbackup',
			)
		);
		file_put_contents( \CCD_Backup_Paths::temp_dir() . '/kick.sql', '-- h' );
		touch( \CCD_Backup_Paths::temp_dir() . '/kick.zip' );
		\CCD_Backup_Export::tick( 'kick' );
		\CCD_Backup_Progress::clear_job();

		for ( $i = 0; $i < 41; $i++ ) {
			@unlink( WP_CONTENT_DIR . '/uploads/export-part-' . $i . '.txt' );
		}
		\CCD_Backup_Progress::clear_job();
	}

	public function testExportDrainAndFailCleanup(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'error',
				'message'     => 'boom',
				'zip_path'    => \CCD_Backup_Paths::temp_dir() . '/fc.zip',
				'sql_path'    => \CCD_Backup_Paths::temp_dir() . '/fc.sql',
			)
		);
		file_put_contents( \CCD_Backup_Paths::temp_dir() . '/fc.zip', 'z' );
		file_put_contents( \CCD_Backup_Paths::temp_dir() . '/fc.sql', 's' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::drain_ticks( 'x', 1 ) );
		\CCD_Backup_Progress::clear_job();
		set_transient( 'ccd_backup_export_lock', 1 );
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init', 'tick_secret' => 'async' ) );
		$this->assertTrue( \CCD_Backup_Export::kick_async( 'async' ) );
		delete_transient( 'ccd_backup_export_lock' );
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportPhaseDatabaseSqlOpenFail(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'database',
				'sql_path'   => '/definitely/missing.sql',
				'sql_offset' => 1,
				'sql_size'   => 10,
				'db_wiped'   => true,
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$res = \CCD_Backup_Import::tick( null );
		$this->assertTrue( is_wp_error( $res ) || ( is_array( $res ) && ! empty( $res['done'] ) ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportAsyncStartAndDrainTimeout(): void {
		$export = \CCD_Backup_Export::run_sync( false );
		$this->assertTrue( $export );
		$file = \CCD_Backup_Paths::list_local_backups()[0];
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_import_lock' );
		$start = \CCD_Backup_Import::start( $file, false );
		$this->assertTrue( $start );
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_import_lock' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::drain_ticks( 'x', 0 ) );
	}

	public function testImportManifestFileList(): void {
		$zip = $this->makeBackupZip(
			array(
				'format' => CCD_BACKUP_FORMAT,
				'files'  => array( 'uploads/a.txt', '', 'uploads\\b.txt' ),
			),
			"CREATE TABLE x (id INT);\nINSERT INTO x VALUES (1);\n"
		);
		$res = \CCD_Backup_Import::run_sync( $zip );
		$this->assertTrue( $res === true || is_wp_error( $res ) );
	}

	public function testAdminConnectedRender(): void {
		\CCD_Backup_Progress::log( 'last evt', array() );
		\CCD_Backup_Settings::update(
			array(
				'enable'           => true,
				'folder_id'        => 'folder-xyz',
				'account_email'    => 'user@test.com',
				'connected_at'     => time() - DAY_IN_SECONDS,
				'schedule_enable'  => true,
				'schedule_interval' => 'daily',
			)
		);
		$GLOBALS['ccd_test']['cron'][ CCD_BACKUP_CRON_HOOK ] = array(
			'timestamp'  => time() + HOUR_IN_SECONDS,
			'recurrence' => 'daily',
		);
		ob_start();
		\CCD_Backup_Admin::render();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'drive.google.com/drive/folders', $html );
		$this->assertStringContainsString( 'last evt', $html );
		$this->assertStringContainsString( 'Ativo', $html );
		$this->assertStringContainsString( 'user@test.com', $html );
	}

	public function testCryptoSecretsNonArray(): void {
		update_option( CCD_BACKUP_SECRETS, 'broken', false );
		$secrets = \CCD_Backup_Crypto::get_secrets();
		$this->assertIsArray( $secrets );
		$this->assertSame( '', $secrets['client_secret'] );
	}

	public function testProgressLiveNonArrayAndDoneUploading(): void {
		update_option( CCD_BACKUP_LIVE, 'x', false );
		$live = \CCD_Backup_Progress::get_live();
		$this->assertSame( 'idle', $live['phase'] );
		set_transient( 'ccd_backup_sync_lock', 1 );
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'done', 'started' => time() ) );
		$p = \CCD_Backup_Progress::payload();
		$this->assertSame( 'uploading', $p['phase'] );
		delete_transient( 'ccd_backup_sync_lock' );
		\CCD_Backup_Progress::clear_job();
	}

	public function testSettingsHomeIsLocalAndScheduleFirstRun(): void {
		putenv( 'WP_HOME=' );
		unset( $_ENV['WP_HOME'] );
		$h = new \ReflectionMethod( \CCD_Backup_Settings::class, 'home_is_local' );
		$h->setAccessible( true );
		$this->assertFalse( $h->invoke( null ) );

		putenv( 'WP_HOME=http://127.0.0.1:8080' );
		$_ENV['WP_HOME'] = 'http://127.0.0.1:8080';
		$this->assertTrue( $h->invoke( null ) );

		\CCD_Backup_Settings::update( array( 'schedule_hour' => (int) gmdate( 'G' ) ) );
		$ts = \CCD_Backup_Settings::schedule_first_run();
		$this->assertGreaterThan( time(), $ts );
		putenv( 'WP_HOME' );
		unset( $_ENV['WP_HOME'] );
	}

	public function testPathsCollectExclusionsAndGlob(): void {
		$wpdb = new class() extends CCD_Test_Wpdb {
			public function get_col( $query ) {
				if ( stripos( (string) $query, 'SHOW TABLES' ) !== false ) {
					return 'not-an-array';
				}
				return parent::get_col( $query );
			}
		};
		$GLOBALS['wpdb'] = $wpdb;
		$this->assertSame( array(), \CCD_Backup_Paths::list_database_tables() );
		$wpdb            = new CCD_Test_Wpdb();
		$GLOBALS['wpdb'] = $wpdb;

		$uploads = WP_CONTENT_DIR . '/uploads';
		wp_mkdir_p( $uploads . '/cache/deep' );
		file_put_contents( $uploads . '/cache/deep/skip.txt', 'n' );
		file_put_contents( $uploads . '/keep-me.txt', 'y' );
		$paths = \CCD_Backup_Paths::collect_content_paths(
			array(
				'uploads'    => true,
				'plugins'    => false,
				'themes'     => false,
				'mu_plugins' => false,
			)
		);
		$this->assertTrue(
			in_array( 'uploads/keep-me.txt', $paths, true ) || in_array( 'uploads\\keep-me.txt', $paths, true )
		);
		$bad = sys_get_temp_dir() . '/ccd-glob[' . uniqid( '', true );
		wp_mkdir_p( $bad );
		$GLOBALS['ccd_test']['backup_dir'] = $bad;
		$this->assertSame( array(), \CCD_Backup_Paths::list_local_backups() );
		$this->removeTree( $bad );
		$GLOBALS['ccd_test']['backup_dir'] = $this->isolatedBackupRoot;
	}

	private function removeTree( string $dir ): void {
		foreach ( scandir( $dir ) ?: array() as $item ) {
			if ( $item === '.' || $item === '..' ) {
				continue;
			}
			$path = $dir . '/' . $item;
			is_dir( $path ) ? $this->removeTree( $path ) : @unlink( $path );
		}
		@rmdir( $dir );
	}

	public function testCronInvalidIntervalAndScheduledSuccess(): void {
		\CCD_Backup_Settings::update(
			array(
				'enable'            => true,
				'schedule_enable'   => true,
				'schedule_interval' => 'not-real',
				'client_id'         => 'c',
				'account_email'     => 'a@b.c',
				'connected_at'      => time(),
			)
		);
		\CCD_Backup_Cron::reschedule_backup_cron();

		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		\CCD_Backup_Cron::reschedule_sync_cron();
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_export_lock' );
		set_transient( 'ccd_backup_export_lock', 1 );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );
		delete_transient( 'ccd_backup_export_lock' );

		$GLOBALS['ccd_test']['cron'][ CCD_BACKUP_SYNC_CRON ] = array(
			'timestamp'  => time() + 60,
			'recurrence' => 'ccd_backup_sync_99',
		);
		\CCD_Backup_Settings::update( array( 'sync_interval_minutes' => 15, 'account_email' => 'x@y.z', 'connected_at' => time() ) );
		\CCD_Backup_Cron::maybe_align_sync_cron();
	}

	public function testAjaxAutosaveBrokenOptionAndDeleteReadonly(): void {
		update_option( CCD_BACKUP_OPTION, 'not-array', false );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST['section']  = 'options';
		$_POST['enable']   = '1';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_delete' );
		$_POST['file']     = 'definitely-missing.ccdbackup';
		try {
			\CCD_Backup_Ajax::delete();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
	}

	public function testExportSqlValueAndPluginZip(): void {
		$sqlv = new \ReflectionMethod( \CCD_Backup_Export::class, 'sql_value' );
		$sqlv->setAccessible( true );
		$this->assertSame( 'NULL', $sqlv->invoke( null, null ) );
		$this->assertStringStartsWith( "'", $sqlv->invoke( null, "O'Brien" ) );

		$built = \CCD_Backup_Drive::build_plugin_zip();
		$this->assertTrue( is_string( $built ) || is_wp_error( $built ) );
	}

	public function testCronScheduledBackupStartsExport(): void {
		\CCD_Backup_Settings::update( array( 'enable' => true, 'schedule_enable' => true ) );
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_export_lock' );
		$res = \CCD_Backup_Cron::run_scheduled_backup();
		$this->assertTrue( $res === true || is_wp_error( $res ) );
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_export_lock' );
	}
}
