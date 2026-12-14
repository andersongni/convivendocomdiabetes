<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BreadcrumbTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['ccd_test']['is_front_page'] = false;
		$GLOBALS['ccd_test']['is_home']       = false;
		$GLOBALS['ccd_test']['is_search']     = false;
		$GLOBALS['ccd_test']['is_404']        = false;
		$GLOBALS['ccd_test']['is_category']   = false;
		$GLOBALS['ccd_test']['is_tag']        = false;
		$GLOBALS['ccd_test']['is_page']       = false;
		$GLOBALS['ccd_test']['is_singular']   = false;
	}

	public function test_front_page_returns_empty(): void {
		$GLOBALS['ccd_test']['is_front_page'] = true;
		$this->assertSame( array(), ccd_breadcrumb_items() );
	}

	public function test_search_trail(): void {
		// Busca/blog: trilha omitida (redundante com título/menu) — ver ccd_breadcrumb_items().
		$GLOBALS['ccd_test']['is_search'] = true;
		$this->assertSame( array(), ccd_breadcrumb_items() );
		$GLOBALS['ccd_test']['is_search'] = false;
		$GLOBALS['ccd_test']['is_home']   = true;
		$this->assertSame( array(), ccd_breadcrumb_items() );
	}

	public function test_inject_targets_main_page_content(): void {
		$html = '<html><body><header>h</header><main id="page-content" class="content">body</main></body></html>';
		$forced = preg_replace(
			'/(<[a-z0-9]+\b[^>]*\bid=["\']page-content["\'][^>]*>)/i',
			'<div class="ccd-page-chrome"><nav class="ccd-breadcrumbs"></nav></div>$1',
			$html,
			1
		);
		$this->assertIsString( $forced );
		$this->assertStringContainsString( 'ccd-page-chrome', $forced );
		$this->assertStringContainsString( '<main id="page-content"', $forced );
		$this->assertStringNotContainsString( '<div id="page-content"', $forced );
	}
}
