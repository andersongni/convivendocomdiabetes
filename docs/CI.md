# CI / CD — Convivendo com Diabetes

## Fluxo (staging-first)

```
localhost → push jornada-melhorias-local → CI completo
        → Railway staging (Wait for CI / checkSuites)
        → Smoke staging (repository_dispatch / manual)
        → PR para main → CI + CodeQL
        → merge → Railway production (Wait for CI)
        → Smoke production (repository_dispatch / cron / manual)
```

Push direto para `main` é bloqueado por ruleset/branch protection. Produção só muda após merge do PR com checks verdes.

## Anti-deadlock (Wait for CI)

O Wait for CI do Railway espera check suites do **mesmo SHA** disparadas por **push/PR**.

Smoke staging/produção **não** usam `on.push` nem `workflow_run` nesse SHA. Triggers seguros:

- `repository_dispatch` (webhook Railway `Deployment.deployed`)
- `schedule` / `workflow_dispatch`

Se o smoke rodasse no push do CI, o Wait for CI esperaria o smoke e o smoke esperaria o deploy.

## CI (`.github/workflows/ci.yml`)

Triggers: `push` em `main` e `jornada-melhorias-local`, `pull_request` → `main`, `workflow_dispatch`.

| Check name (estável) | O que valida |
|----------------------|--------------|
| **PHP lint (CCD)** | `mu-plugins` + `ccd-backup` |
| **PHPUnit (mu-plugin helpers)** | Unitários + **coverage gate 100%** (modelo A) |
| **Infection (CCD)** | MSI / Covered MSI **100%** em `ccd-core/` |
| **Build + smoke + integration** | Docker build, `/ccdhealth`, MySQL+Redis, SEO/UX/private-cache, Playwright E2E |

### Coverage gate — modelo A (Checkpoint CI-A)

Incluídos (falha se lines &lt; 100%):

- `wordpress/wp-content/mu-plugins/ccd-core/**`
- `ccd-page-cache-lib.php`, `ccd-editorial-freeze-lib.php`, `ccd-env-urls-lib.php`
- `wordpress/wp-content/plugins/ccd-backup/**`

Excluídos do % (ainda lint + smoke/E2E + CodeQL) — lista aprovada no CI-A:

- Glue procedural `ccd-*.php` restante (HTML/SEO/infra/boot), ver inventário no Checkpoint CI-A
- `advanced-cache.php` (drop-in fino; lógica em `ccd-core` / `PageCacheEarly` + `StagingHttpAuth`)
- `mu-plugins/assets/admin/ccd-admin-menu-flyout.js` (sem unitário; sem Stryker)

Artifact: **phpunit-coverage-gate** (HTML + Clover).

```bash
composer install
composer test
composer test:coverage
composer test:mutation   # Infection: min-msi=100 / min-covered-msi=100
```

Equivalentes Infection: [`docs/mutation-equivalents.md`](./mutation-equivalents.md).

### Stryker (JS/TS)

**Não** há gate Stryker nesta entrega. Único JS próprio (`ccd-admin-menu-flyout.js`) sem suite unitária; Playwright E2E não conta para mutation. Não se inventa teste artificial só para rodar Stryker.

### O que é mu-plugin?

**mu-plugin** (*must-use plugin*): PHP em `wordpress/wp-content/mu-plugins/` que o WordPress **sempre** carrega. No CCD é onde vive a lógica versionada do site.

### Regressões cobertas (smoke/E2E/unit)

- Redis com `requirepass` sem password não derruba `/ccdhealth`
- Hero de categoria sem intro/meta no banner
- Hub visual de categoria ausente no HTML
- `/diabetes/` sem redirect por old-slug; `/category/diabetes/` → 301
- Metas úteis; schema Organization

## Smoke staging (`.github/workflows/smoke-staging.yml`)

Secrets (nomes): `CCD_STAGING_HTTP_USER`, `CCD_STAGING_HTTP_PASS`. Nunca logar senha.

Valida: 401 sem auth; `/ccdhealth`+`/ccdready` 200; home/internas/post/busca 200 com auth; noindex; `robots.txt` Disallow.

Triggers: `repository_dispatch` (`railway-staging-deploy`), `workflow_dispatch`.

Script: `scripts/smoke-staging.sh`.

### Ignore de coverage permitido

Somente guards mortos em runtime de teste, documentados aqui (não são exclusão silenciosa de lógica):

- `if ( ! defined( 'ABSPATH' ) ) { exit; }` em libs/plugin (`@codeCoverageIgnore`)
- shells `if ( ! function_exists( … ) )` / `if ( ! defined( … ) )` one-shot, quando inevitáveis
- `exit` imediatamente após `wp_safe_redirect` / `wp_redirect` / download (stubs de teste lançam exceção antes do `exit`)
- `fread === false` / `scandir` não-array / `array_pop === null` / `rel === ''` em I/O defensivo (impraticável forçar no PHPUnit)

Lógica de negócio (Drive/Export/Import/Ajax/Admin/Crypto) **não** pode usar ignore para fechar o gate.

## Smoke production (`.github/workflows/smoke-prod.yml`)

Apex health + www→301. Triggers: cron 6h, manual, `repository_dispatch` (`railway-deploy`). Script: `scripts/smoke-prod.sh`.

### Pós-deploy via Railway

1. PAT GitHub com escopo Actions/`repo` (só no dashboard Railway — nunca no Git).
2. Webhook Railway → `https://api.github.com/repos/andersongni/convivendocomdiabetes/dispatches`, evento `Deployment.deployed`.
3. Headers no dashboard: `Authorization: Bearer <PAT>`, `Accept: application/vnd.github+json`, `Content-Type: application/json`.
4. Body: `{ "event_type": "railway-staging-deploy" }` ou `"railway-deploy"` (filtrar env staging vs production no proxy/body). Sem Auth → 401.

## CodeQL / Terraform

- **CodeQL first-party**: PRs + cron (fora do Wait for CI de push na jornada).
- Terraform: validate em paths; apply só `workflow_dispatch`.

## Railway

| Env | Branch | Wait for CI (`checkSuites`) |
|-----|--------|------------------------------|
| staging (`ccd-staging-wp`) | `jornada-melhorias-local` | **true** |
| production | `main` | **true** |
