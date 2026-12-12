# Core do WordPress modificado e fora dos commits

Registro da Sprint 0.5 (11/12/2026). Os arquivos abaixo estão modificados na árvore de trabalho da branch `jornada-melhorias-local` e **não entram em nenhum commit desta jornada**. Não foram commitados, guardados em stash nem descartados.

## Versão

| Onde | `$wp_version` | `$wp_db_version` |
|---|---|---|
| `HEAD` (último commit do core: `4e561256`, 05/10/2026, "Sync local WordPress 7.1.2 core…") | 7.1.2 | 61833 |
| Árvore de trabalho | 7.1.5 | 61833 |

Mesmo `$wp_db_version`: não há migração de schema do core entre as duas versões.

## Origem provável (hipótese)

Atualização de manutenção do core (7.1.2 → 7.1.5) feita pelo wp-admin local e gravada de volta no host por `wordpress/wp-content/mu-plugins/ccd-local-update-persist.php`. Não há arquivos do core sem rastreamento; só modificações.

## Consequências

- O site local roda com o core 7.1.5. Todos os testes e a linha de base da jornada valem para esse core.
- Produção (Railway) usa o core commitado (7.1.2) até a etapa de publicação, que deve decidir explicitamente se o update entra num commit próprio.
- Regra de commit: `git add` só por caminho explícito; antes de cada commit, `git diff --cached --name-only` não pode listar nada em `wordpress/wp-includes/`, `wordpress/wp-admin/` nem arquivos `.php` da raiz de `wordpress/`.

## Arquivos modificados (82; 2040 inserções, 776 remoções)

```
wordpress/wp-admin/about.php
wordpress/wp-admin/includes/ajax-actions.php
wordpress/wp-admin/includes/class-wp-ms-users-list-table.php
wordpress/wp-admin/includes/class-wp-privacy-data-export-requests-list-table.php
wordpress/wp-admin/includes/class-wp-privacy-data-removal-requests-list-table.php
wordpress/wp-admin/includes/class-wp-privacy-requests-table.php
wordpress/wp-admin/includes/class-wp-upgrader.php
wordpress/wp-admin/includes/class-wp-users-list-table.php
wordpress/wp-admin/includes/comment.php
wordpress/wp-admin/includes/export.php
wordpress/wp-admin/includes/image.php
wordpress/wp-admin/includes/ms.php
wordpress/wp-admin/includes/update-core.php
wordpress/wp-admin/js/common.js
wordpress/wp-admin/js/common.min.js
wordpress/wp-admin/user-edit.php
wordpress/wp-admin/users.php
wordpress/wp-includes/admin-bar.php
wordpress/wp-includes/assets/script-loader-packages.php
wordpress/wp-includes/assets/script-modules-packages.php
wordpress/wp-includes/blocks/categories.php
wordpress/wp-includes/blocks/comment-date.php
wordpress/wp-includes/blocks/comments-pagination-next.php
wordpress/wp-includes/blocks/comments-pagination-previous.php
wordpress/wp-includes/blocks/image.php
wordpress/wp-includes/blocks/playlist.php
wordpress/wp-includes/blocks/post-navigation-link.php
wordpress/wp-includes/build/routes/connectors-home/content.js
wordpress/wp-includes/build/routes/connectors-home/content.min.asset.php
wordpress/wp-includes/build/routes/connectors-home/content.min.js
wordpress/wp-includes/certificates/ca-bundle.crt
wordpress/wp-includes/class-wp-block-parser.php
wordpress/wp-includes/class-wp-customize-manager.php
wordpress/wp-includes/class-wp-customize-nav-menus.php
wordpress/wp-includes/class-wp-customize-setting.php
wordpress/wp-includes/class-wp-http.php
wordpress/wp-includes/class-wp-meta-query.php
wordpress/wp-includes/class-wp-oembed-controller.php
wordpress/wp-includes/class-wp-oembed.php
wordpress/wp-includes/class-wp-query.php
wordpress/wp-includes/class-wp-xmlrpc-server.php
wordpress/wp-includes/css/admin-bar-rtl.css
wordpress/wp-includes/css/admin-bar-rtl.min.css
wordpress/wp-includes/css/admin-bar.css
wordpress/wp-includes/css/admin-bar.min.css
wordpress/wp-includes/formatting.php
wordpress/wp-includes/interactivity-api/class-wp-interactivity-api.php
wordpress/wp-includes/interactivity-api/interactivity-api.php
wordpress/wp-includes/js/customize-preview-widgets.js
wordpress/wp-includes/js/customize-preview-widgets.min.js
wordpress/wp-includes/js/customize-selective-refresh.js
wordpress/wp-includes/js/customize-selective-refresh.min.js
wordpress/wp-includes/js/dist/block-library.js
wordpress/wp-includes/js/dist/block-library.min.js
wordpress/wp-includes/js/dist/block-serialization-default-parser.js
wordpress/wp-includes/js/dist/block-serialization-default-parser.min.js
wordpress/wp-includes/js/dist/block-serialization-spec-parser.js
wordpress/wp-includes/js/dist/block-serialization-spec-parser.min.js
wordpress/wp-includes/js/dist/core-data.js
wordpress/wp-includes/js/dist/core-data.min.js
wordpress/wp-includes/js/dist/editor.js
wordpress/wp-includes/js/dist/editor.min.js
wordpress/wp-includes/js/dist/script-modules/block-library/image/view.js
wordpress/wp-includes/js/dist/script-modules/block-library/image/view.min.asset.php
wordpress/wp-includes/js/dist/script-modules/block-library/image/view.min.js
wordpress/wp-includes/js/dist/script-modules/interactivity-router/index.js
wordpress/wp-includes/js/dist/script-modules/interactivity-router/index.min.asset.php
wordpress/wp-includes/js/dist/script-modules/interactivity-router/index.min.js
wordpress/wp-includes/js/dist/script-modules/interactivity/index.js
wordpress/wp-includes/js/dist/script-modules/interactivity/index.min.asset.php
wordpress/wp-includes/js/dist/script-modules/interactivity/index.min.js
wordpress/wp-includes/kses.php
wordpress/wp-includes/load.php
wordpress/wp-includes/post.php
wordpress/wp-includes/rest-api.php
wordpress/wp-includes/rest-api/endpoints/class-wp-rest-comments-controller.php
wordpress/wp-includes/rest-api/endpoints/class-wp-rest-posts-controller.php
wordpress/wp-includes/rest-api/endpoints/class-wp-rest-templates-controller.php
wordpress/wp-includes/rest-api/search/class-wp-rest-term-search-handler.php
wordpress/wp-includes/shortcodes.php
wordpress/wp-includes/sodium_compat/composer.json
wordpress/wp-includes/version.php
```

## Outros arquivos pendentes na árvore (fora do core, não são desta sprint)

Vindos do merge do pacote Cursor, ainda não commitados: `.cursor/rules/environments.mdc` e `docs/STAGING.md` (modificados); `.cursor/rules/00-escopo-e-conteudo.mdc`, `10-wordpress-e-tema.mdc`, `20-acessibilidade-e-testes.mdc`, `.cursorignore`, `AGENTS.md`, `docs/README-pacote-cursor.md`, `docs/checklist-aceite.md`, `docs/decisoes-sprint-0.md`, `docs/merge-pacote-cursor.md`, `docs/requisitos-desenvolvimento.md`, `docs/tarefas/`, `prompts/` (não rastreados). Não entram nos commits sem pedido explícito.
