<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use CCD_Test_DieExit;
use PHPUnit\Framework\TestCase;

/**
 * Hooks do bootstrap + download (sem process isolation).
 */
final class BackupBootstrapIsolationTest extends TestCase {
	public static function setUpBeforeClass(): void {
		require_once dirname( __DIR__ ) . '/load-ccd-backup.php';
	}

	protected function setUp(): void {
		ccd_test_reset_state();
		ccd_test_load_ccd_backup();
		$GLOBALS['ccd_test']['capabilities']['export'] = true;
	}

	public function testBootstrapHooksRegistered(): void {
		$this->assertTrue( defined( 'CCD_BACKUP_OPTION' ) );
		$this->assertSame( 'ccdbackup', CCD_BACKUP_FORMAT );
		$this->assertNotEmpty( $GLOBALS['ccd_test']['hooks'][ CCD_BACKUP_CRON_HOOK ] ?? array() );
		$this->assertNotEmpty( $GLOBALS['ccd_test']['hooks']['admin_init'] ?? array() );
	}

	public function testAjaxDownloadOutputsFile(): void {
		$dir = sys_get_temp_dir() . '/ccd-dl-' . uniqid( '', true );
		$GLOBALS['ccd_test']['backup_dir'] = $dir;
		wp_mkdir_p( $dir );
		$path = $dir . '/dl.ccdbackup';
		file_put_contents( $path, 'payload' );
		$_GET['file']         = 'dl.ccdbackup';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_download' );
		ob_start();
		try {
			\CCD_Backup_Ajax::download();
			$this->fail( 'expected halt after download' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'ccd_backup_download_done', $e->getMessage() );
		}
		$out = ob_get_clean();
		$this->assertSame( 'payload', $out );
		foreach ( scandir( $dir ) ?: array() as $item ) {
			if ( $item === '.' || $item === '..' ) {
				continue;
			}
			@unlink( $dir . '/' . $item );
		}
		@rmdir( $dir );
	}

	public function testAjaxDownloadMissingFileDies(): void {
		$GLOBALS['ccd_test']['backup_dir'] = sys_get_temp_dir() . '/ccd-dl-miss-' . uniqid( '', true );
		wp_mkdir_p( $GLOBALS['ccd_test']['backup_dir'] );
		$_GET['file']         = 'nope.ccdbackup';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'ccd_backup_download' );
		try {
			\CCD_Backup_Ajax::download();
			$this->fail( 'expected wp_die' );
		} catch ( CCD_Test_DieExit $e ) {
			$this->assertNotSame( '', $e->message_text );
		}
	}
}
