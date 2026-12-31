<?php
/**
 * Plugin Name: CCD Search
 * Description: Busca nativa WordPress (?s=) no header e resultados acessíveis (RF-06 / D-4).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Tipos públicos pesquisáveis neste item (documentado no aceite). */
const CCD_SEARCH_POST_TYPES = array( 'post', 'page' );

/**
 * @return void
 */
function ccd_search_cache_bust() {
	if ( ! function_exists( 'ccd_page_cache_purge_all' ) ) {
		return;
	}
	$ver = '1.5.5';
	if ( get_option( 'ccd_search_cache_bust' ) === $ver ) {
		return;
	}
	ccd_page_cache_purge_all();
	update_option( 'ccd_search_cache_bust', $ver, false );
}
add_action( 'init', 'ccd_search_cache_bust', 1 );

/**
 * Ícone SVG da lupa (stroke alinhado ao menu).
 *
 * @return string
 */
function ccd_search_icon_svg() {
	return '<svg class="ccd-nav-search__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">'
		. '<circle cx="10.5" cy="10.5" r="6.25" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'
		. '<path d="M15.5 15.5 L20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'
		. '</svg>';
}

/**
 * Formulário de busca acessível (nativo ?s=).
 *
 * @param string $variant header|offcanvas|results|empty.
 * @return string
 */
function ccd_search_form_html( $variant = 'header' ) {
	$variant = sanitize_key( (string) $variant );
	$id_base = 'ccd-search-' . $variant;
	$input_id = $id_base . '-field';
	$value    = get_search_query( false );
	if ( ! is_string( $value ) ) {
		$value = '';
	}

	$action = esc_url( home_url( '/' ) );
	$label  = 'Buscar no site';
	$btn    = 'Buscar';

	// String pura (sem ob_start): chamado também de dentro do callback de OB.
	return '<form class="ccd-search-form ccd-search-form--' . esc_attr( $variant ) . '" role="search" method="get" action="' . $action . '">'
		. '<label class="ccd-search-form__label" for="' . esc_attr( $input_id ) . '">' . esc_html( $label ) . '</label>'
		. '<div class="ccd-search-form__row">'
		. '<input type="search" id="' . esc_attr( $input_id ) . '" class="ccd-search-form__input" name="s" value="' . esc_attr( $value ) . '" placeholder="Buscar…" autocomplete="off" enterkeyhint="search" />'
		. '<button type="submit" class="ccd-search-form__submit"><span class="ccd-search-form__submit-text">' . esc_html( $btn ) . '</span></button>'
		. '</div></form>';
}

/**
 * Item de menu / toggle + formulário no header desktop.
 *
 * @param string $items Menu HTML.
 * @param object $args  wp_nav_menu args.
 * @return string
 */
/**
 * Markup do controle lupa + expansão inline (header ou offcanvas).
 *
 * @param string $context header|offcanvas.
 * @return string
 */
function ccd_search_inline_control_html( $context = 'header' ) {
	$allowed = array( 'header', 'offcanvas', 'mobile' );
	$context = in_array( $context, $allowed, true ) ? $context : 'header';
	$panel_id  = 'ccd-search-' . $context . '-panel';
	$input_id  = 'ccd-search-' . $context . '-field';
	$action    = esc_url( home_url( '/' ) );
	$value     = get_search_query( false );
	if ( ! is_string( $value ) ) {
		$value = '';
	}

	$html  = '<div class="ccd-nav-search__shell">';
	$html .= '<form class="ccd-nav-search__form ccd-search-form ccd-search-form--' . esc_attr( $context ) . '" role="search" method="get" action="' . $action . '">';
	/* Sem [hidden]/display:none: campo fica no fluxo com largura 0 e anima ao abrir. */
	$html .= '<div id="' . esc_attr( $panel_id ) . '" class="ccd-nav-search__expand" aria-hidden="true">';
	$html .= '<label class="screen-reader-text" for="' . esc_attr( $input_id ) . '">Buscar no site</label>';
	$html .= '<input type="search" id="' . esc_attr( $input_id ) . '" class="ccd-nav-search__input ccd-search-form__input" name="s" value="' . esc_attr( $value ) . '" placeholder="Buscar…" autocomplete="off" enterkeyhint="search" tabindex="-1" />';
	$html .= '</div>';
	$html .= '<button type="button" class="ccd-nav-search__toggle" aria-label="Buscar" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '">';
	$html .= ccd_search_icon_svg();
	$html .= '<span class="screen-reader-text">Buscar</span>';
	$html .= '</button>';
	$html .= '</form></div>';

	return $html;
}

/**
 * Item <li> desktop da lupa (idempotente).
 *
 * @return string
 */
function ccd_search_desktop_li_html() {
	return '<li class="menu-item ccd-nav-search ccd-nav-search--desktop">'
		. ccd_search_inline_control_html( 'header' )
		. '</li>';
}

/**
 * Barra mobile da lupa (irmã do <ul>; idempotente).
 *
 * @return string
 */
function ccd_search_mobile_bar_html() {
	return '<div class="ccd-nav-search ccd-nav-search--mobile">'
		. ccd_search_inline_control_html( 'mobile' )
		. '</div>';
}

function ccd_search_nav_menu_items( $items, $args ) {
	if ( is_admin() || ! is_object( $args ) ) {
		return $items;
	}
	$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';
	$menu_id  = isset( $args->menu_id ) ? (string) $args->menu_id : '';
	if ( $location !== 'primary' || $menu_id === 'offcanvas_menu' ) {
		return $items;
	}
	if ( is_string( $items ) && str_contains( $items, 'ccd-nav-search--desktop' ) ) {
		return $items;
	}

	return $items . ccd_search_desktop_li_html();
}
add_filter( 'wp_nav_menu_items', 'ccd_search_nav_menu_items', 20, 2 );

/**
 * Lupa visível no mobile (irmã do menu; o <ul> some no breakpoint).
 *
 * @param string   $nav_menu HTML do menu.
 * @param stdClass $args     Args.
 * @return string
 */
function ccd_search_nav_menu_wrap( $nav_menu, $args ) {
	if ( is_admin() || ! is_object( $args ) ) {
		return $nav_menu;
	}
	$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';
	$menu_id  = isset( $args->menu_id ) ? (string) $args->menu_id : '';
	if ( $location !== 'primary' || $menu_id === 'offcanvas_menu' ) {
		return $nav_menu;
	}
	if ( ! is_string( $nav_menu ) || str_contains( $nav_menu, 'ccd-nav-search--mobile' ) ) {
		return $nav_menu;
	}
	return $nav_menu . ccd_search_mobile_bar_html();
}
add_filter( 'wp_nav_menu', 'ccd_search_nav_menu_wrap', 20, 2 );

/**
 * Fallback Mesmerize (CI sem menu primary): injeta <li> antes do </ul>.
 *
 * @param string $after HTML.
 * @return string
 */
function ccd_search_nomenu_after( $after ) {
	if ( is_admin() ) {
		return $after;
	}
	$after = is_string( $after ) ? $after : '';
	if ( str_contains( $after, 'ccd-nav-search--desktop' ) ) {
		return $after;
	}
	return ccd_search_desktop_li_html() . $after;
}
add_filter( 'mesmerize_nomenu_after', 'ccd_search_nomenu_after', 20 );

/**
 * Fallback wp_page_menu do primary: acrescenta barra mobile após o menu.
 *
 * @param string $menu HTML.
 * @param array  $args Args.
 * @return string
 */
function ccd_search_wp_page_menu( $menu, $args ) {
	if ( is_admin() || ! is_string( $menu ) ) {
		return $menu;
	}
	$menu_id = '';
	if ( is_array( $args ) && isset( $args['menu_id'] ) ) {
		$menu_id = (string) $args['menu_id'];
	}
	if ( $menu_id !== 'mainmenu_container' && ! str_contains( $menu, 'id="main_menu"' ) ) {
		return $menu;
	}
	if ( ! str_contains( $menu, 'ccd-nav-search--desktop' ) ) {
		$menu = preg_replace( '#</ul>#', ccd_search_desktop_li_html() . '</ul>', $menu, 1 );
	}
	if ( ! str_contains( $menu, 'ccd-nav-search--mobile' ) ) {
		$menu .= ccd_search_mobile_bar_html();
	}
	return $menu;
}
add_filter( 'wp_page_menu', 'ccd_search_wp_page_menu', 20, 2 );

/**
 * Busca no rodapé do offcanvas (mobile) — mesma lupa/expansão.
 *
 * @return void
 */
function ccd_search_offcanvas_footer() {
	echo '<div class="ccd-search-offcanvas ccd-nav-search ccd-nav-search--offcanvas">';
	echo ccd_search_inline_control_html( 'offcanvas' );
	echo '</div>';
}
add_action( 'mesmerize_offcanvas_primary_menu_footer', 'ccd_search_offcanvas_footer', 10 );

/**
 * Restringe a busca pública a post/page; termo vazio → zero resultados.
 *
 * @param WP_Query $query Query.
 * @return void
 */
function ccd_search_pre_get_posts( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}

	$query->set( 'post_type', CCD_SEARCH_POST_TYPES );
	$query->set( 'post_status', 'publish' );

	$term = $query->get( 's' );
	if ( ! is_string( $term ) || trim( $term ) === '' ) {
		$query->set( 'post__in', array( 0 ) );
		$query->set( 's', '' );
	}
}
add_action( 'pre_get_posts', 'ccd_search_pre_get_posts', 20 );

/**
 * Title da busca (termo escapado pelo WP nas APIs de título).
 *
 * @param string $title Title.
 * @return string
 */
function ccd_search_document_title( $title ) {
	if ( ! is_search() ) {
		return $title;
	}
	$term = get_search_query( false );
	if ( ! is_string( $term ) ) {
		$term = '';
	}
	$term = trim( $term );
	if ( $term === '' ) {
		return 'Busca | Convivendo com Diabetes';
	}
	return sprintf( 'Resultados da busca por “%s” | Convivendo com Diabetes', $term );
}
add_filter( 'pre_get_document_title', 'ccd_search_document_title', 20 );
add_filter(
	'wpseo_title',
	static function ( $title ) {
		return is_search() ? ccd_search_document_title( $title ) : $title;
	},
	30
);

/**
 * Título do hero na busca (Mesmerize).
 *
 * @param string $title Title.
 * @return string
 */
function ccd_search_hero_title( $title ) {
	if ( ! is_search() ) {
		return $title;
	}
	$term = get_search_query( false );
	if ( ! is_string( $term ) ) {
		$term = '';
	}
	$term = trim( $term );
	if ( $term === '' ) {
		return 'Busca';
	}
	// Mesmerize imprime o título do hero sem esc_html — escapar aqui.
	return sprintf( 'Resultados da busca por “%s”', esc_html( $term ) );
}
add_filter( 'mesmerize_header_title', 'ccd_search_hero_title', 20 );

/**
 * Garante noindex,follow nas buscas (sem gravar meta em posts).
 *
 * @param string $robots Robots directive.
 * @return string
 */
function ccd_search_robots( $robots ) {
	if ( ! is_search() ) {
		return $robots;
	}
	return 'noindex, follow';
}
add_filter( 'wp_robots', static function ( $robots ) {
	if ( ! is_search() || ! is_array( $robots ) ) {
		return $robots;
	}
	$robots['noindex'] = true;
	$robots['follow']  = true;
	unset( $robots['index'] );
	return $robots;
}, 20 );
add_filter( 'wpseo_robots', 'ccd_search_robots', 30 );

/**
 * Sugestões genéricas no estado vazio (não editorial — termos de navegação).
 *
 * @return string
 */
function ccd_search_empty_suggestions_html() {
	$blog_url = get_permalink( (int) get_option( 'page_for_posts' ) );
	if ( ! is_string( $blog_url ) || $blog_url === '' ) {
		$blog_url = home_url( '/' );
	}
	$links = array(
		array(
			'label' => 'Diabetes tipo 2',
			'url'   => home_url( '/?s=' . rawurlencode( 'diabetes tipo 2' ) ),
		),
		array(
			'label' => 'Alimentação',
			'url'   => home_url( '/?s=' . rawurlencode( 'alimentação' ) ),
		),
		array(
			'label' => 'Receitas',
			'url'   => home_url( '/?s=' . rawurlencode( 'receitas' ) ),
		),
		array(
			'label' => 'Ver o blog',
			'url'   => $blog_url,
		),
	);

	$html = '<ul class="ccd-search-results__suggestions">';
	foreach ( $links as $link ) {
		$html .= sprintf(
			'<li><a href="%s">%s</a></li>',
			esc_url( $link['url'] ),
			esc_html( $link['label'] )
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * @return void
 */
function ccd_search_empty_suggestions() {
	echo ccd_search_empty_suggestions_html();
}

/**
 * Contagem + estado vazio / formulário nos resultados (string; seguro em OB).
 * Injetado antes de #page-content (fora da onda) via ccd-breadcrumb buffer.
 *
 * @return string
 */
function ccd_search_results_chrome_html() {
	if ( ! is_search() ) {
		return '';
	}
	if ( ! empty( $GLOBALS['ccd_search_chrome_printed'] ) ) {
		return '';
	}
	$GLOBALS['ccd_search_chrome_printed'] = true;

	global $wp_query;
	$term = get_search_query( false );
	if ( ! is_string( $term ) ) {
		$term = '';
	}
	$term_display = esc_html( $term );
	$found        = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;

	$html = '<div class="ccd-search-results">';

	if ( trim( $term ) === '' ) {
		$html .= '<p class="ccd-search-results__lead">Digite um termo para buscar no site.</p>';
		$html .= ccd_search_form_html( 'empty' );
		$html .= '<p class="ccd-search-results__hint">Sugestões:</p>';
		$html .= ccd_search_empty_suggestions_html();
		$html .= '</div>';
		return $html;
	}

	if ( $found > 0 ) {
		$count_label = ( 1 === $found )
			? sprintf( '1 resultado para “%s”.', $term )
			: sprintf( '%s resultados para “%s”.', number_format_i18n( $found ), $term );
		$html .= '<p class="ccd-search-results__count">' . esc_html( $count_label ) . '</p>';
	} else {
		$html .= '<div class="ccd-search-empty">';
		$html .= '<p class="ccd-search-results__empty">Nenhum resultado para “' . $term_display . '”.</p>';
		$html .= '<p class="ccd-search-results__hint">Tente outras palavras ou escolha uma sugestão:</p>';
		$html .= ccd_search_form_html( 'empty' );
		$html .= ccd_search_empty_suggestions_html();
		$html .= '</div>';
	}

	$html .= '</div>';
	return $html;
}

/**
 * @return void
 */
function ccd_search_results_chrome() {
	echo ccd_search_results_chrome_html();
}

/**
 * Suprime o formulário legado do tema na página de busca (evita 2º campo no rodapé do loop).
 *
 * @param string $form Form HTML.
 * @return string
 */
function ccd_search_suppress_theme_form( $form ) {
	if ( is_search() ) {
		return '';
	}
	return $form;
}
add_filter( 'get_search_form', 'ccd_search_suppress_theme_form', 99 );

/**
 * Remove o bloco legado “Nothing Found” + formulário do tema no HTML final da busca.
 * Nunca esvazia a resposta: falha de PCRE devolve o HTML original.
 *
 * @param string $html HTML.
 * @return string
 */
function ccd_search_strip_theme_none_html( $html ) {
	if ( ! is_search() || ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	$out = $html;
	// content-none do Mesmerize: post-content-single com page-title “Nothing Found”.
	if ( stripos( $out, 'Nothing Found' ) !== false ) {
		$stripped_none = preg_replace(
			'#<div id="post-\d+"[^>]*>\s*<div class="post-content-single">\s*<h3 class="page-title">[^<]*Nothing Found[^<]*</h3>[\s\S]*?</div>\s*</div>#i',
			'',
			$out,
			1
		);
		if ( is_string( $stripped_none ) && $stripped_none !== '' ) {
			$out = $stripped_none;
		}
	}
	// Forms legado do tema (não remove .ccd-search-form).
	$stripped_forms = preg_replace_callback(
		'#<form\b[^>]*>[\s\S]*?</form>#i',
		static function ( $m ) {
			$tag = $m[0];
			if ( stripos( $tag, 'ccd-search-form' ) !== false ) {
				return $tag;
			}
			if ( ! preg_match( '/\bsearch-form\b/i', $tag ) && ! preg_match( '/name=["\']s["\']/', $tag ) ) {
				return $tag;
			}
			return '';
		},
		$out
	);
	if ( is_string( $stripped_forms ) && $stripped_forms !== '' ) {
		$out = $stripped_forms;
	}
	return $out;
}
add_filter( 'ccd_breadcrumb_response_html', 'ccd_search_strip_theme_none_html', 20 );

/**
 * Marca resultados que são páginas institucionais.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function ccd_search_post_class( $classes ) {
	if ( ! is_search() || get_post_type() !== 'page' ) {
		return $classes;
	}
	$classes[] = 'ccd-search-result--page';
	return $classes;
}
add_filter( 'post_class', 'ccd_search_post_class' );

/**
 * Markup do link “Leia mais” com nome acessível (destino).
 *
 * @param string $url   Permalink.
 * @param string $title Título do post/página.
 * @return string
 */
function ccd_search_read_more_link( $url, $title = '' ) {
	$url = is_string( $url ) ? $url : '';
	if ( $url === '' ) {
		return '';
	}
	$title = is_string( $title ) ? trim( wp_strip_all_tags( $title ) ) : '';
	$label = $title !== '' ? 'Leia mais: ' . $title : 'Leia mais';
	return '<a class="read-more ccd-read-more" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">Leia mais</a>';
}

/**
 * Garante “Leia mais” em pt-BR nos excerpts da busca/listagens.
 *
 * @param string $more More link.
 * @return string
 */
function ccd_search_excerpt_more( $more ) {
	$url = get_permalink();
	if ( ! is_string( $url ) || $url === '' ) {
		return $more;
	}
	return '&hellip; ' . ccd_search_read_more_link( $url, get_the_title() );
}
add_filter( 'excerpt_more', 'ccd_search_excerpt_more', 30 );

/**
 * Sempre anexa “Leia mais” em listagens (excerpt manual curto não chama excerpt_more).
 *
 * @param string $excerpt Excerpt HTML.
 * @return string
 */
function ccd_search_ensure_excerpt_read_more( $excerpt ) {
	if ( is_admin() || is_singular() || ! is_string( $excerpt ) ) {
		return $excerpt;
	}
	if ( ! ( is_home() || is_front_page() || is_archive() || is_search() || is_category() || is_tag() || is_author() ) ) {
		return $excerpt;
	}
	if ( preg_match( '/class=["\'][^"\']*\bread-more\b/i', $excerpt ) ) {
		return $excerpt;
	}
	$url  = get_permalink();
	$link = ccd_search_read_more_link( is_string( $url ) ? $url : '', get_the_title() );
	if ( $link === '' ) {
		return $excerpt;
	}
	$trimmed = rtrim( $excerpt );
	$sep     = $trimmed === '' ? '' : ( preg_match( '/(&hellip;|…|\.\.\.)\s*$/u', $trimmed ) ? ' ' : ' &hellip; ' );
	return $trimmed . $sep . $link;
}
add_filter( 'get_the_excerpt', 'ccd_search_ensure_excerpt_read_more', 40 );

/**
 * Separa texto e “Leia mais” para line-clamp não esconder o link.
 *
 * @param string $excerpt Excerpt HTML já filtrado.
 * @return string
 */
function ccd_search_wrap_excerpt_read_more( $excerpt ) {
	if ( is_admin() || is_singular() || ! is_string( $excerpt ) || $excerpt === '' ) {
		return $excerpt;
	}
	if ( ! ( is_home() || is_front_page() || is_archive() || is_search() || is_category() || is_tag() || is_author() ) ) {
		return $excerpt;
	}
	// wpautop envolve o excerpt em <p>...</p>: aceitar o wrapper opcional (senão o wrap nunca casa).
	if ( ! preg_match( '/^(\s*<p\b[^>]*>)?(.*?)(<a\b[^>]*\b(?:read-more|ccd-read-more)\b[^>]*>.*?<\/a>)\s*(<\/p>)?\s*$/is', $excerpt, $m ) ) {
		return $excerpt;
	}
	$open  = isset( $m[1] ) ? $m[1] : '';
	$text  = rtrim( $m[2] );
	$link  = $m[3];
	$close = isset( $m[4] ) ? $m[4] : '';
	if ( $text === '' ) {
		return $open . $link . $close;
	}
	return $open . '<span class="ccd-excerpt-text">' . $text . '</span> ' . $link . $close;
}
add_filter( 'the_excerpt', 'ccd_search_wrap_excerpt_read_more', 50 );

/**
 * Paginação de busca: rótulo acessível em português.
 *
 * @param array<string,mixed> $args Args.
 * @return array<string,mixed>
 */
function ccd_search_pagination_args( $args ) {
	if ( ! is_search() || ! is_array( $args ) ) {
		return $args;
	}
	$args['before_page_number'] = '<span class="screen-reader-text">Página </span>';
	return $args;
}
add_filter( 'the_posts_pagination_args', 'ccd_search_pagination_args', 20 );

/**
 * CSS + JS leve (toggle do painel no header).
 *
 * @return void
 */
function ccd_search_assets() {
	if ( is_admin() ) {
		return;
	}

	$css = <<<'CSS'
/* Lupa no fluxo do menu: empurra itens à esquerda; sem overlay/absolute. */
.ccd-nav-search,
#main_menu > li.ccd-nav-search,
ul.main-menu > li.ccd-nav-search {
	display: flex;
	align-items: center;
	position: static;
	list-style: none;
	flex: 0 0 auto;
	padding: 0 !important;
	margin: 0;
}
/*
 * Fallback < 1167px (container 90vw − logo 240 − menu+lupa 624,2 − margem 5,6 < campo mínimo 180):
 * busca aberta vai para a 2ª linha (ou, abaixo de 961px, onde o menu fechado já quebra, para a linha
 * seguinte), no fluxo, alinhada à direita. Fechar restaura exatamente o estado anterior.
 * Contrato documentado em docs/sprint-1/busca-fallback.md.
 */
@media (max-width: 960px) and (min-width: 768px) {
	/* Menu fechado já quebra em 2 linhas (largura do menu 624,2px > coluna): só a busca aberta ganha linha própria. */
	#main_menu > li.ccd-nav-search.is-open,
	ul.main-menu > li.ccd-nav-search.is-open {
		flex: 0 0 100%;
		justify-content: flex-end;
	}
}
@media (max-width: 1166.98px) and (min-width: 961px) {
	/* Linha 1 não se move: o espaço da lupa fica reservado (45,2px = 2 × .85rem + ícone 18px). */
	#main_menu:has(> li.ccd-nav-search.is-open),
	ul.main-menu:has(> li.ccd-nav-search.is-open) {
		justify-content: flex-end;
		padding-right: calc(1.7rem + 18px);
	}
	#main_menu > li.ccd-nav-search.is-open,
	ul.main-menu > li.ccd-nav-search.is-open {
		flex: 0 0 100%;
		justify-content: flex-end;
		margin-right: calc(-1.7rem - 18px);
	}
}
@media (max-width: 1166.98px) and (min-width: 768px) {
	.ccd-nav-search.is-open .ccd-nav-search__shell,
	.ccd-nav-search.is-open .ccd-nav-search__form {
		justify-content: flex-end;
	}
	.ccd-nav-search.is-open .ccd-nav-search__expand {
		width: 17.5rem;
		max-width: calc(100% - 3.5rem);
	}
}
.ccd-nav-search__shell,
.ccd-nav-search__form {
	display: flex;
	align-items: center;
	flex-direction: row;
	align-items: flex-start;
	position: static;
	margin: 0;
	gap: 0;
}
.ccd-nav-search__toggle {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	box-sizing: border-box;
	min-width: 40px;
	width: auto;
	height: auto;
	/* Mesma caixa do <a> do menu: o sublinhado acompanha a borda usada, sem somar 3px fixos. */
	padding: 0.85rem;
	margin: 0;
	border: 0;
	border-bottom: 3px solid transparent;
	border-radius: 0;
	background: transparent;
	color: #243944;
	font-size: 0.9375rem;
	font-weight: 600;
	letter-spacing: 0.02em;
	line-height: 1.4;
	cursor: pointer;
	appearance: none;
	-webkit-appearance: none;
	flex: 0 0 auto;
}
/* O <a> ganha altura pela linha do texto; o botão só tem o ícone. O strut repete essa linha. */
.ccd-nav-search__toggle::before {
	content: "";
	width: 0;
	height: 1.4em;
	flex: 0 0 auto;
}
/* Sublinhado: só hover / foco visível / busca aberta (mesma cor e espessura dos itens). */
.ccd-nav-search__toggle:hover,
.ccd-nav-search__toggle:focus-visible,
.ccd-nav-search.is-open .ccd-nav-search__toggle {
	color: #0277bd; /* ícone (não-texto) precisa 3:1: #03a9f4 dava 2,63:1 sobre branco */
	border-bottom-color: #0277bd; /* sublinhado = mesma cor do item ativo do menu */
}
.ccd-nav-search__toggle:focus-visible {
	outline: 3px solid #0288d1;
	outline-offset: 2px;
}
.ccd-nav-search__icon {
	display: block;
	flex: 0 0 auto;
}
/* Campo no fluxo: largura 0 fechado → 180–280px aberto (limitado pelo espaço do container). */
.ccd-nav-search__expand {
	position: static;
	display: flex;
	align-items: center;
	box-sizing: border-box;
	flex: 0 1 auto;
	width: 0;
	min-width: 0;
	max-width: 0;
	height: 2.5rem;
	margin: 0;
	padding: 0;
	overflow: hidden;
	opacity: 0;
	pointer-events: none;
	background: #ffffff;
	border: 0 solid transparent;
	border-radius: 0.35rem;
	box-shadow: none;
	transition: width 0.2s ease, max-width 0.2s ease, margin 0.2s ease, opacity 0.16s ease;
}
.ccd-nav-search.is-open .ccd-nav-search__expand {
	/* container = min(1232px, 90vw); sobra = container − logo(240) − menu(579) − lupa(45) − folga. */
	width: clamp(11.25rem, calc(min(1232px, 90vw) - 872px), 17.5rem);
	max-width: 17.5rem;
	min-width: 11.25rem;
	margin: 0.256rem 0.35rem 0 0;
	padding: 0 0.55rem;
	opacity: 1;
	pointer-events: auto;
	border: 1px solid rgba(36, 57, 68, 0.45);
}
/* Foco: uma única borda (2px) no contêiner; o input não desenha anel próprio. */
.ccd-nav-search.is-open .ccd-nav-search__expand:focus-within {
	border-color: #01579b;
	box-shadow: inset 0 0 0 1px #01579b;
}
.ccd-nav-search__expand .ccd-nav-search__input,
.ccd-nav-search__expand .ccd-nav-search__input:focus,
.ccd-nav-search__expand .ccd-nav-search__input:focus-visible {
	flex: 1 1 auto;
	min-width: 0;
	width: 100%;
	min-height: 2rem;
	height: 2rem;
	margin: 0;
	padding: 0.2rem 0.15rem;
	border: 0 !important;
	border-radius: 0;
	background: transparent;
	box-shadow: none !important;
	outline: none !important;
	color: #243944;
	font-size: 0.9375rem;
	font-weight: 600;
	line-height: 1.2;
}
@media (prefers-reduced-motion: reduce) {
	.ccd-nav-search__expand {
		transition: none !important;
	}
}
/* Formulários de resultados / empty (página de busca). */
.ccd-search-form__label {
	display: block;
	margin: 0 0 0.4rem;
	color: #243944;
	font-size: 0.95rem;
	font-weight: 700;
}
.ccd-search-form__row {
	display: flex;
	gap: 0.5rem;
	align-items: stretch;
}
.ccd-search-form--results .ccd-search-form__input,
.ccd-search-form--empty .ccd-search-form__input {
	flex: 1 1 auto;
	min-width: 0;
	min-height: 44px;
	padding: 0.55rem 0.85rem;
	border: 1.5px solid rgba(3, 169, 244, 0.35);
	border-radius: 999px;
	background: #fff;
	color: #243944;
	font-size: 1rem;
}
.ccd-search-form--results .ccd-search-form__input:focus-visible,
.ccd-search-form--empty .ccd-search-form__input:focus-visible {
	outline: 3px solid #0288d1;
	outline-offset: 2px;
}
.ccd-search-form__submit {
	flex: 0 0 auto;
	min-width: 44px;
	min-height: 44px;
	padding: 0.55rem 1.1rem;
	border: 0;
	border-radius: 999px;
	/* Texto branco 14px/700: AA exige 4,5:1 (#03a9f4 dava 2,8:1). */
	background: #0277bd;
	color: #ffffff;
	font-weight: 700;
	cursor: pointer;
}
.ccd-search-form__submit:hover,
.ccd-search-form__submit:focus-visible {
	background: #01579b;
}
.ccd-search-form__submit:focus-visible {
	outline: 3px solid #01579b;
	outline-offset: 2px;
}
.ccd-search-offcanvas,
.ccd-nav-search--offcanvas {
	margin: 1rem 1rem 1.25rem;
	padding-top: 0.75rem;
	border-top: 1px solid rgba(255, 255, 255, 0.18);
}
/* Offcanvas: campo à esquerda, lupa à direita, mesma linha; aberto ocupa a largura útil. */
.ccd-nav-search--offcanvas .ccd-nav-search__shell,
.ccd-nav-search--offcanvas .ccd-nav-search__form {
	width: 100%;
	justify-content: flex-end;
}
.ccd-nav-search--offcanvas .ccd-nav-search__form {
	flex-direction: row;
}
.ccd-nav-search--offcanvas .ccd-nav-search__toggle {
	color: #ffffff;
	order: 2;
}
.ccd-nav-search--offcanvas .ccd-nav-search__toggle:hover,
.ccd-nav-search--offcanvas .ccd-nav-search__toggle:focus-visible,
.ccd-nav-search--offcanvas.is-open .ccd-nav-search__toggle {
	color: #03a9f4;
	border-bottom-color: #03a9f4;
}
.ccd-nav-search--offcanvas .ccd-nav-search__expand {
	order: 1;
}
.ccd-nav-search--offcanvas.is-open .ccd-nav-search__expand {
	flex: 1 1 auto;
	width: auto;
	max-width: none;
	min-width: 0;
}
.ccd-nav-search--offcanvas .ccd-nav-search__input {
	color: #243944;
}
.ccd-page-chrome .ccd-search-results {
	max-width: none;
	margin: 0 0 1rem;
	padding: 0;
	color: #243944;
}
.ccd-search-results__count,
.ccd-search-results__lead,
.ccd-search-results__empty,
.ccd-search-results__hint {
	margin: 0.35rem 0 0.75rem;
	font-size: 1.05rem;
	line-height: 1.45;
}
.ccd-search-results .ccd-search-form {
	max-width: 36rem;
	margin: 0.75rem 0 1rem;
}
.ccd-search-results__suggestions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem 0.65rem;
	margin: 0 0 1.25rem;
	padding: 0;
	list-style: none;
}
.ccd-search-results__suggestions a {
	display: inline-flex;
	align-items: center;
	min-height: 40px;
	padding: 0.35rem 0.85rem;
	border-radius: 999px;
	border: 1px solid rgba(2, 119, 189, 0.35);
	background: #fff;
	color: #01579b;
	font-weight: 600;
	text-decoration: none;
}
.ccd-search-results__suggestions a:hover,
.ccd-search-results__suggestions a:focus-visible {
	background: #e3f2fd;
	color: #013a63;
}
.ccd-search-results__suggestions a:focus-visible {
	outline: 3px solid #0288d1;
	outline-offset: 2px;
}
/* Cards de resultado: imagem + meta + Leia mais sempre. */
.search .blog-post.card .post-content {
	display: flex;
	flex-direction: column;
	height: 100%;
}
.search .blog-post.card .post-excerpt .read-more {
	display: inline-flex !important;
	margin-top: 0.5rem;
	font-weight: 700 !important;
}
.search .ccd-search-result--page .post-title a::after {
	content: "Página";
	display: inline-block;
	margin-left: 0.5rem;
	padding: 0.15rem 0.5rem;
	border-radius: 999px;
	background: #e3f2fd;
	color: #01579b;
	font-size: 0.75rem;
	font-weight: 700;
	vertical-align: middle;
	text-decoration: none;
}
.search .mesmerize-post-list-item-thumb-placeholder,
.search .post-thumb-container svg.mesmerize-post-list-item-thumb-placeholder {
	background: #e8f4fb;
}
/* Esconde residual do content-none legado (inglês + 2º form). */
body.search-no-results .post-content-single > h3.page-title,
body.search-no-results .search-form:not(.ccd-search-form),
body.search .content-none,
body.search-no-results #page-content .post-content-single {
	display: none !important;
}
.ccd-nav-search--mobile {
	display: none;
	align-items: center;
	margin-left: 0.25rem;
	max-width: 100%;
}
@media (max-width: 767px) {
	#main_menu > .ccd-nav-search--desktop {
		display: none !important;
	}
	.ccd-nav-search--mobile {
		display: flex !important;
		flex: 0 1 auto;
		min-width: 0;
		justify-content: flex-end;
	}
	.main_menu_col {
		display: flex !important;
		align-items: center;
		justify-content: flex-end;
		gap: 0.15rem;
		min-width: 0;
	}
	.ccd-nav-search--mobile .ccd-nav-search__shell,
	.ccd-nav-search--mobile .ccd-nav-search__form {
		width: auto;
		max-width: 100%;
		min-width: 0;
		justify-content: flex-end;
	}
	/*
	 * Aberto: o campo ganha uma linha própria na largura útil, no fluxo
	 * (logo e hamburger ficam na 1ª linha; o conteúdo da página desce).
	 */
	.navigation-wrapper > .row:has(.ccd-nav-search--mobile.is-open) {
		flex-wrap: wrap;
	}
	.main_menu_col:has(.ccd-nav-search--mobile.is-open) {
		display: contents !important;
	}
	.main_menu_col:has(.ccd-nav-search--mobile.is-open) > a {
		margin-left: auto;
		order: 2;
	}
	.ccd-nav-search--mobile.is-open {
		order: 3;
		flex: 1 0 100%;
		width: 100%;
		box-sizing: border-box;
		padding: 0 15px 0.5rem !important;
		margin-left: 0;
	}
	.ccd-nav-search--mobile.is-open .ccd-nav-search__shell,
	.ccd-nav-search--mobile.is-open .ccd-nav-search__form {
		width: 100%;
	}
	.ccd-nav-search--mobile.is-open .ccd-nav-search__expand {
		flex: 1 1 auto;
		width: auto;
		max-width: none;
		min-width: 0;
	}
}
@media (min-width: 768px) {
	.ccd-search-offcanvas,
	.ccd-nav-search--offcanvas,
	.ccd-nav-search--mobile {
		display: none !important;
	}
}
CSS;

	wp_register_style( 'ccd-search', false, array(), '1.5.0' );
	wp_enqueue_style( 'ccd-search' );
	wp_add_inline_style( 'ccd-search', $css );

	$js = <<<'JS'
(function () {
	function rootOf(el) {
		return el.closest('.ccd-nav-search, .ccd-nav-search--offcanvas, .ccd-search-offcanvas') || el.closest('li.ccd-nav-search');
	}
	function closeSearch(btn) {
		var panelId = btn.getAttribute('aria-controls');
		var panel = panelId ? document.getElementById(panelId) : null;
		var root = rootOf(btn);
		btn.setAttribute('aria-expanded', 'false');
		btn.setAttribute('type', 'button');
		if (root) root.classList.remove('is-open');
		if (panel) {
			panel.setAttribute('aria-hidden', 'true');
			var input = panel.querySelector('input[type="search"]');
			if (input) input.setAttribute('tabindex', '-1');
		}
	}
	function openSearch(btn) {
		var panelId = btn.getAttribute('aria-controls');
		var panel = panelId ? document.getElementById(panelId) : null;
		var root = rootOf(btn);
		btn.setAttribute('aria-expanded', 'true');
		btn.setAttribute('type', 'submit');
		if (panel) {
			panel.setAttribute('aria-hidden', 'false');
			var inputPrep = panel.querySelector('input[type="search"]');
			if (inputPrep) inputPrep.removeAttribute('tabindex');
			void panel.offsetWidth;
		}
		if (root) root.classList.add('is-open');
		var input = panel ? panel.querySelector('input[type="search"]') : null;
		if (input) {
			window.setTimeout(function () { input.focus(); }, 30);
		}
	}
	document.addEventListener(
		'click',
		function (e) {
			var toggle = e.target && e.target.closest ? e.target.closest('.ccd-nav-search__toggle') : null;
			if (toggle) {
				var open = toggle.getAttribute('aria-expanded') === 'true';
				if (open) {
					/* type=submit: deixa o form enviar; nao fecha aqui. */
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				openSearch(toggle);
				return;
			}
			document.querySelectorAll('.ccd-nav-search__toggle[aria-expanded="true"]').forEach(function (btn) {
				var panel = document.getElementById(btn.getAttribute('aria-controls'));
				var root = rootOf(btn);
				if (panel && panel.contains(e.target)) return;
				if (root && root.contains(e.target)) return;
				closeSearch(btn);
			});
		},
		false
	);
	/* capture: impedir que Esc limpe <input type=search> antes de fechar. */
	document.addEventListener(
		'keydown',
		function (e) {
			if (e.key !== 'Escape') return;
			var openBtns = document.querySelectorAll('.ccd-nav-search__toggle[aria-expanded="true"]');
			if (!openBtns.length) return;
			e.preventDefault();
			e.stopPropagation();
			openBtns.forEach(function (btn) {
				closeSearch(btn);
				btn.focus();
			});
		},
		true
	);
})();
JS;
	wp_register_script( 'ccd-search', false, array(), '1.5.0', true );
	wp_enqueue_script( 'ccd-search' );
	wp_add_inline_script( 'ccd-search', $js );
}
add_action( 'wp_enqueue_scripts', 'ccd_search_assets', 25 );
