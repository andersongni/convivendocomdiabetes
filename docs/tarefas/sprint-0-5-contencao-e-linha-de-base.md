# Sprint 0.5 — Contenção e linha de base

Pré-requisito da Sprint 1. Decisões em `docs/decisoes-sprint-0.md`.

## 1. Contenção das escritas editoriais (PR dedicado)

- [ ] Mapear todas as rotinas que gravam conteúdo/meta/alt no banco, incluindo hooks de `init`, `save_post` e upload.
- [ ] Desligar essas rotinas com kill-switch ou retorno antecipado, mantendo a parte visual e os filtros em uso.
- [ ] Garantir que nenhum bump de versão de migration editorial seja necessário ou feito.
- [ ] Testes provando: salvar post não gera meta/alt automaticamente; upload não gera alt automaticamente; nenhuma migration editorial roda em admin/cron.
- [ ] Listar, sem alterar, o que já foi gravado por essas rotinas, para revisão da editora.

## 2. Linha de base

- [ ] Lighthouse e axe nas páginas principais, com relatórios guardados e datados.
- [ ] Inventário de URLs e redirects atuais, incluindo `/clipping/`, `/diabetes/` e categorias em `/slug/`.
- [ ] Erros de console e peso de imagens das páginas principais registrados.

## 3. Backup e restauração

- [ ] Restauração de backup testada em ambiente descartável, com tempo e resultado registrados.
- [ ] Procedimento de rollback de código e de banco documentado e conferido.

## 4. Ambiente local como único ambiente de trabalho

- [ ] Confirmar que todo o trabalho roda somente no ambiente local, em branch local, sem push para a `main` e sem qualquer acesso de escrita ao Railway/produção.
- [ ] Ambiente local reproduzível com Docker, banco local e `wp-content` sincronizado conforme o README do projeto.
- [ ] E-mails, formulários e newsletter em modo seguro local, sem envios reais e sem gravar em serviços de produção.
- [ ] Registrar como a publicação será feita ao final da jornada, sem executá-la nesta fase.

## 5. Governança do repositório

- [ ] `AGENTS.md` atualizado com a arquitetura descoberta e com as decisões D-1 a D-4.
- [ ] Checagem de segredos: confirmar que `secrets/` e `db/` contêm apenas exemplos/placeholders e que o `.gitignore` cobre credenciais, dumps e backups.

## Aceite da sprint

- [ ] Nenhuma rotina grava conteúdo editorial automaticamente, com testes evidenciando.
- [ ] Linha de base e restauração de backup registradas.
- [ ] Ambiente local documentado e nenhuma alteração fora dele.
- [ ] Diff revisado: zero alteração de conteúdo editorial.
