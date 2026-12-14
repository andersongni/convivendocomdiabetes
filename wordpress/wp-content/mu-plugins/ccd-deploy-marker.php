<?php
/**
 * Plugin Name: CCD Deploy Marker
 * Description: Expõe SHA do deploy (meta/header) e invalida page/object cache ao mudar o SHA.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SHA canônico do build (Railway / CI / override local).
 *
 * @return string Hex SHA (até 40 chars) ou string vazia.
 */
function ccd_deploy_git_sha() {
	static $sha = null;
	if ( null !== $sha ) {
		return $sha;
	}
	$candidates = array(
		'CCD_DEPLOY_SHA',
		'RAILWAY_GIT_COMMIT_SHA',
		'RAILWAY_GIT_COMMIT',
		'SOURCE_COMMIT',
		'GITHUB_SHA',
	);
	$raw = '';
	foreach ( $candidates as $key ) {
		$val = getenv( $key );
		if ( is_string( $val ) && $val !== '' ) {
			$raw = $val;
			break;
		}
		if ( isset( $_ENV[ $key ] ) && is_string( $_ENV[ $key ] ) && $_ENV[ $key ] !== '' ) {
			$raw = $_ENV[ $key ];
			break;
		}
		if ( defined( $key ) ) {
			$const = constant( $key );
			if ( is_string( $const ) && $const !== '' ) {
				$raw = $const;
				break;
			}
		}
	}
	if ( $raw === '' && defined( 'WP_CONTENT_DIR' ) ) {
		$file = WP_CONTENT_DIR . '/ccd-deploy-sha.txt';
		if ( is_readable( $file ) ) {
			$raw = (string) file_get_contents( $file );
		}
	}
	$raw = strtolower( trim( $raw ) );
	if ( preg_match( '/^[0-9a-f]{7,40}$/', $raw ) ) {
		$sha = substr( $raw, 0, 40 );
	} else {
		$sha = '';
	}
	return $sha;
}

/**
 * Invalida caches quando o SHA do container muda (deploy).
 */
add_action(
	'init',
	static function () {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		$sha = ccd_deploy_git_sha();
		if ( $sha === '' ) {
			return;
		}
		$prev = (string) get_option( 'ccd_deploy_sha_seen', '' );
		if ( $prev === $sha ) {
			return;
		}
		if ( function_exists( 'ccd_page_cache_purge_all' ) ) {
			ccd_page_cache_purge_all();
		}
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
		update_option( 'ccd_deploy_sha_seen', $sha, false );
		update_option( 'ccd_deploy_sha_purged_at', gmdate( 'c' ), false );
	},
	0
);

/**
 * Meta + response header para smoke pós-deploy.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() ) {
			return;
		}
		$sha = ccd_deploy_git_sha();
		if ( $sha === '' ) {
			return;
		}
		echo '<meta name="ccd-deploy-sha" content="' . esc_attr( $sha ) . '" />' . "\n";
	},
	0
);

add_action(
	'send_headers',
	static function () {
		if ( headers_sent() ) {
			return;
		}
		$sha = ccd_deploy_git_sha();
		if ( $sha === '' ) {
			return;
		}
		header( 'X-CCD-Deploy-Sha: ' . $sha, false );
	},
	0
);
