# Publicação futura (somente descritivo — production)

Documento da Sprint 0.5+. **Não executar** o deploy de produção nesta fase. A publicação no Railway **production** só ocorre ao final da jornada, com aprovação expressa do cliente.

O **staging** (D-2 atualizado) é homologação pública separada — ver `docs/STAGING.md`. Staging **não** substitui esta etapa de produção.

## Pré-requisitos (production)

1. Aprovação expressa do cliente para encerrar a jornada e publicar em produção.
2. Backup de produção recente (banco + mídia / `.ccdbackup` conforme procedimento vigente).
3. Checklist de aceite da jornada revisado (`docs/checklist-aceite.md`).
4. Diff da branch da jornada revisado: zero alteração editorial involuntária; migrations SEO sem bump de versão sem aprovação.
5. Homologação no staging (quando existir) concluída ou dispensada por escrito.

## Ordem sugerida (production)

1. Abrir PR da branch da jornada (`jornada-melhorias-local` ou sucessora) para `main` (o hook local bloqueia push direto para `main`).
2. CI verde no PR.
3. Merge em `main` → pipeline → deploy Railway **production** (`https://convivendocomdiabetes.com`).
4. Smoke em produção (home, login, formulário em modo seguro se houver flag, sitemap).
5. Opcional: desligar ou reduzir o environment `staging` se não for mais necessário.

## Core WordPress 7.1.5

O bump local **7.1.2 → 7.1.5** já está versionado no commit separado `dc240f9b` (*Bump WordPress core from 7.1.2 to 7.1.5 (local tree).*).

Na publicação:

- Tratar esse commit como **decisão explícita de incluir o core 7.1.5** no deploy (não é efeito colateral da contenção editorial).
- Se o cliente **não** quiser o bump de core na mesma leva, retirar `dc240f9b` do PR (rebase/cherry-pick só dos commits da jornada) e manter produção em 7.1.2 até um PR dedicado de core.
- Se o cliente **quiser** o bump, manter `dc240f9b` no PR e validar smoke pós-deploy (admin, front, atualizações).

Detalhes do inventário: `docs/sprint-0-5/core-wp-modificado.md`.

## Rollback

- **Código:** redeploy da imagem/commit anterior no Railway production; ou `git revert` dos commits da publicação na `main` + novo deploy.
- **Banco:** restaurar o backup de produção tirado antes do deploy (dump SQL ou `.ccdbackup`), sem usar dump do ambiente local como fonte de produção.
- **Proibido:** `scripts/sync-local-to-railway.ps1` e qualquer sync local → produção como atalho; sync staging → produção.

## Reavaliação na publicação — seed `runtime-fixes-from-railway.json`

Decisão pós–Sprint 0.5 (2026-12-12): o arquivo `db/seeds/runtime-fixes-from-railway.json` **permanece versionado no Git por enquanto** (sem remoção nesta jornada).

Na etapa de publicação, reavaliar explicitamente:

- manter no repo como seed de bootstrap local; ou
- retirar do Git e tratar só como artefato de ops (fora do versionamento), se o risco/ruído de configuração de tema/CSS puxada de Railway não compensar.

Não apagar nem reescrever o seed sem nova decisão. Ver também `docs/sprint-0-5/checagem-segredos.md`.

## Fora de escopo até aprovação da publicação final

- Push/merge para `main`, deploy ou escrita no environment **production**.
- Reutilizar secrets, banco, Redis ou volume de produção no staging (ou o inverso).
