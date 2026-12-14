<?php

declare(strict_types=1);

namespace Ccd;

/**
 * Basic auth de staging (puro; usado por advanced-cache e mu-plugin).
 */
final class StagingHttpAuth {
	/**
	 * @param string|false|null $raw getenv / $_ENV
	 */
	public static function flagEnabled( string|false|null $raw ): bool {
		if ( $raw === false || $raw === null || $raw === '' ) {
			return false;
		}
		$raw = strtolower( trim( (string) $raw ) );
		return ( $raw === '1' || $raw === 'true' || $raw === 'yes' );
	}

	/**
	 * Healthchecks públicos sem auth.
	 */
	public static function isHealthPath( string $uri ): bool {
		return (bool) preg_match( '#^/(ccdhealth|ccdready)(/|$)#', $uri );
	}

	/**
	 * Credenciais presentes e bate com Authorization Basic.
	 *
	 * @return bool true = autorizado (ou auth desligado por falta de user/pass)
	 */
	public static function isAuthorized(
		string $expected_user,
		string $expected_pass,
		string $provided_user,
		string $provided_pass
	): bool {
		if ( $expected_user === '' || $expected_pass === '' ) {
			return true;
		}
		return hash_equals( $expected_user, $provided_user )
			&& hash_equals( $expected_pass, $provided_pass );
	}
}
