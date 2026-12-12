<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Contrato D-1: migrações SEO não escrevem com o congelamento ativo.
 * Com unlock simulado (só em teste), claim/lock/drift continuam válidos.
 */
final class SeoMigrationContractTest extends TestCase {
	protected function setUp(): void {
		ccd_test_reset_state();
	}

	public function testEditorialWritesAllowedDefaultsToFalse(): void {
		$this->assertFalse(ccd_editorial_writes_allowed());
	}

	public function testEditorialApplyIsNoopOnPublicFront(): void {
		$GLOBALS['ccd_test']['is_admin'] = false;
		$GLOBALS['ccd_test']['doing_cron'] = false;

		ccd_seo_editorial_apply();

		$this->assertArrayNotHasKey('ccd_seo_editorial', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_term_calls']);
		$this->assertNotContains('ccd_seo_editorial', $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testBoostApplyIsNoopOnPublicFront(): void {
		$GLOBALS['ccd_test']['is_admin'] = false;
		$GLOBALS['ccd_test']['doing_cron'] = false;

		ccd_seo_boost_apply();

		$this->assertArrayNotHasKey('ccd_seo_boost', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertNotContains('ccd_seo_boost', $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testEditorialApplyNoopWhenAlreadyMigratedEvenIfUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = true;
		$GLOBALS['ccd_test']['options']['ccd_seo_editorial'] = CCD_SEO_EDITORIAL_VERSION;

		ccd_seo_editorial_apply();

		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testEditorialApplyClaimsVersionBeforeWorkOnAdminWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = true;

		ccd_seo_editorial_apply();

		$this->assertSame(CCD_SEO_EDITORIAL_VERSION, get_option('ccd_seo_editorial'));
		$this->assertContains('ccd_seo_editorial', $GLOBALS['ccd_test']['update_option_log']);
		$this->assertSame('ccd_seo_editorial', $GLOBALS['ccd_test']['update_option_log'][0]);
	}

	public function testBoostApplyClaimsVersionBeforeWorkOnAdminWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = true;

		ccd_seo_boost_apply();

		$this->assertSame(CCD_SEO_BOOST_VERSION, get_option('ccd_seo_boost'));
		$this->assertContains('ccd_seo_boost', $GLOBALS['ccd_test']['update_option_log']);
		$this->assertSame('ccd_seo_boost', $GLOBALS['ccd_test']['update_option_log'][0]);
	}

	public function testEditorialApplyAllowedOnCronWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['doing_cron'] = true;

		ccd_seo_editorial_apply();

		$this->assertSame(CCD_SEO_EDITORIAL_VERSION, get_option('ccd_seo_editorial'));
	}

	public function testEditorialApplySkipsAjaxEvenWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = true;
		$GLOBALS['ccd_test']['doing_ajax'] = true;

		ccd_seo_editorial_apply();

		$this->assertArrayNotHasKey('ccd_seo_editorial', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
	}

	public function testEditorialApplySkipsWhenMigratingLockHeldWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = true;
		set_transient('ccd_seo_editorial_migrating', 1, 60);

		ccd_seo_editorial_apply();

		$this->assertArrayNotHasKey('ccd_seo_editorial', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
	}

	public function testEditorialApplyForceIsNoopUnderFreeze(): void {
		$GLOBALS['ccd_test']['is_admin'] = false;
		$GLOBALS['ccd_test']['doing_cron'] = false;

		ccd_seo_editorial_apply(true);

		$this->assertArrayNotHasKey('ccd_seo_editorial', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testBoostApplyForceIsNoopUnderFreeze(): void {
		$GLOBALS['ccd_test']['is_admin'] = false;
		$GLOBALS['ccd_test']['doing_cron'] = false;

		ccd_seo_boost_apply(true);

		$this->assertArrayNotHasKey('ccd_seo_boost', $GLOBALS['ccd_test']['options']);
		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testEditorialApplyForceWorksWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = false;
		$GLOBALS['ccd_test']['doing_cron'] = false;

		ccd_seo_editorial_apply(true);

		$this->assertSame(CCD_SEO_EDITORIAL_VERSION, get_option('ccd_seo_editorial'));
		$this->assertSame('ccd_seo_editorial', $GLOBALS['ccd_test']['update_option_log'][0]);
	}

	public function testBoostApplyForceWorksWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = false;
		$GLOBALS['ccd_test']['doing_cron'] = false;

		ccd_seo_boost_apply(true);

		$this->assertSame(CCD_SEO_BOOST_VERSION, get_option('ccd_seo_boost'));
		$this->assertSame('ccd_seo_boost', $GLOBALS['ccd_test']['update_option_log'][0]);
	}

	public function testAdminAndCronAreNoopUnderFreeze(): void {
		$GLOBALS['ccd_test']['is_admin'] = true;
		ccd_seo_editorial_apply();
		ccd_seo_boost_apply();
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);

		ccd_test_reset_state();
		$GLOBALS['ccd_test']['doing_cron'] = true;
		ccd_seo_editorial_apply();
		ccd_seo_boost_apply();
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);
	}

	public function testEditorialApplyNoopWhenRedisCacheDriftsBehindMysqlWhenUnlocked(): void {
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$GLOBALS['ccd_test']['is_admin'] = true;
		// Object cache (get_option) atrasado; MySQL já na versão atual.
		$GLOBALS['ccd_test']['options']['ccd_seo_editorial'] = '1';
		$GLOBALS['wpdb']->db_options = array(
			'ccd_seo_editorial' => CCD_SEO_EDITORIAL_VERSION,
		);

		ccd_seo_editorial_apply();

		$this->assertSame(0, $GLOBALS['ccd_test']['update_post_calls']);
		$this->assertSame(array(), $GLOBALS['ccd_test']['update_option_log']);
		$this->assertSame(CCD_SEO_EDITORIAL_VERSION, get_option('ccd_seo_editorial'));
	}
}
