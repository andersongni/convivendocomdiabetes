# Core do WordPress — bump 7.1.2 → 7.1.5

Registro da Sprint 0.5 (11/12/2026), atualizado após pedido do cliente para versionar o core.

## Decisão

As modificações locais do core (**7.1.2 → 7.1.5**, 82 arquivos) foram **commitadas separadamente** a pedido do cliente:

| | |
|---|---|
| Branch | `jornada-melhorias-local` |
| Commit | `dc240f9b` — *Bump WordPress core from 7.1.2 to 7.1.5 (local tree).* |
| Escopo | Somente `wordpress/wp-admin/` e `wordpress/wp-includes/` |

Commits anteriores da jornada (pack Cursor, docs) **não** misturam arquivos do core. Na publicação futura, o tratamento deste commit está em `docs/publicacao-futura.md`.

## Versão

| Onde | `$wp_version` | `$wp_db_version` |
|---|---|---|
| Antes do bump (ex.: `4e561256` / `main` em 7.1.2) | 7.1.2 | 61833 |
| Após `dc240f9b` / árvore atual | 7.1.5 | 61833 |

Mesmo `$wp_db_version`: não há migração de schema do core entre as duas versões. O commit também define `$wp_local_package = 'pt_BR'`.

## Origem provável (hipótese)

Atualização de manutenção do core (7.1.2 → 7.1.5) feita pelo wp-admin local e gravada de volta no host por `wordpress/wp-content/mu-plugins/ccd-local-update-persist.php`.

## Consequências

- O site local e os testes da jornada rodam com o core **7.1.5**.
- Produção (Railway) só recebe 7.1.5 se `dc240f9b` (ou equivalente) for incluído no PR/merge aprovado de publicação.
- Novos commits da jornada: `git add` por caminho explícito; evitar misturar novos diffs de core com itens de contenção/UX sem pedido explícito.

## Arquivos do bump (82; 2040 inserções, 776 remoções)

Lista completa no `git show --stat dc240f9b`. Inclui, entre outros: `wordpress/wp-includes/version.php`, `wordpress/wp-admin/about.php`, REST API, Interactivity API, admin-bar, certificados e assets de blocos.
