# Lighthouse (mediana de 3 runs)

| Página | Perfil | Perf | A11y | BP | SEO | LCP ms | CLS | TBT ms | INP ms | Peso | Req |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| / | mobile | 57 | 83 | 100 | 92 | 4337 | 1.845 | 74 | — | 783 KiB | 28 |
| / | desktop | 62 | 89 | 100 | 92 | 2411 | 1.295 | 0 | — | 2553 KiB | 26 |
| /sobre/ | mobile | 70 | 81 | 93 | 92 | 2779 | 1.801 | 48 | — | 591 KiB | 28 |
| /sobre/ | desktop | 75 | 87 | 96 | 92 | 654 | 1.000 | 0 | — | 591 KiB | 25 |
| /clipping/ | mobile | 64 | 85 | 96 | 92 | 3643 | 1.801 | 76 | — | 788 KiB | 35 |
| /clipping/ | desktop | 75 | 90 | 96 | 92 | 833 | 1.172 | 0 | — | 836 KiB | 32 |
| /servicos/ | mobile | 72 | 85 | 96 | 92 | 2461 | 1.801 | 47 | — | 560 KiB | 26 |
| /servicos/ | desktop | 75 | 90 | 96 | 92 | 637 | 1.172 | 0 | — | 560 KiB | 23 |
| /blog/ | mobile | 68 | 86 | 96 | 92 | 3085 | 1.323 | 51 | — | 648 KiB | 31 |
| /blog/ | desktop | 75 | 87 | 96 | 92 | 743 | 1.172 | 0 | — | 801 KiB | 34 |
| /blog/page/2/ | mobile | 65 | 86 | 96 | 92 | 3532 | 1.801 | 71 | — | 743 KiB | 31 |
| /blog/page/2/ | desktop | 74 | 87 | 96 | 92 | 967 | 1.035 | 0 | — | 919 KiB | 35 |
| /hipoglicemia/ | mobile | 61 | 88 | 96 | 92 | 3949 | 1.323 | 135 | — | 852 KiB | 32 |
| /hipoglicemia/ | desktop | 75 | 92 | 96 | 92 | 777 | 1.185 | 0 | — | 919 KiB | 29 |
| /diabetes/ | mobile | 68 | 86 | 96 | 92 | 3087 | 1.801 | 53 | — | 648 KiB | 31 |
| /diabetes/ | desktop | 75 | 87 | 96 | 92 | 762 | 1.172 | 0 | — | 808 KiB | 35 |
| /contato/ | mobile | 69 | 87 | 86 | 92 | 2924 | 1.801 | 64 | — | 592 KiB | 34 |
| /contato/ | desktop | 75 | 91 | 85 | 92 | 702 | 1.318 | 0 | — | 592 KiB | 31 |
| /?s=glicemia | mobile | 88 | 86 | 96 | 50 | 3766 | 0.000 | 69 | — | 721 KiB | 30 |
| /?s=glicemia | desktop | 72 | 87 | 96 | 50 | 1272 | 1.172 | 0 | — | 1019 KiB | 34 |
| /pagina-inexistente-baseline-ccd-404/ | mobile | — | — | — | — | — | — | — | — | — | — |
| /pagina-inexistente-baseline-ccd-404/ | desktop | — | — | — | — | — | — | — | — | — | — |

Condição: run1 frio, runs 2–3 quentes; mediana das três. Detalhes em `local-baseline-raw/2026-12-12/lighthouse-summary.json`.

**404:** Lighthouse encerrou com erro *“Status code: 404”* nas 6 tentativas — sem scores (esperado). HTTP 404 confirmado no inventário de URLs e no Playwright.
