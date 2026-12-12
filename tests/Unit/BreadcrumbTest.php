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
		$GLOBALS['ccd_test']['is_search'] = true;
		$items = ccd_breadcrumb_items();
		$this->assertCount( 2, $items );
		$this->assertSame( 'Início', $items[0]['label'] );
		$this->assertSame( 'Resultados da busca', $items[1]['label'] );
		$this->assertTrue( $items[1]['current'] );
	}
}
