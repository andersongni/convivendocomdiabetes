<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SearchFormTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['ccd_test']['is_search']    = false;
		$GLOBALS['ccd_test']['search_query'] = '';
	}

	public function test_form_html_has_accessible_contract(): void {
		$html = ccd_search_form_html( 'results' );

		$this->assertStringContainsString( 'role="search"', $html );
		$this->assertStringContainsString( 'type="search"', $html );
		$this->assertStringContainsString( 'name="s"', $html );
		$this->assertStringContainsString( 'Buscar no site', $html );
		$this->assertStringContainsString( 'type="submit"', $html );
		$this->assertMatchesRegularExpression( '/for="ccd-search-results-field"/', $html );
		$this->assertMatchesRegularExpression( '/id="ccd-search-results-field"/', $html );
	}

	public function test_inline_control_is_icon_only_with_aria(): void {
		$html = ccd_search_inline_control_html( 'header' );

		$this->assertStringContainsString( 'aria-label="Buscar"', $html );
		$this->assertStringContainsString( 'aria-expanded="false"', $html );
		$this->assertStringContainsString( 'aria-controls="ccd-search-header-panel"', $html );
		$this->assertStringContainsString( 'aria-hidden="true"', $html );
		$this->assertStringContainsString( 'ccd-nav-search__icon', $html );
		$this->assertStringContainsString( 'placeholder="Buscar…"', $html );
		$this->assertStringNotContainsString( 'ccd-nav-search__toggle-label', $html );
		$this->assertStringNotContainsString( 'ccd-nav-search__panel', $html );
		$this->assertStringNotContainsString( ' hidden>', $html );
		$this->assertMatchesRegularExpression( '/type="button"/', $html );
	}

	public function test_fallback_page_menu_injects_desktop_and_mobile_search(): void {
		$menu = '<div class="menu"><ul id="main_menu" class="main-menu"><li><a href="/">Home</a></li></ul></div>';
		$out  = ccd_search_wp_page_menu( $menu, array( 'menu_id' => 'mainmenu_container' ) );
		$this->assertStringContainsString( 'ccd-nav-search--desktop', $out );
		$this->assertStringContainsString( 'ccd-nav-search--mobile', $out );
		$this->assertStringContainsString( 'aria-label="Buscar"', $out );
		// Idempotente.
		$again = ccd_search_wp_page_menu( $out, array( 'menu_id' => 'mainmenu_container' ) );
		$this->assertSame( 1, substr_count( $again, 'ccd-nav-search--desktop' ) );
		$this->assertSame( 1, substr_count( $again, 'ccd-nav-search--mobile' ) );
	}

	public function test_hero_title_escapes_term(): void {
		$GLOBALS['ccd_test']['is_search']    = true;
		$GLOBALS['ccd_test']['search_query'] = '<script>x</script>';

		$out = ccd_search_hero_title( 'ignored' );

		$this->assertStringNotContainsString( '<script>', $out );
		$this->assertStringContainsString( '&lt;script&gt;', $out );
	}

	public function test_strip_theme_none_removes_english_block_only(): void {
		$GLOBALS['ccd_test']['is_search'] = true;
		$html                             = '<html><body><div id="page-content">'
			. '<div id="post-0" class="x"><div class="post-content-single">'
			. '<h3 class="page-title">Nothing Found</h3><p>It seems...</p>'
			. '<form class="search-form"></form></div></div>'
			. '<div class="ccd-keep">ok</div></div></body></html>';

		$out = ccd_search_strip_theme_none_html( $html );

		$this->assertStringNotContainsString( 'Nothing Found', $out );
		$this->assertStringContainsString( 'ccd-keep', $out );
		$this->assertGreaterThan( 40, strlen( $out ) );
	}

	public function test_strip_theme_none_preserves_results_without_english_block(): void {
		$GLOBALS['ccd_test']['is_search'] = true;
		$html                             = str_repeat( '<div id="post-9"><div class="post-content-single"><h3 class="page-title">Diabetes</h3><p>x</p></div></div>', 40 );

		$out = ccd_search_strip_theme_none_html( $html );

		$this->assertSame( $html, $out );
	}

	public function test_strip_theme_none_noop_outside_search(): void {
		$GLOBALS['ccd_test']['is_search'] = false;
		$html                             = '<div>Nothing Found</div>';
		$this->assertSame( $html, ccd_search_strip_theme_none_html( $html ) );
	}

	public function test_read_more_link_has_accessible_name(): void {
		$html = ccd_search_read_more_link( 'https://example.test/post/', 'Glicemia em jejum' );
		$this->assertStringContainsString( 'class="read-more ccd-read-more"', $html );
		$this->assertStringContainsString( 'aria-label="Leia mais: Glicemia em jejum"', $html );
		$this->assertStringContainsString( '>Leia mais</a>', $html );
		$this->assertSame( '', ccd_search_read_more_link( '', 'x' ) );
	}

	public function test_ensure_excerpt_always_appends_read_more_on_search(): void {
		$GLOBALS['ccd_test']['is_search']   = true;
		$GLOBALS['ccd_test']['is_singular'] = false;
		$GLOBALS['ccd_test']['permalink']   = 'https://example.test/glicemia/';
		$GLOBALS['ccd_test']['post_title']  = 'Glicemia';

		$out = ccd_search_ensure_excerpt_read_more( 'Resumo curto sem link.' );

		$this->assertStringContainsString( 'Resumo curto sem link.', $out );
		$this->assertStringContainsString( 'read-more', $out );
		$this->assertStringContainsString( 'Leia mais: Glicemia', $out );

		$again = ccd_search_ensure_excerpt_read_more( $out );
		$this->assertSame( 1, substr_count( $again, 'ccd-read-more' ) );
	}

	public function test_wrap_excerpt_separates_read_more_from_text(): void {
		$GLOBALS['ccd_test']['is_search'] = true;
		$html                             = 'Texto do card. <a class="read-more ccd-read-more" href="/x/" aria-label="Leia mais: X">Leia mais</a>';
		$out                              = ccd_search_wrap_excerpt_read_more( $html );
		$this->assertStringContainsString( '<span class="ccd-excerpt-text">Texto do card.</span>', $out );
		$this->assertStringContainsString( 'class="read-more ccd-read-more"', $out );
	}

	public function test_wrap_excerpt_accepts_wpautop_paragraph_wrapper(): void {
		$GLOBALS['ccd_test']['is_search'] = true;
		$html                             = '<p>Texto do card. &hellip; <a class="read-more ccd-read-more" href="/x/" aria-label="Leia mais: X">Leia mais</a></p>' . "\n";
		$out                              = ccd_search_wrap_excerpt_read_more( $html );
		$this->assertStringStartsWith( '<p><span class="ccd-excerpt-text">Texto do card. &hellip;</span> <a class="read-more ccd-read-more"', $out );
		$this->assertStringEndsWith( '</a></p>', $out );
		$this->assertSame( 1, substr_count( $out, 'ccd-excerpt-text' ) );
	}

	public function test_wrap_excerpt_keeps_only_link_when_text_is_empty(): void {
		$GLOBALS['ccd_test']['is_search'] = true;
		$html                             = '<p><a class="read-more ccd-read-more" href="/x/">Leia mais</a></p>';
		$this->assertSame( $html, ccd_search_wrap_excerpt_read_more( $html ) );
	}
}
