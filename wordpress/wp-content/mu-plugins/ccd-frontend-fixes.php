<?php
/**
 * Plugin Name: CCD Frontend Fixes
 * Description: Runtime fixes synced from production (header offcanvas + Simple CSS content).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lazy-load padrao do WP; eager so no LCP (logo / fetchpriority=high).
 * Evita peso abaixo da dobra sem reativar o Intervention do Edge em massa.
 */
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment, $size ) {
		if ( ! is_array( $attr ) ) {
			return $attr;
		}
		$is_logo = ! empty( $attr['class'] ) && stripos( (string) $attr['class'], 'custom-logo' ) !== false;
		$is_lcp  = ! empty( $attr['fetchpriority'] ) && strtolower( (string) $attr['fetchpriority'] ) === 'high';
		if ( $is_logo || $is_lcp ) {
			$attr['loading'] = 'eager';
		}
		return $attr;
	},
	99,
	3
);

add_filter(
	'get_custom_logo',
	static function ( $html ) {
		if ( ! is_string( $html ) || $html === '' ) {
			return $html;
		}
		$html = (string) preg_replace( '/\sloading=(["\'])lazy\1/i', ' loading="eager"', $html );
		if ( stripos( $html, 'loading=' ) === false ) {
			$html = (string) preg_replace( '/<img\b/i', '<img loading="eager"', $html, 1 );
		}
		return $html;
	},
	99
);

/**
 * Home: primeira imagem do conteudo (foto da Bia) fica eager; demais lazy.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_string( $content ) || $content === '' || stripos( $content, '<img' ) === false ) {
			return $content;
		}
		if ( ! is_front_page() ) {
			return $content;
		}
		$n = 0;
		return (string) preg_replace_callback(
			'/<img\b[^>]*>/i',
			static function ( $m ) use ( &$n ) {
				++$n;
				$tag = $m[0];
				if ( $n === 1 ) {
					$tag = preg_replace( '/\sloading=(["\'])[^"\']*\1/i', '', $tag );
					$tag = preg_replace( '/\sfetchpriority=(["\'])[^"\']*\1/i', '', $tag );
					$tag = preg_replace( '/<img\b/i', '<img loading="eager" fetchpriority="high"', $tag, 1 );
					return $tag;
				}
				if ( ! preg_match( '/\bloading=/i', $tag ) ) {
					$tag = preg_replace( '/<img\b/i', '<img loading="lazy"', $tag, 1 );
				}
				return $tag;
			},
			$content
		);
	},
	99
);

/**
 * HTML: browser revalida (max-age=0); CDN/Cloudflare pode usar s-maxage.
 * Logado: nunca public/s-maxage — senão a borda cacheia loop com posts private.
 */
add_action(
	'send_headers',
	static function () {
		if ( headers_sent() ) {
			return;
		}
		if ( ! function_exists( 'ccd_html_cache_control_value' ) ) {
			require_once __DIR__ . '/ccd-page-cache-lib.php';
		}
		$cc = ccd_html_cache_control_value( is_admin(), is_user_logged_in() );
		if ( $cc === null ) {
			return;
		}
		header( 'Cache-Control: ' . $cc, true );
	},
	0
);

/**
 * CSS previously stored in the Simple CSS plugin option on Railway.
 */
add_action(
	'wp_head',
	static function () {
		$css = <<<'CSS'
/* Legacy tagDiv leftovers */
.td-logo .td-main-logo img{
	width:800px;
	height:96px;
}
#td-header-menu .sub-menu .menu-item a{
	color:transparent;
	display:none;
}

/* Hide offcanvas hamburger on tablet/desktop */
@media (min-width: 768px) {
	.main_menu_col [data-component="offcanvas"],
	.navigation-bar [data-component="offcanvas"] {
		display: none !important;
		visibility: hidden !important;
		pointer-events: none !important;
	}
}

/*
 * Yoast SEO admin-bar badge ("1") was rendering outside the admin bar
 * and appearing as a broken red icon over the site header (left of INÍCIO).
 * Hide the Yoast admin-bar entry on the frontend; SEO remains available in wp-admin.
 */
#wpadminbar #wp-admin-bar-wpseo-menu {
	display: none !important;
}

/* Menu superior: sem selecao de texto / cursor de insercao */
.navigation-bar,
.navigation-bar a,
.main_menu_col,
.main_menu_col a,
ul.main-menu,
ul.main-menu a,
ul.dropdown-menu,
ul.dropdown-menu a,
#menu-menu-principal,
#menu-menu-principal a {
	-webkit-user-select: none !important;
	user-select: none !important;
	cursor: pointer !important;
	caret-color: transparent !important;
}

/*
 * Area de clique = area de hover do item.
 * O tema coloca padding no <li> (hover) e o <a> fica so no texto.
 */
#main_menu > li,
ul.main-menu > li,
ul.dropdown-menu > li,
#menu-menu-principal > li,
#offcanvas_menu > li,
ul.offcanvas_menu > li {
	padding: 0 !important;
}
#main_menu > li > a,
ul.main-menu > li > a,
#menu-menu-principal > li > a {
	display: flex !important;
	align-items: center !important;
	height: 2.75rem !important;
	min-height: 2.75rem !important;
	padding: 0 0.85rem !important;
	box-sizing: border-box !important;
	line-height: 1.2 !important;
}
ul.dropdown-menu > li > a,
#offcanvas_menu > li > a,
ul.offcanvas_menu > li > a {
	display: block !important;
	padding: 0.85rem !important;
	box-sizing: border-box !important;
}
/* Submenus ja tem padding no <a>; garante bloco clicavel. */
ul.dropdown-menu ul li > a,
#offcanvas_menu ul li > a,
ul.offcanvas_menu ul li > a {
	display: block !important;
}

/*
 * Menu sticky (fixto-fixed) cobre o topo da viewport.
 * scroll-padding evita que focus/caret de inputs fiquem sob o header.
 */
html {
	scroll-padding-top: 130px;
}
.navigation-bar.fixto-fixed {
	pointer-events: auto !important;
	isolation: isolate;
}

/* Logo/header estáveis (espelha critical CSS — evita troca pós-async do tema). */
#page-top .custom-logo-link img.custom-logo {
	display: block !important;
	width: auto !important;
	height: 3.6875rem !important;
	max-height: 3.6875rem !important;
	max-width: 11rem !important;
}
@media (max-width: 767px) {
	#page-top .custom-logo-link img.custom-logo {
		height: 2.75rem !important;
		max-height: 2.75rem !important;
		max-width: 9rem !important;
	}
}

/*
 * Sem @view-transition { navigation: auto }:
 * o sticky (fixto) clona .navigation-bar e gerava
 * "Unexpected duplicate view-transition-name" + InvalidStateError.
 */
a[href],
button,
input,
textarea,
select,
[tabindex]:not([tabindex="-1"]) {
	scroll-margin-top: 130px;
}
CSS;

		echo "<style id=\"ccd-frontend-fixes\">\n{$css}\n</style>\n";
	},
	100
);

/**
 * Logo do header: usa variante media no src (evita PNG 1000px a cada navegacao).
 *
 * @param array|false  $image         Dados da imagem.
 * @param int          $attachment_id ID.
 * @param string|int[] $size          Tamanho pedido.
 * @param bool         $icon          Icone.
 * @return array|false
 */
add_filter(
	'wp_get_attachment_image_src',
	static function ( $image, $attachment_id, $size, $icon ) {
		unset( $icon );
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( ! $logo_id || (int) $attachment_id !== $logo_id ) {
			return $image;
		}
		if ( $size !== 'full' && $size !== 'post-thumbnail' ) {
			return $image;
		}
		$medium = wp_get_attachment_image_src( $attachment_id, 'medium' );
		return is_array( $medium ) ? $medium : $image;
	},
	20,
	4
);

/**
 * Logo do header: sizes alinhado ao max-height do menu (~70px).
 *
 * @param array        $attr       Atributos.
 * @param WP_Post      $attachment Anexo.
 * @param string|int[] $size       Tamanho.
 * @return array
 */
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment, $size ) {
		unset( $size );
		if ( ! is_array( $attr ) || ! $attachment instanceof WP_Post ) {
			return $attr;
		}
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( ! $logo_id || (int) $attachment->ID !== $logo_id ) {
			return $attr;
		}
		$attr['decoding']      = 'async';
		$attr['fetchpriority'] = 'high';
		/* Alinhado ao critical CSS (altura fixa 59px / 44px mobile). */
		$attr['sizes']         = '(max-width: 767px) 144px, 176px';
		if ( empty( $attr['width'] ) ) {
			$attr['width'] = '176';
		}
		if ( empty( $attr['height'] ) ) {
			$attr['height'] = '59';
		}
		return $attr;
	},
	20,
	3
);

/**
 * Theme mods: menu padrao igual em home e paginas internas.
 */
add_action(
	'after_setup_theme',
	static function () {
		if ( get_option( 'ccd_frontend_fixes_theme_mods_applied' ) === '2' ) {
			return;
		}

		set_theme_mod( 'header_offscreen_nav_on_desktop', '0' );
		set_theme_mod( 'header_offscreen_nav_on_tablet', '0' );

		// Home estava sem "boxed"; internas usam boxed — unifica no padrao EmpowerWP.
		set_theme_mod( 'header_nav_boxed', true );
		set_theme_mod( 'inner_header_nav_boxed', true );
		set_theme_mod( 'header_nav_sticked', true );
		set_theme_mod( 'inner_header_nav_sticked', true );
		set_theme_mod( 'header_nav_transparent', false );
		set_theme_mod( 'inner_header_nav_transparent', false );

		update_option( 'ccd_frontend_fixes_theme_mods_applied', '2', true );
	},
	20
);

/**
 * Garante as mesmas classes de nav na home e nas internas.
 *
 * @param array  $classes Classes.
 * @param string $prefix  header|inner_header.
 * @return array
 */
add_filter(
	'mesmerize_header_main_class',
	static function ( $classes, $prefix ) {
		if ( ! is_array( $classes ) ) {
			$classes = array();
		}
		if ( ! in_array( 'boxed', $classes, true ) ) {
			$classes[] = 'boxed';
		}
		if ( ! in_array( 'coloured-nav', $classes, true ) ) {
			$classes[] = 'coloured-nav';
		}
		return $classes;
	},
	20,
	2
);

/**
 * Remove Playfair Display do pacote de fontes do Mesmerize (nao e usado no site).
 */
add_filter(
	'mesmerize_google_fonts',
	static function ( $fonts ) {
		if ( ! is_array( $fonts ) ) {
			return $fonts;
		}
		if ( isset( $fonts['Playfair Display'] ) ) {
			unset( $fonts['Playfair Display'] );
			return $fonts;
		}
		return array_values(
			array_filter(
				$fonts,
				static function ( $font ) {
					return ! is_array( $font )
						|| ! isset( $font['family'] )
						|| $font['family'] !== 'Playfair Display';
				}
			)
		);
	},
	20
);

add_action(
	'init',
	static function () {
		if ( get_option( 'ccd_removed_playfair_font_cache' ) === '2' ) {
			return;
		}
		$cached = get_option( '__mesmerize_cached_values__' );
		if ( is_array( $cached ) && isset( $cached['mesmerize_google_fonts'] ) ) {
			unset( $cached['mesmerize_google_fonts'] );
			update_option( '__mesmerize_cached_values__', $cached, false );
		}
		update_option( 'ccd_removed_playfair_font_cache', '2', true );
	},
	1
);

add_filter(
	'style_loader_src',
	static function ( $src, $handle ) {
		if ( $handle !== 'mesmerize-fonts' || ! is_string( $src ) ) {
			return $src;
		}
		// Remove familia Playfair e pesos orfaos deixados por cache antigo.
		$src = preg_replace( '/\|?Playfair\+Display(?::[^|&]*)?/', '', $src );
		$src = preg_replace( '/\|:[^|&]+/', '', $src );
		$src = preg_replace( '/\|+/', '|', $src );
		$src = preg_replace( '/family=(\|)/', 'family=', $src );
		return $src;
	},
	20,
	2
);

/**
 * Mesmerize theme.bundle usa `if (!wp || !wp.customize)` — isso lanca
 * ReferenceError quando o global `wp` nao existe no front (so no Customizer).
 * Stub minimo evita o erro sem carregar o stack inteiro do wp-*.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}

		wp_register_script( 'ccd-wp-stub', false, array(), '1.0.0', false );
		wp_enqueue_script( 'ccd-wp-stub' );
		wp_add_inline_script( 'ccd-wp-stub', 'window.wp = window.wp || {};', 'after' );

		$scripts = wp_scripts();
		foreach ( array( 'mesmerize-theme', 'empowerwp-theme' ) as $handle ) {
			if ( isset( $scripts->registered[ $handle ] ) ) {
				$deps = $scripts->registered[ $handle ]->deps;
				if ( ! in_array( 'ccd-wp-stub', $deps, true ) ) {
					$scripts->registered[ $handle ]->deps[] = 'ccd-wp-stub';
				}
			}
		}
	},
	20
);

/**
 * Links externos: sempre abrir em nova guia (target=_blank + noopener).
 */
function ccd_is_external_url( $url ) {
	if ( ! is_string( $url ) || $url === '' ) {
		return false;
	}

	$url = trim( $url );
	if ( $url === '' || $url[0] === '#' || $url[0] === '?' ) {
		return false;
	}

	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	if ( in_array( $scheme, array( 'mailto', 'tel', 'sms', 'javascript', 'data' ), true ) ) {
		return false;
	}

	// Relativos / mesmo site.
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! is_string( $host ) || $host === '' ) {
		return false;
	}

	$site_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	if ( ! is_string( $site_host ) || $site_host === '' ) {
		return false;
	}

	return strcasecmp( $host, $site_host ) !== 0;
}

/**
 * @param string $html
 * @return string
 */
function ccd_force_external_links_blank( $html ) {
	if ( ! is_string( $html ) || $html === '' || stripos( $html, '<a' ) === false ) {
		return $html;
	}

	return preg_replace_callback(
		'/<a\b([^>]*?)>/i',
		static function ( $m ) {
			$attrs = $m[1];
			if ( ! preg_match( '/\bhref\s*=\s*(["\'])(.*?)\1/i', $attrs, $href_m ) ) {
				return $m[0];
			}

			if ( ! ccd_is_external_url( html_entity_decode( $href_m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
				return $m[0];
			}

			if ( preg_match( '/\btarget\s*=/i', $attrs ) ) {
				$attrs = preg_replace( '/\btarget\s*=\s*(["\'])(.*?)\1/i', 'target="_blank"', $attrs );
			} else {
				$attrs .= ' target="_blank"';
			}

			if ( preg_match( '/\brel\s*=\s*(["\'])(.*?)\1/i', $attrs, $rel_m ) ) {
				$parts = preg_split( '/\s+/', strtolower( trim( $rel_m[2] ) ) ) ?: array();
				foreach ( array( 'noopener', 'noreferrer' ) as $need ) {
					if ( ! in_array( $need, $parts, true ) ) {
						$parts[] = $need;
					}
				}
				$attrs = preg_replace(
					'/\brel\s*=\s*(["\'])(.*?)\1/i',
					'rel="' . esc_attr( implode( ' ', array_filter( $parts ) ) ) . '"',
					$attrs
				);
			} else {
				$attrs .= ' rel="noopener noreferrer"';
			}

			return '<a' . $attrs . '>';
		},
		$html
	) ?? $html;
}

foreach ( array( 'the_content', 'the_excerpt', 'widget_text', 'widget_custom_html_content', 'comment_text' ) as $ccd_ext_filter ) {
	add_filter( $ccd_ext_filter, 'ccd_force_external_links_blank', 99 );
}

add_filter(
	'nav_menu_link_attributes',
	static function ( $atts ) {
		if ( ! empty( $atts['href'] ) && ccd_is_external_url( $atts['href'] ) ) {
			$atts['target'] = '_blank';
			$rel            = isset( $atts['rel'] ) ? preg_split( '/\s+/', strtolower( (string) $atts['rel'] ) ) : array();
			$rel            = is_array( $rel ) ? $rel : array();
			foreach ( array( 'noopener', 'noreferrer' ) as $need ) {
				if ( ! in_array( $need, $rel, true ) ) {
					$rel[] = $need;
				}
			}
			$atts['rel'] = trim( implode( ' ', array_filter( $rel ) ) );
		}
		return $atts;
	},
	20
);

/**
 * Autocomplete em campos reconhecidos pelo autofill do navegador.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}

		wp_register_script( 'ccd-autocomplete', false, array(), '1.0.0', true );
		wp_enqueue_script( 'ccd-autocomplete' );
		wp_add_inline_script(
			'ccd-autocomplete',
			<<<'JS'
(function () {
	function apply(root) {
		var scope = root && root.querySelectorAll ? root : document;
		scope.querySelectorAll('input[type="email"]:not([autocomplete]), input[name="email"]:not([autocomplete]), input[name="noptin_fields[email]"]:not([autocomplete])').forEach(function (el) {
			el.setAttribute('autocomplete', 'email');
		});
		scope.querySelectorAll('input[name="author"]:not([autocomplete]), input[name="name"]:not([autocomplete]), input[autocomplete=""][name="author"]').forEach(function (el) {
			if (!el.getAttribute('autocomplete')) el.setAttribute('autocomplete', 'name');
		});
		scope.querySelectorAll('textarea[name="comment"]:not([autocomplete])').forEach(function (el) {
			el.setAttribute('autocomplete', 'off');
		});
	}
	function boot() {
		apply(document);
		if (typeof MutationObserver === 'undefined') return;
		new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var nodes = mutations[i].addedNodes;
				for (var j = 0; j < nodes.length; j++) {
					if (nodes[j].nodeType === 1) apply(nodes[j]);
				}
			}
		}).observe(document.documentElement, { childList: true, subtree: true });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
	else boot();
})();
JS
		);
	},
	25
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}

		wp_register_script( 'ccd-external-links', false, array(), '1.0.0', true );
		wp_enqueue_script( 'ccd-external-links' );
		wp_add_inline_script(
			'ccd-external-links',
			<<<'JS'
(function () {
	function isExternal(a) {
		var raw = a.getAttribute('href');
		if (!raw) return false;
		raw = raw.trim();
		if (!raw || raw.charAt(0) === '#' || raw.charAt(0) === '?') return false;
		var lower = raw.toLowerCase();
		if (
			lower.indexOf('mailto:') === 0 ||
			lower.indexOf('tel:') === 0 ||
			lower.indexOf('sms:') === 0 ||
			lower.indexOf('javascript:') === 0 ||
			lower.indexOf('data:') === 0
		) {
			return false;
		}
		try {
			return new URL(a.href, window.location.href).origin !== window.location.origin;
		} catch (e) {
			return false;
		}
	}

	function apply(root) {
		(root.querySelectorAll ? root : document).querySelectorAll('a[href]').forEach(function (a) {
			if (!isExternal(a)) return;
			a.setAttribute('target', '_blank');
			var rel = (a.getAttribute('rel') || '').toLowerCase().split(/\s+/).filter(Boolean);
			['noopener', 'noreferrer'].forEach(function (token) {
				if (rel.indexOf(token) === -1) rel.push(token);
			});
			a.setAttribute('rel', rel.join(' '));
		});
	}

	function boot() {
		apply(document);
		if (typeof MutationObserver === 'undefined') return;
		var obs = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var nodes = mutations[i].addedNodes;
				for (var j = 0; j < nodes.length; j++) {
					var n = nodes[j];
					if (n.nodeType !== 1) continue;
					if (n.matches && n.matches('a[href]') && isExternal(n)) {
						n.setAttribute('target', '_blank');
						var rel = (n.getAttribute('rel') || '').toLowerCase().split(/\s+/).filter(Boolean);
						['noopener', 'noreferrer'].forEach(function (token) {
							if (rel.indexOf(token) === -1) rel.push(token);
						});
						n.setAttribute('rel', rel.join(' '));
					}
					if (n.querySelectorAll) apply(n);
				}
			}
		});
		obs.observe(document.documentElement, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
JS
		);
	},
	30
);
