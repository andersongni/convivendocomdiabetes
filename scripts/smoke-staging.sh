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
hit "/sobre/" /tmp/ccd-stg-sobre.html
hit "/blog/" /tmp/ccd-stg-blog.html
hit "/contato/" /tmp/ccd-stg-contato.html
hit "/?s=glicemia" /tmp/ccd-stg-search.html

# Um post conhecido do seed/conteúdo sanitizado
hit "/estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica/" /tmp/ccd-stg-post.html

echo "==> robots.txt"
code=$(curl -sS "${auth_args[@]}" -o /tmp/ccd-stg-robots.txt -w '%{http_code}' --max-time 25 \
  "${STAGING_BASE}/robots.txt")
echo "GET /robots.txt => ${code}"
test "${code}" = "200"
grep -qiE 'Disallow:\s*/' /tmp/ccd-stg-robots.txt

echo "OK smoke staging"
