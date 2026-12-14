<?php

declare(strict_types=1);

namespace Ccd;

/**
 * Guarda D-1 — escritas editoriais desligadas por padrão.
 */
final class EditorialFreeze {
	/**
	 * @param bool|null $constant_allow valor de CCD_EDITORIAL_WRITES_ALLOW se definida
	 * @param bool|null $test_allow     $GLOBALS['ccd_test']['editorial_writes_allow']
	 */
	public static function writesAllowed( ?bool $constant_allow, ?bool $test_allow ): bool {
		if ( true === $constant_allow ) {
			return true;
		}
		if ( true === $test_allow ) {
			return true;
		}
		return false;
	}
}
