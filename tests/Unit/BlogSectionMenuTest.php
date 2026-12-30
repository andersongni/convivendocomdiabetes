<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BlogSectionMenuTest extends TestCase {
	private const FLAGS = array( 'is_search', 'is_404', 'is_category', 'is_singular', 'is_home', 'is_front_page' );

	protected function setUp(): void {
		parent::setUp();
		$this->reset();
		$GLOBALS['ccd_test']['options']['page_for_posts'] = '1445';
	}

	protected function tearDown(): void {
		$this->reset();
		unset( $GLOBALS['ccd_test']['options']['page_for_posts'] );
		parent::tearDown();
	}

	private function reset(): void {
		foreach ( self::FLAGS as $k ) {
			$GLOBALS['ccd_test'][ $k ] = false;
		}
	}

	private function item( int $id = 1445, string $object = 'page' ): object {
		return (object) array( 'type' => 'post_type', 'object' => $object, 'object_id' => (string) $id );
	}

	public function test_blog_item_is_active_on_category_and_post(): void {
		foreach ( array( 'is_category', 'is_singular' ) as $flag ) {
			$this->reset();
			$GLOBALS['ccd_test'][ $flag ] = true;
			$this->assertContains( 'current-menu-item', ccd_a11y_blog_section_classes( array(), $this->item() ) );
			$this->assertSame( 'true', ccd_a11y_blog_section_atts( array(), $this->item() )['aria-current'] );
			$this->assertSame( array(), ccd_a11y_blog_section_classes( array(), $this->item( 99 ) ) );
			$this->assertSame( array(), ccd_a11y_blog_section_classes( array(), $this->item( 1445, 'post' ) ) );
		}
	}

	public function test_blog_item_stays_off_elsewhere(): void {
		foreach ( array( 'is_search', 'is_404', 'is_home', 'is_front_page' ) as $flag ) {
			$this->reset();
			$GLOBALS['ccd_test'][ $flag ] = true;
			$this->assertSame( array(), ccd_a11y_blog_section_classes( array(), $this->item() ) );
			$this->assertSame( array(), ccd_a11y_blog_section_atts( array(), $this->item() ) );
		}

		$this->reset();
		$GLOBALS['ccd_test']['is_search']   = true;
		$GLOBALS['ccd_test']['is_category'] = true;
		$this->assertFalse( ccd_a11y_is_blog_section_item( $this->item() ) );

		$this->reset();
		$GLOBALS['ccd_test']['is_category']               = true;
		$GLOBALS['ccd_test']['options']['page_for_posts'] = '0';
		$this->assertFalse( ccd_a11y_is_blog_section_item( $this->item( 0 ) ) );
	}
}
