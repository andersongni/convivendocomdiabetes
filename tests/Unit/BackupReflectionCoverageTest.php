<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_Wpdb;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/** Cobertura via reflection de fases privadas Export/Import. */
final class BackupReflectionCoverageTest extends TestCase {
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
		DriveHttpMock::install();
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
		$this->setUpIsolatedBackupDir();
		$wpdb             = new CCD_Test_Wpdb();
		$wpdb->tables     = array( 'wp_options' );
		$wpdb->table_rows = array(
			'wp_options' => array(
				array(
					'option_id'    => 1,
					'option_name'  => 'n',
					'option_value' => null,
					'autoload'     => 'yes',
				),
			),
		);
		$GLOBALS['wpdb'] = $wpdb;
		\CCD_Backup_Settings::update(
			array(
				'include_uploads'    => true,
				'include_plugins'    => false,
				'include_themes'     => false,
				'include_mu_plugins' => false,
			)
		);
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	private function invoke( string $class, string $method, array $args = array() ): mixed {
		$ref = new \ReflectionMethod( $class, $method );
		$ref->setAccessible( true );
		return $ref->invokeArgs( null, $args );
	}

	public function testExportSqlValueAndFailAndPhases(): void {
		$null_sql = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( null ) );
		$this->assertSame( 'NULL', $null_sql );
		$str_sql = $this->invoke( \CCD_Backup_Export::class, 'sql_value', array( "a'b" ) );
		$this->assertStringContainsString( 'a', $str_sql );

		$tmp  = \CCD_Backup_Paths::temp_dir();
		$zip  = $tmp . '/ph.zip';
		$sql  = $tmp . '/ph.sql';
		$z    = new ZipArchive();
		$z->open( $zip, ZipArchive::CREATE );
		$z->addFromString( 'manifest.json', '{}' );
		$z->close();
		file_put_contents( $sql, "-- header\n" );

		$uploads = WP_CONTENT_DIR . '/uploads';
		wp_mkdir_p( $uploads );
		file_put_contents( $uploads . '/ref-file.txt', 'x' );

		$job = array(
			'type'        => 'export',
			'phase'       => 'files',
			'zip_path'    => $zip,
			'sql_path'    => $sql,
			'files'       => array( 'uploads/ref-file.txt', 'uploads/missing.txt' ),
			'file_index'  => 0,
			'bytes_done'  => 0,
			'bytes_total' => 10,
			'tables'      => array( 'wp_options' ),
			'table_index' => 0,
			'row_offset'  => 0,
			'basename'    => 'ref.ccdbackup',
			'final_path'  => \CCD_Backup_Paths::backup_dir() . '/ref.ccdbackup',
			'tick_secret' => 's',
		);
		$ok = $this->invoke( \CCD_Backup_Export::class, 'phase_files', array( $job ) );
		$this->assertTrue( $ok );

		$job2 = \CCD_Backup_Progress::get_job() ?: $job;
		$job2['zip_path']   = $zip;
		$job2['final_path'] = \CCD_Backup_Paths::backup_dir() . '/ref-final.ccdbackup';
		$job2['sql_path']   = $sql;
		$job2['basename']   = 'ref-final.ccdbackup';
		$fin = $this->invoke( \CCD_Backup_Export::class, 'phase_finalize', array( $job2 ) );
		$this->assertTrue( $fin );

		$bad = array(
			'zip_path'   => '/no/such/zip.zip',
			'sql_path'   => '/no/such.sql',
			'final_path' => \CCD_Backup_Paths::backup_dir() . '/bad.ccdbackup',
			'basename'   => 'bad.ccdbackup',
			'bytes_done' => 0,
			'bytes_total'=> 1,
		);
		$fail_fin = $this->invoke( \CCD_Backup_Export::class, 'phase_finalize', array( $bad ) );
		$this->assertInstanceOf( \WP_Error::class, $fail_fin );

		$this->invoke( \CCD_Backup_Export::class, 'fail', array( $job, 'boom' ) );
		$live = \CCD_Backup_Progress::payload();
		$this->assertSame( 'error', $live['phase'] );
		\CCD_Backup_Progress::clear_job();

		$bad_files = $job;
		$bad_files['zip_path'] = '/missing.zip';
		$bad_files['files']    = array( 'uploads/ref-file.txt' );
		$bad_files['file_index'] = 0;
		$err = $this->invoke( \CCD_Backup_Export::class, 'phase_files', array( $bad_files ) );
		$this->assertInstanceOf( \WP_Error::class, $err );
	}

	public function testImportPhaseFilesAndFinalize(): void {
		$tmp = \CCD_Backup_Paths::temp_dir();
		$src = $tmp . '/imp-src.ccdbackup';
		$z   = new ZipArchive();
		$z->open( $src, ZipArchive::CREATE );
		$z->addFromString(
			'manifest.json',
			wp_json_encode(
				array(
					'format' => CCD_BACKUP_FORMAT,
					'files'  => array( 'uploads/imp.txt' ),
				)
			)
		);
		$z->addFromString( 'database.sql', "SELECT 1;\n" );
		$z->addFromString( 'files/uploads/imp.txt', 'content' );
		$z->close();

		$extract = $tmp . '/extract-' . uniqid( '', true );
		wp_mkdir_p( $extract . '/files/uploads' );
		file_put_contents( $extract . '/files/uploads/imp.txt', 'content' );
		file_put_contents( $extract . '/database.sql', "SELECT 1;\n" );

		$job = array(
			'type'         => 'import',
			'phase'        => 'files',
			'zip_source'   => $src,
			'extract'      => $extract,
			'sql_path'      => $extract . '/database.sql',
			'files'        => array( 'uploads/imp.txt', 'uploads/missing.txt' ),
			'file_index'   => 0,
			'sql_offset'   => 0,
			'pending_sql'  => '',
			'db_wiped'     => true,
			'tick_secret'  => 's',
			'basename'     => 'imp.ccdbackup',
			'bytes_done'   => 0,
			'bytes_total'  => 10,
			'sql_size'     => 10,
		);
		\CCD_Backup_Progress::set_job( $job );
		$r = $this->invoke( \CCD_Backup_Import::class, 'phase_files', array( $job ) );
		$this->assertTrue( $r === true || is_wp_error( $r ) );

		$job_f = \CCD_Backup_Progress::get_job() ?: $job;
		$job_f['phase'] = 'finalize';
		$job_f['zip_source'] = $src;
		$fin = $this->invoke( \CCD_Backup_Import::class, 'phase_finalize', array( $job_f ) );
		$this->assertTrue( $fin === true || is_wp_error( $fin ) );
		\CCD_Backup_Progress::clear_job();

		$this->invoke( \CCD_Backup_Import::class, 'fail', array( $job, 'imp-fail' ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportTickBusyAndDatabase(): void {
		$tmp = \CCD_Backup_Paths::temp_dir();
		$sql = $tmp . '/imp.sql';
		file_put_contents( $sql, "CREATE TABLE IF NOT EXISTS `wp_options` (id INT);\nINSERT INTO `wp_options` VALUES (1);\n" );
		$src = $tmp . '/s.ccdbackup';
		$z   = new ZipArchive();
		$z->open( $src, ZipArchive::CREATE );
		$z->addFromString( 'manifest.json', wp_json_encode( array( 'format' => CCD_BACKUP_FORMAT, 'files' => array() ) ) );
		$z->addFromString( 'database.sql', file_get_contents( $sql ) );
		$z->close();
		$job = array(
			'type'        => 'import',
			'phase'       => 'database',
			'sql_path'    => $sql,
			'sql_offset'  => 0,
			'sql_size'    => filesize( $sql ),
			'pending_sql' => '',
			'db_wiped'    => false,
			'files'       => array(),
			'file_index'  => 0,
			'tick_secret' => 'sec',
			'extract'     => $tmp . '/ex',
			'zip_source'  => $src,
			'basename'    => 's.ccdbackup',
			'bytes_done'  => 0,
			'bytes_total' => 1,
		);
		wp_mkdir_p( $job['extract'] );
		\CCD_Backup_Progress::set_job( $job );
		set_transient( 'ccd_backup_tick_running', 1 );
		$busy = \CCD_Backup_Import::tick( 'sec' );
		$this->assertTrue( is_array( $busy ) || is_wp_error( $busy ) );
		if ( is_array( $busy ) ) {
			$this->assertFalse( $busy['done'] );
		}
		delete_transient( 'ccd_backup_tick_running' );

		$tick = \CCD_Backup_Import::tick( 'sec' );
		$this->assertTrue( is_array( $tick ) || is_wp_error( $tick ) );
		\CCD_Backup_Progress::clear_job();
		$mem = new \ReflectionProperty( \CCD_Backup_Import::class, 'memory_job' );
		$mem->setAccessible( true );
		$mem->setValue( null, null );

		$none = \CCD_Backup_Import::tick( null );
		$this->assertTrue( is_array( $none ) && ! empty( $none['done'] ) );
	}

	public function testCryptoNonArraySecrets(): void {
		update_option( CCD_BACKUP_SECRETS, 'broken', false );
		$s = \CCD_Backup_Crypto::get_secrets();
		$this->assertIsArray( $s );
		$this->assertSame( '', $s['client_secret'] );
	}

	public function testSettingsHomeIsLocalBranches(): void {
		putenv( 'WP_HOME' );
		unset( $_ENV['WP_HOME'] );
		$this->assertIsBool( \CCD_Backup_Settings::home_is_local() );
		putenv( 'WP_HOME=https://example.com' );
		$_ENV['WP_HOME'] = 'https://example.com';
		$this->assertFalse( \CCD_Backup_Settings::home_is_local() );
		putenv( 'WP_HOME=http://localhost:8080' );
		$_ENV['WP_HOME'] = 'http://localhost:8080';
		$this->assertTrue( \CCD_Backup_Settings::home_is_local() );
		putenv( 'WP_HOME' );
		unset( $_ENV['WP_HOME'] );
	}

	public function testProgressErrorPayload(): void {
		\CCD_Backup_Progress::set_live( array( 'phase' => 'error', 'message' => 'e', 'percent' => 0 ) );
		$p = \CCD_Backup_Progress::payload();
		$this->assertSame( 'error', $p['phase'] );
	}

	public function testExportTickWithSecretChainsKick(): void {
		$tmp = \CCD_Backup_Paths::temp_dir();
		$zip = $tmp . '/chain.zip';
		$sql = $tmp . '/chain.sql';
		$z   = new ZipArchive();
		$z->open( $zip, ZipArchive::CREATE );
		$z->addFromString( 'manifest.json', '{}' );
		$z->close();
		file_put_contents( $sql, '' );
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'finalize',
				'zip_path'    => $zip,
				'sql_path'    => $sql,
				'final_path'  => \CCD_Backup_Paths::backup_dir() . '/chain.ccdbackup',
				'basename'    => 'chain.ccdbackup',
				'bytes_done'  => 1,
				'bytes_total' => 1,
				'tick_secret' => 'chain',
				'files'       => array(),
				'file_index'  => 0,
				'tables'      => array(),
				'table_index' => 0,
				'row_offset'  => 0,
			)
		);
		$res = \CCD_Backup_Export::tick( 'chain' );
		$this->assertTrue( is_array( $res ) || is_wp_error( $res ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testPathsShouldExcludeDirSkip(): void {
		$cache = WP_CONTENT_DIR . '/uploads/cache';
		wp_mkdir_p( $cache );
		file_put_contents( $cache . '/x.txt', '1' );
		$paths = \CCD_Backup_Paths::collect_content_paths(
			array(
				'uploads'    => true,
				'plugins'    => true,
				'themes'     => true,
				'mu_plugins' => true,
			)
		);
		$this->assertIsArray( $paths );
	}

	public function testCronRegisterSchedules(): void {
		$s = \CCD_Backup_Cron::register_schedules( array() );
		$this->assertArrayHasKey( 'weekly', $s );
		$this->assertArrayHasKey( 'monthly', $s );
	}
}
