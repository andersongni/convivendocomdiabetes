# Sprint 1 — Item 1 (RF-01/RF-02): medição home hero

Data: 2026-12-12. Branch: `jornada-melhorias-local`.  
Escopo: overlay/geometria, critical CSS, preload/variantes/dims. **Sem RF-03** (sem CTA).

## Método

- Lighthouse 12 via `local-baseline-raw/tools`, Chrome headless, `http://127.0.0.1:8080/`.
- 3 runs por perfil (1 frio, 2–3 quentes com `--disable-storage-reset`); **mediana**.
- Mesmas categorias da linha de base: performance, accessibility, best-practices, seo.
- Artefatos brutos (fora do Git): `local-baseline-raw/2026-12-12-sprint1-hero/`.

## Antes (baseline `docs/baseline/2026-12-12/`)

| Perfil | Perf | A11y | LCP ms | CLS | Peso | Req |
|--------|------|------|--------|-----|------|-----|
| mobile | 57 | 83 | 4337 | 1,845 | 783 KiB | 28 |
| desktop | 62 | 89 | 2411 | 1,295 | 2553 KiB | 26 |

## Depois (mediana 3 runs)

| Perfil | Perf | A11y | LCP ms | CLS | Peso (bytes) | Req |
|--------|------|------|--------|-----|--------------|-----|
| mobile | 81 | 83 | 4032 | **0,037** | 802444 (~784 KiB) | 27 |
| desktop | 99 | 89 | 882 | **0,042** | 795314 (~777 KiB) | 27 |

Fonte: `local-baseline-raw/2026-12-12-sprint1-hero/lighthouse-home-summary.json`.

## Aceite CLS / LCP

- **CLS mobile:** 0,037 — abaixo do ideal 0,1 e bem abaixo do piso 0,25.
- **CLS desktop:** 0,042 (era 1,295).
- **LCP desktop:** 882 ms (era 2411) — abaixo de 2,5 s.
- **LCP mobile:** ~4032 ms (era 4337) — melhoria modesta; **ainda acima de 2,5 s**.

### Gargalo LCP mobile (evidência)

Elemento LCP: `div.header-homepage` (fundo CSS), não a foto `INICIAL` do conteúdo.  
Fases típicas (run frio): **Load Delay ~51%**, Render Delay ~29%, Load Time ~8%, TTFB ~11%.

Causa: LCP de `background-image` sob throttling mobile do Lighthouse — a imagem móvel leve (`Design-sem-nome-26.jpg`) já é pré-carregada e o PNG de 1,9 MiB foi substituído na renderização por JPEG existente, mas o motor lab ainda atribui atraso grande a CSS backgrounds. Tornar o `style.min` do tema async de novo **reintroduziu CLS ~1,8** (medido); por isso o CSS de header permanece blocking na home.

## Axe (foco header/hero)

Arquivo: `local-baseline-raw/2026-12-12-sprint1-hero/axe-hero-focus.json`.  
Regras: `color-contrast`, `image-alt`, `link-name` em `.header-homepage` / `#page-top` / `.header-wrapper`.

- **Sem nova violação de contraste** no hero.
- `link-name` (1): botão offcanvas `a[href="#"]` — pré-existente, fora do escopo RF-01/02.

## Conteúdo visual

- Título e subtítulo Customizer **inalterados**.
- Sem `.header-buttons` / CTA novo.
- Imagem editorial do Customizer **não gravada**; só variantes menores já em `uploads/` via filtro de leitura `theme_mod_*` + CSS.

## Screenshots (fora do Git)

| Arquivo | Nota |
|---------|------|
| `before-desktop-loaded.png` / `before-mobile-loaded.png` | Antes |
| `after-desktop-loaded.png` / `after-mobile-loaded.png` | Depois (pode incluir popup Noptin) |
| `after-desktop-hero-nopopup.png` / `after-mobile-hero-nopopup.png` | Hero sem popup sobreposto |

## Verificações

- `composer test` / PHPUnit: 71 OK.
- `editorial-freeze-check`: OK; checksums = `backup-local-20261211-2355-checksums.txt`.
- Sem `CCD_EDITORIAL_WRITES_ALLOW`; sem bump `CCD_SEO_*_VERSION`.
- Cache HTML local purgado após mudanças de mu-plugin.
