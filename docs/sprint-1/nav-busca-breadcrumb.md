# Sprint 1 — Item 2: breadcrumb (RF-08) e busca nativa (RF-06)

Data: 2026-12-12. Branch: `jornada-melhorias-local`.

## O que foi entregue

### RF-08 — Breadcrumb
- Mu-plugin `ccd-breadcrumb.php`: `<nav aria-label="Você está aqui">` + `<ol>`, `aria-current="page"`, separadores `aria-hidden`.
- Home sem trilha; blog, página, categoria, post e busca com trilha.
- Yoast breadcrumbs permanecem **desligados** (`breadcrumbs-enable=false`); não gravamos `wpseo_titles`.
- Removida a impressão vazia antiga em `ccd-seo-boost.php` (evita nav duplicada).

### RF-06 — Busca
- Mu-plugin `ccd-search.php`: entrada no menu desktop (botão “Buscar” + painel) e formulário no offcanvas mobile.
- Formulário `role="search"`, label “Buscar no site”, `type="search"`, botão nomeado, foco visível, Esc fecha o painel.
- Resultados: título com termo escapado, contagem, estado vazio + nova busca, termo vazio tratado.
- `pre_get_posts`: apenas `post` e `page` públicos (`publish`); rascunhos/privados/anexos fora (comportamento explícito além do nativo).
- SEO: `noindex, follow` via `wp_robots` / `wpseo_robots` (runtime, sem meta em posts).

## Por que o SEO Lighthouse da busca era 50

Na linha de base (`/?s=glicemia`), o score SEO ~50 vinha sobretudo de:
1. **`noindex`** (já emitido pelo Yoast) — auditoria “Page is blocked from indexing”.
2. Possível ausência de meta description útil em archive de busca.

Isso é **intencional** para páginas de busca (não competir com conteúdo editorial). Mantivemos `noindex, follow` e melhoramos o `<title>` (“Resultados da busca por …”). O score SEO do Lighthouse em URLs de busca tende a permanecer baixo; não é regressão de conteúdo.

## Tipos retornados

| Tipo | Incluído |
|------|----------|
| `post` | Sim |
| `page` | Sim |
| anexos, CPT privados, rascunhos | Não |

## Screenshots (fora do Git)

`local-baseline-raw/2026-12-12-sprint1-nav/`
- `header-search-desktop.png` / `header-search-mobile.png`
- `breadcrumb-post-desktop.png` / `breadcrumb-post-mobile.png`
- `search-results-desktop.png` / `search-empty-desktop.png`
- `axe-focus.json`, `lighthouse-summary.json`

## Lighthouse (mediana 3 runs, método da linha de base)

| Página | Perfil | Perf | A11y | SEO | LCP ms | CLS |
|--------|--------|------|------|-----|--------|-----|
| /hipoglicemia/ | mobile | 60 | 88 | 92 | 3968 | 1,320 |
| /hipoglicemia/ | desktop | 75 | 92 | 92 | 770 | 1,210 |
| /?s=glicemia | mobile | 87 | 87 | 50 | 3916 | 0 |
| /?s=glicemia | desktop | 72 | 88 | 50 | 1230 | 1,345 |

Comparação: baseline hipoglicemia mobile CLS 1,323 / LCP 3949 — **sem regressão relevante de CLS** neste item (CLS alto em internas continua o tema async global, fora do escopo). Busca mobile CLS 0 (igual à base). SEO busca permanece 50 por `noindex` (esperado).

## Axe (foco breadcrumb/busca/header)

- Post e busca: sem violações nas regras label / button-name / link-name / color-contrast do escopo.
- Home: 1 `color-contrast` em `:root` (fora dos novos controles; não introduzida pelo botão Buscar).

## Testes manuais registrados

| Caso | Resultado |
|------|-----------|
| `?s=glicemia` | Contagem + artigos; title escapado |
| `?s=xyzzy…` | “Nenhum resultado” + form |
| `?s=` | “Digite um termo” + form; zero hits |
| `?s=<script>…` | Hero/title/empty escapados; sem script executável |
| Teclado | Toggle Buscar, Esc fecha, Tab no form |
| Mobile | Form no offcanvas; item desktop oculto ≤767px |

## Pendências editoriais

- Textos de estado vazio são UI genérica (“Nenhum resultado…”, “Digite um termo…”). Sugestões de temas/categorias com copy editorial ficam para o editor (RF menciona sugestões aprovadas).
- Nomes oficiais de categorias na trilha vêm do banco existente (sem renomear).
