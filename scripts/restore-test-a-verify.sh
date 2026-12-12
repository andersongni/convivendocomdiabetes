#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'
export COMPOSE_FILE=docker-compose.restore.yml
export COMPOSE_PROJECT_NAME=ccd-restore

bash scripts/restore-helpers.sh set-urls
bash scripts/editorial-checksums.sh | tee local-snapshots/restore-test-a-checksums.txt

echo "---- compare snapshot ----"
diff -u \
  <(grep -E '^(posts_|yoast_|alt_|term_)' backup-local-20261211-2355-checksums.txt) \
  <(grep -E '^(posts_|yoast_|alt_|term_)' local-snapshots/restore-test-a-checksums.txt)
echo "CHECKSUMS_MATCH"

SLUG="$(bash scripts/restore-helpers.sh sample-slug | tr -d '\r')"
echo "SLUG=${SLUG}"
curl -s -o /tmp/restore-home.html -w "HOME_HTTP=%{http_code} SIZE=%{size_download}\n" "http://127.0.0.1:8081/"
curl -s -o /tmp/restore-post.html -w "POST_HTTP=%{http_code} SIZE=%{size_download}\n" "http://127.0.0.1:8081/${SLUG}/"
echo "HOME_TITLE=$(grep -o '<title>[^<]*' /tmp/restore-home.html | head -1)"
echo "POST_TITLE=$(grep -o '<title>[^<]*' /tmp/restore-post.html | head -1)"
curl -s -o /dev/null -w "MAIN_HTTP=%{http_code}\n" "http://127.0.0.1:8080/"
