#!/usr/bin/env bash
# Smoke de staging (Basic auth + noindex + marcadores da jornada). Nunca imprime senha.
#
# Nada aqui é "best effort": toda checagem que falha encerra com exit 1 e imprime FAIL.
# Sem `|| true` em assertivas, sem WARN no lugar de FAIL.
#
# Env:
#   CCD_STAGING_HTTP_USER / CCD_STAGING_HTTP_PASS   (obrigatório)
#   STAGING_BASE         default https://ccd-staging-wp-staging.up.railway.app
#   EXPECTED_DEPLOY_SHA  (ou CCD_EXPECTED_SHA) SHA que o staging DEVE servir; sem ele, o script FALHA
#                        (use SMOKE_ALLOW_ANY_SHA=1 só para inspeção manual, nunca em CI)
#   SMOKE_WAIT_SECONDS   espera (poll de 10s) até o staging servir EXPECTED_DEPLOY_SHA; default 0
set -euo pipefail

STAGING_BASE="${STAGING_BASE:-https://ccd-staging-wp-staging.up.railway.app}"
STAGING_BASE="${STAGING_BASE%/}"
TMP="$(mktemp -d)"
trap 'rm -rf "${TMP}"' EXIT

fail() {
  echo "FAIL: $*"
  exit 1
}

USER="${CCD_STAGING_HTTP_USER:-}"
PASS="${CCD_STAGING_HTTP_PASS:-}"
[ -n "${USER}" ] && [ -n "${PASS}" ] || fail "CCD_STAGING_HTTP_USER / CCD_STAGING_HTTP_PASS ausentes"
auth_args=(-u "${USER}:${PASS}")

EXPECTED_SHA="${EXPECTED_DEPLOY_SHA:-${CCD_EXPECTED_SHA:-}}"
EXPECTED_SHA="$(printf '%s' "${EXPECTED_SHA}" | tr 'A-F' 'a-f')"
if [ -z "${EXPECTED_SHA}" ] && [ "${SMOKE_ALLOW_ANY_SHA:-0}" != "1" ]; then
  fail "EXPECTED_DEPLOY_SHA não definido: o smoke precisa provar qual SHA o staging serve"
fi

# ---------------------------------------------------------------- 1. acesso
echo "==> 401 sem credencial ${STAGING_BASE}/"
code=$(curl -sS -D "${TMP}/noauth.hdr" -o "${TMP}/noauth.body" -w '%{http_code}' --max-time 25 "${STAGING_BASE}/" || echo 000)
echo "GET / (noauth) => ${code}"
[ "${code}" = "401" ] || fail "GET / sem credencial deveria ser 401 (veio ${code})"
grep -qi '^www-authenticate: Basic' "${TMP}/noauth.hdr" || fail "401 sem WWW-Authenticate: Basic"
grep -qi 'Authentication required' "${TMP}/noauth.body" || fail "corpo do 401 inesperado"

health() {
  local path="$1" code body
  code=$(curl -sS -o "${TMP}/h.body" -w '%{http_code}' --max-time 25 "${STAGING_BASE}${path}")
  body=$(tr -d '\r' <"${TMP}/h.body" | head -c 64)
  echo "GET ${path} => ${code} body=${body}"
  [ "${code}" = "200" ] || fail "${path} => ${code}"
  printf '%s' "${body}" | grep -qi 'ok' || fail "${path} sem 'ok' no corpo"
}
echo "==> Liveness/Readiness (sem auth)"
health /ccdhealth
health /ccdready

# ---------------------------------------------------------------- 2. SHA servido
fetch() { # fetch <path> <nome>  -> ${TMP}/<nome>.html / .hdr ; exit 1 se != 200
  local path="$1" name="$2" code
  code=$(curl -sS "${auth_args[@]}" -D "${TMP}/${name}.hdr" -o "${TMP}/${name}.html" -w '%{http_code}' --max-time 45 "${STAGING_BASE}${path}")
  echo "GET ${path} => ${code}"
  [ "${code}" = "200" ] || fail "GET ${path} => ${code}"
  tr '\n\r' '  ' <"${TMP}/${name}.html" >"${TMP}/${name}.flat" # 1 linha: permite padrões multi-linha
  grep -qiE 'x-robots-tag:.*noindex|name=["'\'']robots["'\''][^>]*noindex' "${TMP}/${name}.hdr" "${TMP}/${name}.html" \
    || fail "noindex ausente em ${path}"
}

served_sha() {
  local hdr meta
  hdr=$(grep -iE '^X-CCD-Deploy-Sha:' "${TMP}/home.hdr" | head -n1 | awk '{print tolower($2)}' | tr -d '\r' || true)
  meta=$(grep -oiE '<meta[^>]+name=["'\'']ccd-deploy-sha["'\''][^>]*>' "${TMP}/home.html" \
    | grep -oiE 'content=["'\''][0-9a-f]{7,40}["'\'']' | head -n1 | sed -E 's/.*["'\'']([0-9a-f]+)["'\''].*/\1/' || true)
  SERVED_HDR="${hdr}"
  SERVED_META="${meta}"
}

echo "==> Deploy SHA servido (esperado: ${EXPECTED_SHA:-<qualquer>})"
deadline=$(( $(date +%s) + ${SMOKE_WAIT_SECONDS:-0} ))
while :; do
  fetch "/?smoke=$(date +%s)" home
  served_sha
  echo "header X-CCD-Deploy-Sha=${SERVED_HDR:-<ausente>} meta=${SERVED_META:-<ausente>}"
  [ -n "${SERVED_HDR}${SERVED_META}" ] || fail "marcador ccd-deploy-sha ausente (HTML e header)"
  [ -z "${SERVED_HDR}" ] || [ -z "${SERVED_META}" ] || [ "${SERVED_HDR}" = "${SERVED_META}" ] \
    || fail "header (${SERVED_HDR}) e meta (${SERVED_META}) divergem"
  got="${SERVED_META:-${SERVED_HDR}}"
  if [ -z "${EXPECTED_SHA}" ]; then
    echo "WARN-INSPECAO: SMOKE_ALLOW_ANY_SHA=1, SHA servido=${got}"
    break
  fi
  case "${got}" in
    "${EXPECTED_SHA}"*|*"${EXPECTED_SHA}") echo "OK staging serve o SHA esperado (${got})"; break ;;
  esac
  if [ "$(date +%s)" -ge "${deadline}" ]; then
    fail "SHA no staging (${got}) != esperado (${EXPECTED_SHA})"
  fi
  echo "aguardando deploy do SHA esperado (servido ${got})..."
  sleep 10
done

# ---------------------------------------------------------------- 3. páginas
echo "==> Páginas autenticadas"
fetch "/sobre/" sobre
fetch "/blog/" blog
fetch "/contato/?smoke=$(date +%s)" contato
fetch "/clipping/" clipping
fetch "/?s=glicemia" search
fetch "/?s=zzzzinexistente999" search_empty
fetch "/estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica/" post

echo "==> robots.txt"
code=$(curl -sS "${auth_args[@]}" -o "${TMP}/robots.txt" -w '%{http_code}' --max-time 25 "${STAGING_BASE}/robots.txt")
echo "GET /robots.txt => ${code}"
[ "${code}" = "200" ] || fail "robots.txt => ${code}"
grep -qiE 'Disallow:\s*/' "${TMP}/robots.txt" || fail "robots.txt sem Disallow: /"

# ---------------------------------------------------------------- 4. marcadores da jornada
need() { # need <arquivo> <regex> <descrição>
  grep -qE "$2" "${TMP}/$1.flat" || fail "$3 (padrão ausente em $1)"
  echo "OK $3"
}
absent() { # absent <arquivo> <regex> <descrição>
  if grep -qE "$2" "${TMP}/$1.flat"; then fail "$3 (padrão presente em $1)"; fi
  echo "OK $3"
}

echo "==> Header/busca (home)"
need home 'class="ccd-nav-search__toggle"[^>]*aria-label="Buscar"|aria-label="Buscar"[^>]*class="ccd-nav-search__toggle"' "lupa acessível (button aria-label=Buscar)"
need home 'aria-expanded="false"' "lupa fechada por padrão (aria-expanded=false)"
need home 'id="ccd-search-header-panel"[^>]*aria-hidden="true"' "painel da busca oculto da árvore a11y quando fechado"
need home 'max-width: ?960px\) and \(min-width: ?768px\)' "CSS do fallback da busca (768–960px)"
need home 'max-width: ?1166\.98px\) and \(min-width: ?961px\)' "CSS do fallback da busca (961–1166px)"
need home 'li > a:focus-visible' "anel de foco interno do menu (li do tema tem overflow:hidden)"
absent home 'height: ?2\.75rem[^}]*#main_menu|#main_menu[^{]*\{[^}]*height: ?2\.75rem' "sem altura fixa de 44px nos itens do menu"

echo "==> Busca"
need search 'role="search"' "busca com formulário role=search"
absent search_empty 'Nothing Found|Nothing found' "busca vazia sem texto legado em inglês"
need search_empty 'role="search"' "busca vazia mantém formulário"

echo "==> Contato"
need contato 'wpforms-field-email' "campo e-mail do WPForms presente"
need contato '\.ccd-field-icon svg rect' "regra que devolve a caixa do envelope (reset do WPForms zerava o rect)"
need contato 'background-image: ?none ?!important' "e-mail sem background-image (chevron)"
need contato 'polyline points=.6 9 12 15 18 9' "select 'Assunto' mantém seu próprio chevron"

echo "==> Cards (blog)"
cards=$(grep -oE '<article[^>]*class="[^"]*blog-post card' "${TMP}/blog.html" | wc -l | tr -d ' ')
leia=$(grep -oE 'class="read-more ccd-read-more"' "${TMP}/blog.html" | wc -l | tr -d ' ')
echo "cards=${cards} leia_mais=${leia}"
[ "${cards}" -ge 1 ] || fail "/blog/ sem cards"
[ "${leia}" -ge "${cards}" ] || fail "/blog/: ${cards} cards mas só ${leia} 'Leia mais'"
need blog '<style id="ccd-card-placeholder">' "CSS do placeholder de marca presente nas listagens"
need blog 'aspect-ratio:3/2' "placeholder na proporção 3:2"
need blog 'class="ccd-excerpt-text"' "resumo separado do 'Leia mais' (ccd-excerpt-text)"
need blog "data-no-masonry" "grade de cards sem masonry"

echo "==> Aceite visual"
need home 'ellipse 50% 50% at 50% 50%' "gradiente difuso atrás do texto do hero"
need post 'ccd-menu-section-active' "item Blog ativo no post"
absent search 'class="[^"]*ccd-menu-section-active' "item Blog apagado na busca"

# Post conhecido sem imagem destacada (slug): se aparecer em alguma listagem, o card deve usar o placeholder.
KNOWN="metade-dos-diabeticos-morre-devido-a-infarto-ou-avc-mas-apenas-3-temem-essa-complicacao"
found=0
for p in "/?s=cardiovascular+AVC" "/category/diabetes/" "/blog/page/2/"; do
  fetch "${p}" listing
  if grep -q "${KNOWN}" "${TMP}/listing.html"; then
    found=1
    echo "post sem imagem encontrado em ${p}"
    need listing 'class="post-list-item-thumb "[^>]*tabindex="-1"[^>]*aria-hidden="true"[^>]*>[[:space:]]*<svg class="mesmerize-post-list-item-thumb-placeholder"' "card sem imagem usa placeholder (link fora da tab/a11y)"
    break
  fi
done
[ "${found}" = "1" ] || fail "post sem imagem conhecido (${KNOWN}) não encontrado nas listagens do staging"

echo "==> Clipping"
absent clipping 'clipping-deco|portfolio-deco|pink-circle|ccd-portfolio-deco|ccd-pf__deco--pink' "sem deco rosa em /clipping/"

echo "OK smoke staging (SHA servido: ${got})"
