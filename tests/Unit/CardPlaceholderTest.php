<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CardPlaceholderTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		foreach ( array( 'is_admin', 'is_feed', 'is_singular', 'is_home', 'is_archive', 'is_search' ) as $k ) {
			$GLOBALS['ccd_test'][ $k ] = false;
		}
	}

	public function test_listing_detection(): void {
		$this->assertFalse( ccd_card_ph_is_listing() );

		$GLOBALS['ccd_test']['is_home'] = true;
		$this->assertTrue( ccd_card_ph_is_listing() );
		$this->assertTrue( ccd_card_ph_force_placeholder( false ) );

		$GLOBALS['ccd_test']['is_home']    = false;
		$GLOBALS['ccd_test']['is_search'] = true;
		$this->assertTrue( ccd_card_ph_is_listing() );

		$GLOBALS['ccd_test']['is_singular'] = true;
		$this->assertFalse( ccd_card_ph_is_listing() );
		$this->assertFalse( ccd_card_ph_force_placeholder( false ) );
		$this->assertSame( 'x', ccd_card_ph_force_placeholder( 'x' ) );

		$GLOBALS['ccd_test']['is_singular'] = false;
		$GLOBALS['ccd_test']['is_admin']    = true;
		$this->assertFalse( ccd_card_ph_is_listing() );
	}

	public function test_harden_html_hides_placeholder_link_from_a11y_tree_and_tab_order(): void {
		$html = '<a href="/p/" class="post-list-item-thumb ">' . "\n" . '<svg class="mesmerize-post-list-item-thumb-placeholder"></svg></a>';
		$out  = ccd_card_ph_harden_html( $html );
		$this->assertStringContainsString( 'tabindex="-1" aria-hidden="true"', $out );
		$this->assertSame( $out, ccd_card_ph_harden_html( $out ), 'idempotente' );
	}

	public function test_harden_html_does_not_touch_real_thumbnails(): void {
		$html = '<a href="/p/" class="post-list-item-thumb "><img src="/a.jpg" alt=""></a>';
		$this->assertSame( $html, ccd_card_ph_harden_html( $html ) );
		$this->assertSame( 'texto', ccd_card_ph_harden_html( 'texto' ) );
		$this->assertSame( '', ccd_card_ph_harden_html( '' ) );
	}

	public function test_css_has_ratio_and_no_image_without_logo(): void {
		$css = ccd_card_ph_css( '' );
		$this->assertStringContainsString( 'aspect-ratio:3/2', $css );
		$this->assertStringNotContainsString( '--ccd-card-ph-logo:url', $css );
		$with = ccd_card_ph_css( 'https://example.test/logo.png' );
		$this->assertStringContainsString( ':root{--ccd-card-ph-logo:url("https://example.test/logo.png");}', $with );
	}
}
