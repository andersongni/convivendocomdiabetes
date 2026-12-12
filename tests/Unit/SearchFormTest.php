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
}
