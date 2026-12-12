# Sprint 1 — Item 3: diagnóstico CLS páginas internas

Data: 2026-12-12. Branch: `jornada-melhorias-local`.  
Escopo: estabilidade visual global das páginas internas. **Sem** popup/newsletter, paginação, artigos populares ou LCP do hero.

## Método

- HTML local (`http://127.0.0.1:8080`) — inspeção de `<link rel=stylesheet>` (blocking vs `media=print`→onload).
- Lighthouse 12 lab em `/hipoglicemia/` (mobile): audits `layout-shifts` / `cls-culprits-insight`.
- Linha de base: `docs/baseline/2026-12-12/lighthouse.md` + Item 2 (`docs/sprint-1/nav-busca-breadcrumb.md`).
- Playwright/puppeteer sem throttling de CPU reportou CLS 0 (falso negativo); **não** usar sem emulação lab.

## Estado por página (antes da correção)

| Página | CLS baseline (m/d) | `mesmerize-style` | `theme.bundle` | Critical hero | Estável? |
|--------|--------------------|-------------------|----------------|---------------|----------|
| `/` (home) | 0,037 / 0,042 (pós Item 1) | **blocking** | async | sim | **Sim** |
| `/?s=` mobile | 0 (Item 2) | async* | async | não | Parcial (lab) |
| `/sobre/` | 1,801 / 1,000 | async | async | não | Não |
| `/clipping/` | 1,801 / 1,172 | async | async | não | Não |
| `/servicos/` | 1,801 / 1,172 | async | async | não | Não |
| `/blog/` | 1,323 / 1,172 | async | async | não | Não |
| `/diabetes/` | 1,801 / 1,172 | async | async | não | Não |
| `/hipoglicemia/` | 1,323 / 1,185 | async | async | não | Não |
| `/contato/` | 1,801 / 1,318 | async | async | não | Não |
| Post (ex. retinopatia) | esperado ~1,3–1,8 | async | async | não | Não |

\*Na home, `ccd_perf_async_style_tag` mantém `mesmerize-style` / `mesmerize-parent` / `empowerwp-style` blocking; nas internas os três + `theme.bundle` ficam `media=print`.

## Elementos que deslocam (evidência LH `/hipoglicemia/` mobile)

Run: `local-baseline-raw/2026-12-12-sprint1-cls/hipo-before-mobile-run1.report.json`  
CLS lab: **1,878** | LCP ~3949 ms | Perf 0,59

| Elemento | Score parcial | Nota |
|----------|---------------|------|
| `header#page-top > nav.navigation-bar` | **1,000** | Menu principal — geometria só após CSS do tema |
| `main#page-content` | **0,878** | Conteúdo/título sobe/desce quando o header/CSS aplicam |

Sub-causa citada pelo LH (“Unsized image” no img do formulário Noptin): a imagem **já tem** `width`/`height` 72; audit `unsized-images` veio **vazia**. Tratar como ruído do motor — o padrão compartilhado é o **CSS do tema assíncrono**, igual ao que reintroduzia CLS ~1,8 na home quando `style.min` voltava a async (Item 1).

## Separação de causas

| Causa candidata | Papel nas internas | Ação neste item |
|-----------------|--------------------|-----------------|
| CSS tema async (`style.min` + `theme.bundle`) | **Primária compartilhada** em todas as internas listadas | Estender `keep_blocking` + critical CSS interno mínimo |
| Critical CSS só na home | Agrava internas (sem reserva de header) | Estender critical mínimo (header/nav/título/1ª dobra) |
| Fontes (Open Sans preload já existe; FA `font-display`) | Secundária (~tens de ms); não explica CLS ~1,3 | Sem troca de família; sem preload extra sem evidência |
| Breadcrumb / busca (Item 2) | Não regressão relevante de CLS vs baseline hipo 1,323 | Preservar; não remover |
| Imagens sem dimensões no conteúdo | `unsized-images` vazio neste run; featured tem dims | Só CSS genérico se surgir evidência |
| Popup Noptin | Não é causa compartilhada do salto nav+main; item posterior | Só reserva anti-shift se deslocar conteúdo (não neste passo se CLS cair com CSS) |
| Barra de rolagem / JS Mesmerize spacing | Não dominante no audit lab | Observar após CSS |
| CSS banco / Kirki / theme_mods | Fora de escopo (não editar) | — |

## Conclusão do diagnóstico

Páginas **já estáveis**: home (e busca mobile no lab do Item 2).  
Páginas **instáveis com a mesma causa**: todas as internas listadas — CSS de layout do tema deferido (`media=print`), sem critical CSS de header/conteúdo.

Correção planejada (não no escuro): mesma estratégia comprovada na home — manter blocking os handles de `style.min` do header e injetar critical CSS mínimo para internas; medir custo em LCP/Perf; `theme.bundle` permanece async até evidência contrária.
