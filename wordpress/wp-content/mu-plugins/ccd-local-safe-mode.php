<?php
/**
 * Plugin Name: CCD Local Safe Mode
 * Description: No localhost com CCD_LOCAL_SAFE_MODE=1, intercepta e-mail e bloqueia HTTP a Google/Drive.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flag explícita do Compose (não basta WP_ENVIRONMENT_TYPE).
 *
 * @return bool
 */
function ccd_local_safe_mode_flag_enabled() {
	$raw = getenv( 'CCD_LOCAL_SAFE_MODE' );
	if ( $raw === false || $raw === '' ) {
		$raw = isset( $_ENV['CCD_LOCAL_SAFE_MODE'] ) ? (string) $_ENV['CCD_LOCAL_SAFE_MODE'] : '';
	}
	$raw = strtolower( trim( (string) $raw ) );
	return ( $raw === '1' || $raw === 'true' || $raw === 'yes' );
}

/**
 * Host da home é loopback/local.
 *
 * @param string $home URL.
 * @return bool
 */
function ccd_local_safe_mode_home_is_local( $home ) {
	$host = wp_parse_url( (string) $home, PHP_URL_HOST );
	if ( ! is_string( $host ) || $host === '' ) {
		return false;
	}
	$host = strtolower( $host );
	return ( $host === 'localhost' || $host === '127.0.0.1' || $host === '::1' );
}

/**
 * Safe-mode ativo: env Compose + URL local.
 *
 * @return bool
 */
function ccd_local_safe_mode_active() {
	if ( ! ccd_local_safe_mode_flag_enabled() ) {
		return false;
	}

	$home = getenv( 'WP_HOME' );
	if ( ! is_string( $home ) || $home === '' ) {
		$home = isset( $_ENV['WP_HOME'] ) ? (string) $_ENV['WP_HOME'] : '';
	}
	if ( $home !== '' && ccd_local_safe_mode_home_is_local( $home ) ) {
		return true;
	}

	if ( function_exists( 'home_url' ) ) {
		return ccd_local_safe_mode_home_is_local( home_url( '/' ) );
	}

	return false;
}

/**
 * Mailpit ligado no Compose.
 *
 * @return bool
 */
function ccd_local_safe_mode_mailpit_enabled() {
	if ( ! ccd_local_safe_mode_active() ) {
		return false;
	}
	$raw = getenv( 'CCD_LOCAL_MAILPIT' );
	if ( $raw === false || $raw === '' ) {
		$raw = isset( $_ENV['CCD_LOCAL_MAILPIT'] ) ? (string) $_ENV['CCD_LOCAL_MAILPIT'] : '';
	}
	$raw = strtolower( trim( (string) $raw ) );
	return ( $raw === '1' || $raw === 'true' || $raw === 'yes' );
}

/**
 * Diretório de logs locais (fora do Git).
 *
 * @return string
 */
function ccd_local_safe_mode_log_dir() {
	$dir = WP_CONTENT_DIR . '/ccd-mail-log';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	return $dir;
}

/**
 * Grava linha de log sem segredos.
 *
 * @param string $channel mail|http.
 * @param array  $fields  Campos já sanitizados.
 */
function ccd_local_safe_mode_log( $channel, array $fields ) {
	$dir  = ccd_local_safe_mode_log_dir();
	$file = $dir . '/' . gmdate( 'Y-m-d' ) . '-' . preg_replace( '/[^a-z]/', '', strtolower( (string) $channel ) ) . '.log';
	$line = gmdate( 'c' ) . ' ' . wp_json_encode( $fields, JSON_UNESCAPED_SLASHES ) . "\n";
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );
}

/**
 * Host é serviço Google / Drive / OAuth Google.
 *
 * @param string $host Hostname.
 * @return bool
 */
function ccd_local_safe_mode_is_google_host( $host ) {
	$host = strtolower( (string) $host );
	if ( $host === '' ) {
		return false;
	}
	$exact = array(
		'accounts.google.com',
		'oauth2.googleapis.com',
		'www.googleapis.com',
		'googleapis.com',
		'drive.google.com',
		'www.drive.google.com',
		'mail.google.com',
		'gmail.googleapis.com',
		'www.google.com',
		'google.com',
	);
	if ( in_array( $host, $exact, true ) ) {
		return true;
	}
	return (bool) preg_match( '/(^|\.)googleapis\.com$/', $host )
		|| (bool) preg_match( '/(^|\.)googleusercontent\.com$/', $host )
		|| (bool) preg_match( '/(^|\.)google\.com$/', $host );
}

/**
 * Aponta WP Mail SMTP para o Mailpit (somente local).
 */
function ccd_local_safe_mode_configure_mailpit_constants() {
	if ( ! ccd_local_safe_mode_mailpit_enabled() ) {
		return;
	}
	if ( ! defined( 'WPMS_ON' ) ) {
		define( 'WPMS_ON', true );
	}
	if ( ! defined( 'WPMS_MAILER' ) ) {
		define( 'WPMS_MAILER', 'smtp' );
	}
	if ( ! defined( 'WPMS_SMTP_HOST' ) ) {
		define( 'WPMS_SMTP_HOST', 'mailpit' );
	}
	if ( ! defined( 'WPMS_SMTP_PORT' ) ) {
		define( 'WPMS_SMTP_PORT', 1025 );
	}
	if ( ! defined( 'WPMS_SSL' ) ) {
		define( 'WPMS_SSL', '' );
	}
	if ( ! defined( 'WPMS_SMTP_AUTH' ) ) {
		define( 'WPMS_SMTP_AUTH', false );
	}
	if ( ! defined( 'WPMS_SMTP_AUTOTLS' ) ) {
		define( 'WPMS_SMTP_AUTOTLS', false );
	}
}

ccd_local_safe_mode_configure_mailpit_constants();

/**
 * Sem Mailpit: não envia e-mail; só registra destinatário/assunto.
 *
 * @param null|mixed $null Short-circuit.
 * @param array      $atts Argumentos do wp_mail.
 * @return null|bool
 */
function ccd_local_safe_mode_pre_wp_mail( $null, $atts ) {
	if ( ! ccd_local_safe_mode_active() ) {
		return $null;
	}
	if ( ccd_local_safe_mode_mailpit_enabled() ) {
		return $null;
	}

	$to = '';
	if ( isset( $atts['to'] ) ) {
		$to = is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : (string) $atts['to'];
	}
	$subject = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';

	ccd_local_safe_mode_log(
		'mail',
		array(
			'result'  => 'logged_not_sent',
			'to'      => $to,
			'subject' => $subject,
		)
	);

	return false;
}
add_filter( 'pre_wp_mail', 'ccd_local_safe_mode_pre_wp_mail', 0, 2 );

/**
 * Segunda trava: bloqueia HTTP a Google/Drive; registra só host + resultado.
 *
 * @param false|array|WP_Error $pre  Valor prévio.
 * @param array                $args Args da requisição.
 * @param string               $url  URL.
 * @return false|array|WP_Error
 */
function ccd_local_safe_mode_pre_http_request( $pre, $args, $url ) {
	if ( ! ccd_local_safe_mode_active() ) {
		return $pre;
	}

	$host = wp_parse_url( (string) $url, PHP_URL_HOST );
	if ( ! is_string( $host ) || ! ccd_local_safe_mode_is_google_host( $host ) ) {
		return $pre;
	}

	ccd_local_safe_mode_log(
		'http',
		array(
			'result' => 'blocked',
			'host'   => $host,
		)
	);

	return new WP_Error(
		'ccd_local_safe_mode_blocked',
		'Requisição a serviço Google/Drive bloqueada no ambiente local (safe-mode).'
	);
}
add_filter( 'pre_http_request', 'ccd_local_safe_mode_pre_http_request', 0, 3 );
