<?php
/**
 * Plugin Name: CCD Breadcrumb
 * Description: Trilha de navegação acessível em português (RF-08). Sem duplicar na home.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return void
 */
function ccd_breadcrumb_cache_bust() {
	if ( ! function_exists( 'ccd_page_cache_purge_all' ) ) {
		return;
	}
	$ver = '1.1.4';
	if ( get_option( 'ccd_breadcrumb_cache_bust' ) === $ver ) {
		return;
	}
	ccd_page_cache_purge_all();
	update_option( 'ccd_breadcrumb_cache_bust', $ver, false );
}
add_action( 'init', 'ccd_breadcrumb_cache_bust', 1 );

/**
 * Página de posts (Blog), se existir.
 *
 * @return array{url:string,label:string}|null
 */
function ccd_breadcrumb_blog_crumb() {
	$blog_id = (int) get_option( 'page_for_posts' );
	if ( $blog_id <= 0 ) {
		return null;
	}
	$url = get_permalink( $blog_id );
	if ( ! is_string( $url ) || $url === '' ) {
		return null;
	}
	$label = get_the_title( $blog_id );
	if ( ! is_string( $label ) || $label === '' ) {
		$label = __( 'Blog', 'ccd' );
	}
	return array(
		'url'   => $url,
		'label' => $label,
	);
}

/**
 * Categoria principal do post (Yoast primary se houver).
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function ccd_breadcrumb_primary_category( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id <= 0 ) {
		return null;
	}
	$primary_id = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	if ( $primary_id > 0 ) {
		$term = get_category( $primary_id );
		if ( $term instanceof WP_Term && ! is_wp_error( $term ) ) {
			return $term;
		}
	}
	$cats = get_the_category( $post_id );
	if ( ! is_array( $cats ) || $cats === array() ) {
		return null;
	}
	$first = $cats[0];
	return $first instanceof WP_Term ? $first : null;
}

/**
 * Página de 1º nível do menu principal (ou página raiz sem ancestral).
 * UX: breadcrumb é redundante com título/menu ativo nesses casos.
 *
 * @return bool
 */
function ccd_breadcrumb_is_top_level_menu_page() {
	if ( ! is_page() ) {
		return false;
	}
	$page_id = (int) get_queried_object_id();
	if ( $page_id <= 0 ) {
		return false;
	}
	if ( get_post_ancestors( $page_id ) !== array() ) {
		return false;
	}

	$locations = get_nav_menu_locations();
	if ( ! is_array( $locations ) || empty( $locations['primary'] ) ) {
		// Sem menu: ainda omitir páginas raiz (paridade com menu de 1º nível).
		return true;
	}
	$items = wp_get_nav_menu_items( (int) $locations['primary'] );
	if ( ! is_array( $items ) ) {
		return true;
	}
	foreach ( $items as $item ) {
		if ( ! $item instanceof WP_Post ) {
			continue;
		}
		$object_id = isset( $item->object_id ) ? (int) $item->object_id : 0;
		$parent    = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;
		$object    = isset( $item->object ) ? (string) $item->object : '';
		if ( $object_id === $page_id && $parent === 0 && ( $object === 'page' || $object === 'custom' ) ) {
			return true;
		}
	}
	// Página raiz que não está no menu: omitir também (título já orienta).
	return true;
}

/**
 * Itens da trilha (sem o separador).
 *
 * @return list<array{url:?string,label:string,current:bool}>
 */
function ccd_breadcrumb_items() {
	$items   = array();
	$items[] = array(
		'url'     => home_url( '/' ),
		'label'   => 'Início',
		'current' => false,
	);

	if ( is_front_page() ) {
		return array();
	}

	// Busca e Blog (1º nível): redundantes com título/menu ativo.
	if ( is_search() || is_home() ) {
		return array();
	}

	if ( is_404() ) {
		$items[] = array(
			'url'     => null,
			'label'   => 'Página não encontrada',
			'current' => true,
		);
		return $items;
	}

	if ( is_category() ) {
		$blog = ccd_breadcrumb_blog_crumb();
		if ( $blog ) {
			$items[] = array(
				'url'     => $blog['url'],
				'label'   => $blog['label'],
				'current' => false,
			);
		}
		$label = single_cat_title( '', false );
		$items[] = array(
			'url'     => null,
			'label'   => is_string( $label ) && $label !== '' ? $label : 'Categoria',
			'current' => true,
		);
		return $items;
	}

	if ( is_tag() ) {
		$blog = ccd_breadcrumb_blog_crumb();
		if ( $blog ) {
			$items[] = array(
				'url'     => $blog['url'],
				'label'   => $blog['label'],
				'current' => false,
			);
		}
		$label = single_tag_title( '', false );
		$items[] = array(
			'url'     => null,
			'label'   => is_string( $label ) && $label !== '' ? $label : 'Tag',
			'current' => true,
		);
		return $items;
	}

	if ( is_singular( 'post' ) ) {
		$blog = ccd_breadcrumb_blog_crumb();
		if ( $blog ) {
			$items[] = array(
				'url'     => $blog['url'],
				'label'   => $blog['label'],
				'current' => false,
			);
		}
		$cat = ccd_breadcrumb_primary_category( get_queried_object_id() );
		if ( $cat instanceof WP_Term ) {
			$items[] = array(
				'url'     => get_category_link( $cat ),
				'label'   => $cat->name,
				'current' => false,
			);
		}
		$title = get_the_title();
		$items[] = array(
			'url'     => null,
			'label'   => is_string( $title ) && $title !== '' ? $title : 'Artigo',
			'current' => true,
		);
		return $items;
	}

	if ( is_page() ) {
		if ( ccd_breadcrumb_is_top_level_menu_page() ) {
			return array();
		}
		$post_id   = get_queried_object_id();
		$ancestors = array_reverse( get_post_ancestors( $post_id ) );
		foreach ( $ancestors as $ancestor_id ) {
			$ancestor_id = (int) $ancestor_id;
			$url           = get_permalink( $ancestor_id );
			$label         = get_the_title( $ancestor_id );
			if ( ! is_string( $url ) || $url === '' || ! is_string( $label ) || $label === '' ) {
				continue;
			}
			$items[] = array(
				'url'     => $url,
				'label'   => $label,
				'current' => false,
			);
		}
		$title = get_the_title( $post_id );
		$items[] = array(
			'url'     => null,
			'label'   => is_string( $title ) && $title !== '' ? $title : 'Página',
			'current' => true,
		);
		return $items;
	}

	if ( is_singular() ) {
		$title = get_the_title();
		$items[] = array(
			'url'     => null,
			'label'   => is_string( $title ) && $title !== '' ? $title : 'Conteúdo',
			'current' => true,
		);
		return $items;
	}

	return array();
}

/**
 * HTML do breadcrumb acessível (string; sem echo — seguro em callback de OB).
 *
 * @return string
 */
function ccd_breadcrumb_markup() {
	if ( is_front_page() || is_admin() ) {
		return '';
	}

	$items = ccd_breadcrumb_items();
	if ( count( $items ) < 2 ) {
		return '';
	}

	$html  = '<nav class="ccd-breadcrumbs" aria-label="Você está aqui">';
	$html .= '<ol class="ccd-breadcrumbs__list">';

	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		$label = esc_html( $item['label'] );
		$html .= '<li class="ccd-breadcrumbs__item">';
		if ( ! empty( $item['current'] ) || $i === $last || empty( $item['url'] ) ) {
			$html .= '<span class="ccd-breadcrumbs__current" aria-current="page">' . $label . '</span>';
		} else {
			$html .= '<a class="ccd-breadcrumbs__link" href="' . esc_url( (string) $item['url'] ) . '">' . $label . '</a>';
		}
		$html .= '</li>';
		if ( $i < $last ) {
			$html .= '<li class="ccd-breadcrumbs__sep" aria-hidden="true"><span>›</span></li>';
		}
	}

	$html .= '</ol>';
	$html .= '</nav>';
	return $html;
}

/**
 * Imprime o breadcrumb acessível.
 *
 * @return void
 */
function ccd_breadcrumb_render() {
	echo ccd_breadcrumb_markup();
}

/**
 * Chrome injetado antes de #page-content (breadcrumb + busca).
 *
 * @return string
 */
function ccd_breadcrumb_chrome_html() {
	$html = ccd_breadcrumb_markup();
	if ( function_exists( 'ccd_search_results_chrome_html' ) ) {
		$html .= ccd_search_results_chrome_html();
	} elseif ( function_exists( 'ccd_search_results_chrome' ) ) {
		// Fallback legado (pode usar echo); evita em callback de OB.
		$html .= '';
	}
	return $html;
}

/**
 * Injeta breadcrumb (e chrome de busca) antes de #page-content — fora da onda.
 *
 * @param string $html HTML da resposta.
 * @return string
 */
function ccd_breadcrumb_inject_before_page_content( $html ) {
	if ( ! is_string( $html ) || $html === '' || is_admin() ) {
		return $html;
	}

	$original = $html;
	/** @var string $html */
	$html = apply_filters( 'ccd_breadcrumb_response_html', $html );
	if ( ! is_string( $html ) || $html === '' ) {
		$html = $original;
	}

	// Sem ob_start aninhado no callback de OB (Apache/PHP 8.3 → body vazio).
	$chrome = ccd_breadcrumb_chrome_html();
	if ( $chrome === '' ) {
		return $html;
	}

	$out = $html;
	// Tema Mesmerize: <main id="page-content"> (não <div>).
	if ( preg_match( '/<[a-z0-9]+\b[^>]*\bid=["\']page-content["\'][^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$pos = (int) $m[0][1];
		$out = substr( $html, 0, $pos )
			. '<div class="ccd-page-chrome">' . $chrome . '</div>'
			. substr( $html, $pos );
	}

	// Nunca esvaziar resposta válida (regressão OB / PCRE).
	if ( ! is_string( $out ) || ( $out === '' && $original !== '' ) ) {
		return $original;
	}

	return $out;
}

/**
 * Buffer da resposta para colocar o chrome fora do header/onda.
 *
 * @return void
 */
function ccd_breadcrumb_start_response_buffer() {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( is_front_page() ) {
		return;
	}
	// Peek sem consumir flag de chrome de busca (ccd_search_results_chrome_html).
	$need_chrome = is_search() || count( ccd_breadcrumb_items() ) >= 2;
	if ( ! $need_chrome ) {
		return;
	}
	ob_start( 'ccd_breadcrumb_inject_before_page_content' );
}
// Prioridade > page-cache/perf (0): este OB fica interno, faz flush antes e o
// cache HTML grava a página já com breadcrumb/chrome (senão o 2º hit perde o chrome).
add_action( 'template_redirect', 'ccd_breadcrumb_start_response_buffer', 2 );

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}
		$css = <<<'CSS'
.ccd-page-chrome {
	max-width: 1100px;
	margin: 1rem auto 0.25rem;
	padding: 0 1.25rem;
	box-sizing: border-box;
	position: relative;
	z-index: 2;
}
.ccd-breadcrumbs {
	display: inline-flex;
	max-width: 100%;
	margin: 0 0 0.85rem;
	padding: 0.35rem 0.75rem;
	border-radius: 999px;
	background: rgba(255, 255, 255, 0.96);
	border: 1px solid rgba(15, 42, 56, 0.12);
	box-shadow: 0 1px 3px rgba(15, 36, 51, 0.08);
	font-size: 0.875rem; /* 14px */
	line-height: 1.4;
	color: #243944;
}
.ccd-breadcrumbs__list {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.2rem 0.35rem;
	margin: 0;
	padding: 0;
	list-style: none;
}
.ccd-breadcrumbs__item {
	margin: 0;
	padding: 0;
	max-width: 100%;
}
.ccd-breadcrumbs__sep {
	margin: 0;
	padding: 0 0.1rem;
	color: #5a6b76;
	user-select: none;
}
.ccd-breadcrumbs__link {
	display: inline-flex;
	align-items: center;
	min-height: 40px;
	padding: 0.25rem 0.2rem;
	color: #01579b;
	font-size: 0.875rem;
	font-weight: 600;
	text-decoration: underline;
	text-underline-offset: 2px;
}
.ccd-breadcrumbs__link:hover,
.ccd-breadcrumbs__link:focus {
	color: #013a63;
}
.ccd-breadcrumbs__link:focus-visible {
	outline: 3px solid #0288d1;
	outline-offset: 2px;
	border-radius: 2px;
}
.ccd-breadcrumbs__current {
	display: inline-flex;
	align-items: center;
	min-height: 40px;
	max-width: 100%;
	padding: 0.25rem 0.2rem;
	color: #1f2a33;
	font-size: 0.875rem;
	font-weight: 700;
	overflow-wrap: anywhere;
}
@media (max-width: 767px) {
	.ccd-page-chrome {
		padding: 0 1rem;
		margin-top: 0.5rem;
	}
	.ccd-breadcrumbs {
		display: flex;
		width: 100%;
		border-radius: 12px;
		padding: 0.25rem 0.65rem;
	}
	.ccd-breadcrumbs__list {
		width: 100%;
	}
}
CSS;
		wp_register_style( 'ccd-breadcrumb', false, array(), '1.1.4' );
		wp_enqueue_style( 'ccd-breadcrumb' );
		wp_add_inline_style( 'ccd-breadcrumb', $css );
	},
	20
);
