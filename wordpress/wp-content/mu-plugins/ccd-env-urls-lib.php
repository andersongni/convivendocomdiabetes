<?php
/**
 * Reescreve URLs de hosts alternativos para a base do ambiente atual (WP_HOME).
 * Usado por advanced-cache, page-cache e mu-plugin — sem depender do WP carregado.
 */

require_once __DIR__ . '/ccd-core/EnvUrlRewrite.php'; // @codeCoverageIgnore

// @codeCoverageIgnoreStart
if ( ! function_exists( 'ccd_env_url_legacy_hosts' ) ) {
	/**
	 * Hosts historicos do site (sem esquema).
	 *
	 * @return string[]
	 */
	function ccd_env_url_legacy_hosts() {
		return \Ccd\EnvUrlRewrite::legacyHosts();
	}
}

if ( ! function_exists( 'ccd_env_url_home_base' ) ) {
	/**
	 * Base do site neste ambiente (sem barra final).
	 *
	 * @return string
	 */
	function ccd_env_url_home_base() {
		$wp_home    = ( defined( 'WP_HOME' ) && is_string( WP_HOME ) ) ? WP_HOME : null;
		$wp_siteurl = ( defined( 'WP_SITEURL' ) && is_string( WP_SITEURL ) ) ? WP_SITEURL : null;
		$env        = array(
			'WP_HOME' => getenv( 'WP_HOME' ),
		);
		return \Ccd\EnvUrlRewrite::homeBase( $wp_home, $wp_siteurl, $env, $_SERVER );
	}
}

if ( ! function_exists( 'ccd_env_url_source_hosts' ) ) {
	/**
	 * Hosts que devem ser reescritos para WP_HOME (exceto o host atual).
	 *
	 * @return string[]
	 */
	function ccd_env_url_source_hosts() {
		$env = array();
		foreach ( array( 'RAILWAY_PUBLIC_DOMAIN', 'RAILWAY_STATIC_URL', 'RAILWAY_SERVICE_CONVIVENDOCOMDIABETES_URL' ) as $k ) {
			$env[ $k ] = getenv( $k );
		}
		return \Ccd\EnvUrlRewrite::sourceHosts( ccd_env_url_home_base(), array(), $env );
	}
}

if ( ! function_exists( 'ccd_env_url_rewrite' ) ) {
	/**
	 * Substitui hosts alternativos pela base do ambiente atual e força https na base.
	 *
	 * @param string $text Texto/HTML/URL.
	 * @return string
	 */
	function ccd_env_url_rewrite( $text ) {
		if ( ! is_string( $text ) || $text === '' ) {
			return $text;
		}
		$base = ccd_env_url_home_base();
		return \Ccd\EnvUrlRewrite::rewrite( $text, $base, ccd_env_url_source_hosts() );
	}
}
// @codeCoverageIgnoreEnd