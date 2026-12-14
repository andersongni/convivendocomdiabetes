<?php
/**
 * Plugin Name: CCD Soft Navigation
 * Description: Prefetch do menu + offset do hero. Sem interceptar cliques (navegacao nativa).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() || is_preview() || is_customize_preview() ) {
			return;
		}

		$handle = 'ccd-soft-nav';
		// 1.3.1: offset só no CSS; neutraliza mesmerizeSetHeaderTopSpacing (reflow pós-paint).
		wp_register_script( $handle, false, array( 'jquery' ), '1.3.1', true );
		wp_enqueue_script( $handle );
		/* Antes do inline do tema em jquery: no-op da função que o tema redefine. */
		wp_add_inline_script(
			'jquery',
			'window.ccdHeaderOffsetLocked=true;',
			'before'
		);
		wp_add_inline_script(
			$handle,
			<<<'JS'
(function () {
	if (window.ccdSoftNavBooted) return;
	window.ccdSoftNavBooted = true;

	/* Substitui o setHeaderTopSpacing do tema (inline em jquery) após ele registrar. */
	function lockHeaderSpacing() {
		window.mesmerizeSetHeaderTopSpacing = function () {
			/* no-op: padding-top vem de --ccd-header-offset (!important) no CSS. */
		};
	}
	lockHeaderSpacing();
	/* Tema agenda DomReady+setTimeout(100); reforça no-op depois disso. */
	setTimeout(lockHeaderSpacing, 0);
	setTimeout(lockHeaderSpacing, 120);
	setTimeout(lockHeaderSpacing, 250);

	function syncHeaderOffset() {
		var headerTop = document.querySelector('#page-top, .header-top');
		if (!headerTop) return;
		var height = Math.ceil(headerTop.getBoundingClientRect().height);
		if (!height) return;
		var offset = height + 8;
		var cur = getComputedStyle(document.documentElement).getPropertyValue('--ccd-header-offset').trim();
		var curPx = cur ? parseFloat(cur) : NaN;
		if (!isNaN(curPx) && Math.abs(curPx - offset) <= 2) {
			return;
		}
		document.documentElement.style.setProperty('--ccd-header-offset', offset + 'px');
	}
	window.ccdSyncHeaderOffset = syncHeaderOffset;

	var resizeTimer = null;
	window.addEventListener('resize', function () {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(syncHeaderOffset, 100);
	});
})();
JS
		);
	},
	5
);

/**
 * CSS do hero + prefetch nativo dos destinos do menu.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_admin() ) {
			return;
		}

		$logo_url = '';
		$custom_logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( $custom_logo_id ) {
			$logo_src = wp_get_attachment_image_src( $custom_logo_id, 'medium' );
			if ( ! is_array( $logo_src ) || empty( $logo_src[0] ) ) {
				$logo_src = wp_get_attachment_image_src( $custom_logo_id, 'full' );
			}
			if ( is_array( $logo_src ) && ! empty( $logo_src[0] ) ) {
				$logo_url = (string) $logo_src[0];
			}
		}
		if ( $logo_url === '' ) {
			$logo_url = content_url( 'uploads/2022/07/LOGO-CONVIVENDO-COM-DIABETES-5-300x90.png' );
		}

		echo '<link rel="preload" as="image" href="' . esc_url( $logo_url ) . '" fetchpriority="high">' . "\n";

		echo <<<'CSS'
<style id="ccd-soft-nav">
/*
 * Menu absolute sobre o hero — padding estável no first paint.
 * 7.1875rem (115px) = altura medida do #page-top + folga (sem JS pós-paint).
 */
:root {
	--ccd-header-offset: 7.1875rem;
}
.header-wrapper .header-homepage,
.header-wrapper .header {
	padding-top: var(--ccd-header-offset) !important;
	box-sizing: border-box;
}
#page-top,
#page-top .navigation-bar {
	pointer-events: auto !important;
	z-index: 10050 !important;
}
@media (max-width: 767px) {
	:root {
		--ccd-header-offset: 6.5rem;
	}
}
</style>
CSS;

		$locations = get_nav_menu_locations();
		$menu_id   = isset( $locations['primary'] ) ? (int) $locations['primary'] : 0;
		if ( ! $menu_id && is_array( $locations ) ) {
			foreach ( $locations as $id ) {
				$menu_id = (int) $id;
				if ( $menu_id ) {
					break;
				}
			}
		}

		$urls = array();
		if ( $menu_id ) {
			$items = wp_get_nav_menu_items( $menu_id );
			if ( is_array( $items ) ) {
				$home = home_url( '/' );
				foreach ( $items as $item ) {
					if ( empty( $item->url ) || (int) $item->menu_item_parent ) {
						continue;
					}
					$url = esc_url_raw( $item->url );
					if ( ! $url ) {
						continue;
					}
					if ( strpos( $url, $home ) !== 0 && strpos( $url, home_url() ) !== 0 ) {
						continue;
					}
					$urls[] = $url;
				}
			}
		}
		$urls = array_values( array_unique( $urls ) );

		if ( $urls ) {
			$specs = array(
				'prefetch' => array(
					array(
						'source'    => 'list',
						'urls'      => $urls,
						'eagerness' => 'moderate',
					),
				),
			);
			echo '<script type="speculationrules">' .
				wp_json_encode( $specs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) .
				'</script>' . "\n";
		}
	},
	101
);
