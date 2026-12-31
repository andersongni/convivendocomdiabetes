<?php
/**
 * Plugin Name: CCD Performance
 * Description: Fontes, CSS/JS async, Noptin lazy, WebP LCP e trim de assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Cache-Control HTML amigo de CDN (s-maxage) sem cachear no browser. */
const CCD_PERF_HTML_CACHE = 'public, max-age=0, s-maxage=3600, must-revalidate';

/**
 * Base URL dos assets locais (fontes self-host).
 *
 * @return string
 */
function ccd_perf_assets_url() {
	return trailingslashit( content_url( 'mu-plugins/ccd-assets' ) );
}

/**
 * Caminho root-relative das fontes (evita mismatch localhost vs 127.0.0.1 / host WP).
 *
 * @return string
 */
function ccd_perf_fonts_base_path() {
	return '/wp-content/mu-plugins/ccd-assets/fonts';
}

/**
 * Self-host Open Sans / Muli(Mulish) / Nunito / Pacifico — sem Google Fonts.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}
		foreach ( array( 'mesmerize-fonts', 'ccd-a11y-fonts', 'ccd-a11y-nunito', 'ccd-a11y-pacifico' ) as $h ) {
			wp_dequeue_style( $h );
			wp_deregister_style( $h );
		}

		$css_path = WPMU_PLUGIN_DIR . '/ccd-assets/ccd-fonts.css';
		if ( ! is_readable( $css_path ) ) {
			return;
		}
		$css = (string) file_get_contents( $css_path );
		/* Root-relative: mesma origem em localhost, 127.0.0.1 e staging. */
		$css = str_replace( 'CCD_FONTS_BASE', ccd_perf_fonts_base_path(), $css );
		wp_register_style( 'ccd-fonts', false, array(), '1.3.0' );
		wp_enqueue_style( 'ccd-fonts' );
		wp_add_inline_style( 'ccd-fonts', $css );
	},
	5
);

/** Tema pode reenfileirar Google Fonts depois do priority 5. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() ) {
			return;
		}
		wp_dequeue_style( 'mesmerize-fonts' );
		wp_deregister_style( 'mesmerize-fonts' );
	},
	100
);

add_filter(
	'style_loader_tag',
	static function ( $html, $handle ) {
		if ( $handle === 'mesmerize-fonts' ) {
			return '';
		}
		return $html;
	},
	100,
	2
);

/**
 * Primeiro arquivo legivel em uploads (relativos), ou string vazia.
 *
 * @param string[] $rels Caminhos relativos a basedir.
 * @return array{rel:string,url:string,abs:string}|null
 */
function ccd_perf_first_upload( array $rels ) {
	$upload = wp_upload_dir( null, false );
	if ( empty( $upload['baseurl'] ) || empty( $upload['basedir'] ) ) {
		return null;
	}
	$basedir = trailingslashit( (string) $upload['basedir'] );
	$baseurl = trailingslashit( (string) $upload['baseurl'] );
	foreach ( $rels as $rel ) {
		$rel = ltrim( str_replace( '\\', '/', (string) $rel ), '/' );
		if ( $rel === '' || str_contains( $rel, '..' ) ) {
			continue;
		}
		$abs = $basedir . $rel;
		if ( is_readable( $abs ) && filesize( $abs ) > 0 ) {
			return array(
				'rel' => $rel,
				'abs' => $abs,
				'url' => $baseurl . $rel,
			);
		}
	}
	return null;
}

/**
 * Variante menor ja existente do fundo do hero (sem gravar theme_mods).
 *
 * @return array{desktop:?array,mobile:?array}
 */
function ccd_perf_home_hero_bg_variants() {
	return array(
		// Preferir JPEG/resized no lugar do PNG ~1.9MiB do Customizer.
		'desktop' => ccd_perf_first_upload(
			array(
				'2022/08/Inicial-1-1024x683.jpg',
				'2022/08/Inicial-1-768x512.jpg',
				'2022/08/Inicial-1.jpg',
				'2022/08/Inicial-1.png',
			)
		),
		// Customizer aponta .png inexistente (301→jpg); usar jpg direto.
		'mobile'  => ccd_perf_first_upload(
			array(
				'2022/08/Design-sem-nome-26.jpg',
				'2022/08/Design-sem-nome-26-250x300.png',
				'2022/08/Design-sem-nome-26.png',
			)
		),
	);
}

/**
 * URL da foto LCP do conteudo da home (alinhada ao rewrite WebP).
 *
 * @return array{url:string,w:?int,h:?int}|null
 */
function ccd_perf_home_content_lcp() {
	$pick = ccd_perf_first_upload(
		array(
			'2022/07/INICIAL.webp',
			'2022/07/INICIAL.jpg',
			'2022/07/INICIAL.png',
		)
	);
	if ( ! $pick ) {
		return null;
	}
	$url = $pick['url'];
	if ( preg_match( '/\.(jpe?g|png)$/i', $pick['abs'] ) ) {
		$webp = ccd_perf_ensure_webp( $pick['abs'] );
		if ( is_string( $webp ) && $webp !== '' ) {
			$upload = wp_upload_dir( null, false );
			$rel    = ltrim( str_replace( '\\', '/', substr( $webp, strlen( (string) $upload['basedir'] ) ) ), '/' );
			$url    = trailingslashit( (string) $upload['baseurl'] ) . $rel;
			$pick['abs'] = $webp;
		}
	}
	$w = null;
	$h = null;
	$size = @getimagesize( $pick['abs'] );
	if ( is_array( $size ) ) {
		$w = (int) $size[0];
		$h = (int) $size[1];
	}
	return array(
		'url' => $url,
		'w'   => $w,
		'h'   => $h,
	);
}

/**
 * Preload fonte + hero BG (desktop/mobile) + LCP do conteudo (INICIAL).
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() ) {
			return;
		}
		$font = ccd_perf_fonts_base_path() . '/opensans.woff2';
		echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url( $font ) . '" crossorigin>' . "\n";
		if ( ! is_front_page() ) {
			return;
		}

		$bg = ccd_perf_home_hero_bg_variants();
		if ( ! empty( $bg['desktop']['url'] ) ) {
			$desktop = (string) $bg['desktop']['url'];
			$mobile  = ! empty( $bg['mobile']['url'] ) ? (string) $bg['mobile']['url'] : $desktop;
			// Preload sem media no mobile candidate (LCP) + desktop; evita Load Delay do BG.
			echo '<link rel="preload" as="image" href="' . esc_url( $mobile ) . '" fetchpriority="high">' . "\n";
			if ( $desktop !== $mobile ) {
				echo '<link rel="preload" as="image" href="' . esc_url( $desktop ) . '" media="(min-width: 768px)" fetchpriority="high">' . "\n";
			}
		}

		$lcp = ccd_perf_home_content_lcp();
		if ( $lcp && ! empty( $lcp['url'] ) ) {
			// Conteudo abaixo do hero: alta prioridade, sem competir com fetchpriority do BG.
			echo '<link rel="preload" as="image" href="' . esc_url( $lcp['url'] ) . '">' . "\n";
		}
	},
	2
);

/**
 * Substitui URL do fundo do hero na leitura do Customizer (sem gravar theme_mods).
 * Evita o PNG ~1.9MiB no atributo style= (descoberta LCP / Load Delay).
 */
add_filter(
	'theme_mod_header_front_page_image',
	static function ( $url ) {
		if ( is_admin() || ! function_exists( 'ccd_perf_home_hero_bg_variants' ) ) {
			return $url;
		}
		// Customizer preview deve ver o asset editorial original.
		if ( is_customize_preview() ) {
			return $url;
		}
		$bg = ccd_perf_home_hero_bg_variants();
		if ( ! empty( $bg['desktop']['url'] ) ) {
			return (string) $bg['desktop']['url'];
		}
		return $url;
	},
	20
);

add_filter(
	'theme_mod_header_front_page_image_mobile',
	static function ( $url ) {
		if ( is_admin() || ! $url || ! function_exists( 'ccd_perf_home_hero_bg_variants' ) ) {
			return $url;
		}
		if ( is_customize_preview() ) {
			return $url;
		}
		$bg = ccd_perf_home_hero_bg_variants();
		if ( ! empty( $bg['mobile']['url'] ) ) {
			return (string) $bg['mobile']['url'];
		}
		return $url;
	},
	20
);

/**
 * Critical CSS compartilhado do header/nav — home e internas iguais no first paint.
 * Evita logo/menu/Buscar com geometria diferente entre templates (CLS de navegação).
 *
 * @return string
 */
function ccd_perf_header_nav_critical_css() {
	return ''
		. '#page-top.header-top{display:block;box-sizing:border-box;}'
		. '#page-top .navigation-bar{display:block;box-sizing:border-box;'
		. 'position:relative;z-index:10050;width:100%;}'
		/* Espelha produção: não forçar width:100% no .row (quebra margin -15px → gap de 30px). */
		. '#page-top .navigation-wrapper{display:block;box-sizing:border-box;}'
		. '#page-top .navigation-wrapper>.row{display:flex;align-items:center;box-sizing:border-box;}'
		. '#page-top .logo_col{flex:0 0 auto;}'
		/* Baseline produção: logo ~210×70. */
		. '#page-top .custom-logo-link{display:inline-flex;align-items:center;line-height:0;}'
		. '#page-top .custom-logo-link img.custom-logo{display:block;width:auto;height:70px;'
		. 'max-height:70px;max-width:100%;}'
		/* Produção: flex 1 0 0px + justify-content flex-end — menu na borda direita. */
		. '#page-top .main_menu_col{flex:1 0 0px;min-width:0;display:flex;align-items:center;justify-content:flex-end;}'
		/* Sem flex-wrap/width forçados: produção (tema) usa wrap; nowrap quebrava ≤900px (menu sobre o logo). */
		. '#main_menu,ul.main-menu,#menu-menu-principal{display:flex;margin:0;}'
		/* Paridade produção: <a> display:block, padding .85rem, line-height 1.4 → ~48px (sem height fixo). */
		. '#main_menu>li>a,ul.main-menu>li>a,#menu-menu-principal>li>a{'
		. 'display:block!important;box-sizing:border-box!important;padding:0.85rem!important;'
		. 'font-family:"Open Sans",sans-serif!important;font-size:0.9375rem!important;font-weight:600!important;'
		. 'letter-spacing:0.02em!important;line-height:1.4!important;white-space:nowrap!important;'
		. 'font-synthesis:none!important;}'
		/* Lupa: mesma caixa dos itens; sublinhado só hover/foco/aberto (CSS completo em ccd-search). */
		. '.ccd-nav-search{display:flex;align-items:center;list-style:none;flex:0 0 auto;padding:0!important;}'
		. '.ccd-nav-search__shell,.ccd-nav-search__form{display:flex;align-items:flex-start;margin:0;}'
		. '.ccd-nav-search__toggle{display:inline-flex;align-items:center;justify-content:center;'
		. 'box-sizing:border-box;min-width:40px;height:auto;padding:0.85rem;font-size:0.9375rem;line-height:1.4;'
		. 'border:0;border-bottom:3px solid transparent;border-radius:0;background:transparent;color:#243944;}'
		. '.ccd-nav-search__toggle::before{content:"";width:0;height:1.4em;flex:0 0 auto;}'
		. '.ccd-nav-search--mobile{display:none;}'
		. '@media (max-width:767px){'
		. '#page-top .custom-logo-link img.custom-logo{height:2.75rem;max-height:2.75rem;max-width:100%;}'
		. '#main_menu>.ccd-nav-search--desktop{display:none!important;}'
		. '.ccd-nav-search--mobile{display:flex!important;align-items:center;}'
		. '}';
}

/**
 * Critical CSS do hero/header (home): geometria + overlay antes do CSS async do tema.
 * Espelha regras RF-01/RF-02 do ccd-a11y sem carregar o tema inteiro.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() || ! is_front_page() ) {
			return;
		}
		$bg      = ccd_perf_home_hero_bg_variants();
		$desktop = ! empty( $bg['desktop']['url'] ) ? (string) $bg['desktop']['url'] : '';
		$mobile  = ! empty( $bg['mobile']['url'] ) ? (string) $bg['mobile']['url'] : $desktop;
		$bg_css  = '';
		if ( $desktop !== '' ) {
			$bg_css .= '.header-homepage{background-image:url(' . esc_url( $desktop ) . ')!important;}';
			$bg_css .= '@media screen and (max-width:767px){'
				. '.header-homepage,.header-homepage.custom-mobile-image:not(.header-slide),'
				. '.custom-mobile-image:not(.header-slide){background-image:url(' . esc_url( $mobile ) . ')!important;}'
				. '}';
		}
		echo '<style id="ccd-hero-critical">'
			. ccd_perf_header_nav_critical_css()
			. '.header-homepage{position:relative!important;isolation:isolate;box-sizing:border-box!important;'
			. 'overflow:hidden!important;min-height:50rem!important;background-color:#0f2433!important;background-size:cover!important;'
			. 'background-repeat:no-repeat!important;background-position:50% 0%!important;}'
			. $bg_css
			. '.header-homepage .header-description,.header-homepage .header-description-row,'
			. '.header-homepage .header-content,.header-homepage .align-holder{position:relative!important;z-index:2!important;}'
			. '.header-homepage .align-holder.right::before{content:""!important;display:block!important;position:absolute!important;'
			. 'z-index:-1!important;pointer-events:none!important;width:auto!important;height:auto!important;'
			. 'top:-10rem!important;right:-20rem!important;bottom:-10rem!important;left:-5rem!important;'
			. 'background:radial-gradient(ellipse 50% 50% at 50% 50%,rgba(34,20,12,.42) 0%,rgba(34,20,12,.4) 56%,'
			. 'rgba(34,20,12,.3) 69%,rgba(34,20,12,.17) 80%,rgba(34,20,12,.06) 90%,rgba(34,20,12,0) 100%)!important;}'
			. '.header-homepage .header-description{display:block!important;min-height:0!important;padding:0!important;}'
			. '.header-homepage .header-description-row{display:flex!important;width:100%;box-sizing:border-box!important;'
			. 'padding-top:7rem!important;padding-bottom:12rem!important;min-height:40rem!important;margin:0!important;align-items:center!important;}'
			. '.header-homepage .header-content,.header-homepage .align-holder{display:block!important;transform:none!important;}'
			. '.header-homepage .align-holder.right{text-align:right!important;margin-left:auto;}'
			. '.header-homepage .align-holder.right .hero-title,.header-homepage .align-holder.right .header-subtitle,'
			. '.header-homepage .align-holder.right h1.h1-h{padding:.15rem .25rem!important;border-radius:0!important;'
			. 'background:none!important;box-decoration-break:clone;-webkit-box-decoration-break:clone;}'
			. '.header-homepage .hero-title,.header-homepage h1.h1-h{color:#fff!important;font-weight:700!important;}'
			. '.header-homepage .header-subtitle{color:#fff!important;font-weight:700!important;}'
			. '@media (max-width:767px){.header-homepage{min-height:44rem!important;background-position:62% 0%!important;}'
			. '.header-homepage .align-holder.right::before{top:-2.5rem!important;right:-1rem!important;bottom:-8rem!important;left:-1rem!important;'
			. 'background:linear-gradient(180deg,rgba(48,18,16,0) 0,rgba(48,18,16,.03) .8rem,rgba(48,18,16,.09) 1.6rem,'
			. 'rgba(48,18,16,.17) 2.4rem,rgba(48,18,16,.24) 3.3rem,rgba(48,18,16,.28) 5rem,rgba(48,18,16,.32) 8.5rem,'
			. 'rgba(48,18,16,.45) 11.5rem,rgba(48,18,16,.45) calc(100% - 9rem),rgba(48,18,16,.32) calc(100% - 6.5rem),'
			. 'rgba(48,18,16,.17) calc(100% - 4rem),rgba(48,18,16,.06) calc(100% - 2rem),rgba(48,18,16,0) 100%)!important;}'
			. '.header-homepage .header-description-row{padding-top:6.75rem!important;padding-bottom:11.5rem!important;'
			. 'min-height:36rem!important;align-items:flex-end!important;}}'
			. '</style>' . "\n";
	},
	1
);

/**
 * Critical CSS mínimo das páginas internas: header/nav (igual à home) + conteúdo.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() || is_front_page() ) {
			return;
		}
		echo '<style id="ccd-inner-critical">'
			. 'body{margin:0;}'
			. ccd_perf_header_nav_critical_css()
			. '#page{display:block;box-sizing:border-box;}'
			. '#page-content,#page-content.page-content,#page-content.content{display:block;box-sizing:border-box;padding-top:3.25rem;}'
			. '.ccd-breadcrumbs{display:block;box-sizing:border-box;min-height:1.75rem;'
			. 'margin:0.85rem 0 0.65rem;padding:0.25rem 0;}'
			. '@media (max-width:767px){#page-content,#page-content.page-content,#page-content.content{padding-top:2.25rem;}'
			. '.ccd-breadcrumbs{margin:0.55rem 0 0.45rem;}}'
			. '.entry-header,.page-header{display:block;box-sizing:border-box;min-height:2.5rem;}'
			. 'h1.ccd-post-entry-title,h1.page-title,.entry-header h1{display:block;margin:0 0 0.5rem;'
			. 'line-height:1.25;font-size:clamp(1.5rem,4vw,2.25rem);}'
			. '.post-content-inner img,.entry-content img,.post-item img.wp-post-image{'
			. 'max-width:100%;height:auto;}'
			. '</style>' . "\n";
	},
	1
);

/**
 * CSS pesado do tema: nao bloqueia first paint (media=print → all).
 * Sem <noscript> duplicado (evita baixar o CSS 2x).
 *
 * @param string $html   Link tag.
 * @param string $handle Style handle.
 * @return string
 */
function ccd_perf_async_style_tag( $html, $handle ) {
	if ( is_admin() || ! is_string( $html ) ) {
		return $html;
	}
	if ( stripos( $html, 'onload=' ) !== false ) {
		return $html;
	}
	/*
	 * Nao deferir CSS de layout do header em nenhuma pagina — sem isso o CLS lab
	 * volta ~1.3–1.8 nas internas e ~1.8 na home (medido). Bundles (theme.bundle)
	 * seguem async; critical CSS (home + internas) + style.min blocking estabilizam
	 * header/nav/titulo. LCP: medir custo ao alterar esta lista.
	 */
	$keep_blocking = array( 'mesmerize-style', 'mesmerize-parent', 'empowerwp-style' );
	if ( in_array( (string) $handle, $keep_blocking, true ) ) {
		return $html;
	}
	$async_handles = array(
		'mesmerize-parent',
		'mesmerize-style',
		'mesmerize-style-bundle',
		'empowerwp-style',
		'empowerwp-style-bundle',
		'noptin_front',
		'noptin-form',
		'noptin_form_styles',
		'ccd-noptin-form',
	);
	$by_handle = in_array( $handle, $async_handles, true )
		|| str_ends_with( (string) $handle, '-parent' )
		|| str_ends_with( (string) $handle, '-style-bundle' );
	$by_href   = (bool) preg_match( '#/(style\.min\.css|theme\.bundle\.min\.css|frontend\.css)#', $html );
	if ( ! $by_handle && ! $by_href ) {
		return $html;
	}
	$html = str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $html );
	$html = str_replace( 'media="all"', 'media="print" onload="this.media=\'all\'"', $html );
	if ( stripos( $html, 'media=' ) === false ) {
		$html = str_replace( '<link ', '<link media="print" onload="this.media=\'all\'" ', $html );
	}
	return $html;
}
add_filter( 'style_loader_tag', 'ccd_perf_async_style_tag', 20, 2 );

/**
 * Paginas/plugins com scripts jQuery nao-deferred (WPForms etc.).
 * Se deferirmos jquery-core e o plugin rodar sincrono, quebra o form
 * (aviso admin: "WPForms detectou um problema com o JavaScript").
 *
 * @return bool
 */
function ccd_perf_needs_sync_jquery() {
	if ( function_exists( 'is_page' ) && is_page( array( 'contato', 'fale-comigo', 'contact' ) ) ) {
		return true;
	}
	// Noptin frontend.js usa jQuery sincrono; defer + lazy load gera "jQuery is not defined".
	if ( function_exists( 'ccd_perf_needs_noptin_now' ) && ccd_perf_needs_noptin_now() ) {
		return true;
	}
	if ( ! function_exists( 'wp_script_is' ) ) {
		return false;
	}
	$handles = array(
		'wpforms',
		'wpforms-validation',
		'wpforms-mailcheck',
		'wpforms-punycode',
		'wpforms-generic',
		'wpforms-admin',
	);
	foreach ( $handles as $handle ) {
		if ( wp_script_is( $handle, 'enqueued' ) || wp_script_is( $handle, 'to_do' ) ) {
			return true;
		}
	}
	$post = get_post();
	if ( $post instanceof WP_Post ) {
		$content = (string) $post->post_content;
		if ( has_shortcode( $content, 'wpforms' ) || str_contains( $content, '[wpforms' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Defer jQuery + masonry/imagesloaded (tema ja defere theme.bundle).
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @param string $src    Script src.
 * @return string
 */
function ccd_perf_defer_script_tag( $tag, $handle, $src ) {
	if ( is_admin() || ! is_string( $tag ) ) {
		return $tag;
	}
	$jquery_handles = array( 'jquery', 'jquery-core', 'jquery-migrate' );
	$defer          = array_merge( $jquery_handles, array( 'masonry', 'imagesloaded' ) );
	if ( ! in_array( $handle, $defer, true ) ) {
		return $tag;
	}
	// Mantem jQuery sincrono quando WPForms (ou pagina de contato) precisa dele agora.
	if ( in_array( $handle, $jquery_handles, true ) && ccd_perf_needs_sync_jquery() ) {
		return $tag;
	}
	if ( stripos( $tag, ' defer' ) !== false || stripos( $tag, ' async' ) !== false ) {
		return $tag;
	}
	return str_replace( ' src', ' defer src', $tag );
}
add_filter( 'script_loader_tag', 'ccd_perf_defer_script_tag', 20, 3 );

/**
 * Pagina embute shortcode/bloco Noptin (precisa CSS/JS cedo)?
 *
 * @return bool
 */
function ccd_perf_needs_noptin_now() {
	if ( is_admin() ) {
		return false;
	}
	$post = get_post();
	if ( ! ( $post instanceof WP_Post ) ) {
		return false;
	}
	$content = (string) $post->post_content;
	return has_shortcode( $content, 'noptin' )
		|| has_shortcode( $content, 'noptin-form' )
		|| str_contains( $content, '[noptin' )
		|| str_contains( $content, 'wp:noptin' );
}

/**
 * Coleta e remove assets Noptin do queue (qualquer handle/path).
 *
 * @param bool $scripts Collect scripts (true) or styles (false).
 * @return string[] URLs.
 */
function ccd_perf_strip_noptin_assets( $scripts = true ) {
	$out  = array();
	$q    = $scripts ? wp_scripts() : wp_styles();
	$mark = array( 'noptin', 'newsletter-optin' );
	foreach ( (array) $q->registered as $handle => $obj ) {
		$handle = (string) $handle;
		// Nao remover o nosso lazy loader.
		if ( $handle === 'ccd-noptin-lazy' ) {
			continue;
		}
		$src = isset( $obj->src ) ? (string) $obj->src : '';
		$hit = false;
		foreach ( $mark as $m ) {
			if ( stripos( $handle, $m ) !== false || stripos( $src, $m ) !== false ) {
				$hit = true;
				break;
			}
		}
		if ( ! $hit ) {
			continue;
		}
		if ( $src !== '' && $src !== false ) {
			$url = $src;
			if ( ! empty( $obj->ver ) ) {
				$url = add_query_arg( 'ver', $obj->ver, $url );
			}
			$out[] = $url;
		}
		if ( $scripts ) {
			wp_dequeue_script( $handle );
		} else {
			wp_dequeue_style( $handle );
		}
	}
	return $out;
}

/**
 * Captura wp_localize_script (extra data) antes de dequeue.
 *
 * @param string $handle Script handle.
 * @return string
 */
function ccd_perf_script_boot_data( $handle ) {
	$scripts = wp_scripts();
	if ( ! $scripts instanceof WP_Scripts || empty( $scripts->registered[ $handle ] ) ) {
		return '';
	}
	$data = $scripts->get_data( $handle, 'data' );
	return is_string( $data ) && $data !== '' ? $data : '';
}

/**
 * Lazy-load Noptin apos idle/interacao (home tem shortcode abaixo da dobra).
 * Carrega jQuery + boot (noptinParams/noptin) antes dos scripts do plugin.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}

		$boot = array_values(
			array_filter(
				array(
					ccd_perf_script_boot_data( 'noptin-form' ),
					ccd_perf_script_boot_data( 'noptin_front' ),
				)
			)
		);

		$styles     = ccd_perf_strip_noptin_assets( false );
		$scripts    = ccd_perf_strip_noptin_assets( true );
		// Home: atrasa assets do popup para o hero pintar antes (sem mudar regras Noptin no banco).
		$timeout_ms = ccd_perf_needs_noptin_now() ? 1800 : 5000;
		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			$timeout_ms = 10000;
		}

		if ( ! $styles ) {
			$styles[] = content_url( 'plugins/newsletter-optin-box/includes/assets/css/frontend.css' );
		}
		if ( ! $scripts ) {
			$scripts[] = content_url( 'plugins/newsletter-optin-box/includes/assets/js/dist/form-scripts.js' );
			$scripts[] = content_url( 'plugins/newsletter-optin-box/includes/assets/js/dist/frontend.js' );
		}

		$jquery = includes_url( 'js/jquery/jquery.min.js' );
		$jq     = wp_scripts();
		if ( $jq instanceof WP_Scripts && ! empty( $jq->registered['jquery-core']->src ) ) {
			$src = (string) $jq->registered['jquery-core']->src;
			if ( $src !== '' && ! preg_match( '#^(https?:)?//#i', $src ) ) {
				$src = site_url( $src );
			}
			if ( $src !== '' ) {
				$jquery = $src;
			}
		}

		wp_register_script( 'ccd-noptin-lazy', false, array(), '1.4.0', true );
		wp_enqueue_script( 'ccd-noptin-lazy' );
		wp_add_inline_script(
			'ccd-noptin-lazy',
			'window.ccdNoptinLazy=' . wp_json_encode(
				array(
					'styles'  => array_values( array_unique( array_filter( $styles ) ) ),
					'scripts' => array_values( array_unique( array_filter( $scripts ) ) ),
					'boot'    => $boot,
					'jquery'  => $jquery,
					'timeout' => (int) $timeout_ms,
				)
			) . ';'
			. '(function(){var d=window.ccdNoptinLazy||{},done=false,t=d.timeout||4000;'
			. 'function loadScript(src){return new Promise(function(res){var s=document.createElement("script");s.src=src;s.onload=function(){res()};s.onerror=function(){res()};document.body.appendChild(s);});}'
			. 'function waitJQ(ms){return new Promise(function(res){if(window.jQuery){res();return;}var t0=Date.now();(function tick(){if(window.jQuery){res();return;}if(Date.now()-t0>ms){if(d.jquery){loadScript(d.jquery).then(res);return;}res();return;}setTimeout(tick,30);})();});}'
			. 'function boot(){(d.boot||[]).forEach(function(code){var s=document.createElement("script");s.text=code;document.body.appendChild(s);});}'
			. 'function load(){if(done)return;done=true;'
			. '(d.styles||[]).forEach(function(href){var l=document.createElement("link");l.rel="stylesheet";l.href=href;document.head.appendChild(l);});'
			. 'waitJQ(2500).then(function(){boot();var p=Promise.resolve();(d.scripts||[]).forEach(function(src){p=p.then(function(){return loadScript(src);});});return p;});'
			. '}'
			. '["pointerdown","keydown","touchstart","scroll"].forEach(function(ev){window.addEventListener(ev,load,{once:true,passive:true});});'
			. 'if("requestIdleCallback" in window){requestIdleCallback(load,{timeout:t});}else{setTimeout(load,t);}'
			. '})();',
			'after'
		);
	},
	PHP_INT_MAX
);

// Noptin pode re-enfileirar no print — strip de novo.
add_action(
	'wp_print_scripts',
	static function () {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}
		ccd_perf_strip_noptin_assets( true );
	},
	0
);
add_action(
	'wp_print_styles',
	static function () {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}
		ccd_perf_strip_noptin_assets( false );
	},
	0
);

/**
 * WPForms: so carrega assets se o shortcode/bloco estiver na pagina.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}
		$need = false;
		$post = get_post();
		if ( $post instanceof WP_Post ) {
			$content = (string) $post->post_content;
			if (
				has_shortcode( $content, 'wpforms' )
				|| str_contains( $content, 'wpforms' )
				|| str_contains( $content, 'ccd-contact' )
			) {
				$need = true;
			}
		}
		if ( is_page( array( 'contato', 'fale-comigo', 'contact' ) ) ) {
			$need = true;
		}
		if ( $need ) {
			return;
		}
		foreach ( array( 'wpforms', 'wpforms-full', 'wpforms-base', 'wpforms-modern' ) as $handle ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}
		wp_dequeue_style( 'wpforms-gutenberg-form-selector' );
		wp_dequeue_script( 'wpforms-generic' );
		wp_dequeue_script( 'wpforms-confirmation' );
	},
	1000
);

/**
 * Garante sibling .webp ao lado de JPEG/PNG (GD/Imagick).
 *
 * @param string $abs Absolute path to image.
 * @return string|null Absolute webp path if usable.
 */
function ccd_perf_ensure_webp( $abs ) {
	$abs = (string) $abs;
	if ( $abs === '' || ! is_readable( $abs ) ) {
		return null;
	}
	if ( ! preg_match( '/\.(jpe?g|png)$/i', $abs ) ) {
		return null;
	}
	$webp = (string) preg_replace( '/\.(jpe?g|png)$/i', '.webp', $abs );
	if ( is_readable( $webp ) && filesize( $webp ) > 0 ) {
		return $webp;
	}
	if ( ! function_exists( 'wp_get_image_editor' ) ) {
		return null;
	}
	$editor = wp_get_image_editor( $abs );
	if ( is_wp_error( $editor ) ) {
		return null;
	}
	if ( ! $editor->supports_mime_type( 'image/webp' ) ) {
		return null;
	}
	$saved = $editor->save( $webp, 'image/webp' );
	if ( is_wp_error( $saved ) || ! is_readable( $webp ) ) {
		return null;
	}
	return $webp;
}

/**
 * Redimensiona avatar Bia para max edge (popup Noptin).
 *
 * @param int $max_edge Max width/height.
 * @return string|null Absolute path to -288.webp (or similar).
 */
function ccd_perf_ensure_bia_avatar_small( $max_edge = 288 ) {
	$max_edge = max( 96, (int) $max_edge );
	$upload   = wp_upload_dir( null, false );
	if ( empty( $upload['basedir'] ) ) {
		return null;
	}
	$base   = trailingslashit( (string) $upload['basedir'] ) . '2022/07/';
	$dest   = $base . 'Bia-2-2-' . $max_edge . '.webp';
	if ( is_readable( $dest ) && filesize( $dest ) > 0 ) {
		return $dest;
	}
	$sources = array( $base . 'Bia-2-2.webp', $base . 'Bia-2-2.jpg', $base . 'Bia-2-2.png' );
	$src     = null;
	foreach ( $sources as $candidate ) {
		if ( is_readable( $candidate ) ) {
			$src = $candidate;
			break;
		}
	}
	if ( ! $src || ! function_exists( 'wp_get_image_editor' ) ) {
		return null;
	}
	$editor = wp_get_image_editor( $src );
	if ( is_wp_error( $editor ) ) {
		return null;
	}
	$editor->resize( $max_edge, $max_edge, false );
	if ( method_exists( $editor, 'set_quality' ) ) {
		$editor->set_quality( 78 );
	}
	if ( $editor->supports_mime_type( 'image/webp' ) ) {
		$saved = $editor->save( $dest, 'image/webp' );
	} else {
		$dest  = $base . 'Bia-2-2-' . $max_edge . '.jpg';
		$saved = $editor->save( $dest, 'image/jpeg' );
	}
	if ( is_wp_error( $saved ) || ! is_readable( $dest ) ) {
		return null;
	}
	return $dest;
}

/**
 * @param string $url Image URL.
 * @return string
 */
function ccd_perf_url_to_webp( $url ) {
	if ( ! is_string( $url ) || $url === '' || ! preg_match( '/\.(jpe?g|png)(\?|$)/i', $url ) ) {
		return $url;
	}
	$upload = wp_upload_dir( null, false );
	if ( empty( $upload['baseurl'] ) || empty( $upload['basedir'] ) ) {
		return $url;
	}
	$baseurl = (string) $upload['baseurl'];
	$basedir = (string) $upload['basedir'];
	if ( ! str_starts_with( $url, $baseurl ) ) {
		return $url;
	}
	$rel = substr( $url, strlen( $baseurl ) );
	$rel = (string) preg_replace( '/\?.*$/', '', $rel );
	$rel = ltrim( str_replace( '\\', '/', $rel ), '/' );
	if ( $rel === '' || str_contains( $rel, '..' ) ) {
		return $url;
	}
	$abs  = trailingslashit( $basedir ) . $rel;
	$webp = ccd_perf_ensure_webp( $abs );
	if ( ! $webp ) {
		return $url;
	}
	$webp_rel = ltrim( str_replace( '\\', '/', substr( $webp, strlen( $basedir ) ) ), '/' );
	return trailingslashit( $baseurl ) . $webp_rel;
}

/**
 * @param string $html HTML fragment.
 * @return string
 */
function ccd_perf_rewrite_img_html( $html ) {
	if ( ! is_string( $html ) || $html === '' || stripos( $html, '<img' ) === false ) {
		return $html;
	}
	return (string) preg_replace_callback(
		'/<img\b[^>]*>/i',
		static function ( $m ) {
			$tag = $m[0];
			// Avatar Noptin / Bia full-res → versao 288 + dims (CLS/unsized).
			if ( preg_match( '#/uploads/2022/07/Bia-2-2#i', $tag ) ) {
				$small = ccd_perf_ensure_bia_avatar_small( 288 );
				if ( $small ) {
					$upload = wp_upload_dir( null, false );
					$rel    = ltrim( str_replace( '\\', '/', substr( $small, strlen( (string) $upload['basedir'] ) ) ), '/' );
					$url    = trailingslashit( (string) $upload['baseurl'] ) . $rel;
					if ( preg_match( '/\ssrc=(["\'])[^"\']+\1/i', $tag ) ) {
						$tag = preg_replace( '/\ssrc=(["\'])[^"\']+\1/i', ' src="' . esc_url( $url ) . '"', $tag, 1 );
					} else {
						$tag = preg_replace( '/<img\b/i', '<img src="' . esc_url( $url ) . '"', $tag, 1 );
					}
				}
				$tag = preg_replace( '/\swidth=(["\'])[^"\']*\1/i', '', $tag );
				$tag = preg_replace( '/\sheight=(["\'])[^"\']*\1/i', '', $tag );
				$tag = preg_replace( '/<img\b/i', '<img width="72" height="72"', $tag, 1 );
			}
			if ( preg_match( '/\ssrc=(["\'])([^"\']+)\1/i', $tag, $sm ) ) {
				$new = ccd_perf_url_to_webp( $sm[2] );
				if ( $new !== $sm[2] ) {
					$tag = str_replace( $sm[0], ' src=' . $sm[1] . esc_url( $new ) . $sm[1], $tag );
				}
			}
			if ( preg_match( '/\ssrcset=(["\'])([^"\']+)\1/i', $tag, $ss ) ) {
				$parts = array_map( 'trim', explode( ',', $ss[2] ) );
				$out   = array();
				foreach ( $parts as $part ) {
					if ( $part === '' ) {
						continue;
					}
					$bits  = preg_split( '/\s+/', $part, 2 );
					$url   = ccd_perf_url_to_webp( $bits[0] );
					$out[] = $url . ( isset( $bits[1] ) ? ' ' . $bits[1] : '' );
				}
				if ( $out ) {
					$tag = str_replace( $ss[0], ' srcset=' . $ss[1] . esc_attr( implode( ', ', $out ) ) . $ss[1], $tag );
				}
			}
			if ( ! preg_match( '/\swidth=/i', $tag ) || ! preg_match( '/\sheight=/i', $tag ) ) {
				if ( preg_match( '/\ssrc=(["\'])([^"\']+)\1/i', $tag, $sm2 ) ) {
					$upload = wp_upload_dir( null, false );
					$url    = $sm2[2];
					if ( ! empty( $upload['baseurl'] ) && str_starts_with( $url, (string) $upload['baseurl'] ) ) {
						$rel = ltrim( str_replace( '\\', '/', substr( $url, strlen( (string) $upload['baseurl'] ) ) ), '/' );
						$rel = (string) preg_replace( '/\?.*$/', '', $rel );
						$abs = trailingslashit( (string) $upload['basedir'] ) . $rel;
						if ( is_readable( $abs ) ) {
							$size = @getimagesize( $abs );
							if ( is_array( $size ) && ! empty( $size[0] ) && ! empty( $size[1] ) ) {
								if ( ! preg_match( '/\swidth=/i', $tag ) ) {
									$tag = preg_replace( '/<img\b/i', '<img width="' . (int) $size[0] . '"', $tag, 1 );
								}
								if ( ! preg_match( '/\sheight=/i', $tag ) ) {
									$tag = preg_replace( '/<img\b/i', '<img height="' . (int) $size[1] . '"', $tag, 1 );
								}
							}
						}
					}
				}
			}
			return $tag;
		},
		$html
	);
}

add_filter( 'the_content', 'ccd_perf_rewrite_img_html', 20 );
add_filter( 'post_thumbnail_html', 'ccd_perf_rewrite_img_html', 20 );
add_filter( 'get_custom_logo', 'ccd_perf_rewrite_img_html', 20 );

/**
 * Captura markup do popup Noptin (fora de the_content) para dims do avatar.
 *
 * @param string $html Buffer HTML.
 * @return string
 */
function ccd_perf_buffer_img_dims( $html ) {
	if ( ! is_string( $html ) || $html === '' || stripos( $html, '<img' ) === false ) {
		return $html;
	}
	return ccd_perf_rewrite_img_html( $html );
}

add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( is_feed() || is_robots() || is_trackback() ) {
			return;
		}
		ob_start( 'ccd_perf_buffer_img_dims' );
	},
	0
);

/**
 * One-shot: WebP LCP + avatar Bia 288px.
 */
add_action(
	'init',
	static function () {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}
		$flag = 'ccd_perf_assets_v2';
		if ( get_option( $flag ) === '1' ) {
			return;
		}
		$roll = is_user_logged_in() || ( wp_rand( 1, 40 ) === 1 );
		if ( ! $roll ) {
			return;
		}
		$upload = wp_upload_dir( null, false );
		if ( empty( $upload['basedir'] ) ) {
			return;
		}
		$base = trailingslashit( (string) $upload['basedir'] );
		$ok   = 0;
		foreach ( array( '2022/07/INICIAL.jpg', '2022/07/INICIAL-240x300.jpg', '2022/07/Bia-2-2.jpg' ) as $rel ) {
			if ( ccd_perf_ensure_webp( $base . $rel ) ) {
				++$ok;
			}
		}
		if ( ccd_perf_ensure_bia_avatar_small( 288 ) ) {
			++$ok;
		}
		if ( $ok > 0 ) {
			update_option( $flag, '1', false );
			if ( function_exists( 'ccd_page_cache_purge_all' ) ) {
				ccd_page_cache_purge_all();
			}
		}
	},
	20
);
