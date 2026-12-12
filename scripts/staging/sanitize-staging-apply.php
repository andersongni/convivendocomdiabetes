<?php
/**
 * Serialize-safe staging sanitization against a throwaway MySQL schema.
 *
 * Usage (inside network with WP stubs not required — pure mysqli):
 *   php scripts/_tmp-sanitize-staging-apply.php \
 *     --host=db --user=root --pass=... --db=ccd_stg_sanitize \
 *     --staging-url=https://ccd-staging-wp-staging.up.railway.app
 *
 * What it does:
 * - Truncates PII tables (users, comments, subscribers, mail logs, form entries)
 * - Deletes credential-like options and noptin subscriber/mail logs
 * - KEEDS presentation options (theme_mods_*, sidebars_widgets, simple_css, WPLANG, widgets, public noptin flags)
 * - Deep URL rewrite with PHP serialize/unserialize (no SQL REPLACE on option_value)
 * - Forces blog_public=0, home/siteurl=staging
 * - Seeds display author Beatriz Libonati with reserved email (random password hash via WP if available)
 */
if ( PHP_SAPI !== "cli" ) {
	fwrite( STDERR, "CLI only\n" );
	exit( 1 );
}

$opts = getopt( "", array( "host:", "user:", "pass:", "db:", "staging-url:", "port::" ) );
$host = $opts["host"] ?? "127.0.0.1";
$user = $opts["user"] ?? "root";
$pass = $opts["pass"] ?? "";
$db   = $opts["db"] ?? "";
$url  = rtrim( $opts["staging-url"] ?? "", "/" );
$port = (int) ( $opts["port"] ?? 3306 );
if ( $db === "" || $url === "" ) {
	fwrite( STDERR, "missing --db or --staging-url\n" );
	exit( 1 );
}

$mysqli = @new mysqli( $host, $user, $pass, $db, $port );
if ( $mysqli->connect_errno ) {
	fwrite( STDERR, "connect_fail\n" );
	exit( 1 );
}
$mysqli->set_charset( "utf8mb4" );

function q( mysqli $db, string $sql ): void {
	if ( ! $db->query( $sql ) ) {
		fwrite( STDERR, "sql_fail=" . $db->error . "\n" );
		exit( 1 );
	}
}

function rewrite_deep( $value, array $from, string $to ) {
	if ( is_string( $value ) ) {
		return str_replace( $from, $to, $value );
	}
	if ( is_array( $value ) ) {
		$out = array();
		foreach ( $value as $k => $v ) {
			$out[ $k ] = rewrite_deep( $v, $from, $to );
		}
		return $out;
	}
	return $value;
}

function maybe_unserialize_str( string $raw ) {
	if ( $raw === "" ) {
		return $raw;
	}
	if ( preg_match( '/^(a|O|s|i|d|b|N):/', $raw ) ) {
		$u = @unserialize( $raw );
		if ( $u !== false || $raw === "b:0;" ) {
			return $u;
		}
	}
	return $raw;
}

function maybe_serialize_val( $value ): string {
	if ( is_array( $value ) || is_object( $value ) ) {
		return serialize( $value );
	}
	if ( is_bool( $value ) ) {
		return serialize( $value );
	}
	return (string) $value;
}

$from = array(
	"https://convivendocomdiabetes.com",
	"http://convivendocomdiabetes.com",
	"https://www.convivendocomdiabetes.com",
	"http://www.convivendocomdiabetes.com",
	"http://localhost:8080",
	"http://127.0.0.1:8080",
	"https://localhost:8080",
);

echo "truncate_pii\n";
q( $mysqli, "SET FOREIGN_KEY_CHECKS=0" );
foreach ( array(
	"wp_comments",
	"wp_commentmeta",
	"wp_users",
	"wp_usermeta",
	"wp_noptin_subscribers",
	"wp_noptin_subscriber_meta",
	"wp_noptin_email_logs",
	"wp_actionscheduler_actions",
	"wp_actionscheduler_logs",
	"wp_actionscheduler_claims",
) as $t ) {
	$mysqli->query( "TRUNCATE TABLE {$t}" ); // ignore missing
}

echo "delete_sensitive_options\n";
q(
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

// Strip credential keys inside noptin_options if present
$res = $mysqli->query( "SELECT option_id, option_value FROM wp_options WHERE option_name='noptin_options' LIMIT 1" );
if ( $res && ( $row = $res->fetch_assoc() ) ) {
	$val = maybe_unserialize_str( $row["option_value"] );
	if ( is_array( $val ) ) {
		foreach ( array_keys( $val ) as $k ) {
			if ( preg_match( "/email|api_key|secret|token|password|smtp|oauth|cookie|subscriber|from_name|company|logo_url/i", $k ) ) {
				unset( $val[ $k ] );
			}
		}
		$val["notify_admin"] = false;
		$val["allow_tracking"] = false;
		$ser = $mysqli->real_escape_string( maybe_serialize_val( $val ) );
		q( $mysqli, "UPDATE wp_options SET option_value='{$ser}' WHERE option_id=" . (int) $row["option_id"] );
		echo "noptin_options_stripped\n";
	}
}

echo "rewrite_options_serialize_safe\n";
$ores = $mysqli->query( "SELECT option_id, option_name, option_value FROM wp_options" );
$n_opt = 0;
while ( $ores && ( $row = $ores->fetch_assoc() ) ) {
	$name = $row["option_name"];
	if ( in_array( $name, array( "home", "siteurl" ), true ) ) {
		continue;
	}
	$raw = $row["option_value"];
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
	$decoded = maybe_unserialize_str( $raw );
	$rewritten = rewrite_deep( $decoded, $from, $url );
	$new = is_string( $decoded ) && $decoded === $raw
		? str_replace( $from, $url, $raw )
		: maybe_serialize_val( $rewritten );
	if ( $new === $raw ) {
		continue;
	}
	$stmt = $mysqli->prepare( "UPDATE wp_options SET option_value=? WHERE option_id=?" );
	$id = (int) $row["option_id"];
	$stmt->bind_param( "si", $new, $id );
	$stmt->execute();
	$stmt->close();
	$n_opt++;
}
echo "options_rewritten=$n_opt\n";

echo "rewrite_posts_postmeta\n";
foreach ( array(
	"UPDATE wp_posts SET guid=REPLACE(guid,?,?) WHERE guid LIKE ?",
	"UPDATE wp_posts SET post_content=REPLACE(post_content,?,?) WHERE post_content LIKE ?",
	"UPDATE wp_postmeta SET meta_value=REPLACE(meta_value,?,?) WHERE meta_value LIKE ?",
) as $sql ) {
	foreach ( $from as $f ) {
		$like = "%" . $f . "%";
		$stmt = $mysqli->prepare( $sql );
		$stmt->bind_param( "sss", $f, $url, $like );
		$stmt->execute();
		$stmt->close();
	}
}

q( $mysqli, "UPDATE wp_options SET option_value='0' WHERE option_name='blog_public'" );
$eu = $mysqli->real_escape_string( $url );
q( $mysqli, "UPDATE wp_options SET option_value='{$eu}' WHERE option_name='siteurl'" );
q( $mysqli, "UPDATE wp_options SET option_value='{$eu}' WHERE option_name='home'" );
q( $mysqli, "UPDATE wp_options SET option_value='pt_BR' WHERE option_name='WPLANG'" );

// Seed display author (no real email). Password: random, not printed.
$login = "beatriz_staging";
$email = "beatriz@staging.invalid";
$display = "Beatriz Libonati";
$pass_plain = bin2hex( random_bytes( 16 ) );
// Prefer WP phpass if wp-includes available; else leave unusable hash marker for boot to reset.
$hash = password_hash( $pass_plain, PASSWORD_DEFAULT );
unset( $pass_plain );
$login_e = $mysqli->real_escape_string( $login );
$email_e = $mysqli->real_escape_string( $email );
$display_e = $mysqli->real_escape_string( $display );
$hash_e = $mysqli->real_escape_string( $hash );
q(
	$mysqli,
	"INSERT INTO wp_users (ID, user_login, user_pass, user_nicename, user_email, user_registered, user_status, display_name)
	 VALUES (1, '{$login_e}', '{$hash_e}', 'beatriz-staging', '{$email_e}', NOW(), 0, '{$display_e}')
	 ON DUPLICATE KEY UPDATE display_name=VALUES(display_name), user_email=VALUES(user_email)"
);
q( $mysqli, "DELETE FROM wp_usermeta WHERE user_id=1" );
$caps = $mysqli->real_escape_string( serialize( array( "administrator" => true ) ) );
$levels = "10";
foreach ( array(
	array( "nickname", $display_e ),
	array( "first_name", "Beatriz" ),
	array( "last_name", "Libonati" ),
	array( "wp_capabilities", $caps ),
	array( "wp_user_level", $levels ),
) as $meta ) {
	q( $mysqli, "INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES (1, '{$meta[0]}', '{$meta[1]}')" );
}

// Verify theme_mods intact
$v = $mysqli->query( "SELECT LENGTH(option_value) len FROM wp_options WHERE option_name='theme_mods_empowerwp'" );
$row = $v ? $v->fetch_assoc() : null;
echo "theme_mods_empowerwp_len=" . ( $row["len"] ?? "missing" ) . "\n";
$v2 = $mysqli->query( "SELECT option_value FROM wp_options WHERE option_name='theme_mods_empowerwp'" );
$tm = $v2 ? $v2->fetch_assoc() : null;
echo "has_nav=" . ( $tm && strpos( $tm["option_value"], "nav_menu_locations" ) !== false ? "yes" : "no" ) . "\n";

// Noptin forms: draft on staging (no public popup; see docs/STAGING.md).
q( $mysqli, "UPDATE wp_posts SET post_status='draft' WHERE post_type LIKE 'noptin%' AND post_status='publish'" );
echo "noptin_forms_drafted\n";

q( $mysqli, "SET FOREIGN_KEY_CHECKS=1" );
echo "SANITIZE_PHP_DONE\n";
$mysqli->close();
