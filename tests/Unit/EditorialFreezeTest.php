<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WP_Post;

/**
 * Congelamento: save_post / attachment / backfill / hygiene não gravam.
 */
final class EditorialFreezeTest extends TestCase {
	protected function setUp(): void {
		ccd_test_reset_state();
	}

	private function makePost(int $id = 42): WP_Post {
		$p = new WP_Post();
		$p->ID = $id;
		$p->post_type = 'post';
		$p->post_status = 'publish';
		$p->post_title = 'Post de teste freeze';
		$p->post_content = '<p>Corpo sem imagem.</p>';
		$p->post_name = 'post-teste-freeze';
		$GLOBALS['ccd_test']['posts'][$id] = $p;
		return $p;
	}

	private function makeAttachment(int $id = 77): WP_Post {
		$p = new WP_Post();
		$p->ID = $id;
		$p->post_type = 'attachment';
		$p->post_status = 'inherit';
		$p->post_title = 'imagem-teste';
		$p->post_mime_type = 'image/jpeg';
		$p->post_content = '';
		$GLOBALS['ccd_test']['posts'][$id] = $p;
		return $p;
	}

	public function testEnsurePostIsNoopUnderFreeze(): void {
		$this->makePost(42);

		$changed = ccd_seo_ensure_post(42, true);

		$this->assertFalse($changed);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_meta_calls']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertSame('', (string) get_post_meta(42, '_yoast_wpseo_metadesc', true));
		$this->assertSame('', (string) get_post_meta(42, '_yoast_wpseo_focuskw', true));
	}

	public function testEnsureAttachmentAltIsNoopUnderFreeze(): void {
		$this->makeAttachment(77);

		$changed = ccd_seo_ensure_attachment_alt(77);

		$this->assertFalse($changed);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_meta_calls']);
		$this->assertSame('', (string) get_post_meta(77, '_wp_attachment_image_alt', true));
	}

	public function testBackfillStepIsNoopUnderFreeze(): void {
		$done = ccd_seo_content_backfill_step(40);

		$this->assertTrue($done);
		$this->assertArrayNotHasKey('ccd_seo_content', $GLOBALS['ccd_test']['options']);
		$this->assertArrayNotHasKey('ccd_seo_content_state', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_meta_calls']);
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testBackfillIsNoopUnderFreeze(): void {
		$result = ccd_seo_content_backfill();

		$this->assertSame(array('posts' => 0, 'attachments' => 0), $result);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_meta_calls']);
	}

	public function testHygieneStripShortcodesIsNoopUnderFreeze(): void {
		$updated = ccd_plugin_hygiene_strip_shortcodes_from_posts();

		$this->assertSame(0, $updated);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
	}

	public function testEnsurePostWritesWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$this->makePost(42);

		$changed = ccd_seo_ensure_post(42, true);

		$this->assertTrue($changed);
		$this->assertGreaterThan(0, $GLOBALS['ccd_test']['update_post_meta_calls']);
		$this->assertNotSame('', (string) get_post_meta(42, '_yoast_wpseo_metadesc', true));
		$this->assertNotSame('', (string) get_post_meta(42, '_yoast_wpseo_focuskw', true));
	}

	public function testEnsureAttachmentAltWritesWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$this->makeAttachment(77);

		$changed = ccd_seo_ensure_attachment_alt(77);

		$this->assertTrue($changed);
		$this->assertGreaterThan(0, $GLOBALS['ccd_test']['update_post_meta_calls']);
		$this->assertNotSame('', (string) get_post_meta(77, '_wp_attachment_image_alt', true));
	}
}
