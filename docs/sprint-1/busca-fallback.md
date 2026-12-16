# Busca do header — fallback abaixo de ~1170px

Decisão aprovada: abaixo de ~1170px o campo de busca **não** disputa a linha do menu; vai para uma
segunda linha, alinhado à direita, e o header só cresce enquanto a busca está aberta. Acima disso a
expansão é inline, na mesma linha, com o menu deslocando-se à esquerda (sem overlay).

Implementação: `wordpress/wp-content/mu-plugins/ccd-search.php` (CSS inline, bloco "fallback").
Sem alterar tema pai/ativo. Sem texto editorial.

## Por que 1167px (e não um número redondo)

Largura útil do header = `min(1232px, 90vw)`. Descontando o logo (240px), o menu + lupa
(624,2px medidos) e a margem da lupa (5,6px), sobra o espaço do campo. O campo tem mínimo de
180px (menor que isso o placeholder e o botão limpar não cabem sem truncar).

```
90vw  - 240 - 624,2 - 5,6 >= 180   ->   vw >= 1166,7px  ->  breakpoint = 1167px
```

- `>= 1167px`: expansão inline (campo 180–280px, menu desloca à esquerda).
- `961–1166px`: campo na **segunda linha**, à direita (`@media (max-width:1166.98px) and (min-width:961px)`).
- `768–960px`: o menu fechado já quebra em duas linhas (tema); o `li` aberto ocupa a linha inteira
  e o campo fica à direita (`@media (max-width:960px) and (min-width:768px)`).
- `<= 767px`: hambúrguer; lupa no offcanvas/barra do header (largura útil total).

## Comportamento medido (local; mesmo CSS no staging)

Script: `e2e/scripts/measure-fallback.mjs` → `local-baseline-raw/header-baseline/fallback/<alvo>/results.json`
(+ PNGs fechado/aberto por largura). Alturas em px.

| Largura | Header fechado → aberto | Campo (x, y, largura) | Onde fica | Observação |
|---|---|---|---|---|
| 1280 | 102 → 102 | 885, 30, 280 | inline, mesma linha | menu desloca ~285px à esquerda |
| 1170 | 102 → 102 | 880, 30, 181 | inline | campo no mínimo (181 ≥ 180) |
| 1167 | 102 → 102 | 878, 30, 180 | inline | último inline |
| 1166 | 102 → 134,4 (+32,4) | 877, 71, 180 | 2ª linha, direita | linha 1 sobe 9px (25 → 16) |
| 1100 | 102 → 134,4 (+32,4) | 814, 71, 180 | 2ª linha, direita | idem |
| 1024 | 102 → 134,4 (+32,4) | 742, 71, 180 | 2ª linha, direita | idem |
| 900 | 134,4 → 182,6 (+48,2) | 624, 119, 180 | 3ª linha (menu já em 2) | linhas 1–2 não se movem |
| 768 | 134,4 → 182,6 (+48,2) | 499, 119, 180 | 3ª linha (menu já em 2) | idem |
| 430 | 83,2 → 135,2 (+52) | 15, 64, 349 | linha própria, largura útil | hambúrguer |
| 390 | 83,2 → 135,2 (+52) | 15, 64, 309 | linha própria | idem |
| 360 | 83,2 → 135,2 (+52) | 15, 64, 279 | linha própria | sem overflow horizontal |

Notas honestas:

- O crescimento é **32,4px** em 961–1166 (menor que os ~48px estimados na decisão); em 768–960 é 48,2px (3ª linha) e no mobile 52px. Valores medidos, não estimados.
- Em 961–1166 a linha 1 do menu sobe ~9px ao abrir (de 25 para 16), pois o container deixa de
  centralizar um item de 1 linha e passa a distribuir 2 linhas. Fechar restaura a posição original
  (diferença 0px, coberto por teste).
- `scrollWidth == clientWidth` em todas as larguras acima (sem overflow horizontal).

## Fechar / teclado

Testado em `e2e/tests/nav-focus-and-fallback.spec.ts` (1170, 1167, 1166, 1100, 1024, 900, 768 e mobile 430/390/360):

- Abrir: foco vai para o campo; sem overlay, sem item coberto, sem overflow horizontal; logo e fonte intactos.
- **Esc**: fecha, foco volta à lupa, `aria-expanded=false`; geometria do menu/lupa/logo idêntica à anterior (tolerância 0,5px).
- Reabrir preserva o termo digitado; **clique fora** fecha e restaura a geometria.
- Anel de foco do teclado visível e não recortado em todos os itens do menu e na lupa (1440px).

## Evidências

- Screenshots fechado/aberto: `local-baseline-raw/header-baseline/fallback/<alvo>/*.png` (git-ignored).
- Vídeos: `local-baseline-raw/header-baseline/video/expand-1280.webm` (inline) e
  `expand-1024.webm` (2ª linha).
