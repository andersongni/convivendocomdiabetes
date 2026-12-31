#!/usr/bin/env bash
# Create gitignored files the Compose stack needs. Never overwrite existing .env/wp-config.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

rand_salt() {
  if command -v openssl >/dev/null 2>&1; then
    openssl rand -base64 48 | tr -d '\n' | tr '/+' 'AB'
  else
    php -r 'echo bin2hex(random_bytes(32));'
  fi
}

mkdir -p wordpress/wp-content/uploads secrets local-snapshots/cloud-data

if [ ! -e dump-database.sql ]; then
  echo "[cloud-prepare] creating empty dump-database.sql for the Compose bind mount"
  : > dump-database.sql
elif [ -d dump-database.sql ]; then
  echo "[cloud-prepare] dump-database.sql is a directory; replacing with empty file"
  rm -rf dump-database.sql
  : > dump-database.sql
fi

if [ -f .env ]; then
  echo "[cloud-prepare] .env already present; leaving unchanged"
else
  echo "[cloud-prepare] writing .env from .env.example + environment"
  cp .env.example .env
  php -r '
    $path = ".env";
    $keys = array(
      "WORDPRESS_DB_HOST","WORDPRESS_DB_USER","WORDPRESS_DB_PASSWORD","WORDPRESS_DB_NAME",
      "MYSQL_ROOT_PASSWORD","WP_HOME","WP_SITEURL","CCD_LOCAL_SAFE_MODE","CCD_LOCAL_MAILPIT",
      "CCD_RECAPTCHA_SITE_KEY","CCD_RECAPTCHA_SECRET_KEY","CCD_GOOGLE_SITE_VERIFICATION",
      "SYNC_WP_CONTENT","WP_REDIS_HOST","WP_REDIS_PORT",
      "CCD_BACKUP_CLIENT_ID","CCD_BACKUP_CLIENT_SECRET","CCD_BACKUP_DRIVE_DISABLE"
    );
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    $seen = array();
    foreach ($lines as $i => $line) {
      if ($line === "" || $line[0] === "#") { continue; }
      $eq = strpos($line, "=");
      if ($eq === false) { continue; }
      $k = substr($line, 0, $eq);
      $seen[$k] = true;
      $env = getenv($k);
      if ($env !== false) {
        $lines[$i] = $k . "=" . $env;
      }
    }
    foreach ($keys as $k) {
      if (!isset($seen[$k]) && getenv($k) !== false) {
        $lines[] = $k . "=" . getenv($k);
      }
    }
    $defaults = array(
      "WP_REDIS_HOST" => "redis",
      "WP_REDIS_PORT" => "6379",
      "CCD_BACKUP_DRIVE_DISABLE" => "1",
      "CCD_LOCAL_SAFE_MODE" => "1",
      "WP_HOME" => "http://localhost:8080",
      "WP_SITEURL" => "http://localhost:8080",
    );
    $have = array();
    foreach ($lines as $line) {
      $eq = strpos($line, "=");
      if ($eq !== false) { $have[substr($line, 0, $eq)] = true; }
    }
    foreach ($defaults as $k => $v) {
      if (!isset($have[$k])) { $lines[] = $k . "=" . $v; }
    }
    file_put_contents($path, implode("\n", $lines) . "\n");
  '
fi

if [ -f wordpress/wp-config.php ]; then
  echo "[cloud-prepare] wordpress/wp-config.php already present; leaving unchanged"
else
  echo "[cloud-prepare] generating wordpress/wp-config.php for Cloud"
  tmp="$(mktemp)"
  cp docker/wp-config.cloud.php "$tmp"
  php -r '
    $file = $argv[1];
    $map = array(
      "%%CCD_CLOUD_AUTH_KEY%%",
      "%%CCD_CLOUD_SECURE_AUTH_KEY%%",
      "%%CCD_CLOUD_LOGGED_IN_KEY%%",
      "%%CCD_CLOUD_NONCE_KEY%%",
      "%%CCD_CLOUD_AUTH_SALT%%",
      "%%CCD_CLOUD_SECURE_AUTH_SALT%%",
      "%%CCD_CLOUD_LOGGED_IN_SALT%%",
      "%%CCD_CLOUD_NONCE_SALT%%",
    );
    $txt = file_get_contents($file);
    foreach ($map as $token) {
      $salt = rtrim(strtr(base64_encode(random_bytes(48)), "/+", "AB"), "=");
      $txt = str_replace($token, $salt, $txt);
    }
    file_put_contents($file, $txt);
  ' "$tmp"
  mv "$tmp" wordpress/wp-config.php
fi

# mktemp creates 0600 files. Apache in the Compose container runs as www-data
# and must be able to read the bind-mounted wp-config.php.
if [ -f wordpress/wp-config.php ]; then
  chmod 644 wordpress/wp-config.php
fi
