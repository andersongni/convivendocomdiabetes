<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Cobertura das libs procedurais (wrappers) no gate modelo A.
 */
final class LibWrappersTest extends TestCase {
	protected function setUp(): void {
		ccd_test_reset_state();
	}

	public function testEditorialFreezeLibBranches(): void {
		$this->assertFalse( ccd_editorial_writes_allowed() );
		$GLOBALS['ccd_test']['editorial_writes_allow'] = true;
		$this->assertTrue( ccd_editorial_writes_allowed() );
		$GLOBALS['ccd_test']['editorial_writes_allow'] = false;
		$this->assertFalse( ccd_editorial_writes_allowed() );
	}

	public function testPageCacheLibWrappers(): void {
		$this->assertTrue( ccd_page_cache_html_looks_private( 'Privado: x' ) );
		$this->assertFalse( ccd_page_cache_html_looks_private( 123 ) ); // cast to ''
		$this->assertNull( ccd_html_cache_control_value( true, false ) );
		$this->assertIsString( ccd_html_cache_control_value( false, false ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testEnvUrlLibUsesWpHomeConstants(): void {
		$root = dirname( __DIR__, 2 );
		require_once $root . '/tests/bootstrap.php';
		if ( ! defined( 'WP_HOME' ) ) {
			define( 'WP_HOME', 'https://staging.example.test' );
		}
		if ( ! defined( 'WP_SITEURL' ) ) {
			define( 'WP_SITEURL', 'https://staging.example.test' );
		}
		$this->assertSame( 'https://staging.example.test', ccd_env_url_home_base() );
	}

	public function testEnvUrlLibWrappers(): void {
		putenv( 'WP_HOME=' );
		unset( $_ENV['WP_HOME'] );
		$_SERVER = array( 'HTTPS' => 'on', 'HTTP_HOST' => 'staging.test' );
		$this->assertIsArray( ccd_env_url_legacy_hosts() );
		$this->assertStringStartsWith( 'https://', ccd_env_url_home_base() );
		putenv( 'RAILWAY_PUBLIC_DOMAIN=https://legacy.up.railway.app' );
		$_ENV['RAILWAY_PUBLIC_DOMAIN'] = 'https://legacy.up.railway.app';
		$this->assertIsArray( ccd_env_url_source_hosts() );
		$out = ccd_env_url_rewrite( 'https://convivendocomdiabetes.com/x' );
		$this->assertIsString( $out );
		$this->assertSame( 123, ccd_env_url_rewrite( 123 ) ); // non-string passthrough
		$this->assertSame( '', ccd_env_url_rewrite( '' ) );
	}

	public function testPageCacheLibPrivateCookieBranches(): void {
		$this->assertNull( ccd_html_cache_control_value( true, true ) );
		$this->assertStringContainsString( 'max-age', (string) ccd_html_cache_control_value( false, false ) );
	}

	/**
	 * require_once das bridges (linhas fora do @codeCoverageIgnore).
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testMuLibRequireLinesCovered(): void {
		$root = dirname( __DIR__, 2 );
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', $root . '/tests/stubs/' );
		}
		if ( ! defined( 'WP_CONTENT_DIR' ) ) {
			define( 'WP_CONTENT_DIR', $root . '/wordpress/wp-content' );
		}
		require_once $root . '/wordpress/wp-content/mu-plugins/ccd-env-urls-lib.php';
		require_once $root . '/wordpress/wp-content/mu-plugins/ccd-page-cache-lib.php';
		$this->assertTrue( function_exists( 'ccd_env_url_rewrite' ) );
		$this->assertTrue( function_exists( 'ccd_page_cache_html_looks_private' ) );
	}
}
