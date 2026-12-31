# Exporta MySQL local + uploads para artefatos ignorados pelo Git (Cloud Agent).
# Nao altera o banco vivo do localhost:8080. Prefere bash para nao corromper o dump.
$ErrorActionPreference = "Stop"
Set-Location (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path

$bash = Get-Command bash -ErrorAction SilentlyContinue
if ($bash) {
  & bash "./scripts/cloud/export-sanitized.sh"
  if ($LASTEXITCODE -ne 0) { throw "export-sanitized.sh falhou (exit $LASTEXITCODE)" }
  return
}

throw "bash nao encontrado. Rode: bash ./scripts/cloud/export-sanitized.sh"
