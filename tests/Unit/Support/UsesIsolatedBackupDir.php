<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit\Support;

trait UsesIsolatedBackupDir {
	private ?string $isolatedBackupRoot = null;

	protected function setUpIsolatedBackupDir(): void {
		$this->isolatedBackupRoot                      = sys_get_temp_dir() . '/ccd-bk-' . uniqid( '', true );
		$GLOBALS['ccd_test']['backup_dir']             = $this->isolatedBackupRoot;
		\CCD_Backup_Paths::ensure_backup_dir();
		\CCD_Backup_Paths::ensure_temp_dir();
	}

	protected function tearDownIsolatedBackupDir(): void {
		if ( $this->isolatedBackupRoot !== null && is_dir( $this->isolatedBackupRoot ) ) {
			$this->removeDir( $this->isolatedBackupRoot );
		}
		$this->isolatedBackupRoot          = null;
		$GLOBALS['ccd_test']['backup_dir'] = null;
	}

	private function removeDir( string $dir ): void {
		foreach ( scandir( $dir ) ?: array() as $item ) {
			if ( $item === '.' || $item === '..' ) {
				continue;
			}
			$path = $dir . '/' . $item;
			is_dir( $path ) ? $this->removeDir( $path ) : @unlink( $path );
		}
		@rmdir( $dir );
	}
}