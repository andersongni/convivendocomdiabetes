#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'
COMPOSE=(docker compose -p ccd-restore -f docker-compose.restore.yml)

cmd="${1:-}"
case "$cmd" in
  show-dbs)
    "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SHOW DATABASES;"'
    ;;
  show-tables)
    "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -B -e "SHOW TABLES FROM ccd_restore;"'
    ;;
  dump-uses)
    grep -E '^(CREATE DATABASE|USE |-- Current Database)' local-snapshots/backup-local-import.sql | head -30
    ;;
  set-urls)
    "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" ccd_restore -e "UPDATE wp_options SET option_value='\''http://127.0.0.1:8081'\'' WHERE option_name IN ('\''siteurl'\'','\''home'\''); SELECT option_name, option_value FROM wp_options WHERE option_name IN ('\''siteurl'\'','\''home'\'');"'
    ;;
  sample-slug)
    "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -B ccd_restore -e "SELECT post_name FROM wp_posts WHERE post_status='\''publish'\'' AND post_type='\''post'\'' AND post_name<>'\'''\'' ORDER BY ID DESC LIMIT 1;"'
    ;;
  relocate-dump-db)
    # Dump criou convivend62e9f3c_ccd; WP restore usa ccd_restore.
    "${COMPOSE[@]}" exec -T db sh -c '
      mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS ccd_restore; CREATE DATABASE ccd_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"
      mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" convivend62e9f3c_ccd | mysql -uroot -p"$MYSQL_ROOT_PASSWORD" ccd_restore
      mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE convivend62e9f3c_ccd;"
      mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='\''ccd_restore'\'';"
    '
    ;;
  prep-sql)
    # Converte UTF-16 dump → ASCII e remove CREATE/USE de outro schema.
    iconv -f UTF-16LE -t UTF-8 local-snapshots/backup-local-20261211-2355.sql \
      | sed '1s/^\xEF\xBB\xBF//' \
      | sed '/^CREATE DATABASE/d;/^USE /d;/^-- Current Database/d' \
      > local-snapshots/backup-local-import.sql
    file local-snapshots/backup-local-import.sql
    wc -c local-snapshots/backup-local-import.sql
    ;;
  reset-db)
    "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE IF EXISTS ccd_restore; CREATE DATABASE ccd_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci; GRANT ALL ON ccd_restore.* TO '\''wordpress'\''@'\''%'\''; FLUSH PRIVILEGES;"'
    ;;
  import-sql)
    bash "$ROOT/scripts/restore-helpers.sh" reset-db
    "${COMPOSE[@]}" cp ./local-snapshots/backup-local-import.sql db:/tmp/backup-local.sql
    "${COMPOSE[@]}" exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" --max_allowed_packet=512M --force "$MYSQL_DATABASE" < /tmp/backup-local.sql && rm -f /tmp/backup-local.sql && echo IMPORT_SQL_OK'
    ;;
  *)
    echo "usage: $0 show-dbs|show-tables|dump-uses|set-urls|sample-slug|relocate-dump-db|prep-sql|reset-db|import-sql" >&2
    exit 2
    ;;
esac
