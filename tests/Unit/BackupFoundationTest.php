<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_Wpdb;
use Ccd\Tests\Unit\Support\DriveHttpMock;
use Ccd\Tests\Unit\Support\UsesIsolatedBackupDir;
use PHPUnit\Framework\TestCase;

final class BackupFoundationTest extends TestCase {
	use UsesIsolatedBackupDir;

	/** @var array<string, mixed> */
	private static array $pluginHooks = array();
	/** @var list<callable> */
	private static array $activationHooks = array();
	/** @var list<callable> */
	private static array $deactivationHooks = array();

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/load-ccd-backup.php';
		self::$pluginHooks         = $GLOBALS['ccd_test']['hooks'] ?? array();
		self::$activationHooks     = $GLOBALS['ccd_test']['activation_hooks'] ?? array();
		self::$deactivationHooks   = $GLOBALS['ccd_test']['deactivation_hooks'] ?? array();
	}

	protected function setUp(): void {
		ccd_test_reset_state();
		ccd_test_load_ccd_backup();
		$GLOBALS['ccd_test']['activation_hooks']   = self::$activationHooks;
		$GLOBALS['ccd_test']['deactivation_hooks'] = self::$deactivationHooks;
		DriveHttpMock::reset();
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
		$this->setUpIsolatedBackupDir();
	}

	protected function tearDown(): void {
		$this->tearDownIsolatedBackupDir();
	}

	public function testPluginBootstrapHooksAndActivation(): void {
		$this->assertNotEmpty( $GLOBALS['ccd_test']['hooks']['admin_init'] ?? array() );
		delete_option( 'ccd_backup_cron_bootstrapped' );
		do_action( 'admin_init' );
		$this->assertSame( 1, (int) get_option( 'ccd_backup_cron_bootstrapped' ) );
		$schedules = apply_filters( 'cron_schedules', array() );
		$this->assertArrayHasKey( 'weekly', $schedules );
		$this->assertArrayHasKey( 'monthly', $schedules );
		foreach ( $GLOBALS['ccd_test']['activation_hooks'] as $cb ) {
			$this->assertTrue( is_callable( $cb ) );
			$cb();
		}
		foreach ( $GLOBALS['ccd_test']['deactivation_hooks'] as $cb ) {
			$cb();
		}
		// init hook do plugin (sem disparar outros mu-plugins do bootstrap PHPUnit).
		\CCD_Backup_Crypto::maybe_migrate_legacy();
		\CCD_Backup_Cron::maybe_align_sync_cron();
	}

	public function testPathsFormattingAndExclusions(): void {
		$this->assertFalse( \CCD_Backup_Paths::should_exclude( '' ) );
		$this->assertTrue( \CCD_Backup_Paths::should_exclude( 'cache/foo' ) );
		$this->assertTrue( \CCD_Backup_Paths::should_exclude( 'debug.log' ) );
		$this->assertSame( 'not-a-url', \CCD_Backup_Paths::fix_loopback_url( 'not-a-url' ) );
		$this->assertStringContainsString( 'KB', \CCD_Backup_Paths::format_bytes( 2048 ) );
		$this->assertStringContainsString( '/', \CCD_Backup_Paths::format_bytes_pair( 10, 100 ) );
		$this->assertSame( '45s', \CCD_Backup_Paths::format_elapsed( 45 ) );
		$this->assertMatchesRegularExpression( '/\dm/', \CCD_Backup_Paths::format_elapsed( 125 ) );
		$this->assertMatchesRegularExpression( '/\dh/', \CCD_Backup_Paths::format_elapsed( 3700 ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Paths::resolve_backup_file( 'evil.txt' ) );
	}

	public function testCollectContentPathsAndListBackups(): void {
		$root = WP_CONTENT_DIR . '/uploads';
		if ( ! is_dir( $root ) ) {
			wp_mkdir_p( $root );
		}
		$sample = $root . '/ccd-unit-sample.txt';
		file_put_contents( $sample, 'x' );
		$paths = \CCD_Backup_Paths::collect_content_paths(
			array(
				'uploads'    => true,
				'plugins'    => false,
				'themes'     => false,
				'mu_plugins' => false,
			)
		);
		$joined = implode( "\n", $paths );
		$this->assertStringContainsString( 'ccd-unit-sample', $joined );
		@unlink( $sample );

		$wpdb           = new CCD_Test_Wpdb();
		$wpdb->tables   = array( 'wp_posts' );
		$GLOBALS['wpdb'] = $wpdb;
		$this->assertSame( array( 'wp_posts' ), \CCD_Backup_Paths::list_database_tables() );

		$dir  = \CCD_Backup_Paths::ensure_backup_dir();
		$file = $dir . '/unit.ccdbackup';
		file_put_contents( $file, 'backup' );
		clearstatcache( true, $file );
		$this->assertFileExists( $file );
		$list = \CCD_Backup_Paths::list_local_backups();
		$this->assertContains( $file, $list );
		$this->assertSame( $file, \CCD_Backup_Paths::resolve_backup_file( 'unit.ccdbackup' ) );
	}

	public function testBackupDirFallsBackToWpContentWhenOverrideAbsent(): void {
		unset( $GLOBALS['ccd_test']['backup_dir'] );
		$this->assertSame( WP_CONTENT_DIR . '/ccd-backups', \CCD_Backup_Paths::backup_dir() );

		$GLOBALS['ccd_test']['backup_dir'] = '';
		$this->assertSame( WP_CONTENT_DIR . '/ccd-backups', \CCD_Backup_Paths::backup_dir() );

		$GLOBALS['ccd_test']['backup_dir'] = 123;
		$this->assertSame( WP_CONTENT_DIR . '/ccd-backups', \CCD_Backup_Paths::backup_dir() );

		// Restore isolation for tearDown cleanup.
		$this->setUpIsolatedBackupDir();
	}

	public function testSettingsCryptoAndProgress(): void {
		putenv( 'CCD_BACKUP_CLIENT_ID=env-id' );
		$_ENV['CCD_BACKUP_CLIENT_ID'] = 'env-id';
		$s = \CCD_Backup_Settings::get();
		$this->assertSame( 'env-id', $s['client_id'] );
		\CCD_Backup_Settings::update( array( 'enable' => true, 'schedule_interval' => 'bogus' ) );
		$this->assertSame( 15, \CCD_Backup_Settings::clamp_sync_interval_minutes( null ) );
		$this->assertSame( 'ccd_backup_sync_42min', \CCD_Backup_Settings::sync_cron_schedule_key( 42 ) );
		$this->assertGreaterThan( time(), \CCD_Backup_Settings::schedule_first_run() );

		\CCD_Backup_Crypto::update_secrets(
			array(
				'client_secret'  => 'sec',
				'refresh_token'  => 'ref',
				'access_token'   => 'acc',
				'access_expires' => time() + 3600,
			)
		);
		$this->assertTrue( \CCD_Backup_Settings::is_connected() );
		$round = \CCD_Backup_Crypto::encrypt( 'hello' );
		$this->assertSame( 'hello', \CCD_Backup_Crypto::decrypt( $round ) );
		$this->assertSame( '', \CCD_Backup_Crypto::encrypt( '' ) );
		$this->assertSame( '', \CCD_Backup_Crypto::decrypt( 'not-valid' ) );

		update_option( 'ccd_backup_legacy_migrated', false );
		update_option(
			'ccd_gdrive_secrets',
			array(
				'client_secret'  => \CCD_Backup_Crypto::encrypt( 'legacy-secret', '|ccd-gdrive' ),
				'refresh_token'  => \CCD_Backup_Crypto::encrypt( 'legacy-refresh', '|ccd-gdrive' ),
				'access_token'   => '',
				'access_expires' => 0,
			)
		);
		delete_option( CCD_BACKUP_SECRETS );
		update_option( 'ccd_backup_legacy_migrated', false );
		\CCD_Backup_Crypto::maybe_migrate_legacy();
		$this->assertSame( 'legacy-refresh', \CCD_Backup_Crypto::get_secrets()['refresh_token'] );

		\CCD_Backup_Progress::log( 'line1' );
		\CCD_Backup_Progress::set_live( array( 'phase' => 'busy' ) );
		$this->assertSame( 'busy', \CCD_Backup_Progress::get_live()['phase'] );
		\CCD_Backup_Progress::reset_live();
		\CCD_Backup_Progress::set_job( array( 'type' => 'export', 'started' => time(), 'basename' => 'a.ccdbackup' ) );
		\CCD_Backup_Progress::update_from_job( 'exporting', 'go', 50 );
		set_transient( 'ccd_backup_sync_lock', 1 );
		$payload = \CCD_Backup_Progress::payload();
		$this->assertSame( 'uploading', $payload['phase'] );
	}

	public function testCronBranches(): void {
		\CCD_Backup_Settings::update(
			array(
				'enable'          => true,
				'schedule_enable' => true,
			)
		);
		\CCD_Backup_Cron::reschedule_backup_cron();
		$this->assertNotFalse( wp_next_scheduled( CCD_BACKUP_CRON_HOOK ) );

		\CCD_Backup_Settings::update( array( 'enable' => false ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );
		set_transient( 'ccd_backup_export_lock', 1 );
		\CCD_Backup_Settings::update( array( 'enable' => true ) );
		$this->assertInstanceOf( \WP_Error::class, \CCD_Backup_Cron::run_scheduled_backup() );
		delete_transient( 'ccd_backup_export_lock' );

		putenv( 'CCD_BACKUP_DRIVE_DISABLE=1' );
		$_ENV['CCD_BACKUP_DRIVE_DISABLE'] = '1';
		\CCD_Backup_Cron::maybe_align_sync_cron();
		putenv( 'CCD_BACKUP_DRIVE_DISABLE' );
		unset( $_ENV['CCD_BACKUP_DRIVE_DISABLE'] );

		\CCD_Backup_Crypto::update_secrets( array( 'refresh_token' => 'r', 'access_token' => 'a', 'access_expires' => time() + 99 ) );
		\CCD_Backup_Settings::update( array( 'enable' => true, 'client_id' => 'id' ) );
		putenv( 'CCD_BACKUP_CLIENT_SECRET=sec' );
		$_ENV['CCD_BACKUP_CLIENT_SECRET'] = 'sec';
		\CCD_Backup_Cron::reschedule_sync_cron();
		$this->assertNotFalse( wp_next_scheduled( CCD_BACKUP_SYNC_CRON ) );
		\CCD_Backup_Cron::maybe_align_sync_cron();
	}
}