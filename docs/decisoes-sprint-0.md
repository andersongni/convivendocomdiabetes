# Decisões da Sprint 0 — aprovadas em 11/12/2026

Registro das decisões do cliente após o relatório de descoberta. Estas decisões prevalecem sobre qualquer sugestão anterior em conflito.

Atualização **D-2** aprovada em 12/12/2026: staging público no Railway a partir da branch `jornada-melhorias-local`, com produção intocada.

## D-1 — Mu-plugins que gravam conteúdo: congelar e desligar as escritas

- Congelar e desligar as rotinas que gravam conteúdo, meta descriptions, focus keyphrase e textos alternativos no banco: `ccd-seo-editorial`, a geração automática de `ccd-seo-content` e as migrations de `ccd-seo-boost`.
- Proibido subir a versão dessas migrations (`CCD_SEO_EDITORIAL_VERSION`, `CCD_SEO_CONTENT_VERSION`, `CCD_SEO_BOOST_VERSION` e equivalentes) sem aprovação editorial expressa e registrada.
- Manter a parte visual e os filtros em uso, para não quebrar o site. A contenção deve ser cirúrgica: kill-switch ou retorno antecipado apenas nas rotinas de escrita.
- O aviso de saúde de `ccd-eeat.php` permanece por enquanto, pendente de aprovação editorial do texto e de migração para campo editável.
- Conteúdo já gravado por essas rotinas não será revertido automaticamente. A editora revisa e decide caso a caso.

## D-2 — Ambiente: local + staging Railway; produção congelada

- Desenvolvimento continua na branch única **`jornada-melhorias-local`** (localhost Docker primeiro).
- **Push permitido somente** dessa branch para `origin`, para alimentar o environment Railway **`staging`**.
- **Proibido** até a publicação final aprovada: push/PR/merge para `main`, deploy ou escrita no environment Railway **`production`**, sync staging → produção, alteração de variáveis/volumes/banco de produção.
- Staging é **público na internet**, protegido por autenticação de acesso, `noindex`, e sem integrações reais (e-mail SMTP, Google Drive, newsletter externa, analytics/pixels reais).
- Produção permanece `https://convivendocomdiabetes.com` (service ligado à `main`). Detalhes operacionais: `docs/STAGING.md`.
- Publicação final em produção continua etapa separada, com aprovação expressa (ver `docs/publicacao-futura.md`).

## D-3 — Blog: paginação numerada como base

- Paginação numerada, em português e acessível, com URLs que preservam estado ao voltar/avançar no navegador.
- Scroll infinito automático sai. No máximo, botão “carregar mais” como melhoria progressiva sobre a paginação real.

## D-4 — Busca: nativa do WordPress

- Usar a busca nativa (`?s=`), sem plugin novo na primeira entrega.
- Template de resultados acessível, estado vazio tratado e teste de conflito com URLs de categoria em `/slug/`.

## Sequência aprovada

1. Sprint 0.5, somente no ambiente local: contenção das escritas editoriais, linha de base, restauração de backup testada localmente e atualização do `AGENTS.md`.
2. Sprint 1 em tarefas pequenas: hero, breadcrumb, busca, CLS, etc. — desenvolvimento e aceite no localhost; homologação pública opcional no **staging** após esta atualização de D-2.
3. Publicação no Railway **production** somente ao final de toda a jornada, em etapa separada e com aprovação expressa.
4. Destaques na inicial e filtros dependem das decisões editoriais Q-01/Q-02 do documento de requisitos.
