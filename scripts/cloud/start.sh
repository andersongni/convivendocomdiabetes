#!/usr/bin/env bash
# Start Docker + Compose for Cloud Agent. Import sanitized dump only into an empty DB.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

echo "[cloud-start] repo=$ROOT"
bash "$ROOT/scripts/cloud/prepare-files.sh"

if [ -f "$ROOT/.env" ]; then
  set -a
  # shellcheck disable=SC1091
  . "$ROOT/.env"
  set +a
fi

sudo service docker start >/dev/null 2>&1 || true
for i in $(seq 1 40); do
  if sudo docker info >/dev/null 2>&1; then
    sudo chmod 666 /var/run/docker.sock 2>/dev/null || true
    break
  fi
  if [ "$i" -eq 40 ]; then
    echo "[cloud-start] docker daemon failed to start"
    exit 1
  fi
  sleep 1
done

fetch_if_url() {
  local dest="$1"
  local url="${2:-}"
  if [ -z "$url" ]; then
    return 0
  fi
  if [ -f "$dest" ] && [ -s "$dest" ]; then
    echo "[cloud-start] $dest already present"
    return 0
  fi
  echo "[cloud-start] downloading into $dest"
  mkdir -p "$(dirname "$dest")"
  curl -fsSL "$url" -o "$dest"
}

fetch_if_url "local-snapshots/cloud-data/sanitized.sql" "${CCD_CLOUD_DUMP_URL:-}"
fetch_if_url "local-snapshots/cloud-data/uploads.tgz" "${CCD_CLOUD_UPLOADS_URL:-}"

if [ -n "${CCD_CLOUD_DUMP_PATH:-}" ] && [ -f "${CCD_CLOUD_DUMP_PATH}" ]; then
  cp "${CCD_CLOUD_DUMP_PATH}" local-snapshots/cloud-data/sanitized.sql
fi

if [ -f local-snapshots/cloud-data/uploads.tgz ]; then
  echo "[cloud-start] extracting uploads.tgz"
  tar -tzf local-snapshots/cloud-data/uploads.tgz >/dev/null
  tar -xzf local-snapshots/cloud-data/uploads.tgz -C wordpress/wp-content/uploads
fi

echo "[cloud-start] docker compose up"
sudo docker compose up -d --build

echo "[cloud-start] waiting for MySQL"
for i in $(seq 1 60); do
  if sudo docker compose exec -T db mysqladmin ping -h localhost --silent >/dev/null 2>&1; then
    break
  fi
  if [ "$i" -eq 60 ]; then
    echo "[cloud-start] MySQL did not become ready"
    sudo docker compose logs db | tail -n 80 || true
    exit 1
  fi
  sleep 2
done

db_posts() {
  sudo docker compose exec -T db bash -lc 'mysql -N -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -e "SELECT COUNT(*) FROM wp_posts"' 2>/dev/null || echo 0
}

db_has_posts_table() {
  local found
  found="$(sudo docker compose exec -T db bash -lc 'mysql -N -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -e "SHOW TABLES LIKE '\''wp_posts'\''"' 2>/dev/null | tr -d "[:space:]")"
  [ "$found" = "wp_posts" ]
}

db_siteurl() {
  sudo docker compose exec -T db bash -lc 'mysql -N -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -e "SELECT option_value FROM wp_options WHERE option_name='\''siteurl'\'' LIMIT 1"' 2>/dev/null | tr -d "[:space:]"
}

wp_cli() {
  local wp_cid net
  wp_cid="$(sudo docker compose ps -q wordpress)"
  net="$(sudo docker inspect -f '{{range $k, $v := .NetworkSettings.Networks}}{{$k}}{{end}}' "$wp_cid")"
  sudo docker run --rm --network "$net" \
    -e WORDPRESS_DB_HOST=db:3306 \
    -e WORDPRESS_DB_USER="${WORDPRESS_DB_USER:-wordpress}" \
    -e WORDPRESS_DB_PASSWORD="${WORDPRESS_DB_PASSWORD:-wordpress}" \
    -e WORDPRESS_DB_NAME="${WORDPRESS_DB_NAME:-convivend62e9f3c_ccd}" \
    -v "$ROOT/wordpress:/var/www/html" \
    wordpress:cli-php8.3 \
    wp --allow-root "$@"
}

bootstrap_schema_only_site() {
  local siteurl admin_user admin_pass admin_file users
  siteurl="$(db_siteurl || true)"
  if [ -z "$siteurl" ]; then
    echo "[cloud-start] schema-only DB has no siteurl; seeding local URL options"
    # Schema tables without siteurl make WordPress die in is_blog_installed().
    sudo docker compose exec -T db bash -lc 'mysql -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -e "INSERT INTO wp_options (option_name, option_value, autoload) VALUES ('\''siteurl'\'','\''http://localhost:8080'\'','\''yes'\''),('\''home'\'','\''http://localhost:8080'\'','\''yes'\'') ON DUPLICATE KEY UPDATE option_value=VALUES(option_value);"'
  fi

  echo "[cloud-start] ensuring schema-only WordPress can boot"
  wp_cli core update-db

  admin_user="${CCD_CLOUD_WP_ADMIN_USER:-cloud}"
  admin_pass="${CCD_CLOUD_WP_ADMIN_PASS:-}"
  admin_file="$ROOT/secrets/cloud-wp-admin.local"
  users="$(wp_cli user list --field=user_login 2>/dev/null || true)"
  if ! printf '%s\n' "$users" | grep -qx "$admin_user"; then
    if [ -z "$admin_pass" ]; then
      mkdir -p "$ROOT/secrets"
      if [ ! -s "$admin_file" ]; then
        openssl rand -base64 18 | tr -d '\n' > "$admin_file"
        chmod 600 "$admin_file"
      fi
      admin_pass="$(cat "$admin_file")"
    fi
    echo "[cloud-start] creating local Cloud WP admin"
    wp_cli user create "$admin_user" cloud@localhost.invalid --role=administrator --user_pass="$admin_pass"
  fi

  if wp_cli theme is-installed empowerwp >/dev/null 2>&1; then
    wp_cli theme activate empowerwp
  fi
}

DUMP="local-snapshots/cloud-data/sanitized.sql"
posts="$(db_posts | tr -d "[:space:]")"
if [ -z "$posts" ]; then
  posts=0
fi

if [ -f "$DUMP" ] && [ -s "$DUMP" ]; then
  if [ "$posts" = "0" ]; then
    echo "[cloud-start] importing sanitized dump into empty DB"
    sudo docker compose exec -T db bash -lc 'mysql -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < "$DUMP"
    sudo docker compose exec -T db bash -lc 'mysql -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -e "UPDATE wp_options SET option_value='\''http://localhost:8080'\'' WHERE option_name IN ('\''siteurl'\'','\''home'\'')"'
  else
    echo "[cloud-start] DB already has posts ($posts); skip dump import"
  fi
elif [ -f db/schema.sql ] && ! db_has_posts_table; then
  echo "[cloud-start] no sanitized dump; importing db/schema.sql"
  sudo docker compose exec -T db bash -lc 'mysql -uwordpress -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/schema.sql
  bootstrap_schema_only_site
elif [ -f db/schema.sql ]; then
  echo "[cloud-start] no sanitized dump; schema already present"
  bootstrap_schema_only_site
else
  echo "[cloud-start] no sanitized dump available; leaving current DB as-is"
fi

if [ -n "${CCD_CLOUD_WP_ADMIN_USER:-}" ] && [ -n "${CCD_CLOUD_WP_ADMIN_PASS:-}" ]; then
  echo "[cloud-start] ensuring Cloud WP admin from secrets"
  WP_CID="$(sudo docker compose ps -q wordpress)"
  NET="$(sudo docker inspect -f '{{range $k, $v := .NetworkSettings.Networks}}{{$k}}{{end}}' "$WP_CID")"
  sudo docker run --rm --network "$NET" \
    -v "$ROOT/wordpress:/var/www/html" \
    wordpress:cli-php8.3 \
    wp user update 1 --user_pass="${CCD_CLOUD_WP_ADMIN_PASS}" --user_login="${CCD_CLOUD_WP_ADMIN_USER}" --skip-email --allow-root \
    || sudo docker run --rm --network "$NET" \
      -v "$ROOT/wordpress:/var/www/html" \
      wordpress:cli-php8.3 \
      wp user create "${CCD_CLOUD_WP_ADMIN_USER}" cloud@localhost.invalid --role=administrator --user_pass="${CCD_CLOUD_WP_ADMIN_PASS}" --allow-root
fi

echo "[cloud-start] waiting for http://localhost:8080"
for i in $(seq 1 60); do
  if curl -fsS -o /dev/null "http://localhost:8080/"; then
    echo "[cloud-start] site is up"
    exit 0
  fi
  sleep 2
done

echo "[cloud-start] site did not respond on :8080"
sudo docker compose logs wordpress | tail -n 80 || true
exit 1
