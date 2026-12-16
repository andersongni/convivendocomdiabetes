# Auditoria axe / Lighthouse / contraste — header, busca e resíduos UX

Ferramentas **temporárias** (fora do `package.json`): `@axe-core/playwright` via `e2e/node_modules`
já existente, Lighthouse em `%TEMP%\ccd-audit`. Scripts: `e2e/scripts/axe-audit.mjs`,
`contrast-audit.mjs`, `lighthouse-run.mjs`. Brutos em `local-baseline-raw/header-baseline/{axe,contrast,lighthouse}/`.

Alvos: produção (somente leitura, sem a lupa), staging (SHA servido do commit da jornada) e local.

## 1. axe-core (WCAG 2.2 AA; contagem de nós por impacto)

Nenhum **critical** em nenhuma página/viewport. Colunas: serious (produção → staging).

| Página | Desktop | Mobile |
|---|---|---|
| home | 1 → 1 (hero `:root`, pré-existente) | 1 (hamburger sem nome) → **0** |
| blog | 12 → **2** (menu ativo + paginação) | 12 → **1** (paginação) |
| contato | 4 → **1** (menu ativo) | 4 → **0** |
| categoria | 11 → **1** (paginação) | 12 → **1** (paginação) |
| post | 0 → 0 | 1 → **0** |
| busca vazia | 0 → 0 | 1 → **0** |
| busca com resultados | 2 → **0** | 3 → **0** |
| home com busca aberta | n/a (prod sem lupa) → 1 (hero, pré-existente) | n/a → **0** |

Regressões **da jornada** achadas pelo axe e corrigidas nesta entrega:

- Botão "Buscar" da página de busca: branco sobre `#03a9f4` = 2,8:1 → `#0277bd` (4,8:1).
- Ícone da lupa aberta/hover: `#03a9f4` = 2,63:1 (mínimo não-texto 3:1) → `#0277bd` (4,8:1); sublinhado segue `#03a9f4`.

Pré-existentes (também em produção) corrigidos por serem de componentes que a jornada já tocava:

- Contato: e-mail `#2196f3` (3,0:1) → `#1565c0`; contador de caracteres `#8aa0ad` (2,7:1) → `#5a6b76`;
  botão enviar `#2196f3` → `#1565c0` (hover `#0d47a1`).
- Data nos cards de listagem: `.muted` do tema aplica `opacity:.55` → neutralizada, cor `#4a5c66`.
- Hambúrguer do tema (`<a href="#">` só com ícone): `role=button`, `aria-label="Abrir menu"`, `aria-controls`.

**Pendentes, não alterados** (decisão de marca/escopo, ver relatório):

- Item de menu ativo `#03a9f4` sobre branco: 2,63:1 (exige 4,5:1). Proposta: `#0277bd` (4,8:1).
- Hero da home (texto branco sobre foto): ver §3.
- Paginação `.next-navigation > a` / `.next` sem nome acessível: pertence ao item de paginação (D-3), fora deste escopo.

## 2. Lighthouse (mediana de 3, headless Chrome, categorias Performance + Acessibilidade)

| Alvo | Dispositivo | Página | Perf | A11y | LCP | CLS | TBT |
|---|---|---|---|---|---|---|---|
| produção | mobile | home | 89 | 83 | 3523 ms | 0,035 | 45 ms |
| produção | mobile | blog | 81 | 86 | 4038 ms | 0 | 137 ms |
| produção | desktop | home | 74 | 89 | 908 ms | 1,295 | 0 ms |
| produção | desktop | blog | 98 | 87 | 1060 ms | 0 | 0 ms |
| staging | mobile | home | 99 | 100 | 2035 ms | 0 | 0 ms |
| staging | mobile | blog | 92 | 96 | 3345 ms | 0 | 0 ms |
| staging | desktop | home | 100 | 96 | 650 ms | 0,002 | 0 ms |
| staging | desktop | blog | 99 | 92 | 937 ms | 0,001 | 0 ms |

Ressalva: produção e staging rodam em infra/cache diferentes (produção medida pela internet, com
variação entre rodadas — ex.: Perf mobile home 91/89/59); a diferença **não** é atribuída só ao código
da jornada. Não afirmo ganho de performance causal; os números acima são as medições.

## 3. Contraste medido (valores reais, `contrast-audit.mjs`)

| Item | Razão | Exigido | AA |
|---|---|---|---|
| Busca: borda/anel do campo em foco (`#01579b`) | 7,4:1 | 3:1 | OK |
| Busca: texto digitado / placeholder | 14,6:1 / 5,5:1 | 4,5:1 | OK |
| Anel de foco do teclado (`#0b57d0`) | 6,4:1 | 3:1 | OK |
| Ícone da lupa aberta/hover (`#0277bd`) | 4,8:1 | 3:1 | OK |
| Botão Buscar (branco sobre `#0277bd`) | 4,8:1 | 4,5:1 | OK |
| Menu (cor padrão) / lupa fechada | 14,6:1 / 12,0:1 | 4,5:1 | OK |
| Menu item ativo `#03a9f4` | 2,63:1 | 4,5:1 | **falha** (pré-existente, igual em produção) |
| Hero título (branco sobre a foto, pior caso p5) | 1,49:1 (mín 1,45; mediana 2,34; 59% dos pixels < 3:1) | 3:1 (texto grande) | **falha** (pré-existente, igual em produção) |
| Hero subtítulo (idem) | 1,50:1 (mín 1,47; mediana 3,89; 49% < 3:1) | 4,5:1 | **falha** (pré-existente) |

Método do hero: texto escondido (`visibility:hidden`), amostra dos pixels reais da foto atrás de cada linha
(~79 mil e ~33 mil px), razão contra o branco do texto. **Não** considera o `text-shadow`/contorno do
tema, que melhora a leitura percebida mas não é contabilizado pelo cálculo AA padrão; por isso o valor é
um pior caso e o axe marca o `:root` como "revisar/serious". Mitigação possível (decisão de design): scrim
gradiente atrás do texto — não aplicada por alterar a aparência da home.
