# Checagem de segredos (Item 6) — somente nomes

Data: 2026-12-12. Branch: `jornada-melhorias-local`.  
**Nenhum valor de segredo é registrado neste documento** — apenas caminhos, nomes de variáveis/chaves, presença/ausência e risco.

## Método

1. `git ls-files` em padrões sensíveis (`secrets/`, `db/`, `.env*`, `*.sql`, `*.ccdbackup`, backups/logs).
2. `git check-ignore -v` em caminhos representativos (`.env`, snapshots, `.ccdbackup`, `ccd-backups`, mail log, baseline raw).
3. Leitura de **instruções** em `.dockerignore` e `Dockerfile` (nomes de `COPY`/ignore) — sem imprimir conteúdo de `.env` real.
4. `git log --all --name-only` filtrado por padrões equivalentes (somente nomes de arquivos).
5. Listagem de arquivos em `secrets/` e `db/`; no JSON `db/seeds/runtime-fixes-from-railway.json`, varredura de **nomes de chaves** com regex de credencial (sem valores).

## Achados por caminho

### Rastreado no Git (esperado / exemplos)

| Caminho | Presença | Risco | Nota |
|---------|----------|-------|------|
| `secrets/.gitkeep` | Sim | Baixo | Pasta de secrets ignorada; só placeholder versionado |
| `.env.example` | Sim | Baixo | Catálogo de **nomes** de variáveis locais (placeholders) |
| `.env.railway.example` | Sim | Médio-doc | Lista nomes de vars de produção (valores vazios no example); não é o `.env` real |
| `db/schema.sql` | Sim | Baixo | Schema DDL permitido (`!.gitignore` exception) |
| `db/migrations/*.php` | Sim | Baixo | Migrations de código, não dumps |
| `db/seeds/runtime-fixes-from-railway.json` | Sim | A revisar | Seed de opções/tema/CSS; **sem** nomes de chave tipo password/secret/token na varredura |

### Nomes de variáveis documentados (examples — sem valores aqui)

`.env.example` / `.env.railway.example` declaram, entre outros nomes:  
`WORDPRESS_DB_*`, `MYSQL_ROOT_PASSWORD`, `WP_HOME`, `WP_SITEURL`, `CCD_LOCAL_SAFE_MODE`, `CCD_LOCAL_MAILPIT`, `CCD_RECAPTCHA_SITE_KEY`, `CCD_RECAPTCHA_SECRET_KEY`, `CCD_BACKUP_CLIENT_ID`, `CCD_BACKUP_CLIENT_SECRET`, `CCD_BACKUP_DRIVE_DISABLE`, `WP_ADMIN_*`, `WORDPRESS_AUTH_KEY` / salts, `CCD_GOOGLE_SITE_VERIFICATION`.

### Ignorados pelo Git (amostra `check-ignore`)

| Caminho de teste | Regra que ignora |
|------------------|------------------|
| `.env` | `.gitignore` → `.env` |
| `secrets/*` (exceto `.gitkeep`) | `secrets/*` |
| `local-snapshots/` | `local-snapshots/` |
| `*.sql` / dumps locais | `*.sql` (+ allowlist `db/schema.sql`) |
| `*.ccdbackup` | `*.ccdbackup` |
| `wordpress/wp-content/ccd-backups/` | `wordpress/.gitignore` `wp-content/*` (+ regra root) |
| `wordpress/wp-content/ccd-mail-log/` | idem / regra root |
| `local-baseline-raw/` | `local-baseline-raw/` |
| `backup-local-*-checksums.txt` | regra dedicada |

### Histórico Git (somente nomes)

Arquivos sensíveis **pelo nome** que aparecem no histórico filtrado:  
`.env.example`, `.env.railway.example`, `db/schema.sql`, `db/seeds/runtime-fixes-from-railway.json`, `secrets/.gitkeep` (e scripts de smoke que citam backup no nome de arquivo, sem dump).  
**Não** apareceram dumps `*.sql` de conteúdo nem `*.ccdbackup` versionados no filtro aplicado.

### Docker

| Item | Achado |
|------|--------|
| `Dockerfile` `COPY` | Copia `wordpress/wp-content/`, `db/schema.sql`, scripts/docker configs — **não** copia `.env` nem `secrets/` explicitamente |
| Risco de contexto | `COPY wordpress/wp-content/` poderia incluir `ccd-backups/` / `ccd-mail-log/` se existissem no host no build |
| Lacuna corrigida | `.dockerignore` passou a excluir `secrets/`, `*.ccdbackup`, `ccd-backups`, `ccd-mail-log`, `local-snapshots/`, `local-baseline-raw/`, `backup-local*` |

### JSON `runtime-fixes-from-railway.json`

Varredura de nomes de chaves com padrão credential-like: **`NO_CREDENTIAL_LIKE_KEY_NAMES`**.  
Chaves observadas (estrutura): `pulled_from`, `date`, `simple_css`, `theme_mods`, `mu_plugins` (e aninhadas de tema/CSS).  
**Pendência (editora/ops, não secreta por nome):** confirmar periodicamente que o seed não ganhe campos de credencial; risco atual classificado como configuração de tema/CSS, não secret store.

## Lacunas corrigidas neste item

- `.dockerignore`: exclusão explícita de `secrets/`, artefatos de backup/mail/baseline/snapshots e `*.ccdbackup` (além do que já existia para `.env` / `*.sql`).

## Riscos restantes / decisões pendentes

| Risco | Recomendação | Precisa decisão? |
|-------|--------------|------------------|
| `.env.railway.example` documenta nomes de secrets de produção | Manter só examples vazios; nunca preencher e commitar | Não (já OK) |
| `db/seeds/runtime-fixes-from-railway.json` versionado | **Decisão 2026-12-12:** permanece no Git por enquanto. Reavaliar na etapa de publicação (`docs/publicacao-futura.md`) se deve sair do repo / virar artefato só de ops | Reavaliação na publicação (não remover agora) |
| Secrets reais em `secrets/` no disco local | Garantir que só `.gitkeep` entre no Git (já ignorado) | Não |
| Build Docker com `wp-content` grande | Confiar no `.dockerignore` atualizado; não commitar backups sob `wp-content` | Não |
| Rotação de credenciais / limpeza de histórico | Fora de escopo deste item | Só se surgir incidente |

**Nenhum segredo versionado com valor de produção foi identificado pelos nomes.** Nenhum arquivo apagado, nenhum histórico reescrito, nenhuma credencial rotacionada.

## O que não foi feito (de propósito)

- Abrir/imprimir `.env` real, client secrets, tokens OAuth ou dumps.
- `git filter-repo` / force push / rotação de chaves.
