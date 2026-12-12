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
	$ver = '1.0.0';
	if ( get_option( 'ccd_search_cache_bust' ) === $ver ) {
		return;
	}
	ccd_page_cache_purge_all();
	update_option( 'ccd_search_cache_bust', $ver, false );
}
add_action( 'init', 'ccd_search_cache_bust', 1 );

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

	ob_start();
	?>
	<form class="ccd-search-form ccd-search-form--<?php echo esc_attr( $variant ); ?>" role="search" method="get" action="<?php echo $action; ?>">
		<label class="ccd-search-form__label" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $label ); ?></label>
		<div class="ccd-search-form__row">
			<input
				type="search"
				id="<?php echo esc_attr( $input_id ); ?>"
				class="ccd-search-form__input"
				name="s"
				value="<?php echo esc_attr( $value ); ?>"
				placeholder="Buscar…"
				autocomplete="off"
				enterkeyhint="search"
			/>
			<button type="submit" class="ccd-search-form__submit">
				<span class="ccd-search-form__submit-text"><?php echo esc_html( $btn ); ?></span>
			</button>
		</div>
	</form>
	<?php
	return (string) ob_get_clean();
}

/**
 * Item de menu / toggle + formulário no header desktop.
 *
 * @param string $items Menu HTML.
 * @param object $args  wp_nav_menu args.
 * @return string
 */
function ccd_search_nav_menu_items( $items, $args ) {
	if ( is_admin() || ! is_object( $args ) ) {
		return $items;
	}
	$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';
	$menu_id  = isset( $args->menu_id ) ? (string) $args->menu_id : '';
	if ( $location !== 'primary' || $menu_id === 'offcanvas_menu' ) {
		return $items;
	}

	$toggle_id = 'ccd-search-header-panel';
	$input_id  = 'ccd-search-header-field';
	$action    = esc_url( home_url( '/' ) );
	$value     = get_search_query( false );
	if ( ! is_string( $value ) ) {
		$value = '';
	}

	$item  = '<li class="menu-item ccd-nav-search">';
	$item .= '<button type="button" class="ccd-nav-search__toggle" aria-expanded="false" aria-controls="' . esc_attr( $toggle_id ) . '">';
	$item .= '<span class="ccd-nav-search__toggle-label">Buscar</span>';
	$item .= '</button>';
	$item .= '<div id="' . esc_attr( $toggle_id ) . '" class="ccd-nav-search__panel" hidden>';
	$item .= '<form class="ccd-search-form ccd-search-form--header" role="search" method="get" action="' . $action . '">';
	$item .= '<label class="ccd-search-form__label" for="' . esc_attr( $input_id ) . '">Buscar no site</label>';
	$item .= '<div class="ccd-search-form__row">';
	$item .= '<input type="search" id="' . esc_attr( $input_id ) . '" class="ccd-search-form__input" name="s" value="' . esc_attr( $value ) . '" placeholder="Buscar…" autocomplete="off" enterkeyhint="search" />';
	$item .= '<button type="submit" class="ccd-search-form__submit"><span class="ccd-search-form__submit-text">Buscar</span></button>';
	$item .= '</div></form></div></li>';

	return $items . $item;
}
add_filter( 'wp_nav_menu_items', 'ccd_search_nav_menu_items', 20, 2 );

/**
 * Busca no rodapé do offcanvas (mobile).
 *
 * @return void
 */
function ccd_search_offcanvas_footer() {
	echo '<div class="ccd-search-offcanvas">';
	echo ccd_search_form_html( 'offcanvas' );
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
 * Contagem + estado vazio / formulário nos resultados.
 *
 * @return void
 */
function ccd_search_results_chrome() {
	if ( ! is_search() || ! is_main_query() ) {
		return;
	}

	global $wp_query;
	$term = get_search_query( false );
	if ( ! is_string( $term ) ) {
		$term = '';
	}
	$term_display = esc_html( $term );
	$found        = (int) $wp_query->found_posts;

	echo '<div class="ccd-search-results">';

	if ( trim( $term ) === '' ) {
		echo '<p class="ccd-search-results__lead">Digite um termo para buscar no site.</p>';
		echo ccd_search_form_html( 'empty' );
		echo '</div>';
		return;
	}

	if ( $found > 0 ) {
		$count_label = ( 1 === $found )
			? sprintf( '1 resultado para “%s”.', $term )
			: sprintf( '%s resultados para “%s”.', number_format_i18n( $found ), $term );
		echo '<p class="ccd-search-results__count">' . esc_html( $count_label ) . '</p>';
	} else {
		echo '<p class="ccd-search-results__empty">Nenhum resultado para “' . $term_display . '”.</p>';
		echo '<p class="ccd-search-results__hint">Tente outras palavras ou navegue pelo blog.</p>';
		echo ccd_search_form_html( 'empty' );
	}

	echo '</div>';
}
add_action( 'mesmerize_after_inner_page_header_content', 'ccd_search_results_chrome', 12 );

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
.ccd-nav-search {
	display: flex;
	align-items: center;
	position: relative;
	list-style: none;
}
.ccd-nav-search__toggle {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	min-width: 44px;
	min-height: 44px;
	padding: 0.4rem 0.75rem;
	border: 1px solid rgba(2, 119, 189, 0.35);
	border-radius: 999px;
	background: #ffffff;
	color: #01579b;
	font-weight: 700;
	font-size: 0.95rem;
	cursor: pointer;
}
.ccd-nav-search__toggle:hover,
.ccd-nav-search__toggle:focus-visible {
	background: #e3f2fd;
	color: #013a63;
}
.ccd-nav-search__toggle:focus-visible {
	outline: 3px solid #0288d1;
	outline-offset: 2px;
}
.ccd-nav-search__panel {
	position: absolute;
	top: calc(100% + 0.35rem);
	right: 0;
	z-index: 40;
	width: min(22rem, calc(100vw - 2rem));
	padding: 0.85rem;
	border: 1px solid #cfd8dc;
	border-radius: 12px;
	background: #ffffff;
	box-shadow: 0 12px 28px rgba(15, 36, 51, 0.16);
}
.ccd-nav-search__panel[hidden] {
	display: none !important;
}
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
.ccd-search-form__input {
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
.ccd-search-form__input:focus-visible {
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
	background: #03a9f4;
	color: #ffffff;
	font-weight: 700;
	cursor: pointer;
}
.ccd-search-form__submit:hover,
.ccd-search-form__submit:focus-visible {
	background: #0288d1;
}
.ccd-search-form__submit:focus-visible {
	outline: 3px solid #01579b;
	outline-offset: 2px;
}
.ccd-search-offcanvas {
	margin: 1rem 1rem 1.25rem;
	padding-top: 0.75rem;
	border-top: 1px solid rgba(255, 255, 255, 0.18);
}
.ccd-search-offcanvas .ccd-search-form__label,
.ccd-search-offcanvas .ccd-search-form__input {
	color: inherit;
}
.ccd-search-results {
	max-width: 1100px;
	margin: 0 auto 1rem;
	padding: 0 1.25rem;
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
@media (max-width: 767px) {
	/* No mobile o offcanvas carrega a busca; esconde o item desktop do menu. */
	#main_menu > .ccd-nav-search {
		display: none;
	}
}
@media (min-width: 768px) {
	.ccd-search-offcanvas {
		display: none;
	}
}
CSS;

	wp_register_style( 'ccd-search', false, array(), '1.0.0' );
	wp_enqueue_style( 'ccd-search' );
	wp_add_inline_style( 'ccd-search', $css );

	$js = <<<'JS'
(function () {
	function closePanel(btn, panel) {
		btn.setAttribute('aria-expanded', 'false');
		panel.hidden = true;
	}
	function openPanel(btn, panel) {
		btn.setAttribute('aria-expanded', 'true');
		panel.hidden = false;
		var input = panel.querySelector('input[type="search"]');
		if (input) input.focus();
	}
	document.addEventListener('click', function (e) {
		var toggle = e.target && e.target.closest ? e.target.closest('.ccd-nav-search__toggle') : null;
		if (toggle) {
			var panelId = toggle.getAttribute('aria-controls');
			var panel = panelId ? document.getElementById(panelId) : null;
			if (!panel) return;
			var open = toggle.getAttribute('aria-expanded') === 'true';
			if (open) closePanel(toggle, panel); else openPanel(toggle, panel);
			return;
		}
		document.querySelectorAll('.ccd-nav-search__toggle[aria-expanded="true"]').forEach(function (btn) {
			var panel = document.getElementById(btn.getAttribute('aria-controls'));
			if (!panel) return;
			if (panel.contains(e.target)) return;
			closePanel(btn, panel);
		});
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		document.querySelectorAll('.ccd-nav-search__toggle[aria-expanded="true"]').forEach(function (btn) {
			var panel = document.getElementById(btn.getAttribute('aria-controls'));
			if (!panel) return;
			closePanel(btn, panel);
			btn.focus();
		});
	});
})();
JS;
	wp_register_script( 'ccd-search', false, array(), '1.0.0', true );
	wp_enqueue_script( 'ccd-search' );
	wp_add_inline_script( 'ccd-search', $js );
}
add_action( 'wp_enqueue_scripts', 'ccd_search_assets', 25 );
