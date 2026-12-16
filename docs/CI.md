# CI / CD — Convivendo com Diabetes

## Fluxo (staging-first)

```
localhost → push jornada-melhorias-local → CI completo
        → Railway staging (Wait for CI / checkSuites)
        → Smoke staging (deployment_status success do Railway / manual)
        → PR para main → CI + CodeQL
        → merge → Railway production (Wait for CI)
        → Smoke production (repository_dispatch / cron / manual)
```

Push direto para `main` é bloqueado por ruleset/branch protection. Produção só muda após merge do PR com checks verdes.

## Anti-deadlock (Wait for CI)

O Wait for CI do Railway espera check suites do **mesmo SHA** disparadas por **push/PR**.

Smoke staging/produção **não** usam `on.push` nem `workflow_run` nesse SHA. Triggers seguros:

- **`deployment_status`** (staging): o Railway cria um *GitHub Deployment* por SHA
  (`convivendocomdiabetes / staging`, `railway-app[bot]`) e marca `success` só depois do deploy. O
  workflow roda a partir do arquivo **no SHA implantado** (funciona na branch da jornada, sem `main`) e
  sua check suite nasce depois do deploy → ninguém a espera → **sem deadlock**.
- `repository_dispatch` (webhook Railway `Deployment.deployed`), `schedule` / `workflow_dispatch`
  (estes só existem se o arquivo estiver na branch padrão).

Se o smoke rodasse no push do CI, o Wait for CI esperaria o smoke e o smoke esperaria o deploy.

> `workflow_run`, `schedule`, `repository_dispatch` e `workflow_dispatch` só disparam com o arquivo na
> branch padrão (`main`), que na jornada está congelada — por isso o staging usa `deployment_status`.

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

Valida (cada item é *hard fail*, sem `|| true`/WARN):

- 401 sem auth (+ `WWW-Authenticate: Basic`); `/ccdhealth` e `/ccdready` 200;
- **SHA servido** (`X-CCD-Deploy-Sha` e `<meta name="ccd-deploy-sha">`) == SHA implantado; sem
  `EXPECTED_DEPLOY_SHA` o script **falha** (só `SMOKE_ALLOW_ANY_SHA=1`, uso manual);
- home/sobre/blog/contato/clipping/busca/busca vazia/post 200 com auth e `noindex`; `robots.txt` Disallow;
- marcadores da jornada: lupa `aria-label="Buscar"` (fechada, painel `aria-hidden`), CSS do fallback da
  busca (768–960 e 961–1166px), anel de foco interno do menu, formulário de busca, campo e-mail do
  contato (regra que devolve a caixa do `<rect>` do envelope; sem `background-image` chevron; "Assunto"
  mantém o seu), cards do blog (todo card com "Leia mais", `ccd-excerpt-text`, CSS do placeholder 3:2) e
  o post conhecido sem imagem usando o placeholder (link fora da tabulação e da árvore a11y).

Triggers: `deployment_status` (success, ambiente `staging`), `workflow_dispatch` (input `expected_sha`),
`repository_dispatch` (`railway-staging-deploy`). Falha = check vermelho no commit implantado.

Script: `scripts/smoke-staging.sh` (`SMOKE_WAIT_SECONDS` aguarda o SHA propagar; estourou = FAIL).
Operador local: `CCD_STAGING_HTTP_USER/PASS` + `EXPECTED_DEPLOY_SHA=$(git rev-parse HEAD) SMOKE_WAIT_SECONDS=600 bash scripts/smoke-staging.sh`.

### E2E no CI (seed mínimo)

`scripts/ci-integration-mysql.sh` roda o Playwright com `CCD_E2E_MINIMAL_SEED=1`: specs que dependem de
conteúdo/menu/WPForms reais (`cards-placeholder`, `contato-email-icon`, `nav-focus-and-fallback`) se
auto-pulam (`test.skip`) — não há como representá-los no seed mínimo sem inventar conteúdo editorial. Eles
rodam contra o local e contra o staging (`CCD_E2E_BASE_URL`).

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
