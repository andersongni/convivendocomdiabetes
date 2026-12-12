# Achados priorizados (somente observação)

Nenhuma correção neste item — backlog para sprints futuras.

## Temas recorrentes

| Prioridade | Tema | Evidência |
| --- | --- | --- |
| Alta | `image-alt` crítico (axe) em quase todas as páginas | 1 nó típico (logo/img compartilhada) |
| Alta | CLS alto (Lighthouse ~1.0–1.8) | Mediana mobile/desktop em páginas de conteúdo |
| Alta | LCP mobile frequentemente >2.5–4 s | Home/clipping/blog/hipoglicemia |
| Média | Contraste (`color-contrast`) e `link-name` | axe serious em listagens/blog |
| Média | Imagens sem `width`/`height` (~2/página) | Inventário Playwright |
| Média | Console: CORS fontes `localhost` vs origem `127.0.0.1` | Artefato dual-host local |
| Média | `/contato/` BP Lighthouse ~85–86 (abaixo das demais ~96) | Tabela Lighthouse |
| Média | Busca `/?s=glicemia` SEO score 50 | Sem canonical / metas de busca |
| Info | `/category/diabetes/` → 301 `/diabetes/`; `/wp-login.php` 404; `/login` 200; `/portfolio/` 404 | Inventário URLs |
| Info | Lighthouse não pontua a URL 404 (recusa status 404) | Esperado |
| Info | Popup newsletter: pouco detectável; falso positivo possível nos seletores | Sem submit |

## Lista detalhada (amostra automática)

| Severidade | Área | Página | Nota |
| --- | --- | --- |
| média | a11y | / | color-contrast: Elements must meet minimum color contrast ratio thresholds (1 nós) |
| alta | a11y | / | image-alt: Images must have alternative text (1 nós) |
| média | a11y | / | link-name: Links must have discernible text (1 nós) |
| média | imagens | / | 2 imgs sem width/height |
| média | imagens | / | alt ausente=2, genérico=0 |
| média | a11y | /sobre/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (1 nós) |
| alta | a11y | /sobre/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /sobre/ | link-name: Links must have discernible text (1 nós) |
| média | imagens | /sobre/ | 2 imgs sem width/height |
| média | imagens | /sobre/ | alt ausente=2, genérico=0 |
| média | console | /sobre/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /sobre/ | Failed to load resource: net::ERR_FAILED |
| média | console | /sobre/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /clipping/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (1 nós) |
| alta | a11y | /clipping/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /clipping/ | link-name: Links must have discernible text (1 nós) |
| média | imagens | /clipping/ | 2 imgs sem width/height |
| média | imagens | /clipping/ | alt ausente=2, genérico=0 |
| média | console | /clipping/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /clipping/ | Failed to load resource: net::ERR_FAILED |
| média | console | /clipping/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /servicos/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (8 nós) |
| alta | a11y | /servicos/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /servicos/ | link-name: Links must have discernible text (1 nós) |
| média | imagens | /servicos/ | 2 imgs sem width/height |
| média | imagens | /servicos/ | alt ausente=2, genérico=0 |
| média | console | /servicos/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /servicos/ | Failed to load resource: net::ERR_FAILED |
| média | console | /servicos/ | Uncaught ReferenceError: jQuery is not defined |
| média | a11y | /blog/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (11 nós) |
| alta | a11y | /blog/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /blog/ | link-name: Links must have discernible text (2 nós) |
| média | imagens | /blog/ | 2 imgs sem width/height |
| média | imagens | /blog/ | alt ausente=2, genérico=0 |
| média | console | /blog/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /blog/ | Failed to load resource: net::ERR_FAILED |
| média | console | /blog/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /blog/page/2/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (11 nós) |
| alta | a11y | /blog/page/2/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /blog/page/2/ | link-name: Links must have discernible text (3 nós) |
| média | imagens | /blog/page/2/ | 2 imgs sem width/height |
| média | imagens | /blog/page/2/ | alt ausente=2, genérico=0 |
| média | console | /blog/page/2/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /blog/page/2/ | Failed to load resource: net::ERR_FAILED |
| média | console | /blog/page/2/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /hipoglicemia/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (1 nós) |
| alta | a11y | /hipoglicemia/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /hipoglicemia/ | link-name: Links must have discernible text (1 nós) |
| média | imagens | /hipoglicemia/ | 2 imgs sem width/height |
| média | imagens | /hipoglicemia/ | alt ausente=2, genérico=0 |
| média | console | /hipoglicemia/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /hipoglicemia/ | Failed to load resource: net::ERR_FAILED |
| média | console | /hipoglicemia/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /diabetes/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (11 nós) |
| alta | a11y | /diabetes/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /diabetes/ | link-name: Links must have discernible text (2 nós) |
| média | imagens | /diabetes/ | 2 imgs sem width/height |
| média | imagens | /diabetes/ | alt ausente=2, genérico=0 |
| média | console | /diabetes/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /diabetes/ | Failed to load resource: net::ERR_FAILED |
| média | console | /diabetes/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /contato/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (4 nós) |
| alta | a11y | /contato/ | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /contato/ | link-name: Links must have discernible text (1 nós) |
| média | imagens | /contato/ | 2 imgs sem width/height |
| média | imagens | /contato/ | alt ausente=2, genérico=0 |
| média | console | /contato/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /contato/ | Failed to load resource: net::ERR_FAILED |
| média | console | /contato/ | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| média | a11y | /?s=glicemia | color-contrast: Elements must meet minimum color contrast ratio thresholds (11 nós) |
| alta | a11y | /?s=glicemia | image-alt: Images must have alternative text (1 nós) |
| média | a11y | /?s=glicemia | link-name: Links must have discernible text (2 nós) |
| média | imagens | /?s=glicemia | 2 imgs sem width/height |
| média | imagens | /?s=glicemia | alt ausente=2, genérico=0 |
| média | console | /?s=glicemia | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/opensans.woff2' from origin 'http://127. |
| média | console | /?s=glicemia | Failed to load resource: net::ERR_FAILED |
| média | console | /?s=glicemia | Access to font at 'http://localhost:8080/wp-content/mu-plugins/ccd-assets/fonts/nunito.woff2' from origin 'http://127.0. |
| alta | http | /pagina-inexistente-baseline-ccd-404/ | Navegação retornou 404 |
| média | a11y | /pagina-inexistente-baseline-ccd-404/ | color-contrast: Elements must meet minimum color contrast ratio thresholds (1 nós) |
| alta | a11y | /pagina-inexistente-baseline-ccd-404/ | image-alt: Images must have alternative text (1 nós) |
