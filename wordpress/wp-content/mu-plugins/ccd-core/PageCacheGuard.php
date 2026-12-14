<?php

declare(strict_types=1);

namespace Ccd;

/**
 * Regras puras de cache HTML (PHPUnit + Infection).
 */
final class PageCacheGuard {
	/**
	 * True se o HTML parece visão com posts private/draft (badge WP).
	 */
	public static function htmlLooksPrivate( string $html ): bool {
		if ( $html === '' ) {
			return false;
		}
		return (bool) preg_match( '/\b(?:Privado|Protegido|Private|Protected):\s/u', $html );
	}

	/**
	 * Valor de Cache-Control para HTML do front; null = não emitir (wp-admin).
	 */
	/**
	 * @param mixed $perf_override Sobrescreve CCD_PERF_HTML_CACHE (testes / override explícito).
	 */
	public static function cacheControlValue( bool $is_admin, bool $is_logged_in, mixed $perf_override = null ): ?string {
		if ( $is_admin ) {
			return null;
		}
		if ( $is_logged_in ) {
			return 'private, no-store, no-cache, must-revalidate, max-age=0';
		}
		$perf = $perf_override;
		if ( $perf === null && defined( 'CCD_PERF_HTML_CACHE' ) ) {
			$perf = CCD_PERF_HTML_CACHE;
		}
		if ( $perf !== null ) {
			return is_string( $perf ) ? $perf : (string) $perf;
		}
		return 'public, max-age=0, s-maxage=3600, must-revalidate';
	}
}
