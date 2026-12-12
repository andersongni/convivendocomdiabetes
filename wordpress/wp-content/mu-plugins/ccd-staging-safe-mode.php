<?php
/**
 * Plugin Name: CCD Staging Safe Mode
 * Description: Em staging (CCD_STAGING_SAFE_MODE=1): e-mail só log, bloqueia Google/Drive, noindex, robots e auth de acesso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flag explícita do environment staging.
 *
 * @return bool
 */
function ccd_staging_safe_mode_flag_enabled() {
	$raw = getenv( 'CCD_STAGING_SAFE_MODE' );
	if ( $raw === false || $raw === '' ) {
		$raw = isset( $_ENV['CCD_STAGING_SAFE_MODE'] ) ? (string) $_ENV['CCD_STAGING_SAFE_MODE'] : '';
	}
	$raw = strtolower( trim( (string) $raw ) );
	return ( $raw === '1' || $raw === 'true' || $raw === 'yes' );
}

/**
 * Safe-mode de staging ativo.
 *
 * @return bool
 */
function ccd_staging_safe_mode_active() {
	return ccd_staging_safe_mode_flag_enabled();
}

/**
 * Diretório de logs (fora do Git; volume/uploads).
 *
 * @return string
 */
function ccd_staging_safe_mode_log_dir() {
	$dir = WP_CONTENT_DIR . '/ccd-mail-log';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	return $dir;
}

/**
 * Log sem segredos.
 *
 * @param string $channel Canal.
 * @param array  $fields  Campos já sanitizados.
 */
function ccd_staging_safe_mode_log( $channel, array $fields ) {
	$dir  = ccd_staging_safe_mode_log_dir();
	$file = $dir . '/' . gmdate( 'Y-m-d' ) . '-' . preg_replace( '/[^a-z]/', '', strtolower( (string) $channel ) ) . '.log';
	$line = gmdate( 'c' ) . ' ' . wp_json_encode( $fields, JSON_UNESCAPED_SLASHES ) . "\n";
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );
}

/**
 * Host Google/Drive.
 *
 * @param string $host Hostname.
 * @return bool
 */
function ccd_staging_safe_mode_is_google_host( $host ) {
	$host = strtolower( (string) $host );
	if ( $host === '' ) {
		return false;
	}
	if ( function_exists( 'ccd_local_safe_mode_is_google_host' ) ) {
		return ccd_local_safe_mode_is_google_host( $host );
	}
	return (bool) preg_match( '/(^|\.)googleapis\.com$/', $host )
		|| (bool) preg_match( '/(^|\.)googleusercontent\.com$/', $host )
		|| (bool) preg_match( '/(^|\.)google\.com$/', $host )
		|| (bool) preg_match( '/(^|\.)drive\.google\.com$/', $host );
}

/**
 * E-mail: nunca envia em staging; só loga destinatário/assunto.
 *
 * @param null|mixed $null Short-circuit.
 * @param array      $atts Args wp_mail.
 * @return null|bool
 */
function ccd_staging_safe_mode_pre_wp_mail( $null, $atts ) {
	if ( ! ccd_staging_safe_mode_active() ) {
		return $null;
	}
	$to = '';
	if ( isset( $atts['to'] ) ) {
		$to = is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : (string) $atts['to'];
	}
	$subject = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
	ccd_staging_safe_mode_log(
		'mail',
		array(
			'result'  => 'logged_not_sent',
			'to'      => $to,
			'subject' => $subject,
		)
	);
	return false;
}
add_filter( 'pre_wp_mail', 'ccd_staging_safe_mode_pre_wp_mail', 0, 2 );

/**
 * Bloqueia HTTP a Google/Drive.
 *
 * @param false|array|WP_Error $pre  Prévio.
 * @param array                $args Args.
 * @param string               $url  URL.
 * @return false|array|WP_Error
 */
function ccd_staging_safe_mode_pre_http_request( $pre, $args, $url ) {
	if ( ! ccd_staging_safe_mode_active() ) {
		return $pre;
	}
	$host = wp_parse_url( (string) $url, PHP_URL_HOST );
	if ( ! is_string( $host ) || ! ccd_staging_safe_mode_is_google_host( $host ) ) {
		return $pre;
	}
	ccd_staging_safe_mode_log(
		'http',
		array(
			'result' => 'blocked',
			'host'   => $host,
		)
	);
	return new WP_Error(
		'ccd_staging_safe_mode_blocked',
		'Requisição a serviço Google/Drive bloqueada no staging (safe-mode).'
	);
}
add_filter( 'pre_http_request', 'ccd_staging_safe_mode_pre_http_request', 0, 3 );

/**
 * noindex,nofollow global no staging.
 *
 * @param array $robots Robots.
 * @return array
 */
function ccd_staging_safe_mode_wp_robots( $robots ) {
	if ( ! ccd_staging_safe_mode_active() || ! is_array( $robots ) ) {
		return $robots;
	}
	$robots['noindex']  = true;
	$robots['nofollow'] = true;
	unset( $robots['index'], $robots['follow'] );
	return $robots;
}
add_filter( 'wp_robots', 'ccd_staging_safe_mode_wp_robots', 99 );

/**
 * Yoast robots no staging.
 *
 * @param string $robots Diretiva.
 * @return string
 */
function ccd_staging_safe_mode_yoast_robots( $robots ) {
	if ( ! ccd_staging_safe_mode_active() ) {
		return $robots;
	}
	return 'noindex, nofollow';
}
add_filter( 'wpseo_robots', 'ccd_staging_safe_mode_yoast_robots', 99 );

/**
 * robots.txt: Disallow all no staging.
 *
 * @param string $output Conteúdo.
 * @return string
 */
function ccd_staging_safe_mode_robots_txt( $output ) {
	if ( ! ccd_staging_safe_mode_active() ) {
		return $output;
	}
	return "User-agent: *\nDisallow: /\n";
}
add_filter( 'robots_txt', 'ccd_staging_safe_mode_robots_txt', 99 );

/**
 * Header X-Robots-Tag.
 */
function ccd_staging_safe_mode_send_headers() {
	if ( ! ccd_staging_safe_mode_active() ) {
		return;
	}
	if ( ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}
add_action( 'send_headers', 'ccd_staging_safe_mode_send_headers', 0 );

/**
 * Auth HTTP básica no staging (credenciais só via env; nunca no Git).
 */
function ccd_staging_safe_mode_http_auth() {
	if ( ! ccd_staging_safe_mode_active() ) {
		return;
	}
	// CLI / WP-CLI: sem auth HTTP (ops, diag, apply).
	if ( PHP_SAPI === 'cli' || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	// Healthchecks Railway sem auth.
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( preg_match( '#^/(ccdhealth|ccdready)(/|$)#', $uri ) ) {
		return;
	}

	$user = getenv( 'CCD_STAGING_HTTP_USER' );
	if ( $user === false || $user === '' ) {
		$user = isset( $_ENV['CCD_STAGING_HTTP_USER'] ) ? (string) $_ENV['CCD_STAGING_HTTP_USER'] : '';
	}
	$pass = getenv( 'CCD_STAGING_HTTP_PASS' );
	if ( $pass === false || $pass === '' ) {
		$pass = isset( $_ENV['CCD_STAGING_HTTP_PASS'] ) ? (string) $_ENV['CCD_STAGING_HTTP_PASS'] : '';
	}
	if ( $user === '' || $pass === '' ) {
		return;
	}

	$ru = isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) $_SERVER['PHP_AUTH_USER'] : '';
	$rp = isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) $_SERVER['PHP_AUTH_PW'] : '';
	if ( hash_equals( $user, $ru ) && hash_equals( $pass, $rp ) ) {
		return;
	}

	header( 'WWW-Authenticate: Basic realm="CCD Staging"' );
	header( 'HTTP/1.1 401 Unauthorized' );
	header( 'X-Robots-Tag: noindex, nofollow', true );
	echo 'Authentication required';
	exit;
}
add_action( 'plugins_loaded', 'ccd_staging_safe_mode_http_auth', 0 );

/**
 * Força blog_public=0 em runtime (sem gravar option se freeze).
 *
 * @param mixed $value Valor.
 * @return mixed
 */
function ccd_staging_safe_mode_blog_public( $value ) {
	if ( ! ccd_staging_safe_mode_active() ) {
		return $value;
	}
	return '0';
}
add_filter( 'pre_option_blog_public', 'ccd_staging_safe_mode_blog_public' );

/**
 * Noptin/popup: sem formulário público no staging (evita captura e copy EN padrão).
 * Paridade visual do popup fica documentada como diferença intencional.
 */
function ccd_staging_safe_mode_hide_noptin() {
	if ( ! ccd_staging_safe_mode_active() || is_admin() ) {
		return;
	}
	add_filter( 'noptin_form_shortcode_output', '__return_empty_string', 100 );
	add_filter( 'noptin_should_show_optin_form', '__return_false', 100 );
	add_filter( 'noptin_is_form_visible', '__return_false', 100 );
}
add_action( 'init', 'ccd_staging_safe_mode_hide_noptin', 1 );
