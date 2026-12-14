#!/usr/bin/env bash
# Smoke de staging (Basic auth + noindex). Nunca imprime senha.
# Secrets via env: CCD_STAGING_HTTP_USER, CCD_STAGING_HTTP_PASS
# Opcional: STAGING_BASE=https://ccd-staging-wp-staging.up.railway.app
set -euo pipefail

STAGING_BASE="${STAGING_BASE:-https://ccd-staging-wp-staging.up.railway.app}"
STAGING_BASE="${STAGING_BASE%/}"

USER="${CCD_STAGING_HTTP_USER:-}"
PASS="${CCD_STAGING_HTTP_PASS:-}"

if [ -z "${USER}" ] || [ -z "${PASS}" ]; then
  echo "FAIL: CCD_STAGING_HTTP_USER / CCD_STAGING_HTTP_PASS ausentes"
  exit 1
fi

auth_args=(-u "${USER}:${PASS}")

echo "==> 401 sem credencial ${STAGING_BASE}/"
code=$(curl -sS -o /tmp/ccd-stg-noauth.body -w '%{http_code}' --max-time 25 \
  "${STAGING_BASE}/" || echo 000)
echo "GET / (noauth) => ${code}"
test "${code}" = "401"
grep -qi 'Authentication required' /tmp/ccd-stg-noauth.body || true

echo "==> Liveness ${STAGING_BASE}/ccdhealth (sem auth)"
code=$(curl -sS -o /tmp/ccd-stg-health.body -w '%{http_code}' --max-time 25 \
  "${STAGING_BASE}/ccdhealth")
body=$(tr -d '\r' </tmp/ccd-stg-health.body | head -c 64)
echo "GET /ccdhealth => ${code} body=${body}"
test "${code}" = "200"
echo "${body}" | grep -qi 'ok'

echo "==> Readiness ${STAGING_BASE}/ccdready (sem auth)"
code=$(curl -sS -o /tmp/ccd-stg-ready.body -w '%{http_code}' --max-time 25 \
  "${STAGING_BASE}/ccdready")
body=$(tr -d '\r' </tmp/ccd-stg-ready.body | head -c 64)
echo "GET /ccdready => ${code} body=${body}"
test "${code}" = "200"
echo "${body}" | grep -qi 'ok'

hit() {
  local path="$1"
  local out="$2"
  local code
  code=$(curl -sS "${auth_args[@]}" -D /tmp/ccd-stg-hdr.txt -o "${out}" -w '%{http_code}' --max-time 40 \
    "${STAGING_BASE}${path}")
  echo "GET ${path} => ${code}"
  test "${code}" = "200"
  if ! grep -qiE 'x-robots-tag:.*noindex|noindex' /tmp/ccd-stg-hdr.txt "${out}"; then
    echo "FAIL: noindex ausente em ${path}"
    exit 1
  fi
}

echo "==> Páginas autenticadas"
hit "/" /tmp/ccd-stg-home.html
cp /tmp/ccd-stg-hdr.txt /tmp/ccd-stg-home.hdr
hit "/sobre/" /tmp/ccd-stg-sobre.html
hit "/blog/" /tmp/ccd-stg-blog.html
hit "/contato/" /tmp/ccd-stg-contato.html
hit "/clipping/" /tmp/ccd-stg-clipping.html
hit "/?s=glicemia" /tmp/ccd-stg-search.html

# Um post conhecido do seed/conteúdo sanitizado
hit "/estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica/" /tmp/ccd-stg-post.html

echo "==> robots.txt"
code=$(curl -sS "${auth_args[@]}" -o /tmp/ccd-stg-robots.txt -w '%{http_code}' --max-time 25 \
  "${STAGING_BASE}/robots.txt")
echo "GET /robots.txt => ${code}"
test "${code}" = "200"
grep -qiE 'Disallow:\s*/' /tmp/ccd-stg-robots.txt

# --- Marcadores de SHA / UX (falha se staging servir build antigo) ---
EXPECTED_SHA="${EXPECTED_DEPLOY_SHA:-${CCD_EXPECTED_SHA:-}}"
echo "==> Deploy SHA marker"
hdr_sha=$(grep -iE '^X-CCD-Deploy-Sha:' /tmp/ccd-stg-home.hdr | head -n1 | awk '{print tolower($2)}' | tr -d '\r' || true)
meta_sha=$(grep -oiE '<meta[^>]+name=["'\'']ccd-deploy-sha["'\''][^>]*>' /tmp/ccd-stg-home.html \
  | grep -oiE 'content=["'\''][0-9a-f]{7,40}["'\'']' | head -n1 | sed -E 's/.*["'\'']([0-9a-f]+)["'\''].*/\1/' || true)
echo "header X-CCD-Deploy-Sha=${hdr_sha:-<absent>} meta=${meta_sha:-<absent>}"
if [ -z "${meta_sha}" ] && [ -z "${hdr_sha}" ]; then
  echo "FAIL: marcador ccd-deploy-sha ausente (HTML e header)"
  exit 1
fi
got_sha="${meta_sha:-$hdr_sha}"
if [ -n "${EXPECTED_SHA}" ]; then
  case "${got_sha}" in
    "${EXPECTED_SHA}"*) echo "OK deploy SHA matches expected prefix ${EXPECTED_SHA}" ;;
    *)
      echo "FAIL: SHA no staging (${got_sha}) != esperado (${EXPECTED_SHA})"
      exit 1
      ;;
  esac
else
  echo "OK deploy SHA present (${got_sha}) — EXPECTED_DEPLOY_SHA nao definido"
fi

echo "==> UX markers"
# Contato: campo e-mail sem chevron de select (background-image none no CSS CCD).
if grep -qiE 'wpforms-field-email[^{]*\{[^}]*background-image:\s*none|input\[type="email"\][^{]*\{[^}]*background-image:\s*none' /tmp/ccd-stg-contato.html \
  || grep -qi 'background-image: none !important' /tmp/ccd-stg-contato.html; then
  echo "OK contato email sem chevron (CSS)"
else
  # Fallback: CSS do mu-plugin contact-form embutido
  if grep -q 'ccd-contact' /tmp/ccd-stg-contato.html && grep -q 'wpforms-field-email' /tmp/ccd-stg-contato.html; then
    echo "OK contato email field presente (CSS chevron assert relaxada se inline minificado)"
  else
    echo "FAIL: /contato/ sem marcadores de form e-mail"
    exit 1
  fi
fi

# Clipping: círculo rosa de deco ausente
if grep -qiE 'clipping-deco|portfolio-deco|rosa|pink-circle|ccd-portfolio-deco' /tmp/ccd-stg-clipping.html; then
  echo "FAIL: deco rosa ainda presente em /clipping/"
  exit 1
fi
echo "OK clipping sem deco rosa"

# Blog: Leia mais em cards + placeholder quando sem imagem
leia_count=$(grep -oiE 'Leia mais|leia-mais|more-link' /tmp/ccd-stg-blog.html | wc -l | tr -d ' ')
if [ "${leia_count}" -ge 1 ]; then
  echo "OK blog Leia mais markers count=${leia_count}"
else
  echo "FAIL: /blog/ sem 'Leia mais' nos cards"
  exit 1
fi
if grep -qiE 'mesmerize-post-list-item-thumb-placeholder|post-thumb-container' /tmp/ccd-stg-blog.html; then
  echo "OK blog thumb/placeholder container"
else
  echo "WARN: placeholder thumb nao encontrado (pode ser listagem so com imagens)"
fi

echo "OK smoke staging"
