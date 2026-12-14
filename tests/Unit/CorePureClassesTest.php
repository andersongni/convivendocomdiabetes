<?php

declare(strict_types=1);

namespace Ccd\Tests\Unit;

use Ccd\EditorialFreeze;
use Ccd\EnvUrlRewrite;
use Ccd\PageCacheEarly;
use Ccd\PageCacheGuard;
use Ccd\StagingHttpAuth;
use PHPUnit\Framework\TestCase;

final class CorePureClassesTest extends TestCase {
	public function testStagingHttpAuthFlagAndHealth(): void {
		$this->assertFalse( StagingHttpAuth::flagEnabled( false ) );
		$this->assertFalse( StagingHttpAuth::flagEnabled( null ) );
		$this->assertFalse( StagingHttpAuth::flagEnabled( '' ) );
		$this->assertFalse( StagingHttpAuth::flagEnabled( '0' ) );
		$this->assertTrue( StagingHttpAuth::flagEnabled( '1' ) );
		$this->assertTrue( StagingHttpAuth::flagEnabled( 'TRUE' ) );
		$this->assertTrue( StagingHttpAuth::flagEnabled( ' yes ' ) );
		$this->assertTrue( StagingHttpAuth::isHealthPath( '/ccdhealth' ) );
		$this->assertTrue( StagingHttpAuth::isHealthPath( '/ccdready/' ) );
		$this->assertFalse( StagingHttpAuth::isHealthPath( '/' ) );
		// Mata PregMatchRemoveCaret.
		$this->assertFalse( StagingHttpAuth::isHealthPath( '/prefix/ccdhealth' ) );
		$this->assertFalse( StagingHttpAuth::isHealthPath( 'ccdhealth' ) );
	}

	public function testStagingHttpAuthAuthorized(): void {
		$this->assertTrue( StagingHttpAuth::isAuthorized( '', '', 'a', 'b' ) );
		// Mata LogicalOr → && (auth off se só user ou só pass vazio).
		$this->assertTrue( StagingHttpAuth::isAuthorized( '', 'p', 'a', 'b' ) );
		$this->assertTrue( StagingHttpAuth::isAuthorized( 'u', '', 'a', 'b' ) );
		$this->assertTrue( StagingHttpAuth::isAuthorized( 'u', 'p', 'u', 'p' ) );
		$this->assertFalse( StagingHttpAuth::isAuthorized( 'u', 'p', 'u', 'x' ) );
		$this->assertFalse( StagingHttpAuth::isAuthorized( 'u', 'p', 'x', 'p' ) );
	}

	public function testPageCacheEarlyDecisions(): void {
		$server = array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/blog/' );
		$this->assertTrue( PageCacheEarly::shouldAttemptServe( array(), array(), $server ) );
		$this->assertFalse( PageCacheEarly::shouldAttemptServe( array(), array(), array( 'REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/' ) ) );
		$this->assertFalse( PageCacheEarly::shouldAttemptServe( array( 's' => 'x' ), array(), $server ) );
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array( 'wordpress_logged_in_abc' => '1' ),
				$server
			)
		);
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array( 'comment_author_1' => 'x' ),
				$server
			)
		);
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array( 'woocommerce_cart_hash' => 'x' ),
				$server
			)
		);
		// Cookie inocente: serve OK (mata negações de LogicalOr nos prefixes).
		$this->assertTrue(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array( 'other_cookie' => '1' ),
				$server
			)
		);
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/login' )
			)
		);
		// Trailing slash — exige rtrim.
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/login/' )
			)
		);
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/sitemap.xml' )
			)
		);
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/style.xsl' )
			)
		);
		$this->assertFalse(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/foo-sitemap-bar' )
			)
		);
		$this->assertTrue(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/posts.xml.bak' )
			)
		);
		// CastString em REQUEST_METHOD: objeto que stringifica para GET.
		$get_method = new class() {
			public function __toString(): string {
				return 'GET';
			}
		};
		$this->assertTrue(
			PageCacheEarly::shouldAttemptServe(
				array(),
				array(),
				array( 'REQUEST_METHOD' => $get_method, 'REQUEST_URI' => '/ok' )
			)
		);
		$this->assertSame( md5( 'ex.test|/a' ), PageCacheEarly::cacheKey( 'EX.TEST', '/a' ) );
		$this->assertFalse( PageCacheEarly::isFresh( false, time(), 10 ) );
		// false como 0 passaria TTL amplo — early return deve vencer.
		$this->assertFalse( PageCacheEarly::isFresh( false, 5, 10 ) );
		$now = 1000;
		$this->assertTrue( PageCacheEarly::isFresh( 990, $now, 20 ) );
		$this->assertFalse( PageCacheEarly::isFresh( 900, $now, 20 ) );
		// Fronteira <= vs < .
		$this->assertTrue( PageCacheEarly::isFresh( 990, $now, 10 ) );
		$this->assertFalse( PageCacheEarly::isFresh( 989, $now, 10 ) );
	}

	public function testEditorialFreeze(): void {
		$this->assertFalse( EditorialFreeze::writesAllowed( null, null ) );
		$this->assertFalse( EditorialFreeze::writesAllowed( false, false ) );
		$this->assertTrue( EditorialFreeze::writesAllowed( true, null ) );
		$this->assertTrue( EditorialFreeze::writesAllowed( null, true ) );
	}

	public function testEnvUrlRewrite(): void {
		$this->assertSame(
			array( 'www.convivendocomdiabetes.com', 'convivendocomdiabetes.com' ),
			EnvUrlRewrite::legacyHosts()
		);
		$base = EnvUrlRewrite::homeBase( 'https://example.test/', null, array(), array() );
		$this->assertSame( 'https://example.test', $base );
		$base2 = EnvUrlRewrite::homeBase( null, 'http://site.test/', array(), array() );
		$this->assertSame( 'http://site.test', $base2 );
		$base3 = EnvUrlRewrite::homeBase( null, null, array( 'WP_HOME' => 'https://env.test/' ), array() );
		$this->assertSame( 'https://env.test', $base3 );
		$base4 = EnvUrlRewrite::homeBase(
			null,
			null,
			array(),
			array( 'HTTPS' => 'on', 'HTTP_HOST' => 'Local.Host' )
		);
		$this->assertSame( 'https://local.host', $base4 );
		$base5 = EnvUrlRewrite::homeBase(
			null,
			null,
			array(),
			array( 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_HOST' => 'proxy.test' )
		);
		$this->assertSame( 'https://proxy.test', $base5 );
		// HTTPS vazio não deve virar https (mata LogicalAnd→||).
		$base6 = EnvUrlRewrite::homeBase(
			null,
			null,
			array(),
			array( 'HTTPS' => '', 'HTTP_HOST' => 'plain.test' )
		);
		$this->assertSame( 'http://plain.test', $base6 );
		$base7 = EnvUrlRewrite::homeBase(
			null,
			null,
			array(),
			array( 'HTTPS' => 'off', 'HTTP_HOST' => 'off.test' )
		);
		$this->assertSame( 'http://off.test', $base7 );
		// X-Forwarded-Proto "http" não deve ativar https (mata && → || no segundo termo).
		$base8 = EnvUrlRewrite::homeBase(
			null,
			null,
			array(),
			array( 'HTTP_X_FORWARDED_PROTO' => 'http', 'HTTP_HOST' => 'fwd.test' )
		);
		$this->assertSame( 'http://fwd.test', $base8 );

		$hosts = EnvUrlRewrite::sourceHosts(
			'https://ccd-staging.example',
			array( '', 'ccd-staging.example' ),
			array(
				'RAILWAY_PUBLIC_DOMAIN' => 'https://old.up.railway.app/path',
				'RAILWAY_STATIC_URL'    => 'https://', // host vazio após normalizar
				'RAILWAY_SERVICE_CONVIVENDOCOMDIABETES_URL' => false,
			)
		);
		$this->assertContains( 'convivendocomdiabetes.com', $hosts );
		$this->assertContains( 'old.up.railway.app', $hosts );
		$this->assertNotContains( 'ccd-staging.example', $hosts );
		$this->assertNotContains( '', $hosts );

		// Host não-string (simula falha de preg_replace) é ignorado.
		$GLOBALS['ccd_test']['env_url_rewrite_host'] = null;
		$hosts_null = EnvUrlRewrite::sourceHosts(
			'https://ccd-staging.example',
			array(),
			array( 'RAILWAY_PUBLIC_DOMAIN' => 'https://ghost.example' )
		);
		$this->assertNotContains( 'ghost.example', $hosts_null );
		unset( $GLOBALS['ccd_test']['env_url_rewrite_host'] );

		$html = 'See https://convivendocomdiabetes.com/blog and http://www.convivendocomdiabetes.com/x';
		$out  = EnvUrlRewrite::rewrite( $html, 'https://stg.example', array( 'convivendocomdiabetes.com', 'www.convivendocomdiabetes.com' ) );
		$this->assertStringContainsString( 'https://stg.example/blog', $out );
		$this->assertSame( '', EnvUrlRewrite::rewrite( '', 'https://stg.example', array() ) );
		$this->assertSame( 'x', EnvUrlRewrite::rewrite( 'x', '', array() ) );

		$local = EnvUrlRewrite::rewrite(
			'https://localhost/a https://127.0.0.1/b',
			'http://localhost:8080',
			array()
		);
		$this->assertStringContainsString( 'http://localhost/a', $local );

		$https_up = EnvUrlRewrite::rewrite(
			'http://stg.example/p',
			'https://stg.example',
			array()
		);
		$this->assertStringContainsString( 'https://stg.example/p', $https_up );

		// rewrite: base vazio devolve texto (mata || → &&).
		$this->assertSame( 'keep', EnvUrlRewrite::rewrite( 'keep', '', array() ) );
		$this->assertSame( '', EnvUrlRewrite::rewrite( '', 'https://x.example', array() ) );
		// Com hosts de origem, base vazia NÃO pode reescrever (mata || → &&).
		$this->assertSame(
			'http://evil.example/x',
			EnvUrlRewrite::rewrite( 'http://evil.example/x', '', array( 'evil.example' ) )
		);

		// http base não deve “upgradar” hosts estranhos; localhost em texto com base http://app.test.
		$no_upgrade = EnvUrlRewrite::rewrite(
			'http://cdn.example/a',
			'http://app.test',
			array()
		);
		$this->assertStringContainsString( 'http://cdn.example/a', $no_upgrade );

		// Base "https://" (host vazio): não pode upgradar http:// genérico (mata && → ||).
		$https_empty_host = EnvUrlRewrite::rewrite(
			'See http://cdn.example/a',
			'https://',
			array()
		);
		$this->assertStringContainsString( 'http://cdn.example/a', $https_empty_host );

		// Downgrade localhost só em base http local.
		$down_127 = EnvUrlRewrite::rewrite(
			'https://127.0.0.1/x',
			'http://127.0.0.1',
			array()
		);
		$this->assertStringContainsString( 'http://127.0.0.1/x', $down_127 );

		// Base https://localhost NÃO deve forçar downgrade do próprio host.
		$keep_https_local = EnvUrlRewrite::rewrite(
			'https://localhost/a',
			'https://localhost',
			array()
		);
		$this->assertStringContainsString( 'https://localhost/a', $keep_https_local );

		// Base http remota não deve reescrever https://localhost no texto
		// (mata negações de LogicalOr no predicado local).
		$remote_http = EnvUrlRewrite::rewrite(
			'https://localhost/z',
			'http://app.example',
			array()
		);
		$this->assertStringContainsString( 'https://localhost/z', $remote_http );
	}

	public function testPageCacheGuardPerfNonStringBranch(): void {
		$this->assertTrue( PageCacheGuard::htmlLooksPrivate( 'Privado: x' ) );
		$this->assertFalse( PageCacheGuard::htmlLooksPrivate( '' ) );
		$this->assertNull( PageCacheGuard::cacheControlValue( true, false ) );
		$this->assertStringContainsString( 'private', (string) PageCacheGuard::cacheControlValue( false, true ) );
		$this->assertSame( '42', PageCacheGuard::cacheControlValue( false, false, 42 ) );
		$this->assertSame( 'custom', PageCacheGuard::cacheControlValue( false, false, 'custom' ) );
	}
}
