<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MuPluginProceduralLibsTest extends TestCase {
	protected function setUp(): void {
		ccd_test_reset_state();
		putenv( 'WP_HOME=' );
		putenv( 'WP_SITEURL=' );
		unset( $_ENV['WP_HOME'], $_ENV['WP_SITEURL'] );
		$_SERVER = array( 'HTTP_HOST' => 'stg.example', 'HTTPS' => 'on' );
	}

	public function testEnvUrlProceduralWrappers(): void {
		putenv( 'RAILWAY_PUBLIC_DOMAIN=https://old.up.railway.app' );
		$_ENV['RAILWAY_PUBLIC_DOMAIN'] = 'https://old.up.railway.app';
		$this->assertNotEmpty( ccd_env_url_legacy_hosts() );
		putenv( 'WP_HOME=https://stg.example' );
		$_ENV['WP_HOME'] = 'https://stg.example';
		$this->assertSame( 'https://stg.example', ccd_env_url_home_base() );
		$hosts = ccd_env_url_source_hosts();
		$this->assertIsArray( $hosts );
		$out = ccd_env_url_rewrite( 'https://convivendocomdiabetes.com/x' );
		$this->assertStringContainsString( '/x', $out );
		$this->assertSame( '', ccd_env_url_rewrite( '' ) );
		$this->assertSame( 42, ccd_env_url_rewrite( 42 ) );
	}

	public function testPageCacheLibNonStringCoercion(): void {
		$this->assertFalse( ccd_page_cache_html_looks_private( null ) );
		$this->assertNull( ccd_html_cache_control_value( true, false ) );
	}

	public function testEditorialFreezeLibUsesTestFlag(): void {
		$this->assertFalse( ccd_editorial_writes_allowed() );
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$this->assertTrue( ccd_editorial_writes_allowed() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testEditorialFreezeLibRespectsConstant(): void {
		if ( ! defined( 'CCD_EDITORIAL_WRITES_ALLOW' ) ) {
			define( 'CCD_EDITORIAL_WRITES_ALLOW', true );
		}
		$this->assertTrue( ccd_editorial_writes_allowed() );
	}
}