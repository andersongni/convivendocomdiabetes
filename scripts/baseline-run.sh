#!/usr/bin/env bash
# Instala tools avulsas em local-baseline-raw/tools (gitignored) e roda a linha de base.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"
export MSYS_NO_PATHCONV=1
export CHROME_PATH="${CHROME_PATH:-/c/Program Files/Google/Chrome/Application/chrome.exe}"
if [ ! -x "$CHROME_PATH" ] && [ -f "/c/Program Files/Google/Chrome/Application/chrome.exe" ]; then
  CHROME_PATH="/c/Program Files/Google/Chrome/Application/chrome.exe"
fi
# Node on Windows path
export CHROME_PATH_WIN="${CHROME_PATH_WIN:-C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe}"

TOOLS="${ROOT}/local-baseline-raw/tools"
mkdir -p "${TOOLS}"
if [ ! -d "${TOOLS}/node_modules/lighthouse" ]; then
  echo "[baseline] npm install tools (fora do Git)..."
  (
    cd "${TOOLS}"
    npm init -y >/dev/null
    npm install --no-save --no-fund --no-audit lighthouse@12 playwright@1.49 axe-core@4
  )
fi

export CHROME_PATH="${CHROME_PATH_WIN}"
# Evita conversão MSYS de /c/Users → C:\c\Users ao chamar node.exe
cd "${ROOT}"
node ./scripts/baseline-local.mjs
