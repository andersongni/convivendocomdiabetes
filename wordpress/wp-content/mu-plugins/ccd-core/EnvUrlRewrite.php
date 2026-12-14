<?php

declare(strict_types=1);

namespace Ccd;

/**
 * Reescrita de hosts legados para a base do ambiente (puro).
 */
final class EnvUrlRewrite {
	/**
	 * @return list<string>
	 */
	public static function legacyHosts(): array {
		return array(
			'www.convivendocomdiabetes.com',
			'convivendocomdiabetes.com',
		);
	}

	/**
	 * @param array<string, string|false|null> $env
	 * @param array<string, mixed>             $server
	 */
	public static function homeBase( ?string $wp_home, ?string $wp_siteurl, array $env, array $server ): string {
		if ( is_string( $wp_home ) && $wp_home !== '' ) {
			return rtrim( $wp_home, '/' );
		}
		if ( is_string( $wp_siteurl ) && $wp_siteurl !== '' ) {
			return rtrim( $wp_siteurl, '/' );
		}
		$env_home = $env['WP_HOME'] ?? null;
		if ( is_string( $env_home ) && $env_home !== '' ) {
			return rtrim( $env_home, '/' );
		}
		$https = ( ! empty( $server['HTTPS'] ) && $server['HTTPS'] !== 'off' )
			|| ( ! empty( $server['HTTP_X_FORWARDED_PROTO'] ) && $server['HTTP_X_FORWARDED_PROTO'] === 'https' );
		$host = isset( $server['HTTP_HOST'] ) ? strtolower( (string) $server['HTTP_HOST'] ) : 'localhost';
		return ( $https ? 'https' : 'http' ) . '://' . $host;
	}

	/**
	 * @param list<string>                    $extra_hosts
	 * @param array<string, string|false|null> $env
	 * @return list<string>
	 */
	public static function sourceHosts( string $base, array $extra_hosts, array $env ): array {
		$hosts   = self::legacyHosts();
		$hosts[] = 'convivendocomdiabetes-production.up.railway.app';
		foreach ( $extra_hosts as $h ) {
			$hosts[] = $h;
		}
		foreach ( array( 'RAILWAY_PUBLIC_DOMAIN', 'RAILWAY_STATIC_URL', 'RAILWAY_SERVICE_CONVIVENDOCOMDIABETES_URL' ) as $env_key ) {
			$raw = $env[ $env_key ] ?? null;
			if ( ! is_string( $raw ) || $raw === '' ) {
				continue;
			}
			$raw  = preg_replace( '#^https?://#i', '', $raw );
			$raw  = strtolower( rtrim( (string) $raw, '/' ) );
			$host = preg_replace( '#/.*$#', '', $raw );
			// Seam de teste: força retorno não-string (ex. null de preg_replace).
			if ( array_key_exists( 'env_url_rewrite_host', $GLOBALS['ccd_test'] ?? array() ) ) {
				$host = $GLOBALS['ccd_test']['env_url_rewrite_host'];
			}
			// Ramos separados: evita mutante LogicalAnd equivalente.
			if ( ! is_string( $host ) ) {
				continue;
			}
			if ( $host === '' ) {
				continue;
			}
			$hosts[] = $host;
		}
		$base_host = strtolower( (string) parse_url( $base, PHP_URL_HOST ) );
		$out       = array();
		foreach ( $hosts as $host ) {
			$host = strtolower( (string) $host );
			if ( $host === '' || $host === $base_host ) {
				continue;
			}
			$out[ $host ] = $host;
		}
		return array_values( $out );
	}

	/**
	 * @param list<string> $source_hosts
	 */
	public static function rewrite( string $text, string $base, array $source_hosts ): string {
		if ( $text === '' || $base === '' ) {
			return $text;
		}
		$base_escaped  = str_replace( '/', '\\/', $base );
		$base_host     = strtolower( (string) parse_url( $base, PHP_URL_HOST ) );
		$base_is_https = ( str_starts_with( $base, 'https://' ) );

		foreach ( $source_hosts as $host ) {
			$replacements = array(
				'https://' . $host     => $base,
				'http://' . $host      => $base,
				'//' . $host           => $base,
				'https:\\/\\/' . $host => $base_escaped,
				'http:\\/\\/' . $host  => $base_escaped,
				'\\/\\/' . $host       => $base_escaped,
			);
			$text = str_replace( array_keys( $replacements ), array_values( $replacements ), $text );
		}

		if ( $base_is_https && $base_host !== '' ) {
			$http_upgrades = array(
				'http://' . $base_host     => $base,
				'http:\\/\\/' . $base_host => $base_escaped,
			);
			$text = str_replace( array_keys( $http_upgrades ), array_values( $http_upgrades ), $text );
		}

		if ( ! $base_is_https && ( $base_host === 'localhost' || str_starts_with( $base_host, 'localhost:' ) || $base_host === '127.0.0.1' ) ) {
			$text = str_replace(
				array(
					'https://localhost',
					'https:\\/\\/localhost',
					'https://127.0.0.1',
					'https:\\/\\/127.0.0.1',
				),
				array(
					'http://localhost',
					'http:\\/\\/localhost',
					'http://127.0.0.1',
					'http:\\/\\/127.0.0.1',
				),
				$text
			);
		}

		return $text;
	}
}
