# Prompt 05 — Sprint 0.5: contenção e linha de base (Plan Mode)

Cole no Cursor depois de copiar os arquivos atualizados do pacote para o repositório.

```text
Relatório da Sprint 0 aprovado com ressalvas. Não inicie a Sprint 1 ainda.
Leia AGENTS.md, docs/decisoes-sprint-0.md e
docs/tarefas/sprint-0-5-contencao-e-linha-de-base.md.

Decisões aprovadas pelo cliente:
D-1: congelar e desligar as rotinas que gravam conteúdo/meta/alt no banco
(ccd-seo-editorial, geração automática do ccd-seo-content e migrations do
ccd-seo-boost), mantendo a parte visual. Sem bump de versão de migration
editorial. O aviso do ccd-eeat permanece por enquanto, pendente de aprovação
editorial e de virar campo editável. Não reverta conteúdo já gravado.
D-2: o Railway é produção e só será mexido depois de finalizar toda a
jornada. Por ora, toda e qualquer alteração é somente no meu ambiente
local: sem deploy, sem acesso de escrita ao Railway, sem sincronização
local para Railway e sem push que acione produção. Não recrie staging
no Railway nesta fase.
D-3: paginação numerada acessível como base no blog; scroll infinito
automático sai, no máximo botão "carregar mais" como melhoria progressiva.
D-4: busca nativa do WordPress (?s=), sem plugin novo.

Agora proponha o plano da Sprint 0.5, sem editar arquivos, com:
1. PR de contenção das escritas editoriais: arquivos, abordagem de
   kill-switch/retorno antecipado, testes que provam que salvar post e
   fazer upload não geram meta/alt e que nenhuma migration editorial roda.
2. Linha de base: Lighthouse e axe nas páginas principais, inventário de
   URLs e redirects, erros de console.
3. Restauração de backup testada em ambiente descartável.
4. Ambiente local como único ambiente de trabalho: como garantir branch
   local sem push para a main, Docker e banco locais, e-mails/formulários
   em modo seguro sem envios reais, e o registro do plano futuro de
   publicação, sem executá-lo.
5. Atualização do AGENTS.md com a arquitetura descoberta e as decisões.
6. Checagem de segredos em secrets/ e db/ apenas por nomes de arquivos e
   .gitignore, sem exibir valores de credenciais.

Para cada item: arquivos prováveis, riscos, testes, evidências de aceite e
o que depende de mim ou da editora. Pare e aguarde minha aprovação do plano
antes de implementar qualquer item.
```
