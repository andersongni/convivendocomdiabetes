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
}
