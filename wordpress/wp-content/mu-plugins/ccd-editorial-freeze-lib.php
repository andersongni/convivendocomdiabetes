<?php
/**
 * Plugin Name: CCD Editorial Freeze Lib
 * Description: Guarda central — escritas editoriais (conteúdo/meta/alt) desligadas por padrão (D-1).
 */

// @codeCoverageIgnoreStart
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// @codeCoverageIgnoreEnd

// @codeCoverageIgnoreStart
require_once __DIR__ . '/ccd-core/EditorialFreeze.php';
// @codeCoverageIgnoreEnd

/**
 * Escritas editoriais liberadas?
 *
 * Retorna false por padrão. Só libera se CCD_EDITORIAL_WRITES_ALLOW === true.
 * Essa constante não deve ser definida em Compose, .env, CI nem docs executáveis.
 *
 * Em PHPUnit, $GLOBALS['ccd_test']['editorial_writes_allow'] = true simula o unlock
 * sem definir a constante no código de produção.
 *
 * @return bool
 */
function ccd_editorial_writes_allowed() {
	$constant = null;
	if ( defined( 'CCD_EDITORIAL_WRITES_ALLOW' ) ) {
		$constant = ( true === CCD_EDITORIAL_WRITES_ALLOW );
	}
	$test = null;
	if ( isset( $GLOBALS['ccd_test']['editorial_writes_allow'] ) ) {
		$test = ( true === $GLOBALS['ccd_test']['editorial_writes_allow'] );
	}
	return \Ccd\EditorialFreeze::writesAllowed( $constant, $test );
}
