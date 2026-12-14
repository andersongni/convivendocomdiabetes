<?php

declare(strict_types=1);

namespace Ccd;

/**
 * Decisões do drop-in advanced-cache (sem I/O / headers).
 */
final class PageCacheEarly {
	/**
	 * @param array<string, mixed> $get
	 * @param array<string, mixed> $cookie
	 * @param array<string, mixed> $server
	 */
	public static function shouldAttemptServe( array $get, array $cookie, array $server ): bool {
		$method = isset( $server['REQUEST_METHOD'] ) ? (string) $server['REQUEST_METHOD'] : '';
		if ( $method !== 'GET' ) {
			return false;
		}
		if ( $get !== array() ) {
			return false;
		}
		foreach ( $cookie as $name => $_value ) {
			$name = (string) $name;
			if (
				str_starts_with( $name, 'wordpress_logged_in_' )
				|| str_starts_with( $name, 'comment_author_' )
				|| str_starts_with( $name, 'woocommerce_' )
			) {
				return false;
			}
		}
		$uri  = isset( $server['REQUEST_URI'] ) ? (string) $server['REQUEST_URI'] : '/';
		$path = (string) parse_url( $uri, PHP_URL_PATH );
		$path = rtrim( $path, '/' );
		if ( $path === '/login' || $path === '/wp-login.php' ) {
			return false;
		}
		if (
			$path !== ''
			&& ( str_ends_with( $path, '.xml' ) || str_ends_with( $path, '.xsl' ) || str_contains( $path, 'sitemap' ) )
		) {
			return false;
		}
		return true;
	}

	public static function cacheKey( string $host, string $uri ): string {
		return md5( strtolower( $host ) . '|' . $uri );
	}

	public static function isFresh( int|false $mtime, int $now, int $ttl ): bool {
		if ( $mtime === false ) {
			return false;
		}
		return ( $now - $mtime ) <= $ttl;
	}
}
