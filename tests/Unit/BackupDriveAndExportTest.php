<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Contrato local do ccd-backup: Drive desligado + loopback + limpeza de job órfão.
 */
final class BackupDriveAndExportTest extends TestCase {
	/** @var array<string, string|false> */
	private array $envBackup = array();

	/** @var mixed */
	private $wpdbBackup = null;

	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/load-ccd-backup.php';
	}

	protected function setUp(): void {
		ccd_test_reset_state();
		ccd_test_load_ccd_backup();
		ccd_test_load_ccd_backup();
		$this->envBackup = array();
		$this->wpdbBackup = $GLOBALS['wpdb'] ?? null;
		$this->clearEnv( 'CCD_BACKUP_DRIVE_DISABLE' );
		$this->clearEnv( 'CCD_LOCAL_SAFE_MODE' );
		$this->clearEnv( 'WP_HOME' );
	}

	protected function tearDown(): void {
		foreach ( $this->envBackup as $name => $value ) {
			if ( $value === false ) {
				putenv( $name );
				unset( $_ENV[ $name ] );
			} else {
				putenv( $name . '=' . $value );
				$_ENV[ $name ] = $value;
			}
		}
		if ( $this->wpdbBackup !== null ) {
			$GLOBALS['wpdb'] = $this->wpdbBackup;
		} elseif ( isset( $GLOBALS['wpdb'] ) ) {
			unset( $GLOBALS['wpdb'] );
		}
	}

	private function clearEnv( string $name ): void {
		if ( ! array_key_exists( $name, $this->envBackup ) ) {
			$cur = getenv( $name );
			$this->envBackup[ $name ] = ( $cur === false ) ? false : (string) $cur;
		}
		putenv( $name );
		unset( $_ENV[ $name ] );
	}

	private function setEnv( string $name, string $value ): void {
		if ( ! array_key_exists( $name, $this->envBackup ) ) {
			$cur = getenv( $name );
			$this->envBackup[ $name ] = ( $cur === false ) ? false : (string) $cur;
		}
		putenv( $name . '=' . $value );
		$_ENV[ $name ] = $value;
	}

	public function testDriveAllowedFalseWhenDriveDisableFlag(): void {
		$this->setEnv( 'CCD_BACKUP_DRIVE_DISABLE', '1' );
		$this->assertFalse( \CCD_Backup_Settings::drive_allowed() );
	}

	public function testDriveAllowedFalseWhenSafeModeAndLocalhost(): void {
		$this->setEnv( 'CCD_LOCAL_SAFE_MODE', '1' );
		$this->setEnv( 'WP_HOME', 'http://localhost:8080' );
		$this->assertTrue( \CCD_Backup_Settings::home_is_local() );
		$this->assertFalse( \CCD_Backup_Settings::drive_allowed() );
	}

	public function testDriveAllowedTrueWhenSafeModeButNonLocalHome(): void {
		$this->setEnv( 'CCD_LOCAL_SAFE_MODE', '1' );
		$this->setEnv( 'WP_HOME', 'https://convivendocomdiabetes.com' );
		$this->assertFalse( \CCD_Backup_Settings::home_is_local() );
		$this->assertTrue( \CCD_Backup_Settings::drive_allowed() );
	}

	public function testDriveAllowedTrueWhenNoLocalFlags(): void {
		$this->setEnv( 'WP_HOME', 'https://convivendocomdiabetes.com' );
		$this->assertTrue( \CCD_Backup_Settings::drive_allowed() );
	}

	public function testEnvFlagAcceptsTruthyValues(): void {
		foreach ( array( '1', 'true', 'YES' ) as $v ) {
			$this->setEnv( 'CCD_BACKUP_DRIVE_DISABLE', $v );
			$this->assertTrue( \CCD_Backup_Settings::env_flag( 'CCD_BACKUP_DRIVE_DISABLE' ), $v );
		}
		$this->setEnv( 'CCD_BACKUP_DRIVE_DISABLE', '0' );
		$this->assertFalse( \CCD_Backup_Settings::env_flag( 'CCD_BACKUP_DRIVE_DISABLE' ) );
	}

	public function testFixLoopbackUrlRewritesLocalHostsAndDropsPort(): void {
		$this->assertSame(
			'http://127.0.0.1/wp-admin/admin-ajax.php',
			\CCD_Backup_Paths::fix_loopback_url( 'http://localhost:8080/wp-admin/admin-ajax.php' )
		);
		$this->assertSame(
			'http://127.0.0.1/wp-admin/admin-ajax.php?action=ccd_backup_tick',
			\CCD_Backup_Paths::fix_loopback_url( 'http://127.0.0.1:8080/wp-admin/admin-ajax.php?action=ccd_backup_tick' )
		);
		$this->assertSame(
			'http://127.0.0.1/wp-cron.php',
			\CCD_Backup_Paths::fix_loopback_url( 'http://[::1]:8080/wp-cron.php' )
		);
	}

	public function testFixLoopbackUrlLeavesNonLocalUnchanged(): void {
		$url = 'https://convivendocomdiabetes.com/wp-admin/admin-ajax.php';
		$this->assertSame( $url, \CCD_Backup_Paths::fix_loopback_url( $url ) );
	}

	public function testClearStaleJobRemovesOrphanPastTtl(): void {
		$started = time() - ( \CCD_Backup_Export::STALE_JOB_TTL + 10 );
		update_option(
			CCD_BACKUP_JOB,
			array(
				'type'    => 'export',
				'phase'   => 'init',
				'started' => $started,
				'message' => 'stuck',
			)
		);
		set_transient( 'ccd_backup_export_lock', 1, HOUR_IN_SECONDS );
		set_transient( 'ccd_backup_tick_running', time() - 180, 120 );

		$this->assertTrue( \CCD_Backup_Export::clear_stale_job() );
		$this->assertNull( \CCD_Backup_Progress::get_job() );
		$this->assertFalse( get_transient( 'ccd_backup_export_lock' ) );
		$this->assertFalse( get_transient( 'ccd_backup_tick_running' ) );
	}

	public function testClearStaleJobKeepsFreshJob(): void {
		update_option(
			CCD_BACKUP_JOB,
			array(
				'type'    => 'export',
				'phase'   => 'database',
				'started' => time() - 60,
			)
		);
		$this->assertFalse( \CCD_Backup_Export::clear_stale_job() );
		$job = \CCD_Backup_Progress::get_job();
		$this->assertIsArray( $job );
		$this->assertSame( 'database', $job['phase'] ?? '' );
	}

	public function testRunSyncIsExplicitHelper(): void {
		$this->assertTrue( method_exists( \CCD_Backup_Export::class, 'run_sync' ) );
		$this->assertTrue( method_exists( \CCD_Backup_Export::class, 'drain_ticks' ) );
		$ref = new \ReflectionMethod( \CCD_Backup_Export::class, 'start' );
		$this->assertSame( 2, $ref->getNumberOfParameters() );
		$params = $ref->getParameters();
		$this->assertSame( 'sync', $params[1]->getName() );
		$this->assertTrue( $params[1]->isDefaultValueAvailable() );
		$this->assertFalse( $params[1]->getDefaultValue() );
	}

	public function testImportRunSyncIsExplicitHelper(): void {
		$this->assertTrue( method_exists( \CCD_Backup_Import::class, 'run_sync' ) );
		$this->assertTrue( method_exists( \CCD_Backup_Import::class, 'drain_ticks' ) );
		$ref = new \ReflectionMethod( \CCD_Backup_Import::class, 'start' );
		$this->assertSame( 2, $ref->getNumberOfParameters() );
		$params = $ref->getParameters();
		$this->assertSame( 'sync', $params[1]->getName() );
		$this->assertTrue( $params[1]->isDefaultValueAvailable() );
		$this->assertFalse( $params[1]->getDefaultValue() );
	}

	public function testImportRealignSiteUrlsUsesWpHomeConstants(): void {
		putenv( 'WP_HOME=http://127.0.0.1:8081' );
		$_ENV['WP_HOME']     = 'http://127.0.0.1:8081';
		putenv( 'WP_SITEURL=http://127.0.0.1:8081' );
		$_ENV['WP_SITEURL']  = 'http://127.0.0.1:8081';
		update_option( 'home', 'http://localhost:8080' );
		update_option( 'siteurl', 'http://localhost:8080' );
		\CCD_Backup_Import::realign_site_urls();
		$this->assertSame( 'http://127.0.0.1:8081', get_option( 'home' ) );
		$this->assertSame( 'http://127.0.0.1:8081', get_option( 'siteurl' ) );
		putenv( 'WP_HOME=' );
		putenv( 'WP_SITEURL=' );
		unset( $_ENV['WP_HOME'], $_ENV['WP_SITEURL'] );
	}

	public function testImportWipeDatabaseTablesDropsAll(): void {
		$dropped = array();
		$wpdb    = new class( $dropped ) {
			/** @var list<string> */
			public $dropped;
			public function __construct( &$dropped ) {
				$this->dropped = &$dropped;
			}
			public function query( $sql ) {
				if ( preg_match( '/DROP TABLE IF EXISTS `([^`]+)`/', (string) $sql, $m ) ) {
					$this->dropped[] = $m[1];
				}
				return true;
			}
			public function get_col( $sql ) {
				unset( $sql );
				return array( 'wp_posts', 'wp_options' );
			}
		};
		$GLOBALS['wpdb'] = $wpdb;
		\CCD_Backup_Import::wipe_database_tables();
		$this->assertSame( array( 'wp_posts', 'wp_options' ), $dropped );
	}
}
