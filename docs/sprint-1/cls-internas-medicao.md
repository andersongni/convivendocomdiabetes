# Sprint 1 — Item 3: CLS páginas internas (medição)

Data: 2026-12-12. Branch: `jornada-melhorias-local`.  
Diagnóstico prévio: `docs/sprint-1/cls-internas-diagnostico.md`.

## Correção aplicada

Arquivo: `wordpress/wp-content/mu-plugins/ccd-perf.php` (somente).

1. **`keep_blocking` global** para `mesmerize-style`, `mesmerize-parent`, `empowerwp-style` (antes só na home).
2. **Critical CSS interno** (`#ccd-inner-critical`): reserva de header/nav, breadcrumb, título e `height:auto` em imagens de template; `theme.bundle` permanece async.
3. Sem mudança de popup, fontes tipográficas, URLs, conteúdo editorial, tema de terceiro ou `CCD_SEO_*_VERSION`.

## Método

- Lighthouse 12 (`local-baseline-raw/tools`), Chrome headless, `http://127.0.0.1:8080`.
- Mobile: `--form-factor=mobile`. Desktop: `--preset=desktop`.
- 3 runs (1 frio, 2–3 com `--disable-storage-reset`); **mediana**.
- Artefatos: `local-baseline-raw/2026-12-12-sprint1-cls/` (fora do Git).
- Cache HTML purgado após sync de mu-plugins.

## Antes → depois (mediana)

Antes = baseline `docs/baseline/2026-12-12/lighthouse.md`, exceto home = pós Item 1 (`docs/sprint-1/hero-home-medicao.md`).

| Página | Perfil | Perf antes→depois | LCP ms antes→depois | CLS antes→depois | Peso (depois) |
|--------|--------|-------------------|---------------------|------------------|---------------|
| `/` | mobile | 81→79 | 4032→4082 | **0,037→0,037** | ~785 KiB |
| `/` | desktop | 99→99 | 882→885 | **0,042→0,042** | ~778 KiB |
| `/sobre/` | mobile | 70→94 | 2779→2871 | **1,801→0,000** | ~593 KiB |
| `/sobre/` | desktop | 75→100 | 654→635 | **1,000→0,044** | ~593 KiB |
| `/clipping/` | mobile | 64→88 | 3643→3542 | **1,801→0,000** | ~790 KiB |
| `/clipping/` | desktop | 75→99 | 833→825 | **1,172→0,044** | ~824 KiB |
| `/servicos/` | mobile | 72→93 | 2461→2666 | **1,801→0,060** | ~562 KiB |
| `/servicos/` | desktop | 75→100 | 637→682 | **1,172→0,044** | ~562 KiB |
| `/blog/` | mobile | 68→92 | 3085→3087 | **1,323→0,060** | ~650 KiB |
| `/blog/` | desktop | 75→99 | 743→858 | **1,172→0,044** | ~803 KiB |
| `/diabetes/` | mobile | 68→92 | 3087→3120 | **1,801→0,000** | ~650 KiB |
| `/diabetes/` | desktop | 75→99 | 762→908 | **1,172→0,045** | ~810 KiB |
| `/hipoglicemia/` | mobile | 61→83 | 3949→3990 | **1,323→0,060** | ~854 KiB |
| `/hipoglicemia/` | desktop | 75→99 | 777→914 | **1,185→0,045** | ~921 KiB |
| `/contato/` | mobile | 69→88 | 2924→3093 | **1,801→0,000** | ~594 KiB |
| `/contato/` | desktop | 75→99 | 702→737 | **1,318→0,039** | ~594 KiB |
| Post retinopatia | mobile | —→89 | —→3196 | **~1,3–1,8→0,060** | ~702 KiB |
| Post retinopatia | desktop | —→96 | —→727 | **~1,2→0,118** | ~708 KiB |

Fonte depois: `local-baseline-raw/2026-12-12-sprint1-cls/lighthouse-cls-after-summary.json`.

## Aceite

| Critério | Resultado |
|----------|-----------|
| CLS interno ≤ 0,1 (ideal) | Quase todas; post retinopatia desktop mediana **0,118** (ainda &lt; 0,25) |
| CLS interno &lt; 0,25 (piso) | **Sim** em todas as medidas |
| Home CLS &lt; 0,1 | **Sim** (0,037 / 0,042) |
| Home LCP mobile sem piora material vs 4032 ms | **Sim** (4082 ms, +~50 ms lab) |
| Screenshots locais | `after-hipoglicemia-mobile.png`, `after-hipoglicemia-desktop.png`; before mobile do LH: `before-hipoglicemia-mobile-from-lh.png` |
| Axe | `axe-after-cls.json` — violações pré-existentes (`link-name` offcanvas, etc.); **sem nova violação** atribuível a este item |
| `composer test` / PHPUnit | **75 OK** |
| `editorial-freeze-check` | OK; checksums = `backup-local-20261211-2355-checksums.txt` |
| HTTP 200 localhost | OK nas URLs listadas |
| Freeze editorial | Sem `CCD_EDITORIAL_WRITES_ALLOW`; sem bump `CCD_SEO_*_VERSION` |

### Residual (post desktop 0,118)

Mediana de runs 0,045 / 0,118 / 0,118. Ainda abaixo do piso 0,25. Causa remanescente tipicamente late paint de blocos abaixo da dobra / `theme.bundle` async — **não** o salto nav+main de ~1,3–1,8. Fora do escopo forçar o bundle inteiro a blocking sem ganho claro de aceite.

## Conteúdo editorial

Diff revisado: **nenhum** título, resumo, corpo, meta, alt ou post/página alterado.
