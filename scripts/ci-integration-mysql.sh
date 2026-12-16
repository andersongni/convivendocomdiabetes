#!/usr/bin/env bash
# Integração CI: imagem de produção + MySQL fresco (install via wp-boot).
# Pré-requisito: imagem Docker tagueada como convivendocomdiabetes:ci (load local).
set -euo pipefail

IMAGE="${CCD_CI_IMAGE:-convivendocomdiabetes:ci}"
NET="${CCD_CI_NET:-ccd-ci-net}"
MYSQL_NAME="${CCD_CI_MYSQL:-ccd-ci-mysql}"
REDIS_NAME="${CCD_CI_REDIS:-ccd-ci-redis}"
WP_NAME="${CCD_CI_WP:-ccd-ci-wp}"
HOST_PORT="${CCD_CI_PORT:-18081}"

MYSQL_DB=wordpress
MYSQL_USER=wpci
MYSQL_PASS='WpCiPass123!'
REDIS_PASS='CiRedisPass123!'
WP_ADMIN_USER=ciadmin
WP_ADMIN_PASS='CiAdminPass123!'

WP_BAD="${WP_NAME}-noredisauth"

cleanup() {
  docker rm -f "${WP_NAME}" "${WP_BAD}" "${MYSQL_NAME}" "${REDIS_NAME}" >/dev/null 2>&1 || true
  docker network rm "${NET}" >/dev/null 2>&1 || true
}
trap cleanup EXIT

cleanup
docker network create "${NET}"

echo "[ci] MySQL..."
docker run -d --name "${MYSQL_NAME}" --network "${NET}" \
  -e MYSQL_DATABASE="${MYSQL_DB}" \
  -e MYSQL_USER="${MYSQL_USER}" \
  -e MYSQL_PASSWORD="${MYSQL_PASS}" \
  -e MYSQL_ROOT_PASSWORD=rootpass \
  mysql:8.0 \
  --max_allowed_packet=64M

echo "[ci] Redis (requirepass — regressao NOAUTH)..."
docker run -d --name "${REDIS_NAME}" --network "${NET}" \
  redis:7-alpine \
  redis-server --requirepass "${REDIS_PASS}"

echo "[ci] Aguardando MySQL..."
for i in $(seq 1 60); do
  if docker exec "${MYSQL_NAME}" mysqladmin ping -h 127.0.0.1 -uroot -prootpass --silent 2>/dev/null; then
    echo "[ci] MySQL OK (${i}s)"
    break
  fi
  if [ "$i" -eq 60 ]; then
    echo "[ci] MySQL nao ficou pronto"
    docker logs "${MYSQL_NAME}" 2>&1 | tail -n 80 || true
    exit 1
  fi
  sleep 2
done

echo "[ci] WordPress (prod entrypoint + Redis auth)..."
docker run -d --name "${WP_NAME}" --network "${NET}" -p "${HOST_PORT}:80" \
  -e WORDPRESS_DB_HOST="${MYSQL_NAME}:3306" \
  -e WORDPRESS_DB_USER="${MYSQL_USER}" \
  -e WORDPRESS_DB_PASSWORD="${MYSQL_PASS}" \
  -e WORDPRESS_DB_NAME="${MYSQL_DB}" \
  -e WP_HOME="http://127.0.0.1:${HOST_PORT}" \
  -e WP_SITEURL="http://127.0.0.1:${HOST_PORT}" \
  -e WP_ADMIN_USER="${WP_ADMIN_USER}" \
  -e WP_ADMIN_PASSWORD="${WP_ADMIN_PASS}" \
  -e WP_ADMIN_EMAIL=ci@example.com \
  -e WP_TITLE="Convivendo com Diabetes" \
  -e WP_REDIS_HOST="${REDIS_NAME}" \
  -e WP_REDIS_PORT=6379 \
  -e WP_REDIS_PASSWORD="${REDIS_PASS}" \
  -e WP_REDIS_PREFIX=ccdci_ \
  "${IMAGE}"

BASE="http://127.0.0.1:${HOST_PORT}"

echo "[ci] Aguardando /ccdhealth..."
ok=0
for i in $(seq 1 90); do
  code=$(curl -sS -o /tmp/ci-health.body -w '%{http_code}' --max-time 5 \
    "${BASE}/ccdhealth" || echo 000)
  if [ "${code}" = "200" ]; then
    body=$(tr -d '\r' </tmp/ci-health.body | head -c 64)
    echo "[ci] /ccdhealth => ${code} body=${body}"
    echo "${body}" | grep -qi 'ok'
    ok=1
    break
  fi
  if [ $((i % 10)) -eq 0 ]; then
    echo "[ci] attempt ${i}: HTTP ${code}"
    docker logs "${WP_NAME}" 2>&1 | tail -n 20 || true
  fi
  sleep 2
done
[ "${ok}" = "1" ]

echo "[ci] /login (boot + rewrite)..."
ok=0
for i in $(seq 1 60); do
  code=$(curl -sS -D /tmp/ci-login.hdr -o /tmp/ci-login.html -w '%{http_code}' --max-time 10 \
    "${BASE}/login" || echo 000)
  if [ "${code}" = "200" ] && grep -Eqi 'loginform|name="log"|wp-submit' /tmp/ci-login.html; then
    echo "[ci] /login => ${code}"
    ok=1
    break
  fi
  if [ $((i % 10)) -eq 0 ]; then
    loc=$(tr -d '\r' </tmp/ci-login.hdr | awk 'tolower($1)=="location:"{print $2; exit}')
    echo "[ci] login attempt ${i}: HTTP ${code} Location=${loc:-}"
    docker logs "${WP_NAME}" 2>&1 | tail -n 30 || true
  fi
  sleep 2
done
if [ "${ok}" != "1" ]; then
  echo "[ci] FAIL /login"
  echo "---- headers ----"
  cat /tmp/ci-login.hdr 2>/dev/null || true
  echo "---- body (head) ----"
  head -c 500 /tmp/ci-login.html 2>/dev/null || true
  echo
  echo "---- wp logs ----"
  docker logs "${WP_NAME}" 2>&1 | tail -n 80 || true
  exit 1
fi

echo "[ci] /ccdready (readiness MySQL)..."
code=$(curl -sS -o /tmp/ci-ready.body -w '%{http_code}' --max-time 10 \
  "${BASE}/ccdready" || echo 000)
body=$(tr -d '\r' </tmp/ci-ready.body | head -c 64)
echo "[ci] /ccdready => ${code} body=${body}"
test "${code}" = "200"
echo "${body}" | grep -qi 'ok'
loc=$(curl -sS -o /dev/null -w '%{redirect_url}' --max-time 5 \
  "${BASE}/ccdready" || true)
if [ -n "${loc}" ]; then
  echo "[ci] FAIL: /ccdready redirecionou para ${loc}"
  exit 1
fi

echo "[ci] www Host → 301 apex (Apache/.htaccess)..."
headers=$(curl -sS -D - -o /dev/null --max-time 10 \
  -H "Host: www.convivendocomdiabetes.com" "${BASE}/")
echo "${headers}" | head -n 15
if ! echo "${headers}" | grep -qiE '^HTTP/1\.[01] 301'; then
  echo "[ci] FAIL: esperado 301 para Host www"
  exit 1
fi
if ! echo "${headers}" | grep -qiE '^Location:[[:space:]]*https://convivendocomdiabetes.com/?'; then
  echo "[ci] FAIL: Location deveria ser https://convivendocomdiabetes.com/"
  exit 1
fi

echo "[ci] /ccdhealth com Host www nao redireciona..."
code=$(curl -sS -o /tmp/ci-health-www.body -w '%{http_code}' --max-time 10 \
  -H "Host: www.convivendocomdiabetes.com" "${BASE}/ccdhealth")
test "${code}" = "200"
tr -d '\r' </tmp/ci-health-www.body | grep -qi 'ok'

echo "[ci] Redis object-cache ativado (auth OK)..."
# Nota: com pipefail, `docker logs | grep -q` falha por SIGPIPE quando o match
# vem cedo no stream — por isso lemos os logs para variavel antes do grep.
ok=0
for i in $(seq 1 45); do
  if docker exec "${WP_NAME}" test -f /var/www/html/wp-content/object-cache.php 2>/dev/null; then
    logs="$(docker logs "${WP_NAME}" 2>&1 || true)"
    if printf '%s\n' "${logs}" | grep -q 'Redis OK'; then
      echo "[ci] object-cache.php + Redis OK"
      ok=1
      break
    fi
  fi
  sleep 2
done
if [ "${ok}" != "1" ]; then
  echo "[ci] FAIL: Redis object-cache nao ativou"
  docker logs "${WP_NAME}" 2>&1 | grep -E 'Redis|object-cache|NOAUTH' | tail -n 40 || true
  docker logs "${WP_NAME}" 2>&1 | tail -n 60 || true
  exit 1
fi

echo "[ci] Regressao: Redis requirepass SEM senha nao pode derrubar /ccdhealth..."
# DB separado para nao brigar com o WP ja instalado.
docker exec "${MYSQL_NAME}" mysql -uroot -prootpass -e "CREATE DATABASE IF NOT EXISTS wordpress_bad; GRANT ALL ON wordpress_bad.* TO '${MYSQL_USER}'@'%';" >/dev/null
docker run -d --name "${WP_BAD}" --network "${NET}" -p 18082:80 \
  -e WORDPRESS_DB_HOST="${MYSQL_NAME}:3306" \
  -e WORDPRESS_DB_USER="${MYSQL_USER}" \
  -e WORDPRESS_DB_PASSWORD="${MYSQL_PASS}" \
  -e WORDPRESS_DB_NAME=wordpress_bad \
  -e WP_HOME="http://127.0.0.1:18082" \
  -e WP_SITEURL="http://127.0.0.1:18082" \
  -e WP_ADMIN_USER="${WP_ADMIN_USER}" \
  -e WP_ADMIN_PASSWORD="${WP_ADMIN_PASS}" \
  -e WP_ADMIN_EMAIL=ci2@example.com \
  -e WP_TITLE="CCD CI bad redis" \
  -e WP_REDIS_HOST="${REDIS_NAME}" \
  -e WP_REDIS_PORT=6379 \
  "${IMAGE}"

ok=0
for i in $(seq 1 90); do
  code=$(curl -sS -o /tmp/ci-health-bad.body -w '%{http_code}' --max-time 5 \
    "http://127.0.0.1:18082/ccdhealth" || echo 000)
  if [ "${code}" = "200" ]; then
    echo "[ci] /ccdhealth (redis sem senha) => 200"
    ok=1
    break
  fi
  sleep 2
done
if [ "${ok}" != "1" ]; then
  echo "[ci] FAIL: site caiu com Redis mal configurado"
  docker logs "${WP_BAD}" 2>&1 | tail -n 80 || true
  exit 1
fi

echo "[ci] Hero de categoria sem intro/meta no banner (regressao)..."
# Meta description no termo NAO pode vazar no hero (altura + mensagem indevida).
# Tema Mesmerize/EmpowerWP e Yoast precisam estar ativos antes deste smoke
# (wp-boot so faz fallback se o stylesheet do install fresco nao existir no disco).
echo "[ci] Ativando tema + Yoast para o smoke de hero..."
echo "[ci] themes on disk:"
docker exec "${WP_NAME}" ls -la /var/www/html/wp-content/themes/ || true
if ! docker exec "${WP_NAME}" test -f /var/www/html/wp-content/themes/empowerwp/style.css; then
  echo "[ci] FAIL: empowerwp ausente na imagem"
  exit 1
fi
if ! docker exec "${WP_NAME}" test -f /var/www/html/wp-content/themes/mesmerize/style.css; then
  echo "[ci] FAIL: mesmerize ausente na imagem"
  exit 1
fi

# Leitura direta no MySQL (Redis alloptions pode mentir apos switch).
mysql_opt() {
  docker exec "${MYSQL_NAME}" mysql -N -uroot -prootpass "${MYSQL_DB}" \
    -e "SELECT option_value FROM wp_options WHERE option_name='${1}' LIMIT 1;" 2>/dev/null | tr -d '\r'
}
mysql_set_opt() {
  docker exec "${MYSQL_NAME}" mysql -uroot -prootpass "${MYSQL_DB}" \
    -e "UPDATE wp_options SET option_value='${2}' WHERE option_name='${1}';" >/dev/null
}

# Redis alloptions envenena activate/switch: workers Apache regravam cache velho
# depois de UPDATE no MySQL. Desliga o drop-in so durante o setup de tema/plugins.
REDIS_DROPIN="/var/www/html/wp-content/object-cache.php"
redis_pause() {
  echo "[ci] pausando Redis object-cache para setup..."
  docker exec "${WP_NAME}" bash -lc "
    if [ -f '${REDIS_DROPIN}' ]; then mv -f '${REDIS_DROPIN}' '${REDIS_DROPIN}.ci-paused'; fi
    wp config set WP_REDIS_DISABLED true --raw --type=constant --allow-root --path=/var/www/html >/dev/null
  "
  docker exec "${REDIS_NAME}" redis-cli -a "${REDIS_PASS}" FLUSHALL >/dev/null 2>&1 || true
}
redis_resume() {
  echo "[ci] reativando Redis object-cache..."
  docker exec "${WP_NAME}" bash -lc "
    wp config delete WP_REDIS_DISABLED --type=constant --allow-root --path=/var/www/html >/dev/null 2>&1 || true
    if [ -f '${REDIS_DROPIN}.ci-paused' ]; then mv -f '${REDIS_DROPIN}.ci-paused' '${REDIS_DROPIN}'; fi
  "
  docker exec "${REDIS_NAME}" redis-cli -a "${REDIS_PASS}" FLUSHALL >/dev/null 2>&1 || true
}

redis_pause

echo "[ci] mysql before: stylesheet=$(mysql_opt stylesheet) template=$(mysql_opt template)"
# Pai -> filho via WP-CLI (seta current_theme / theme_mods); reforco SQL sem Redis mentindo.
docker exec "${WP_NAME}" wp theme activate mesmerize --allow-root --path=/var/www/html || true
docker exec "${WP_NAME}" wp theme activate empowerwp --allow-root --path=/var/www/html || true
mysql_set_opt stylesheet empowerwp
mysql_set_opt template mesmerize

CI_STYLE="$(mysql_opt stylesheet)"
CI_TMPL="$(mysql_opt template)"
WP_STYLE="$(docker exec "${WP_NAME}" wp option get stylesheet --skip-themes --skip-plugins --allow-root --path=/var/www/html 2>/dev/null | tr -d '\r' || true)"
WP_TMPL="$(docker exec "${WP_NAME}" wp option get template --skip-themes --skip-plugins --allow-root --path=/var/www/html 2>/dev/null | tr -d '\r' || true)"
echo "[ci] mysql stylesheet=${CI_STYLE} template=${CI_TMPL} | wp stylesheet=${WP_STYLE} template=${WP_TMPL}"
if [ "${CI_STYLE}" != "empowerwp" ] || [ "${CI_TMPL}" != "mesmerize" ]; then
  echo "[ci] FAIL: MySQL nao tem par CCD (stylesheet=${CI_STYLE} template=${CI_TMPL})"
  docker exec "${WP_NAME}" ls -la /var/www/html/wp-content/themes/ || true
  redis_resume || true
  exit 1
fi
# Defaults orfaos so depois do par CCD confirmado no MySQL.
docker exec "${WP_NAME}" bash -lc 'rm -rf /var/www/html/wp-content/themes/ipsum /var/www/html/wp-content/themes/ipsum-* /var/www/html/wp-content/themes/twenty*' || true

# Front request nao pode fatalar (Kirki do pai precisa existir).
home_code=$(curl -sS -o /tmp/ci-home-theme.html -w '%{http_code}' --max-time 20 "${BASE}/" || echo 000)
if [ "${home_code}" != "200" ] && [ "${home_code}" != "301" ] && [ "${home_code}" != "302" ]; then
  echo "[ci] FAIL: home apos theme switch HTTP ${home_code}"
  docker logs "${WP_NAME}" 2>&1 | tail -n 40 || true
  redis_resume || true
  exit 1
fi
docker exec "${WP_NAME}" wp eval 'echo function_exists("mesmerize_add_kirki_field") ? "kirki_ok" : "kirki_missing";' --allow-root --path=/var/www/html | tr -d '\r' | grep -qx 'kirki_ok'

echo "[ci] plugins on disk:"
docker exec "${WP_NAME}" ls -la /var/www/html/wp-content/plugins/ || true
if ! docker exec "${WP_NAME}" test -f /var/www/html/wp-content/plugins/wordpress-seo/wp-seo.php; then
  echo "[ci] FAIL: wordpress-seo/wp-seo.php ausente na imagem"
  redis_resume || true
  exit 1
fi
echo "[ci] wp plugin activate wordpress-seo (Redis pausado)..."
docker exec "${WP_NAME}" wp plugin activate wordpress-seo --allow-root --path=/var/www/html 2>&1
# Garante lista canônica via WP-CLI (serialização correta, sem SQL cru).
docker exec "${WP_NAME}" wp option update active_plugins '["wordpress-seo/wp-seo.php"]' \
  --format=json --allow-root --path=/var/www/html
echo "[ci] mysql active_plugins=$(mysql_opt active_plugins | tr -d '\n' | head -c 160)"
if ! docker exec "${WP_NAME}" wp plugin is-active wordpress-seo --allow-root --path=/var/www/html; then
  echo "[ci] FAIL: wordpress-seo nao esta active apos activate (Redis pausado)"
  docker exec "${WP_NAME}" wp plugin list --allow-root --path=/var/www/html || true
  redis_resume || true
  exit 1
fi
docker exec "${WP_NAME}" wp eval '
if ( ! class_exists( "WPSEO_Options" ) ) {
  fwrite( STDERR, "WPSEO_Options ausente apos activate (Redis pausado)\n" );
  exit( 1 );
}
WPSEO_Options::set( "enable_xml_sitemap", true );
WPSEO_Options::set( "stripcategorybase", true );
$wpseo = get_option( "wpseo", array() );
if ( ! is_array( $wpseo ) ) { $wpseo = array(); }
$wpseo["enable_xml_sitemap"] = true;
update_option( "wpseo", $wpseo, false );
$titles = get_option( "wpseo_titles", array() );
if ( ! is_array( $titles ) ) { $titles = array(); }
$titles["stripcategorybase"] = true;
update_option( "wpseo_titles", $titles, false );
echo "yoast_strip=" . var_export( WPSEO_Options::get( "stripcategorybase" ), true ) . "\n";
' --allow-root --path=/var/www/html

redis_resume

# Confirma que, com Redis de volta, o plugin continua carregando.
docker exec "${WP_NAME}" wp eval '
if ( ! class_exists( "WPSEO_Options" ) ) {
  fwrite( STDERR, "WPSEO_Options sumiu apos reativar Redis\n" );
  exit( 1 );
}
echo "yoast_after_redis strip=" . var_export( WPSEO_Options::get( "stripcategorybase" ), true ) . "\n";
' --allow-root --path=/var/www/html

CI_CAT_SLUG='ci-hub'
CI_CAT_MARKER='CCD_CI_CATEGORY_INTRO_MUST_NOT_APPEAR_IN_HERO'
docker exec "${WP_NAME}" wp term create category 'CI Hub' \
  --slug="${CI_CAT_SLUG}" \
  --description="${CI_CAT_MARKER}. Texto longo de hub SEO que nunca deve ir ao hero." \
  --allow-root --path=/var/www/html >/dev/null
# Dispara ensure de stripcategorybase + flush (ccd-category-urls).
docker exec "${WP_NAME}" wp option delete ccd_category_urls --allow-root --path=/var/www/html >/dev/null 2>&1 || true
curl -sS -o /dev/null --max-time 15 "${BASE}/" || true
docker exec "${WP_NAME}" wp rewrite flush --hard --allow-root --path=/var/www/html >/dev/null 2>&1 || true

cat_url=""
for attempt in $(seq 1 6); do
  for path in "/${CI_CAT_SLUG}/" "/category/${CI_CAT_SLUG}/"; do
    code=$(curl -sS -L -o /tmp/ci-cat-hero.html -w '%{http_code}' --max-time 15 \
      "${BASE}${path}" || echo 000)
    # Exige markup real (nao so seletor .hero-title no CSS).
    if [ "${code}" = "200" ] && grep -qiE '<[^>]+class=["'\''][^"'\'']*hero-title' /tmp/ci-cat-hero.html; then
      cat_url="${path}"
      break 2
    fi
  done
  echo "[ci] categoria hero attempt ${attempt}: ainda sem 200+hero-title — flush e retry"
  docker exec "${WP_NAME}" wp rewrite flush --hard --allow-root --path=/var/www/html >/dev/null 2>&1 || true
  sleep 2
done
if [ -z "${cat_url}" ] || [ ! -s /tmp/ci-cat-hero.html ]; then
  echo "[ci] FAIL: arquivo de categoria ${CI_CAT_SLUG} nao respondeu 200 com hero"
  echo "[ci] stylesheet=$(docker exec "${WP_NAME}" wp option get stylesheet --allow-root --path=/var/www/html 2>/dev/null || echo '?')"
  echo "[ci] template=$(docker exec "${WP_NAME}" wp option get template --allow-root --path=/var/www/html 2>/dev/null || echo '?')"
  for path in "/${CI_CAT_SLUG}/" "/category/${CI_CAT_SLUG}/"; do
    code=$(curl -sS -L -o "/tmp/ci-cat-hero-diag.html" -w '%{http_code}' --max-time 15 \
      "${BASE}${path}" || echo 000)
    bytes=$(wc -c < /tmp/ci-cat-hero-diag.html 2>/dev/null || echo 0)
    echo "[ci] diag ${path} => HTTP ${code} bytes=${bytes}"
    grep -qiE '<[^>]+class=["'\''][^"'\'']*hero-title' /tmp/ci-cat-hero-diag.html \
      && echo "[ci] diag ${path}: hero-title element present" \
      || echo "[ci] diag ${path}: hero-title element AUSENTE"
    head -c 400 /tmp/ci-cat-hero-diag.html 2>/dev/null | tr '\n' ' ' || true
    echo
  done
  docker logs "${WP_NAME}" 2>&1 | tail -n 40 || true
  exit 1
fi
echo "[ci] categoria hero via ${cat_url}"

# Hero HTML: header-wrapper … separator (se existir) OU ate o #page-content.
# Install fresco pode ter inner_header_show_separator=0 (sem .header-separator).
hero_chunk="$(
  python3 - /tmp/ci-cat-hero.html <<'PY'
import re, sys
html = open(sys.argv[1], encoding="utf-8", errors="ignore").read()
m = re.search(
    r'<div[^>]*\bheader-wrapper\b[\s\S]*?<div[^>]*\bheader-separator\b',
    html,
    re.I,
)
if not m:
    m = re.search(
        r'<div[^>]*\bheader-wrapper\b[\s\S]{0,12000}?(?=<div[^>]+id=["\']page-content|id=["\']page-content)',
        html,
        re.I,
    )
if not m:
    m = re.search(r'<div[^>]*\bheader-wrapper\b[\s\S]{0,8000}', html, re.I)
sys.stdout.write(m.group(0) if m else "")
PY
)"
if [ -z "${hero_chunk}" ]; then
  echo "[ci] FAIL: markup do hero (header-wrapper) ausente"
  exit 1
fi
# Markup com a classe (nao o seletor CSS .ccd-category-intro no <style>).
if grep -qiE '<[^>]+class=["'\''][^"'\'']*ccd-category-intro' <<< "${hero_chunk}"; then
  echo "[ci] FAIL: hero de categoria renderizou .ccd-category-intro (mensagem indevida)"
  grep -niE '<[^>]+class=["'\''][^"'\'']*ccd-category-intro' <<< "${hero_chunk}" | head -n 5 || true
  exit 1
fi
if grep -qF "${CI_CAT_MARKER}" <<< "${hero_chunk}"; then
  echo "[ci] FAIL: meta/descricao da categoria vazou no hero"
  grep -nF "${CI_CAT_MARKER}" <<< "${hero_chunk}" | head -n 5 || true
  exit 1
fi
if ! grep -qiE '<[^>]+class=["'\''][^"'\'']*hero-title' <<< "${hero_chunk}"; then
  echo "[ci] FAIL: hero de categoria sem .hero-title"
  exit 1
fi
# So o titulo no banner — sem paragrafo extra de descricao apos o titulo (h1 ou p a11y).
if grep -qiE 'class=["'\''][^"'\'']*hero-title[^"'\'']*["'\''][^>]*>[^<]*</(h1|p)>[[:space:]]*<p[ >]' <<< "${hero_chunk}"; then
  echo "[ci] FAIL: hero de categoria tem <p> logo apos o titulo (intro indevida)"
  exit 1
fi
echo "[ci] hero de categoria OK (sem intro)"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
export WP_NAME BASE WP_ADMIN_USER WP_ADMIN_PASS
chmod +x \
  "${SCRIPT_DIR}/ci-seed-content.sh" \
  "${SCRIPT_DIR}/ci-seo-stampede-smoke.sh" \
  "${SCRIPT_DIR}/ci-seo-smoke.sh" \
  "${SCRIPT_DIR}/ci-ux-smoke.sh" \
  "${SCRIPT_DIR}/ci-private-cache-smoke.sh"

echo "[ci] Seed conteudo (old-slug + paginas SEO)..."
"${SCRIPT_DIR}/ci-seed-content.sh"
# Redis: limpa alloptions apos seed (stripcategorybase / sitemap / theme).
docker exec "${REDIS_NAME}" redis-cli -a "${REDIS_PASS}" FLUSHALL >/dev/null 2>&1 || true
docker exec "${WP_NAME}" wp cache flush --allow-root --path=/var/www/html >/dev/null 2>&1 || true
docker exec "${WP_NAME}" wp rewrite flush --hard --allow-root --path=/var/www/html >/dev/null 2>&1 || true
# Garante /diabetes/ (strip base) antes dos smokes SEO.
diabetes_ok=0
for i in $(seq 1 8); do
  dcode=$(curl -sS -o /tmp/ci-diabetes-ready.html -w '%{http_code}' --max-time 15 "${BASE}/diabetes/" || echo 000)
  if [ "${dcode}" = "200" ] && grep -qiE '<[^>]+class=["'\''][^"'\'']*hero-title' /tmp/ci-diabetes-ready.html; then
    diabetes_ok=1
    break
  fi
  docker exec "${WP_NAME}" wp option delete ccd_category_urls --allow-root --path=/var/www/html >/dev/null 2>&1 || true
  docker exec "${WP_NAME}" wp rewrite flush --hard --allow-root --path=/var/www/html >/dev/null 2>&1 || true
  sleep 1
done
if [ "${diabetes_ok}" != "1" ]; then
  echo "[ci] FAIL: /diabetes/ nao ficou 200+hero apos seed (last HTTP ${dcode:-?})"
  docker exec "${WP_NAME}" wp eval 'echo "strip=" . (class_exists("WPSEO_Options") ? var_export(WPSEO_Options::get("stripcategorybase"), true) : "no-yoast");' --allow-root --path=/var/www/html || true
  exit 1
fi
echo "[ci] /diabetes/ pronto apos seed"

echo "[ci] SEO stampede smoke (todas as URLs publicas)..."
"${SCRIPT_DIR}/ci-seo-stampede-smoke.sh"

echo "[ci] SEO smoke..."
"${SCRIPT_DIR}/ci-seo-smoke.sh"

echo "[ci] UX smoke..."
"${SCRIPT_DIR}/ci-ux-smoke.sh"

echo "[ci] Private/page-cache smoke (sem vazamento Privado:)..."
"${SCRIPT_DIR}/ci-private-cache-smoke.sh"

if [ "${CCD_CI_SKIP_E2E:-}" != "1" ] && command -v npm >/dev/null 2>&1; then
  echo "[ci] Playwright E2E..."
  (
    cd "${SCRIPT_DIR}/../e2e"
    npm ci --no-fund --no-audit
    npx playwright install chromium --with-deps
    # Seed mínimo (sem posts/menu/WPForms reais): specs de conteúdo real se auto-pulam (staging/local os cobrem).
    CCD_E2E_MINIMAL_SEED=1 CCD_E2E_BASE_URL="${BASE}" npm run test:ci
  )
else
  echo "[ci] Playwright E2E pulado (CCD_CI_SKIP_E2E=1 ou npm ausente)"
fi

echo "[ci] OK integration MySQL+Redis+SEO+UX+E2E"
