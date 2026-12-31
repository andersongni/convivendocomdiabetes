# AGENTS.md — Convivendo com Diabetes (desenvolvimento)

## Missão

Implementar as melhorias técnicas descritas em `docs/requisitos-desenvolvimento.md`, seguindo as tarefas em `docs/tarefas/`, sem alterar conteúdo editorial.

## Regra central — inegociável

- NÃO altere o conteúdo dos posts nem das páginas: nada de reescrever, corrigir, atualizar, resumir, traduzir ou excluir textos editoriais.
- NÃO mude títulos, datas, resumos/excerpts gravados, corpo de artigos ou textos institucionais.
- NÃO edite o banco de conteúdo (posts, páginas, mídia e seus metadados editoriais) por SQL, WP-CLI, scripts ou painel, salvo instrução expressa e registrada do cliente para uma operação técnica específica.
- Quando um requisito depender de texto novo (alt de imagem, título SEO, rótulo, política de privacidade), crie apenas o campo/componente/suporte técnico e registre a pendência editorial. Nunca invente o texto.
- O documento de recomendações ao editor não faz parte deste repositório e não é tarefa sua.

## Escopo permitido

Código, templates, tema filho, plugin próprio, componentes, CSS/JS, busca, navegação, formulários, acessibilidade técnica, performance, SEO técnico, segurança, infraestrutura e administração.

## Antes de codar

1. Leia esta página, as regras em `.cursor/rules/` e a tarefa da sprint atual.
2. Confirme branch `jornada-melhorias-local`, localhost primeiro; push dispara CI completo e só então deploy no Railway **staging** (Wait for CI). Railway **production** só via PR/`merge` em `main` (sem push direto). Ver `docs/CI.md`.
3. Mapeie tema ativo, tema filho, plugins e processo de build antes de propor mudanças. Não presuma a stack.
4. Para qualquer tarefa que toque vários arquivos, apresente um plano e aguarde aprovação.
5. Se faltar uma decisão do cliente/editor (ex.: público prioritário, categorias oficiais, destino de `/diabetes/`), registre a pergunta e siga apenas com o que não depende dela.

## Durante a implementação

- Faça a menor mudança que atende ao requisito. Sem refatorações oportunistas fora do escopo.
- Não edite tema pai, núcleo do CMS nem arquivos de plugins de terceiros. Use tema filho, plugin próprio ou hooks/filtros.
- Preserve o que já funciona: menu simples, URLs amigáveis, link “Ir para o conteúdo”, foco visível, rótulos de formulário, ausência de anúncios/autoplay e popup que não reabre na sessão após fechar.
- Toda URL alterada exige redirecionamento 301 e registro no plano da sprint.
- Não adicione dependências, plugins ou serviços externos sem justificar e obter aprovação.
- Não exponha segredos, não commite credenciais e não envie dados pessoais a serviços externos.
- `git add` **somente por caminho explícito**; commits pequenos e separados por item. Sem `--all` / `.` em commits da jornada.

## Verificação obrigatória por tarefa

- Rodar os testes/linters existentes do projeto; se não existirem, dizer isso explicitamente.
- Conferir os critérios de aceite do requisito implementado, um a um.
- Verificar desktop e mobile (360px), teclado (Tab/foco visível) e contraste quando houver mudança visual.
- Revisar o próprio diff e confirmar: nenhum conteúdo editorial foi alterado.
- Entregar resumo com: o que mudou, arquivos tocados, como testou, pendências editoriais e riscos.
- **Pare ao fim de cada item** da sprint e aguarde revisão/aprovação antes do próximo.

## Se algo conflitar

Em conflito entre uma tarefa e esta página, esta página vence. Em conflito entre requisitos, pare e pergunte, citando os IDs envolvidos (RF/RNF).

## Arquitetura (Sprint 0 + estado ao fim da Sprint 0.5)

- WordPress **7.1.5** (core em `wordpress/wp-admin` + `wordpress/wp-includes`). O bump 7.1.2→7.1.5 foi **commitado separadamente** a pedido do cliente (`dc240f9b`); ver `docs/sprint-0-5/core-wp-modificado.md`. **Proibido editar o core manualmente**; nova atualização de core só com aprovação explícita e commit separado — não misturar com itens da jornada.
- Tema pai **Mesmerize** e tema ativo **EmpowerWP** (terceiros). Não existe tema filho próprio: customização em mu-plugins `ccd-*` e hooks. Nunca edite Mesmerize ou EmpowerWP.
- Camada própria: mu-plugins `ccd-*` (+ plugin `ccd-backup` versionado sob `wordpress/wp-content/plugins/ccd-backup` e espelho `packages/ccd-backup`).
- Sem build de CSS/JS: estilos/scripts inline em PHP nos mu-plugins + CSS no banco (Simple CSS/Customizer).
- Page cache HTML próprio + Redis (objeto): mudanças visuais exigem bust de versão já usado nos mu-plugins e conferência com cache limpo.
- Depois de editar mu-plugins localmente, sincronize o `wp-content` do host → container (`.\scripts\sync-local-wp-content.ps1` / README).
- Testes: PHPUnit (`composer test`) em `tests/Unit` com stubs; smokes/scripts em `scripts/` (ex.: `editorial-freeze-check.sh`, baseline, restore).
- IDs/formas fixas conhecidas (Noptin popup, hubs SEO, etc.) permanecem conforme docs/código; não inventar novos IDs editoriais.

## Decisões D-1 a D-4 (vigentes)

Registro canônico: `docs/decisoes-sprint-0.md`.

| ID | Resumo |
|----|--------|
| **D-1** | Congelar escritas editoriais automáticas (`ccd-seo-editorial` / content / boost). Sem bump de `CCD_SEO_*_VERSION`. Visual/filtros permanecem. |
| **D-2** | Local → push `jornada-melhorias-local` → CI → staging (Wait for CI); produção só por PR/`merge` em `main` após publicação final. |
| **D-3** | Blog: paginação numerada acessível como base (sem scroll infinito automático). |
| **D-4** | Busca nativa WordPress (`?s=`), sem plugin novo na primeira entrega. |

## Congelamento editorial (D-1) — operação

- Guarda: `ccd_editorial_writes_allowed()` (mu-plugin / lib). **Não** definir `CCD_EDITORIAL_WRITES_ALLOW` nesta jornada.
- Proibido bump de `CCD_SEO_EDITORIAL_VERSION`, `CCD_SEO_CONTENT_VERSION`, `CCD_SEO_BOOST_VERSION` (e equivalentes) sem aprovação editorial expressa.
- Proibido alterar conteúdo de posts/páginas/meta/alt/termos para “fazer o teste passar”.
- Inventário do que já foi gravado (somente leitura): `docs/sprint-0-5/inventario-escritas-editoriais.md`.

## Ambiente da jornada (D-2)

- Branch de jornada: **`jornada-melhorias-local`**. Push → CI verde → Railway staging (`checkSuites`). Sem push direto para `main` (ruleset); produção só após PR/`merge`.
- Local: Docker Compose, `http://localhost:8080` / `http://127.0.0.1:8080`. Portas só em **127.0.0.1**.
- Staging: environment Railway `staging` (público, auth de acesso, noindex, safe-mode) + smoke pós-deploy — ver `docs/STAGING.md` e `docs/CI.md`.
- **Safe-mode local** (`CCD_LOCAL_SAFE_MODE=1`): e-mail Mailpit/log; HTTP Google/Drive bloqueado.
- **Staging**: `CCD_STAGING_SAFE_MODE=1`, `WP_ENVIRONMENT_TYPE=staging`; Drive/newsletter/SMTP reais off.
- **Drive desligado** no local/staging: `CCD_BACKUP_DRIVE_DISABLE` e/ou safe-mode.
- Local: `DISABLE_WP_CRON=1`; perfil compose `wp-cron` parado até decisão posterior.
- Publicação em produção: `docs/publicacao-futura.md` (etapa separada).

## Cursor Cloud specific instructions

Ambiente de Cloud Agent (VM Ubuntu). Não substitui o localhost nem o Railway.

- Branch de trabalho: `jornada-melhorias-local`. Produção Railway continua congelada nesta jornada.
- Setup versionado: `.cursor/environment.json`, `.cursor/Dockerfile`, `scripts/cloud/install.sh`, `scripts/cloud/start.sh`.
- Site no agente: `http://localhost:8080` via `docker compose`. Safe-mode local ligado (`CCD_LOCAL_SAFE_MODE=1`, Drive off, Mailpit).
- `.env`, `wordpress/wp-config.php`, dumps e uploads **não** estão no Git. O start gera `.env`/`wp-config` de desenvolvimento se faltarem.
- Conteúdo parecido com o localhost só entra por dump **sanitizado** + `uploads.tgz` em `local-snapshots/cloud-data/` (gitignored) ou pelas URLs secretas `CCD_CLOUD_DUMP_URL` / `CCD_CLOUD_UPLOADS_URL`. Sem dump, o start importa só `db/schema.sql`.
- Export local (não altera o MySQL vivo): `bash ./scripts/cloud/export-sanitized.sh` ou `.\scripts\cloud\export-sanitized.ps1`.
- Testes: `composer test`. E2E local do Compose: `CCD_E2E_BASE_URL=http://localhost:8080` em `e2e/`.
- Não commitar dumps, `.env`, salts, nem secrets de produção/Railway. Não apontar o Cloud Agent para produção.

## ccd-backup (estado Sprint 0.5)

- Export local `.ccdbackup` e import síncrono explícito (`run_sync`) provados; restore em ambiente descartável (`docker-compose.restore.yml`, projeto `ccd-restore`) provado.
- Diagnóstico: `docs/sprint-0-5/ccd-backup-diagnostico.md`. Restauração: `docs/sprint-0-5/restauracao-backup.md`.
- Comportamentos que podem afetar produção (timeout `kick_async`, wipe de schema no import, realign de URLs, etc.) ficam para **decisão na publicação** — não promover sem revisão.

## Onde estão os artefatos da Sprint 0.5

| Artefato | Caminho |
|----------|---------|
| Inventário de escritas editoriais | `docs/sprint-0-5/inventario-escritas-editoriais.md` |
| Core WP 7.1.5 | `docs/sprint-0-5/core-wp-modificado.md` |
| Diagnóstico backup | `docs/sprint-0-5/ccd-backup-diagnostico.md` |
| Restauração descartável | `docs/sprint-0-5/restauracao-backup.md` |
| Linha de base (resumos) | `docs/baseline/2026-12-12/` |
| Brutos baseline (fora do Git) | `local-baseline-raw/` |
| Snapshots/dumps locais (fora do Git) | `local-snapshots/`, `*.sql`, `*.ccdbackup` |
| Checagem de segredos | `docs/sprint-0-5/checagem-segredos.md` |
