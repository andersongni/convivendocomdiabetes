# Merge do pacote Cursor — o que foi feito

Este conjunto já está mesclado com as pastas atuais do projeto. Para aplicar, extraia o ZIP por cima da raiz do projeto local, substituindo os arquivos de mesmo nome, e apague a pasta aninhada `cursor-pack-convivendocomdiabetes/` se ela ainda existir.

## Preservado do projeto

- `README.md` da raiz (o README do pacote virou `docs/README-pacote-cursor.md`).
- Regras existentes: `environments.mdc`, `form-recaptcha.mdc`, `no-autonomous-blog-content.mdc` e `unit-test-core.mdc`.
- Documentos existentes em `docs/` (`CI.md`, `SEO.md`, `BLUE_GREEN.md`, `PERFORMANCE.md`, `UPDATES.md`, `STAGING.md` e arquivos de DNS).

## Atualizado/adicionado pelo pacote v3

- `AGENTS.md`, `.cursorignore` e regras `00-`, `10-` e `20-` atualizados para somente ambiente local.
- `docs/requisitos-desenvolvimento.md`, `docs/checklist-aceite.md` e `docs/decisoes-sprint-0.md`.
- `docs/tarefas/` com Sprints 0, 0.5, 1, 2 e 3.
- `prompts/` com os prompts 00 a 05 na raiz do projeto.

## Ajuste de conflito

- `environments.mdc` ganhou no topo a regra temporária da jornada atual: somente local, sem push/PR para a `main`, sem deploy e sem mexer no Railway até aprovação expressa de publicação final. O fluxo normal do arquivo volta a valer depois dessa aprovação.
- `docs/STAGING.md` ganhou a mesma nota.

## Depois de aplicar

1. Confira `git status --short` e o diff dos arquivos de regras/documentação.
2. Não faça push para a `main`. Commits, se fizer, somente na branch local da jornada.
3. Rode o prompt `prompts/05-sprint-0-5.md` em Plan Mode.
