# Decisões da Sprint 0 — aprovadas em 11/12/2026

Registro das decisões do cliente após o relatório de descoberta. Estas decisões prevalecem sobre qualquer sugestão anterior em conflito.

## D-1 — Mu-plugins que gravam conteúdo: congelar e desligar as escritas

- Congelar e desligar as rotinas que gravam conteúdo, meta descriptions, focus keyphrase e textos alternativos no banco: `ccd-seo-editorial`, a geração automática de `ccd-seo-content` e as migrations de `ccd-seo-boost`.
- Proibido subir a versão dessas migrations (`CCD_SEO_EDITORIAL_VERSION`, `CCD_SEO_CONTENT_VERSION`, `CCD_SEO_BOOST_VERSION` e equivalentes) sem aprovação editorial expressa e registrada.
- Manter a parte visual e os filtros em uso, para não quebrar o site. A contenção deve ser cirúrgica: kill-switch ou retorno antecipado apenas nas rotinas de escrita.
- O aviso de saúde de `ccd-eeat.php` permanece por enquanto, pendente de aprovação editorial do texto e de migração para campo editável.
- Conteúdo já gravado por essas rotinas não será revertido automaticamente. A editora revisa e decide caso a caso.

## D-2 — Ambiente: somente local nesta jornada

- O Railway é produção e só será mexido depois de finalizar toda a jornada, com aprovação expressa do cliente.
- Por ora, toda e qualquer alteração deve ser feita apenas no ambiente local do cliente.
- Proibido nesta fase: deploy, acesso de escrita ao Railway, sincronização local → Railway, alteração de banco/mídia de produção e qualquer push que acione o pipeline de produção. Como push/PR na `main` leva ao Railway, o trabalho fica em branch local, sem push para a `main`.
- Não recriar staging no Railway nesta fase. A homologação é local, com Docker, banco local e e-mails/formulários em modo seguro, sem envios reais.
- Ao final da jornada, haverá uma etapa separada e aprovada de publicação, com plano de deploy, backup e rollback.

## D-3 — Blog: paginação numerada como base

- Paginação numerada, em português e acessível, com URLs que preservam estado ao voltar/avançar no navegador.
- Scroll infinito automático sai. No máximo, botão “carregar mais” como melhoria progressiva sobre a paginação real.

## D-4 — Busca: nativa do WordPress

- Usar a busca nativa (`?s=`), sem plugin novo na primeira entrega.
- Template de resultados acessível, estado vazio tratado e teste de conflito com URLs de categoria em `/slug/`.

## Sequência aprovada

1. Sprint 0.5, somente no ambiente local: contenção das escritas editoriais, linha de base, restauração de backup testada localmente e atualização do `AGENTS.md`.
2. Sprint 1 em tarefas pequenas e locais: hero, breadcrumb, busca, popup e newsletter testados localmente, sem envios reais.
3. Publicação no Railway somente ao final de toda a jornada, em etapa separada e com aprovação expressa.
4. Destaques na inicial e filtros dependem das decisões editoriais Q-01/Q-02 do documento de requisitos.
