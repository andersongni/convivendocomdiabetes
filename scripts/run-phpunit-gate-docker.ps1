# Gate modelo A + Infection (Docker). Requer imagem ccd-phpunit-pcov:8.3 e Docker Desktop ativo.
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
New-Item -ItemType Directory -Force -Path (Join-Path $root 'coverage') | Out-Null

docker run --rm -v "${root}:/app" -w /app ccd-phpunit-pcov:8.3 `
    bash -lc 'php -d pcov.directory=/app vendor/bin/phpunit --coverage-text --coverage-clover=/app/coverage/clover-cia.xml --colors=never 2>&1 | tee /app/coverage/phpunit-gate.out | tail -100'

docker run --rm -v "${root}:/app" -w /app ccd-phpunit-pcov:8.3 `
    php scripts/coverage-uncovered.php coverage/clover-cia.xml

$lines = (Select-String -Path (Join-Path $root 'coverage/phpunit-gate.out') -Pattern '^\s+Lines:\s+' | Select-Object -Last 1)
Write-Host "Summary line: $lines"

docker run --rm -v "${root}:/app" -w /app ccd-phpunit-pcov:8.3 `
    bash -lc 'php -d pcov.directory=/app vendor/bin/infection --threads=max --configuration=infection.json.dist --min-msi=100 --min-covered-msi=100 --show-mutations 2>&1 | tee /app/coverage/infection-gate.out | tail -40'