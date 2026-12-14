<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_Wpdb;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;

final class BackupExportImportTest extends TestCase {
	use UsesIsolatedBackupDir;
	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/load-ccd-backup.php';
	}

	protected function setUp(): void {
		ccd_test_reset_state();
		ccd_test_load_ccd_backup();
		DriveHttpMock::install();
		$this->setUpIsolatedBackupDir();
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
		\CCD_Backup_Paths::ensure_temp_dir();
		\CCD_Backup_Settings::update(
			array(
				'include_uploads'    => false,
				'include_plugins'    => false,
				'include_themes'     => false,
				'include_mu_plugins' => false,
			)
		);
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	public function testExportRunSyncAndKickAsync(): void {
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'init', 'tick_secret' => 'good' ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Export::tick( 'wrong-secret' ) );
		\CCD_Backup_Progress::clear_job();
		set_transient( 'ccd_backup_tick_running', 1 );
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'phase' => 'database' ) );
		$res = \CCD_Backup_Export::tick( null );
		$this->assertFalse( $res['done'] );
		delete_transient( 'ccd_backup_tick_running' );
		\CCD_Backup_Progress::clear_job();

		$result = \CCD_Backup_Export::run_sync( true );
		$this->assertTrue( $result );
		$backups = \CCD_Backup_Paths::list_local_backups();
		$this->assertNotEmpty( $backups );

		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'init',
				'tick_secret' => 'secret',
			)
		);
		$this->assertTrue( \CCD_Backup_Export::kick_async( 'secret' ) );
		$this->assertFalse( \CCD_Backup_Export::kick_async( '' ) );
		\CCD_Backup_Progress::clear_job();
	}

	public function testImportRunSyncRoundtrip(): void {
		\CCD_Backup_Paths::ensure_backup_dir();
		\CCD_Backup_Paths::ensure_temp_dir();
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_export_lock' );
		delete_transient( 'ccd_backup_import_lock' );
		$export = \CCD_Backup_Export::run_sync( false );
		$this->assertTrue( $export, is_wp_error( $export ) ? $export->get_error_message() : 'export failed' );
		$backups = \CCD_Backup_Paths::list_local_backups();
		$this->assertNotEmpty( $backups );
		$file = $backups[0];
		\CCD_Backup_Progress::clear_job();
		delete_transient( 'ccd_backup_export_lock' );
		delete_transient( 'ccd_backup_import_lock' );
		$import = \CCD_Backup_Import::run_sync( $file );
		$this->assertTrue( $import, is_wp_error( $import ) ? $import->get_error_message() : 'import failed' );
	}

	public function testImportStartErrors(): void {
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( '/missing.ccdbackup' ) );
		$bad = \CCD_Backup_Paths::temp_dir() . '/bad.ccdbackup';
		file_put_contents( $bad, 'x' );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $bad ) );

		$zip_path = \CCD_Backup_Paths::temp_dir() . '/empty.ccdbackup';
		$zip      = new \ZipArchive();
		$zip->open( $zip_path, \ZipArchive::CREATE );
		$zip->close();
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Import::start( $zip_path ) );
	}

	public function testExportFailAndDrainTimeout(): void {
		\CCD_Backup_Progress::set_job(
			array(
				'type'        => 'export',
				'phase'       => 'database',
				'tick_secret' => 'x',
				'zip_path'    => '/nope.zip',
				'sql_path'    => '/nope.sql',
				'tables'      => array( 'wp_options' ),
				'table_index' => 1,
				'row_offset'  => 0,
			)
		);
		delete_transient( 'ccd_backup_tick_running' );
		$err = \CCD_Backup_Export::tick( null );
		$this->assertInstanceOf( \WP_Error::class, $err );
	}
}