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
	$ver = '1.0.0';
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

	if ( is_search() ) {
		$items[] = array(
			'url'     => null,
			'label'   => 'Resultados da busca',
			'current' => true,
		);
		return $items;
	}

	if ( is_404() ) {
		$items[] = array(
			'url'     => null,
			'label'   => 'Página não encontrada',
			'current' => true,
		);
		return $items;
	}

	if ( is_home() ) {
		$items[] = array(
			'url'     => null,
			'label'   => 'Blog',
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
 * Imprime o breadcrumb acessível.
 *
 * @return void
 */
function ccd_breadcrumb_render() {
	if ( is_front_page() || is_admin() ) {
		return;
	}

	$items = ccd_breadcrumb_items();
	if ( count( $items ) < 2 ) {
		return;
	}

	echo '<nav class="ccd-breadcrumbs" aria-label="Você está aqui">';
	echo '<ol class="ccd-breadcrumbs__list">';

	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		$label = esc_html( $item['label'] );
		echo '<li class="ccd-breadcrumbs__item">';
		if ( ! empty( $item['current'] ) || $i === $last || empty( $item['url'] ) ) {
			echo '<span class="ccd-breadcrumbs__current" aria-current="page">' . $label . '</span>';
		} else {
			echo '<a class="ccd-breadcrumbs__link" href="' . esc_url( (string) $item['url'] ) . '">' . $label . '</a>';
		}
		echo '</li>';
		if ( $i < $last ) {
			echo '<li class="ccd-breadcrumbs__sep" aria-hidden="true"><span>›</span></li>';
		}
	}

	echo '</ol>';
	echo '</nav>';
}

add_action(
	'mesmerize_after_inner_page_header_content',
	static function () {
		ccd_breadcrumb_render();
	},
	8
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}
		$css = <<<'CSS'
.ccd-breadcrumbs {
	max-width: 1100px;
	margin: 0.35rem auto 0.85rem;
	padding: 0 1.25rem;
	font-size: 0.95rem;
	line-height: 1.45;
	color: #3a4a54;
}
.ccd-breadcrumbs__list {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.35rem 0.4rem;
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
	color: #6a7a84;
	user-select: none;
}
.ccd-breadcrumbs__link {
	display: inline-flex;
	align-items: center;
	min-height: 44px;
	padding: 0.35rem 0.15rem;
	color: #01579b;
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
	display: inline-block;
	max-width: 100%;
	padding: 0.35rem 0.15rem;
	color: #243944;
	font-weight: 700;
	overflow-wrap: anywhere;
}
CSS;
		wp_register_style( 'ccd-breadcrumb', false, array(), '1.0.0' );
		wp_enqueue_style( 'ccd-breadcrumb' );
		wp_add_inline_style( 'ccd-breadcrumb', $css );
	},
	20
);
