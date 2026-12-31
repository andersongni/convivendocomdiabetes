<?php
/**
 * Serialize-safe sanitization for Cloud Agent (localhost URL, no PII).
 * Same rules as scripts/staging/sanitize-staging-apply.php, except:
 * - destination URL is the Cloud/local site (default http://localhost:8080)
 * - published Noptin forms stay published (dev parity with localhost)
 *
 * Usage:
 *   php scripts/cloud/sanitize-cloud-apply.php \
 *     --host=db --user=root --pass=... --db=ccd_cloud_sanitize \
 *     --site-url=http://localhost:8080
 */
if ( PHP_SAPI !== 'cli' ) {
	fwrite( STDERR, "CLI only\n" );
	exit( 1 );
}

$opts = getopt( '', array( 'host:', 'user:', 'pass:', 'db:', 'site-url:', 'port::' ) );
$host = $opts['host'] ?? '127.0.0.1';
$user = $opts['user'] ?? 'root';
$pass = $opts['pass'] ?? '';
$db   = $opts['db'] ?? '';
$url  = rtrim( $opts['site-url'] ?? 'http://localhost:8080', '/' );
$port = (int) ( $opts['port'] ?? 3306 );
if ( $db === '' || $url === '' ) {
	fwrite( STDERR, "missing --db or --site-url\n" );
	exit( 1 );
}

$mysqli = @new mysqli( $host, $user, $pass, $db, $port );
if ( $mysqli->connect_errno ) {
	fwrite( STDERR, "connect_fail\n" );
	exit( 1 );
}
$mysqli->set_charset( 'utf8mb4' );

function ccd_cloud_q( mysqli $db, string $sql ): void {
	if ( ! $db->query( $sql ) ) {
		fwrite( STDERR, 'sql_fail=' . $db->error . "\n" );
		exit( 1 );
	}
}

function ccd_cloud_rewrite_deep( $value, array $from, string $to ) {
	if ( is_string( $value ) ) {
		return str_replace( $from, $to, $value );
	}
	if ( is_array( $value ) ) {
		$out = array();
		foreach ( $value as $k => $v ) {
			$out[ $k ] = ccd_cloud_rewrite_deep( $v, $from, $to );
		}
		return $out;
	}
	return $value;
}

function ccd_cloud_maybe_unserialize_str( string $raw ) {
	if ( $raw === '' ) {
		return $raw;
	}
	if ( preg_match( '/^(a|O|s|i|d|b|N):/', $raw ) ) {
		$u = @unserialize( $raw );
		if ( $u !== false || $raw === 'b:0;' ) {
			return $u;
		}
	}
	return $raw;
}

function ccd_cloud_maybe_serialize_val( $value ): string {
	if ( is_array( $value ) || is_object( $value ) ) {
		return serialize( $value );
	}
	if ( is_bool( $value ) ) {
		return serialize( $value );
	}
	return (string) $value;
}

$from = array(
	'https://convivendocomdiabetes.com',
	'http://convivendocomdiabetes.com',
	'https://www.convivendocomdiabetes.com',
	'http://www.convivendocomdiabetes.com',
	'http://localhost:8080',
	'http://127.0.0.1:8080',
	'https://localhost:8080',
);

echo "truncate_pii\n";
ccd_cloud_q( $mysqli, 'SET FOREIGN_KEY_CHECKS=0' );
foreach ( array(
	'wp_comments',
	'wp_commentmeta',
	'wp_users',
	'wp_usermeta',
	'wp_noptin_subscribers',
	'wp_noptin_subscriber_meta',
	'wp_noptin_email_logs',
	'wp_actionscheduler_actions',
	'wp_actionscheduler_logs',
	'wp_actionscheduler_claims',
) as $t ) {
	$mysqli->query( "TRUNCATE TABLE {$t}" );
}

echo "delete_sensitive_options\n";
ccd_cloud_q(
	$mysqli,
	"DELETE FROM wp_options WHERE option_name IN (
		'admin_email','new_admin_email','mailserver_url','mailserver_login','mailserver_pass','cron','rewrite_rules'
	) OR option_name LIKE '\\_transient\\_%'
	  OR option_name LIKE '\\_site\\_transient\\_%'
	  OR option_name LIKE 'wpforms\\_%'
	  OR option_name LIKE 'wp\\_mail\\_smtp%'
	  OR option_name LIKE 'ccd\\_backup%'
	  OR option_name LIKE '%oauth%'
	  OR option_name LIKE '%client\\_secret%'
	  OR option_name LIKE '%access\\_token%'
	  OR option_name LIKE '%refresh\\_token%'
	  OR option_name LIKE 'smtp\\_%'
	  OR option_name LIKE '%recaptcha%'
	  OR option_name LIKE 'ccd\\_recaptcha%'
	  OR option_name IN ('noptin_logged_messages')
	  OR option_name LIKE 'noptin\\_%subscriber%'
	  OR option_name LIKE 'noptin\\_%email_log%'"
);

$res = $mysqli->query( "SELECT option_id, option_value FROM wp_options WHERE option_name='noptin_options' LIMIT 1" );
if ( $res && ( $row = $res->fetch_assoc() ) ) {
	$val = ccd_cloud_maybe_unserialize_str( $row['option_value'] );
	if ( is_array( $val ) ) {
		foreach ( array_keys( $val ) as $k ) {
			if ( preg_match( '/email|api_key|secret|token|password|smtp|oauth|cookie|subscriber|from_name|company|logo_url/i', $k ) ) {
				unset( $val[ $k ] );
			}
		}
		$val['notify_admin']    = false;
		$val['allow_tracking']  = false;
		$ser                    = $mysqli->real_escape_string( ccd_cloud_maybe_serialize_val( $val ) );
		ccd_cloud_q( $mysqli, "UPDATE wp_options SET option_value='{$ser}' WHERE option_id=" . (int) $row['option_id'] );
		echo "noptin_options_stripped\n";
	}
}

echo "rewrite_options_serialize_safe\n";
$ores  = $mysqli->query( 'SELECT option_id, option_name, option_value FROM wp_options' );
$n_opt = 0;
while ( $ores && ( $row = $ores->fetch_assoc() ) ) {
	$name = $row['option_name'];
	if ( in_array( $name, array( 'home', 'siteurl' ), true ) ) {
		continue;
	}
	$raw   = $row['option_value'];
	$needs = false;
	foreach ( $from as $f ) {
		if ( strpos( $raw, $f ) !== false ) {
			$needs = true;
			break;
		}
	}
	if ( ! $needs ) {
		continue;
	}
	$decoded   = ccd_cloud_maybe_unserialize_str( $raw );
	$rewritten = ccd_cloud_rewrite_deep( $decoded, $from, $url );
	$new       = is_string( $decoded ) && $decoded === $raw
		? str_replace( $from, $url, $raw )
		: ccd_cloud_maybe_serialize_val( $rewritten );
	if ( $new === $raw ) {
		continue;
	}
	$stmt = $mysqli->prepare( 'UPDATE wp_options SET option_value=? WHERE option_id=?' );
	$id   = (int) $row['option_id'];
	$stmt->bind_param( 'si', $new, $id );
	$stmt->execute();
	$stmt->close();
	$n_opt++;
}
echo "options_rewritten=$n_opt\n";

echo "rewrite_posts_postmeta\n";
foreach ( array(
	'UPDATE wp_posts SET guid=REPLACE(guid,?,?) WHERE guid LIKE ?',
	'UPDATE wp_posts SET post_content=REPLACE(post_content,?,?) WHERE post_content LIKE ?',
	'UPDATE wp_postmeta SET meta_value=REPLACE(meta_value,?,?) WHERE meta_value LIKE ?',
) as $sql ) {
	foreach ( $from as $f ) {
		$like = '%' . $f . '%';
		$stmt = $mysqli->prepare( $sql );
		$stmt->bind_param( 'sss', $f, $url, $like );
		$stmt->execute();
		$stmt->close();
	}
}

ccd_cloud_q( $mysqli, "UPDATE wp_options SET option_value='0' WHERE option_name='blog_public'" );
$eu = $mysqli->real_escape_string( $url );
ccd_cloud_q( $mysqli, "UPDATE wp_options SET option_value='{$eu}' WHERE option_name='siteurl'" );
ccd_cloud_q( $mysqli, "UPDATE wp_options SET option_value='{$eu}' WHERE option_name='home'" );
ccd_cloud_q( $mysqli, "UPDATE wp_options SET option_value='pt_BR' WHERE option_name='WPLANG'" );

$login     = 'ccd_cloud_admin';
$email     = 'cloud@localhost.invalid';
$display   = 'CCD Cloud Admin';
$pass_plain = bin2hex( random_bytes( 16 ) );
$hash      = password_hash( $pass_plain, PASSWORD_DEFAULT );
unset( $pass_plain );
$login_e   = $mysqli->real_escape_string( $login );
$email_e   = $mysqli->real_escape_string( $email );
$display_e = $mysqli->real_escape_string( $display );
$hash_e    = $mysqli->real_escape_string( $hash );
ccd_cloud_q(
	$mysqli,
	"INSERT INTO wp_users (ID, user_login, user_pass, user_nicename, user_email, user_registered, user_status, display_name)
	 VALUES (1, '{$login_e}', '{$hash_e}', 'ccd-cloud-admin', '{$email_e}', NOW(), 0, '{$display_e}')
	 ON DUPLICATE KEY UPDATE display_name=VALUES(display_name), user_email=VALUES(user_email)"
);
ccd_cloud_q( $mysqli, 'DELETE FROM wp_usermeta WHERE user_id=1' );
$caps   = $mysqli->real_escape_string( serialize( array( 'administrator' => true ) ) );
$levels = '10';
foreach ( array(
	array( 'nickname', $display_e ),
	array( 'wp_capabilities', $caps ),
	array( 'wp_user_level', $levels ),
) as $meta ) {
	ccd_cloud_q( $mysqli, "INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES (1, '{$meta[0]}', '{$meta[1]}')" );
}

$v   = $mysqli->query( "SELECT LENGTH(option_value) len FROM wp_options WHERE option_name='theme_mods_empowerwp'" );
$row = $v ? $v->fetch_assoc() : null;
echo 'theme_mods_empowerwp_len=' . ( $row['len'] ?? 'missing' ) . "\n";

ccd_cloud_q( $mysqli, 'SET FOREIGN_KEY_CHECKS=1' );
echo "SANITIZE_PHP_DONE\n";
$mysqli->close();
