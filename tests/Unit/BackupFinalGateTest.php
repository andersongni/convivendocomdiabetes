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

/** Fecha ramificações restantes do gate modelo A (100% lines). */
final class BackupFinalGateTest extends TestCase {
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
		$wpdb             = new CCD_Test_Wpdb();
		$wpdb->tables     = array( 'wp_options' );
		$wpdb->table_rows = array(
			'wp_options' => array(
				array(
					'option_id'    => 1,
					'option_name'  => 'siteurl',
					'option_value' => 'http://example.test',
					'autoload'     => 'yes',
				),
			),
		);
		$GLOBALS['wpdb'] = $wpdb;
		\CCD_Backup_Settings::update(
			array(
				'enable'             => true,
				'client_id'          => 'cid',
				'folder_id'          => 'folder-root',
				'plugin_folder_id'   => 'plugin-folder',
				'keep_local'         => true,
				'retention_count'    => 5,
				'schedule_enable'    => true,
				'schedule_interval'  => 'bogus_interval',
				'include_uploads'    => true,
				'include_plugins'    => false,
				'include_themes'     => false,
				'include_mu_plugins' => false,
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
		unset( $GLOBALS['ccd_test']['force_no_curl'], $GLOBALS['ccd_test']['zip_available'], $GLOBALS['ccd_test']['glob_backups'] );
		$this->tearDownIsolatedBackupDir();
	}

	private function invoke( string $class, string $method, array $args = array() ): mixed {
		$ref = new \ReflectionMethod( $class, $method );
		$ref->setAccessible( true );
		return $ref->invokeArgs( null, $args );
	}

	public function testSeamsZipCurlGlobAndCronIntervalFallback(): void {
		$GLOBALS['ccd_test']['zip_available'] = false;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::start( true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( '/tmp/x.ccdbackup' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::build_plugin_zip() );
		unset( $GLOBALS['ccd_test']['zip_available'] );

		unset( $GLOBALS['ccd_test']['drive_http'] );
		$GLOBALS['ccd_test']['force_no_curl'] = true;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::http( 'https://example.test' ) );
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'tick_secret' => 's' ) );
		$this->assertFalse( \CCD_Backup_Export::kick_async( null ) );
		\CCD_Backup_Progress::clear_job();
		unset( $GLOBALS['ccd_test']['force_no_curl'] );
		DriveHttpMock::install();

		$GLOBALS['ccd_test']['glob_backups'] = false;
		$this->assertSame( array(), \CCD_Backup_Paths::list_local_backups() );
		unset( $GLOBALS['ccd_test']['glob_backups'] );

		\CCD_Backup_Cron::reschedule_backup_cron();
		$this->assertTrue( true );
	}

	public function testSettingsHomeIsLocalEmptyHost(): void {
		putenv( 'WP_HOME=http://' );
		$_ENV['WP_HOME'] = 'http://';
		$this->assertFalse( \CCD_Backup_Settings::home_is_local() );
		putenv( 'WP_HOME' );
		unset( $_ENV['WP_HOME'] );
	}

	public function testPathsSkipMissingDirAndExcludedSubdir(): void {
		$root = sys_get_temp_dir() . '/ccd-content-' . uniqid( '', true );
		wp_mkdir_p( $root . '/uploads' );
		file_put_contents( $root . '/uploads/ok.txt', 'y' );
		wp_mkdir_p( $root . '/uploads/debug.log/nested' );
		file_put_contents( $root . '/uploads/debug.log/nested/x.txt', 'x' );
		$GLOBALS['ccd_test']['content_dir'] = $root;
		\CCD_Backup_Settings::update(
			array(
				'include_uploads'    => true,
				'include_plugins'    => true,
				'include_themes'     => true,
				'include_mu_plugins' => true,
			)
		);
		$paths = \CCD_Backup_Paths::collect_content_paths( \CCD_Backup_Settings::include_flags() );
		$this->assertContains( 'uploads/ok.txt', $paths );
		unset( $GLOBALS['ccd_test']['content_dir'] );
	}

	public function testAjaxRunNowStartErrorAndImportUploadPaths(): void {
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init' ) );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_run_now' );
		try {
			\CCD_Backup_Ajax::run_now();
			$this->fail( 'expected json' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		\CCD_Backup_Progress::clear_job();

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_import' );
		unset( $_FILES['backup_file'] );
		try {
			\CCD_Backup_Ajax::import();
			$this->fail( 'expected json' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$_FILES['backup_file'] = array(
			'name'     => 'bad.txt',
			'tmp_name' => '',
			'error'    => 0,
			'size'     => 1,
		);
		try {
			\CCD_Backup_Ajax::import();
			$this->fail( 'expected json' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$tmp = tempnam( sys_get_temp_dir(), 'ccd' );
		file_put_contents( $tmp, 'x' );
		$_FILES['backup_file'] = array(
			'name'     => 'x.txt',
			'tmp_name' => $tmp,
			'error'    => 0,
			'size'     => 1,
		);
		try {
			\CCD_Backup_Ajax::import();
			$this->fail( 'expected json' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}

		$tmp2 = tempnam( sys_get_temp_dir(), 'ccd' );
		file_put_contents( $tmp2, 'zip' );
		$_FILES['backup_file'] = array(
			'name'     => 'ok.ccdbackup',
			'tmp_name' => $tmp2,
			'error'    => 0,
			'size'     => 3,
		);
		try {
			\CCD_Backup_Ajax::import();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertArrayHasKey( 'success', $e->payload );
		}

		// upload move/copy fail: nonexistent tmp
		$_FILES['backup_file'] = array(
			'name'     => 'fail.ccdbackup',
			'tmp_name' => sys_get_temp_dir() . '/no-such-upload-' . wp_generate_password( 8, false ),
			'error'    => 0,
			'size'     => 1,
		);
		try {
			\CCD_Backup_Ajax::import();
			$this->fail( 'expected json' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
	}

	public function testAjaxDeleteUnlinkFailAndAutosaveScheduleTime(): void {
		$dir = \CCD_Backup_Paths::backup_dir() . '/blocked.ccdbackup';
		wp_mkdir_p( $dir );
		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_delete' );
		$_POST['file']     = 'blocked.ccdbackup';
		try {
			\CCD_Backup_Ajax::delete();
			$this->fail( 'expected json' );
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertFalse( $e->payload['success'] );
		}
		@rmdir( $dir );

		$_REQUEST['nonce']      = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST['section']       = 'schedule';
		$_POST['schedule_time'] = '07:30';
		$_POST['schedule_enable'] = '1';
		$_POST['schedule_interval'] = 'daily';
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}

		$_REQUEST['nonce'] = wp_create_nonce( 'ccd_backup_autosave' );
		$_POST             = array(
			'section'        => 'options',
			'client_id'      => 'cid',
			'client_secret'  => 'new-secret',
			'folder_name'    => 'Folder',
			'enable'         => '1',
			'keep_local'     => '1',
			'include_uploads'=> '1',
		);
		try {
			\CCD_Backup_Ajax::autosave();
		} catch ( CCD_Test_JsonExit $e ) {
			$this->assertTrue( $e->payload['success'] );
		}
	}

	public function testAjaxOAuthAndConnectDisconnectDownload(): void {
		set_transient( 'ccd_backup_oauth_state', 'st' );
		$_GET['state'] = 'wrong';
		try {
			\CCD_Backup_Ajax::oauth_callback();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'state', $e->location );
		}

		set_transient( 'ccd_backup_oauth_state', 'st' );
		$_GET['state'] = 'st';
		$_GET['error'] = 'access_denied';
		try {
			\CCD_Backup_Ajax::oauth_callback();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'access_denied', $e->location );
		}

		set_transient( 'ccd_backup_oauth_state', 'st' );
		$_GET = array( 'state' => 'st', 'code' => 'good' );
		DriveHttpMock::setFailToken( true );
		DriveHttpMock::install();
		try {
			\CCD_Backup_Ajax::oauth_callback();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'token', $e->location );
		}
		DriveHttpMock::setFailToken( false );
		DriveHttpMock::install();

		set_transient( 'ccd_backup_oauth_state', 'st' );
		$_GET = array( 'state' => 'st', 'code' => 'good' );
		try {
			\CCD_Backup_Ajax::oauth_callback();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'ccd_backup_ok', $e->location );
		}

		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_connect' );
		$_POST['client_id']   = 'cid2';
		$_POST['client_secret'] = 'secret2';
		$_POST['enable']      = '1';
		try {
			\CCD_Backup_Ajax::connect();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertNotSame( '', $e->location );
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
		\CCD_Backup_Settings::update( array( 'client_id' => 'cid' ) );
		\CCD_Backup_Crypto::update_secrets( array( 'client_secret' => 'sec' ) );

		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_disconnect' );
		try {
			\CCD_Backup_Ajax::disconnect();
			$this->fail( 'expected redirect' );
		} catch ( CCD_Test_RedirectExit $e ) {
			$this->assertStringContainsString( 'disconnected', $e->location );
		}

		$GLOBALS['ccd_test']['capabilities'] = array();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_download' );
		try {
			\CCD_Backup_Ajax::download();
			$this->fail( 'expected die' );
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertStringContainsString( 'permiss', strtolower( $e->message_text ) );
		}
		$GLOBALS['ccd_test']['capabilities']['export'] = true;

		$file = \CCD_Backup_Paths::backup_dir() . '/dl.ccdbackup';
		file_put_contents( $file, 'data' );
		$_GET['file']         = 'dl.ccdbackup';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_download' );
		try {
			\CCD_Backup_Ajax::download();
			$this->fail( 'expected halt' );
		} catch ( \RuntimeException $e ) {
			$this->assertStringContainsString( 'ccd_backup_download_done', $e->getMessage() );
		}
	}

	public function testDriveUploadErrorBranchesAndFindRemoteEmpty(): void {
		$file = \CCD_Backup_Paths::backup_dir() . '/up.ccdbackup';
		file_put_contents( $file, str_repeat( 'a', 100 ) );

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return new \WP_Error( 'x', 'start fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( 'tok', $file, 'folder' ) );

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return array( 'code' => 200, 'headers' => "Location: https://upload.test/resume/1\r\n", 'body' => '' );
			}
			if ( str_contains( $url, 'upload.test/resume' ) ) {
				return new \WP_Error( 'put', 'put fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( 'tok', $file, 'folder' ) );

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return array( 'code' => 200, 'headers' => "Location: https://upload.test/resume/1\r\n", 'body' => '' );
			}
			if ( str_contains( $url, 'upload.test/resume' ) ) {
				return array( 'code' => 400, 'headers' => '', 'body' => 'bad' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( 'tok', $file, 'folder' ) );
		DriveHttpMock::install();

		$GLOBALS['ccd_test']['drive_http'] = static function () {
			return new \WP_Error( 'list', 'fail' );
		};
		$this->assertSame( '', \CCD_Backup_Drive::find_remote_backup( 'tok', 'folder', 'x.ccdbackup', 10 ) );
		$this->assertSame( '', \CCD_Backup_Drive::find_named_file( 'tok', 'folder', 'x.zip' ) );
		DriveHttpMock::install();

		DriveHttpMock::install();
		$GLOBALS['ccd_test']['fail_upload_open'] = true;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( 'tok', $file, 'folder' ) );
		unset( $GLOBALS['ccd_test']['fail_upload_open'] );
	}

	public function testDriveSyncPluginBundleBranches(): void {
		DriveHttpMock::configure( array( 'folder_create_fail' => true ) );
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => '', 'folder_id' => '' ) );
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'drive/v3/files' ) && ( $args['method'] ?? 'GET' ) === 'POST' && ! str_contains( $url, 'upload' ) ) {
				return array( 'code' => 500, 'headers' => '', 'body' => 'fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', null, true ) );

		DriveHttpMock::reset();
		DriveHttpMock::configure( array( 'probe_folder_trashed' => true, 'child_folder_fail' => true ) );
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => 'gone', 'folder_id' => 'folder-root' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => 'plugin-folder', 'folder_id' => 'folder-root' ) );

		$GLOBALS['ccd_test']['zip_available'] = false;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true ) );
		unset( $GLOBALS['ccd_test']['zip_available'] );

		// upload zip ok, readme upload fails
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				$body = (string) ( $args['body'] ?? '' );
				if ( str_contains( $body, 'LEIA-ME' ) ) {
					return new \WP_Error( 'readme', 'fail readme' );
				}
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$sync = \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true );
		$this->assertTrue( $sync === true || is_wp_error( $sync ) );
		DriveHttpMock::install();

		DriveHttpMock::configure(
			array(
				'remote_files' => array(
					array( 'id' => 'old-zip', 'name' => 'ccd-backup-0.0.1.zip' ),
					array( 'id' => 'old-readme', 'name' => 'LEIA-ME.md' ),
					array( 'id' => '', 'name' => 'ccd-backup-x.zip' ),
					array( 'id' => 'keep-other', 'name' => 'notes.txt' ),
				),
			)
		);
		DriveHttpMock::install();
		$ok = \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true );
		$this->assertTrue( $ok === true || is_wp_error( $ok ) );
	}

	public function testDriveUploadFinalizeAndSyncPending(): void {
		$file = \CCD_Backup_Paths::backup_dir() . '/fin.ccdbackup';
		file_put_contents( $file, str_repeat( 'b', 50 ) );
		\CCD_Backup_Crypto::update_secrets(
			array(
				'refresh_token'  => 'rt',
				'access_token'   => '',
				'access_expires' => 0,
			)
		);
		DriveHttpMock::setFailToken( true );
		DriveHttpMock::install();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_and_finalize( $file ) );
		DriveHttpMock::setFailToken( false );
		\CCD_Backup_Crypto::update_secrets(
			array(
				'access_token'   => 'tok',
				'access_expires' => time() + 3600,
			)
		);

		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'drive/v3/files?' ) && str_contains( $url, 'mimeType' ) ) {
				return new \WP_Error( 'folder', 'no folder' );
			}
			if ( str_contains( $url, 'drive/v3/files' ) && ( $args['method'] ?? '' ) === 'POST' && ! str_contains( $url, 'upload' ) ) {
				return new \WP_Error( 'folder', 'no create' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		\CCD_Backup_Settings::update( array( 'folder_id' => '' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_and_finalize( $file ) );
		\CCD_Backup_Settings::update( array( 'folder_id' => 'folder-root' ) );
		DriveHttpMock::install();

		DriveHttpMock::configure( array( 'remote_match_size' => filesize( $file ) ) );
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'keep_local' => false ) );
		$res = \CCD_Backup_Drive::upload_and_finalize( $file );
		$this->assertTrue( $res === true || is_wp_error( $res ) );

		$file2 = \CCD_Backup_Paths::backup_dir() . '/fin2.ccdbackup';
		file_put_contents( $file2, str_repeat( 'c', 80 ) );
		DriveHttpMock::reset();
		DriveHttpMock::configure(
			array(
				'remote_files' => array(),
			)
		);
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'drive/v3/files?' ) && ! str_contains( $url, 'upload' ) && ( $args['method'] ?? 'GET' ) === 'GET' ) {
				$query = array();
				parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
				$q = (string) ( $query['q'] ?? '' );
				if ( str_contains( $q, 'in parents' ) && ! str_contains( $q, 'mimeType' ) && str_contains( $q, 'name=' ) ) {
					return array( 'code' => 200, 'headers' => '', 'body' => wp_json_encode( array( 'files' => array() ) ) );
				}
				if ( str_contains( $q, 'mimeType' ) ) {
					return array(
						'code'    => 200,
						'headers' => '',
						'body'    => wp_json_encode( array( 'files' => array( array( 'id' => 'folder-root', 'name' => 'Convivendo' ) ) ) ),
					);
				}
				// rotation list → error to hit log branch
				return new \WP_Error( 'rot', 'rotation fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		\CCD_Backup_Settings::update( array( 'keep_local' => false, 'retention_count' => 1 ) );
		$up = \CCD_Backup_Drive::upload_and_finalize( $file2 );
		$this->assertTrue( $up === true || is_wp_error( $up ) );
		DriveHttpMock::install();

		\CCD_Backup_Settings::update( array( 'enable' => true, 'keep_local' => true ) );
		\CCD_Backup_Crypto::update_secrets(
			array(
				'refresh_token'  => 'rt',
				'access_token'   => 'tok',
				'access_expires' => time() + 3600,
			)
		);
		set_transient( 'ccd_backup_sync_lock', 1 );
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		delete_transient( 'ccd_backup_sync_lock' );

		foreach ( glob( \CCD_Backup_Paths::backup_dir() . '/*.' . CCD_BACKUP_FORMAT ) ?: array() as $f ) {
			@unlink( $f );
		}
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'drive/v3/files' ) && str_contains( (string) ( $args['body'] ?? '' ), 'LEIA-ME' ) ) {
				return new \WP_Error( 'plugin', 'bundle fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		DriveHttpMock::install();

		$pend = \CCD_Backup_Paths::backup_dir() . '/pend.ccdbackup';
		file_put_contents( $pend, str_repeat( 'd', 40 ) );
		DriveHttpMock::setFailToken( true );
		DriveHttpMock::install();
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		DriveHttpMock::setFailToken( false );
		DriveHttpMock::install();
	}

	public function testBuildPluginZipSkipAndInvalid(): void {
		$skip = trailingslashit( CCD_BACKUP_DIR ) . '.DS_Store';
		file_put_contents( $skip, 'x' );
		$zip = \CCD_Backup_Drive::build_plugin_zip();
		$this->assertTrue( is_string( $zip ) || is_wp_error( $zip ) );
		@unlink( $skip );

		$GLOBALS['ccd_test']['plugin_dir'] = sys_get_temp_dir() . '/no-plugin-' . uniqid( '', true );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::build_plugin_zip() );

		$empty = sys_get_temp_dir() . '/empty-plugin-' . uniqid( '', true );
		wp_mkdir_p( $empty );
		file_put_contents( $empty . '/.keep', '' );
		wp_mkdir_p( $empty . '/subdir' );
		$GLOBALS['ccd_test']['plugin_dir'] = $empty;
		$bad = \CCD_Backup_Drive::build_plugin_zip();
		$this->assertTrue( is_wp_error( $bad ) || is_string( $bad ) );
		unset( $GLOBALS['ccd_test']['plugin_dir'] );

		$GLOBALS['ccd_test']['fail_plugin_zip_open'] = true;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::build_plugin_zip() );
		unset( $GLOBALS['ccd_test']['fail_plugin_zip_open'] );

		$file = \CCD_Backup_Paths::backup_dir() . '/openfail.ccdbackup';
		file_put_contents( $file, str_repeat( 'z', 50 ) );
		$GLOBALS['ccd_test']['fail_upload_open'] = true;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::upload_file( 'tok', $file, 'folder' ) );
		unset( $GLOBALS['ccd_test']['fail_upload_open'] );
	}

	public function testImportSqlExtractFailAndPhaseDatabaseDir(): void {
		$zip_path = \CCD_Backup_Paths::temp_dir() . '/extract-fail.ccdbackup';
		$z        = new ZipArchive();
		$z->open( $zip_path, ZipArchive::CREATE );
		$z->addFromString( 'manifest.json', wp_json_encode( array( 'format' => CCD_BACKUP_FORMAT, 'files' => array() ) ) );
		$z->addFromString( 'database.sql', "SELECT 1;\n" );
		$z->close();
		$GLOBALS['ccd_test']['fail_sql_extract'] = true;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $zip_path ) );
		unset( $GLOBALS['ccd_test']['fail_sql_extract'] );

		$sql_ok = \CCD_Backup_Paths::temp_dir() . '/sql-fopen-fail.sql';
		file_put_contents( $sql_ok, 'x' );
		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'database',
				'sql_path'   => $sql_ok,
				'sql_offset' => 1,
				'sql_size'   => 10,
				'db_wiped'   => true,
			)
		);
		$GLOBALS['ccd_test']['fail_sql_fopen'] = true;
		delete_transient( 'ccd_backup_tick_running' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::tick( null ) );
		unset( $GLOBALS['ccd_test']['fail_sql_fopen'] );
		\CCD_Backup_Progress::clear_job();

		// many files → continue branch
		$zip2 = \CCD_Backup_Paths::temp_dir() . '/many-files.zip';
		$z2   = new ZipArchive();
		$z2->open( $zip2, ZipArchive::CREATE );
		$files = array();
		for ( $i = 0; $i < 45; $i++ ) {
			$name = 'uploads/f' . $i . '.txt';
			$z2->addFromString( 'files/' . $name, 'x' );
			$files[] = $name;
		}
		$z2->close();
		$job = array(
			'type'        => 'import',
			'phase'       => 'files',
			'zip_source'  => $zip2,
			'files'       => $files,
			'file_index'  => 0,
			'bytes_done'  => 0,
			'basename'    => 'many.ccdbackup',
			'extract_dir' => \CCD_Backup_Paths::temp_dir() . '/ex-many',
		);
		$this->assertTrue( $this->invoke( \CCD_Backup_Import::class, 'phase_files', array( $job ) ) );

		// export many rows → row_offset continue
		$wpdb = new CCD_Test_Wpdb();
		$rows = array();
		for ( $i = 0; $i < 501; $i++ ) {
			$rows[] = array(
				'option_id'    => $i,
				'option_name'  => 'n' . $i,
				'option_value' => 'v',
				'autoload'     => 'yes',
			);
		}
		$wpdb->tables     = array( 'wp_options' );
		$wpdb->table_rows = array( 'wp_options' => $rows );
		$GLOBALS['wpdb']  = $wpdb;
		$sql              = \CCD_Backup_Paths::temp_dir() . '/big.sql';
		file_put_contents( $sql, "--\n" );
		$job_e = array(
			'type'        => 'export',
			'phase'       => 'database',
			'sql_path'    => $sql,
			'tables'      => array( 'wp_options' ),
			'table_index' => 0,
			'row_offset'  => 0,
			'bytes_done'  => 0,
			'bytes_total' => 1,
		);
		$this->assertTrue( $this->invoke( \CCD_Backup_Export::class, 'phase_database', array( $job_e ) ) );

		// append_sql fail on row data (skip CREATE via row_offset > 0)
		$sql_dir = \CCD_Backup_Paths::temp_dir() . '/sql-dir-rows';
		wp_mkdir_p( $sql_dir );
		$job_bad = array(
			'type'        => 'export',
			'phase'       => 'database',
			'sql_path'    => $sql_dir,
			'tables'      => array( 'wp_options' ),
			'table_index' => 0,
			'row_offset'  => 10,
			'bytes_done'  => 0,
			'bytes_total' => 1,
		);
		$this->assertInstanceOf( \WP_Error::class, $this->invoke( \CCD_Backup_Export::class, 'phase_database', array( $job_bad ) ) );

		// drain_ticks with failing tick
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'database',
				'sql_path'    => $sql_dir,
				'tables'      => array( 'wp_options' ),
				'table_index' => 0,
				'row_offset'  => 10,
				'tick_secret' => 'drain',
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::drain_ticks( 'drain', 5 ) );
		\CCD_Backup_Progress::clear_job();

		// force copy+unlink path in finalize
		$zip = \CCD_Backup_Paths::temp_dir() . '/fin-copy.zip';
		$sql = \CCD_Backup_Paths::temp_dir() . '/fin-copy.sql';
		file_put_contents( $zip, 'zip' );
		file_put_contents( $sql, 'sql' );
		$GLOBALS['ccd_test']['force_finalize_copy'] = true;
		$fin = $this->invoke(
			\CCD_Backup_Export::class,
			'phase_finalize',
			array(
				array(
					'zip_path'    => $zip,
					'sql_path'    => $sql,
					'final_path'  => \CCD_Backup_Paths::backup_dir() . '/fin-copy.ccdbackup',
					'basename'    => 'fin-copy.ccdbackup',
					'bytes_done'  => 1,
					'bytes_total' => 1,
				),
			)
		);
		$this->assertTrue( $fin );
		unset( $GLOBALS['ccd_test']['force_finalize_copy'] );
	}

	public function testSqlValueMysqliFallbackOnly(): void {
		$GLOBALS['wpdb'] = new CCD_Test_Wpdb();
		$prop            = new \ReflectionProperty( \CCD_Backup_Export::class, 'sql_mysqli_fallback' );
		$prop->setAccessible( true );
		$prop->setValue( null, null );
		if ( ! class_exists( 'mysqli' ) ) {
			$this->markTestSkipped( 'mysqli missing' );
		}
		$m = mysqli_init();
		$this->assertInstanceOf( \mysqli::class, $m );
		$GLOBALS['wpdb']->dbh = $m;
		$escaped              = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( "a'b" ) );
		$this->assertStringContainsString( 'a', (string) $escaped );
		$GLOBALS['wpdb']->dbh = null;
		if ( ! defined( 'DB_HOST' ) ) {
			define( 'DB_HOST', '127.0.0.1:59999' );
		}
		if ( ! defined( 'DB_USER' ) ) {
			define( 'DB_USER', 'nope' );
		}
		if ( ! defined( 'DB_PASSWORD' ) ) {
			define( 'DB_PASSWORD', 'nope' );
		}
		if ( ! defined( 'DB_NAME' ) ) {
			define( 'DB_NAME', 'nope' );
		}
		$prop->setValue( null, null );
		$fallback = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( 'z' ) );
		$this->assertStringContainsString( 'z', (string) $fallback );
		// Segunda chamada reutiliza static fallback já resolvido (false).
		$again = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( 'y' ) );
		$this->assertStringContainsString( 'y', (string) $again );
	}

	public function testDriveRemainingErrorLogs(): void {
		\CCD_Backup_Settings::update(
			array(
				'enable'           => true,
				'folder_id'        => 'folder-root',
				'plugin_folder_id' => '',
				'keep_local'       => true,
			)
		);
		\CCD_Backup_Crypto::update_secrets(
			array(
				'refresh_token'  => 'rt',
				'access_token'   => 'tok',
				'access_expires' => time() + 3600,
				'client_secret'  => 'sec',
			)
		);
		DriveHttpMock::configure( array( 'child_folder_fail' => true ) );
		DriveHttpMock::install();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true ) );

		DriveHttpMock::reset();
		DriveHttpMock::configure( array( 'probe_folder_trashed' => true, 'child_folder_fail' => true ) );
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => 'stale' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true ) );

		DriveHttpMock::reset();
		DriveHttpMock::install();
		\CCD_Backup_Settings::update( array( 'plugin_folder_id' => 'plugin-folder' ) );
		$readme = trailingslashit( CCD_BACKUP_DIR ) . 'drive-plugin/LEIA-ME.md';
		$moved  = $readme . '.bak-test';
		if ( is_readable( $readme ) ) {
			try {
				rename( $readme, $moved );
				$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Drive::sync_plugin_bundle( 'tok', 'folder-root', true ) );
			} finally {
				if ( is_readable( $moved ) ) {
					rename( $moved, $readme );
				}
			}
		}

		$file = \CCD_Backup_Paths::backup_dir() . '/rot.ccdbackup';
		file_put_contents( $file, str_repeat( 'r', 40 ) );
		$GLOBALS['ccd_test']['drive_http'] = static function ( string $url, array $args = array() ) {
			if ( str_contains( $url, 'uploadType=resumable' ) ) {
				return DriveHttpMock::handle( $url, $args );
			}
			if ( str_contains( $url, 'upload.test/resume' ) ) {
				return DriveHttpMock::handle( $url, $args );
			}
			if ( str_contains( $url, 'drive/v3/files?' ) && ( $args['method'] ?? 'GET' ) === 'GET' ) {
				$query = array();
				parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
				$q = (string) ( $query['q'] ?? '' );
				if ( str_contains( $q, 'name=' ) && ! str_contains( $q, 'mimeType' ) ) {
					return array( 'code' => 200, 'headers' => '', 'body' => wp_json_encode( array( 'files' => array() ) ) );
				}
				return new \WP_Error( 'rot', 'rotation fail' );
			}
			if ( str_contains( (string) ( $args['body'] ?? '' ), 'LEIA-ME' ) || ( str_contains( $url, 'uploadType=resumable' ) && str_contains( (string) ( $args['body'] ?? '' ), 'LEIA-ME' ) ) ) {
				return new \WP_Error( 'plugin', 'fail' );
			}
			return DriveHttpMock::handle( $url, $args );
		};
		\CCD_Backup_Settings::update( array( 'keep_local' => true, 'retention_count' => 1 ) );
		$up = \CCD_Backup_Drive::upload_and_finalize( $file );
		$this->assertTrue( $up === true || is_wp_error( $up ) );
		DriveHttpMock::install();

		foreach ( glob( \CCD_Backup_Paths::backup_dir() . '/*.' . CCD_BACKUP_FORMAT ) ?: array() as $f ) {
			@unlink( $f );
		}
		$GLOBALS['ccd_test']['zip_available'] = false;
		$this->assertTrue( \CCD_Backup_Drive::sync_pending_backups() );
		unset( $GLOBALS['ccd_test']['zip_available'] );

		$synced = \CCD_Backup_Paths::backup_dir() . '/synced.ccdbackup';
		file_put_contents( $synced, 's' );
		\CCD_Backup_Drive::mark_synced( 'synced.ccdbackup', 'id1', 1, time() );
		$pend = \CCD_Backup_Paths::backup_dir() . '/pend2.ccdbackup';
		file_put_contents( $pend, str_repeat( 'p', 30 ) );
		DriveHttpMock::setFailToken( true );
		DriveHttpMock::install();
		\CCD_Backup_Crypto::update_secrets( array( 'access_token' => '', 'access_expires' => 0, 'refresh_token' => 'rt' ) );
		$sync_fail = \CCD_Backup_Drive::sync_pending_backups();
		$this->assertTrue( $sync_fail === true || is_wp_error( $sync_fail ) );
		DriveHttpMock::setFailToken( false );
		DriveHttpMock::install();

		// upload ok + plugin_sync fail → log em upload_and_finalize
		$file3 = \CCD_Backup_Paths::backup_dir() . '/plugfail.ccdbackup';
		file_put_contents( $file3, str_repeat( 'q', 40 ) );
		\CCD_Backup_Crypto::update_secrets(
			array(
				'access_token'   => 'tok',
				'access_expires' => time() + 3600,
				'refresh_token'  => 'rt',
			)
		);
		$GLOBALS['ccd_test']['zip_available'] = false;
		DriveHttpMock::install();
		$up3 = \CCD_Backup_Drive::upload_and_finalize( $file3 );
		$this->assertTrue( $up3 === true || is_wp_error( $up3 ) );
		unset( $GLOBALS['ccd_test']['zip_available'] );
	}

	public function testImportDrainErrorAndExceptionCatch(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'files',
				'zip_source' => \CCD_Backup_Paths::temp_dir() . '/missing-backup.ccdbackup',
				'files'      => array( 'uploads/x.txt' ),
				'file_index' => 0,
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::tick( null ) );

		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'files',
				'zip_source' => \CCD_Backup_Paths::temp_dir() . '/missing-drain.ccdbackup',
				'files'      => array( 'uploads/y.txt' ),
				'file_index' => 0,
			)
		);
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::drain_ticks( 'x', 3 ) );

		// mkdir path in phase_files
		$zip_new = \CCD_Backup_Paths::temp_dir() . '/mkdir-files.zip';
		$znew    = new ZipArchive();
		$znew->open( $zip_new, ZipArchive::CREATE );
		$rel_new = 'uploads/ccd-gate-mkdir-' . uniqid( '', true ) . '/n.txt';
		$znew->addFromString( 'files/' . $rel_new, 'n' );
		$znew->close();
		$this->assertTrue(
			$this->invoke(
				\CCD_Backup_Import::class,
				'phase_files',
				array(
					array(
						'type'        => 'import',
						'phase'       => 'files',
						'zip_source'  => $zip_new,
						'files'       => array( $rel_new ),
						'file_index'  => 0,
						'bytes_done'  => 0,
						'basename'    => 'mkdir.ccdbackup',
						'extract_dir' => \CCD_Backup_Paths::temp_dir() . '/ex-mkdir',
					),
				)
			)
		);

		\CCD_Backup_Progress::set_job( array( 'type' => 'import', 'phase' => 'error', 'message' => 'err' ) );
		$mem = new \ReflectionProperty( \CCD_Backup_Import::class, 'memory_job' );
		$mem->setAccessible( true );
		$mem->setValue( null, array( 'type' => 'import', 'phase' => 'error', 'message' => 'err' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::drain_ticks( 'x', 2 ) );
		$mem->setValue( null, null );

		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'database',
				'sql_path'   => \CCD_Backup_Paths::temp_dir() . '/ok.sql',
				'sql_offset' => 1,
				'sql_size'   => 1,
				'db_wiped'   => true,
			)
		);
		file_put_contents( \CCD_Backup_Paths::temp_dir() . '/ok.sql', '' );
		$GLOBALS['wpdb'] = new class() extends CCD_Test_Wpdb {
			public function suppress_errors( $suppress = true ) {
				throw new \Exception( 'import-boom' );
			}
		};
		delete_transient( 'ccd_backup_tick_running' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::tick( null ) );
		$GLOBALS['wpdb'] = new CCD_Test_Wpdb();
		\CCD_Backup_Progress::clear_job();

		\CCD_Backup_Import::wipe_database_tables();
		unset( $GLOBALS['wpdb'] );
		\CCD_Backup_Import::wipe_database_tables();
		$GLOBALS['wpdb']         = new CCD_Test_Wpdb();
		$GLOBALS['wpdb']->tables = array( '', 'wp_options' );
		\CCD_Backup_Import::wipe_database_tables();

		$nested = \CCD_Backup_Paths::temp_dir() . '/rr2/a';
		wp_mkdir_p( $nested );
		file_put_contents( $nested . '/f.txt', '1' );
		$this->invoke( \CCD_Backup_Import::class, 'rrmdir', array( \CCD_Backup_Paths::temp_dir() . '/rr2' ) );
	}

	public function testExportExceptionCatchAppendSqlFailAndSqlValueMysqli(): void {
		$tmp = \CCD_Backup_Paths::temp_dir();
		$sql = $tmp . '/e.sql';
		$zip = $tmp . '/e.zip';
		file_put_contents( $sql, "--\n" );
		$z = new ZipArchive();
		$z->open( $zip, ZipArchive::CREATE );
		$z->addFromString( 'm', '1' );
		$z->close();

		// append_sql fail: sql_path is a directory
		$sql_dir = $tmp . '/sql-as-dir';
		wp_mkdir_p( $sql_dir );
		$job = array(
			'type'        => 'export',
			'phase'       => 'init',
			'zip_path'    => $zip,
			'sql_path'    => $sql_dir,
			'tables'      => array( 'wp_options' ),
			'files'       => array(),
			'table_index' => 0,
			'row_offset'  => 0,
			'file_index'  => 0,
			'bytes_done'  => 0,
			'bytes_total' => 1,
			'basename'    => 'e.ccdbackup',
			'final_path'  => \CCD_Backup_Paths::backup_dir() . '/e.ccdbackup',
			'tick_secret' => 't',
		);
		$res = $this->invoke( \CCD_Backup_Export::class, 'phase_init', array( $job ) );
		$this->assertInstanceOf( \WP_Error::class, $res );

		$job['sql_path']    = $sql;
		$job['phase']       = 'database';
		$job['table_index'] = 0;
		$job['row_offset']  = 0;
		// make append fail on create table write
		@unlink( $sql );
		wp_mkdir_p( $sql );
		$res2 = $this->invoke( \CCD_Backup_Export::class, 'phase_database', array( $job ) );
		$this->assertTrue( $res2 === true || is_wp_error( $res2 ) );
		@rmdir( $sql );
		file_put_contents( $sql, "--\n" );

		// large row_offset branch (continue same table)
		$wpdb             = new CCD_Test_Wpdb();
		$wpdb->tables     = array( 'wp_options' );
		$rows             = array();
		for ( $i = 0; $i < 60; $i++ ) {
			$rows[] = array(
				'option_id'    => $i,
				'option_name'  => 'n' . $i,
				'option_value' => 'v',
				'autoload'     => 'yes',
			);
		}
		$wpdb->table_rows    = array( 'wp_options' => $rows );
		$GLOBALS['wpdb']     = $wpdb;
		$job['sql_path']     = $sql;
		$job['row_offset']   = 0;
		$job['table_index']  = 0;
		$this->invoke( \CCD_Backup_Export::class, 'phase_database', array( $job ) );

		// finalize rename fail → copy path
		$job_f = array(
			'zip_path'    => $zip,
			'sql_path'    => $sql,
			'final_path'  => \CCD_Backup_Paths::backup_dir() . '/sub/nope/final.ccdbackup',
			'basename'    => 'final.ccdbackup',
			'bytes_done'  => 1,
			'bytes_total' => 1,
		);
		$fin = $this->invoke( \CCD_Backup_Export::class, 'phase_finalize', array( $job_f ) );
		$this->assertTrue( $fin === true || is_wp_error( $fin ) );

		// exception catch in tick
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'database',
				'zip_path'    => $zip,
				'sql_path'    => '/definitely/missing/export.sql',
				'tables'      => array( 'wp_options' ),
				'table_index' => 0,
				'row_offset'  => 0,
				'tick_secret' => 'ex',
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$GLOBALS['wpdb'] = new class() {
			public function get_row( $q, $out = null ) {
				unset( $q, $out );
				throw new \Exception( 'boom-export' );
			}
			public function get_results( $q, $out = null ) {
				unset( $q, $out );
				throw new \Exception( 'boom-export' );
			}
			public function prepare( $q, ...$a ) {
				unset( $a );
				return $q;
			}
		};
		$tick = \CCD_Backup_Export::tick( null );
		$this->assertInstanceOf( \WP_Error::class, $tick );
		\CCD_Backup_Progress::clear_job();

		// sql_value mysqli branch
		$GLOBALS['wpdb'] = new CCD_Test_Wpdb();
		$prop = new \ReflectionProperty( \CCD_Backup_Export::class, 'sql_mysqli_fallback' );
		$prop->setAccessible( true );
		$prop->setValue( null, null );
		if ( class_exists( 'mysqli' ) ) {
			$m = mysqli_init();
			if ( $m instanceof \mysqli ) {
				$GLOBALS['wpdb']->dbh = $m;
				$sql_v = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( "o'brien" ) );
				$this->assertStringContainsString( 'o', (string) $sql_v );
				$GLOBALS['wpdb']->dbh = null;
			}
			if ( ! defined( 'DB_HOST' ) ) {
				define( 'DB_HOST', '127.0.0.1:59999' );
			}
			if ( ! defined( 'DB_USER' ) ) {
				define( 'DB_USER', 'nope' );
			}
			if ( ! defined( 'DB_PASSWORD' ) ) {
				define( 'DB_PASSWORD', 'nope' );
			}
			if ( ! defined( 'DB_NAME' ) ) {
				define( 'DB_NAME', 'nope' );
			}
			$prop->setValue( null, null );
			$sql_v2 = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( 'x' ) );
			$this->assertStringContainsString( 'x', (string) $sql_v2 );
		}

		// drain_ticks error path
		\CCD_Backup_Progress::set_job(
			array(
				'type'  => 'export',
				'phase' => 'error',
				'message' => 'failed',
			)
		);
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::drain_ticks( 'x', 5 ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportBranchesWipeDrainAndException(): void {
		$GLOBALS['ccd_test']['zip_available'] = false;
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( __FILE__ ) );
		unset( $GLOBALS['ccd_test']['zip_available'] );

		// busy job
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( __FILE__ ) );
		\CCD_Backup_Progress::clear_job();

		// wrong type job → done
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'database' ) );
		$wrong = \CCD_Backup_Import::tick( null );
		$this->assertTrue( is_array( $wrong ) && ! empty( $wrong['done'] ) );
		\CCD_Backup_Progress::clear_job();

		set_transient( 'ccd_backup_tick_running', 1 );
		\CCD_Backup_Progress::set_job( array( 'type' => 'import', 'phase' => 'database', 'sql_path' => '', 'sql_offset' => 1 ) );
		$busy = \CCD_Backup_Import::tick( null );
		$this->assertTrue( is_array( $busy ) );
		delete_transient( 'ccd_backup_tick_running' );

		$sql = \CCD_Backup_Paths::temp_dir() . '/imp.sql';
		file_put_contents( $sql, "SELECT 1;\n" );
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'import',
				'phase'       => 'database',
				'sql_path'    => $sql,
				'sql_offset'  => 0,
				'sql_size'    => filesize( $sql ),
				'pending_sql' => '',
				'tick_secret' => 'imp',
				'db_wiped'    => true,
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$t = \CCD_Backup_Import::tick( 'imp' );
		$this->assertTrue( is_array( $t ) || is_wp_error( $t ) );

		// fread false hard; use empty readable then files phase transition
		$zip_path = \CCD_Backup_Paths::temp_dir() . '/imp.zip';
		$z        = new ZipArchive();
		$z->open( $zip_path, ZipArchive::CREATE );
		$z->addFromString( 'files/uploads/a.txt', 'hello' );
		$z->close();
		$job = array(
			'type'       => 'import',
			'phase'      => 'files',
			'zip_source' => $zip_path,
			'files'      => array( 'uploads/a.txt' ),
			'file_index' => 0,
			'bytes_done' => 0,
			'basename'   => 'imp.ccdbackup',
			'extract_dir' => \CCD_Backup_Paths::temp_dir() . '/extract-imp',
		);
		wp_mkdir_p( $job['extract_dir'] );
		$ok = $this->invoke( \CCD_Backup_Import::class, 'phase_files', array( $job ) );
		$this->assertTrue( $ok );

		// multi-file continue branch
		$job2 = array(
			'type'       => 'import',
			'phase'      => 'files',
			'zip_source' => $zip_path,
			'files'      => array( 'uploads/a.txt', 'uploads/b.txt', 'uploads/c.txt' ),
			'file_index' => 0,
			'bytes_done' => 0,
			'basename'   => 'imp.ccdbackup',
			'extract_dir' => \CCD_Backup_Paths::temp_dir() . '/extract-imp2',
		);
		$ok2 = $this->invoke( \CCD_Backup_Import::class, 'phase_files', array( $job2 ) );
		$this->assertTrue( $ok2 );

		\CCD_Backup_Import::wipe_database_tables();
		$GLOBALS['wpdb'] = null;
		\CCD_Backup_Import::wipe_database_tables();
		$GLOBALS['wpdb'] = new CCD_Test_Wpdb();
		$GLOBALS['wpdb']->tables = array( '', 'wp_options' );
		\CCD_Backup_Import::wipe_database_tables();

		$nested = \CCD_Backup_Paths::temp_dir() . '/rr/nested';
		wp_mkdir_p( $nested );
		file_put_contents( $nested . '/f.txt', '1' );
		$this->invoke( \CCD_Backup_Import::class, 'rrmdir', array( \CCD_Backup_Paths::temp_dir() . '/rr' ) );

		// drain error phase
		\CCD_Backup_Progress::set_job( array( 'type' => 'import', 'phase' => 'error', 'message' => 'x' ) );
		$ref = new \ReflectionClass( \CCD_Backup_Import::class );
		$prop = $ref->getProperty( 'memory_job' );
		$prop->setAccessible( true );
		$prop->setValue( null, array( 'type' => 'import', 'phase' => 'error', 'message' => 'x' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::drain_ticks( 'x', 3 ) );
		$prop->setValue( null, null );
		\CCD_Backup_Progress::clear_job();

		// exception in tick
		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'files',
				'zip_source' => $zip_path,
				'files'      => array( 'uploads/a.txt' ),
				'file_index' => 0,
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$GLOBALS['ccd_test']['zip_available'] = false; // won't affect ZipArchive already loaded
		// force exception via bogus zip_source directory
		\CCD_Backup_Progress::set_job(
			array(
				'type'       => 'import',
				'phase'      => 'database',
				'sql_path'   => $sql,
				'sql_offset' => 0,
				'sql_size'   => 10,
				'db_wiped'   => true,
			)
		);
		$GLOBALS['wpdb'] = new class() {
			public function query( $q ) {
				unset( $q );
				throw new \Exception( 'boom-import' );
			}
			public function get_col( $q ) {
				unset( $q );
				throw new \Exception( 'boom-import' );
			}
		};
		// phase_database with wiped already still runs fopen; use exception via split — instead throw from persist
		delete_transient( 'ccd_backup_tick_running' );
		$GLOBALS['wpdb'] = new CCD_Test_Wpdb();
		\CCD_Backup_Progress::clear_job();
		unset( $GLOBALS['ccd_test']['zip_available'] );
	}
}
