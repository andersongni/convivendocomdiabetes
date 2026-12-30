<?php
/**
 * Plugin Name: CCD Card Placeholder
 * Description: Placeholder de marca em cards de listagem (blog, categoria, busca) sem imagem destacada. Sem imagem editorial.
 *
 * Reutiliza o placeholder do tema (SVG) ativando apenas o theme_mod em tempo de execução
 * (sem gravar no banco). Cor/ícone vêm de CSS + logo já cadastrado no tema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CCD_CARD_PH_VERSION = '1.1.0';

/**
 * Listagens que usam o template de card do tema.
 *
 * @return bool
 */
function ccd_card_ph_is_listing() {
	if ( is_admin() || is_feed() || is_singular() ) {
		return false;
	}
	return is_home() || is_archive() || is_search();
}

/**
 * @return void
 */
function ccd_card_ph_cache_bust() {
	if ( ! function_exists( 'ccd_page_cache_purge_all' ) ) {
		return;
	}
	if ( get_option( 'ccd_card_ph_cache_bust' ) === CCD_CARD_PH_VERSION ) {
		return;
	}
	ccd_page_cache_purge_all();
	update_option( 'ccd_card_ph_cache_bust', CCD_CARD_PH_VERSION, false );
}
add_action( 'init', 'ccd_card_ph_cache_bust', 1 );

/**
 * Força o placeholder do tema nas listagens (sem alterar o banco).
 *
 * @param mixed $value Valor do theme_mod.
 * @return mixed
 */
function ccd_card_ph_force_placeholder( $value ) {
	return ccd_card_ph_is_listing() ? true : $value;
}
add_filter( 'theme_mod_blog_show_post_thumb_placeholder', 'ccd_card_ph_force_placeholder' );

/**
 * Desliga o masonry do tema (atributo nativo data-no-masonry): grade em linhas.
 *
 * @param array $atts Atributos de .post-list.
 * @return array
 */
function ccd_card_ph_list_attrs( $atts ) {
	if ( is_array( $atts ) && ccd_card_ph_is_listing() ) {
		$atts['data-no-masonry'] = '1';
	}
	return $atts;
}
add_filter( 'mesmerize_print_blog_list_attrs', 'ccd_card_ph_list_attrs' );

/**
 * Moldura 3:2: imagens longe dessa proporção aparecem inteiras (sem corte).
 *
 * @param array $attr Atributos da imagem.
 * @return array
 */
function ccd_card_ph_thumb_fit( $attr ) {
	if ( ! is_array( $attr ) || empty( $attr['width'] ) || empty( $attr['height'] ) ) {
		return $attr;
	}
	$class = isset( $attr['class'] ) ? (string) $attr['class'] : '';
	if ( strpos( $class, 'wp-post-image' ) === false || ! ccd_card_ph_is_listing() ) {
		return $attr;
	}
	$ratio = (float) $attr['width'] / (float) $attr['height'];
	if ( $ratio < 1.3 || $ratio > 1.8 ) {
		$attr['class'] = $class . ' ccd-card-thumb-fit';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'ccd_card_ph_thumb_fit', 30 );

/**
 * Placeholder não é link útil: remove da ordem de tabulação e da árvore a11y
 * (o título e “Leia mais” já levam ao mesmo destino).
 *
 * @param string $html HTML da página.
 * @return string
 */
function ccd_card_ph_harden_html( $html ) {
	if ( ! is_string( $html ) || $html === '' || strpos( $html, 'mesmerize-post-list-item-thumb-placeholder' ) === false ) {
		return $html;
	}
	$out = preg_replace_callback(
		'/<a\b([^>]*\bclass="[^"]*\bpost-list-item-thumb\b[^"]*"[^>]*)>(\s*<svg\b)/i',
		static function ( $m ) {
			if ( stripos( $m[1], 'aria-hidden' ) !== false ) {
				return $m[0];
			}
			return '<a' . $m[1] . ' tabindex="-1" aria-hidden="true">' . $m[2];
		},
		$html
	);
	return is_string( $out ) ? $out : $html;
}

/**
 * @return void
 */
function ccd_card_ph_start_buffer() {
	if ( ! ccd_card_ph_is_listing() ) {
		return;
	}
	// Callback puro (sem ob_start aninhado dentro do callback de OB).
	ob_start( 'ccd_card_ph_harden_html' );
}
add_action( 'template_redirect', 'ccd_card_ph_start_buffer', 20 );

/**
 * URL do logo da marca (já cadastrado no tema), se existir.
 *
 * @return string
 */
function ccd_card_ph_logo_url() {
	$id = (int) get_theme_mod( 'custom_logo' );
	if ( $id <= 0 ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $id, 'medium' );
	return is_string( $url ) ? $url : '';
}

/**
 * CSS do placeholder (proporção 3:2 = proporção mais comum dos thumbs do blog).
 *
 * @return string
 */
function ccd_card_ph_css( $logo_url = '' ) {
	$var = '';
	if ( is_string( $logo_url ) && $logo_url !== '' ) {
		$var = ':root{--ccd-card-ph-logo:url("' . esc_url_raw( $logo_url ) . '");}';
	}
	$ph = 'a.post-list-item-thumb:has(> svg.mesmerize-post-list-item-thumb-placeholder)';
	return $var
		. $ph . '{position:relative;display:block;width:100%;aspect-ratio:3/2;overflow:hidden;background:linear-gradient(145deg,#e3f2fd 0%,#bbdefb 55%,#90caf9 100%);}'
		. $ph . '>svg.mesmerize-post-list-item-thumb-placeholder{position:absolute;inset:0;width:100%!important;height:100%!important;}'
		. $ph . '>svg.mesmerize-post-list-item-thumb-placeholder rect{fill:transparent!important;}'
		. $ph . '::after{content:"";position:absolute;inset:0;background:var(--ccd-card-ph-logo,none) center/min(55%,260px) auto no-repeat;opacity:.9;pointer-events:none;}';
}

/**
 * @return void
 */
function ccd_card_ph_print_css() {
	if ( ! ccd_card_ph_is_listing() ) {
		return;
	}
	echo '<style id="ccd-card-placeholder">' . ccd_card_ph_css( ccd_card_ph_logo_url() ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'ccd_card_ph_print_css', 30 );
