# Staging Railway (D-2)

Homologação pública isolada. **Produção permanece intocada** até a publicação final aprovada.

## URL e acesso

| Item | Valor |
|------|--------|
| URL pública | `https://ccd-staging-wp-staging.up.railway.app` |
| Environment Railway | `staging` (`67044ee8-61a9-46d5-b9bb-1360345bbe9c`) |
| Branch de deploy | `jornada-melhorias-local` |
| Commit promovido (Fase C) | `f6fb5d24` (mu-plugin staging safe-mode) |
| Auth | HTTP Basic (credencial **fora do Git** — arquivo local `local-snapshots/staging-secrets/ACCESS.txt` na máquina do operador) |
| WP admin | usuário `ccd_staging_admin` (senha no mesmo arquivo local; **não** funciona com credenciais de produção) |

Não versionar senhas, dumps nem `.env` de staging.

## Arquitetura

Projeto Railway `convivendocomdiabetes` — environment **`staging`** com resources próprios:

| Resource | Nome | Notas |
|----------|------|--------|
| WordPress | `ccd-staging-wp` | Dockerfile; repo `@jornada-melhorias-local`; domínio `*.up.railway.app` |
| MySQL | `MySQL-fWcG` | Template; DB `ccd_staging` |
| Redis | `Redis-1yoE` | Template |
| Volume uploads | `staging-uploads-1g` | **1024 MB** |
| Volume MySQL | `mysql-volume` | **5000 MB** (default do template; não encolhível) |
| Volume Redis | `redis-volume-NyvQ` | **5000 MB** (default do template) |

Produção (não alterar): environment `production`, service `convivendocomdiabetes` ← `@main`, domínios apex/`www`.

## Safe-mode

Variáveis (nomes): `WP_ENVIRONMENT_TYPE=staging`, `CCD_STAGING_SAFE_MODE=1`, `CCD_BACKUP_DRIVE_DISABLE=1`, `DISABLE_WP_CRON=1`, `CCD_STAGING_HTTP_USER` / `CCD_STAGING_HTTP_PASS`, salts e `WP_ADMIN_*` exclusivos.

Comportamento (`ccd-staging-safe-mode.php`):

- e-mail só log (sem SMTP real);
- HTTP a Google/Drive bloqueado;
- `noindex,nofollow` + `X-Robots-Tag` + `robots.txt` `Disallow: /`;
- auth HTTP no site (exceto `/ccdhealth` e `/ccdready`);
- freeze editorial inalterado (sem `CCD_EDITORIAL_WRITES_ALLOW`).

## Como promover código

1. Validar no localhost (`docker compose`, `http://localhost:8080`).
2. Commit em `jornada-melhorias-local`.
3. `git push origin jornada-melhorias-local` (hook bloqueia `main`).
4. **CI completo** no GitHub (lint, PHPUnit+coverage 100% modelo A, Infection, build/smokes/E2E) deve ficar verde no SHA.
5. Railway **staging** só faz deploy após **Wait for CI** (`checkSuites: true`) nesse SHA.
6. Smoke pós-deploy staging: Actions **Smoke staging** (`deployment_status` success do Railway, sem deadlock com o Wait for CI; ou manual) — Basic auth, noindex, health. Secrets: `CCD_STAGING_HTTP_USER` / `CCD_STAGING_HTTP_PASS` (nunca em log/docs).
7. Produção: só via **PR → `main`** com checks verdes + merge (sem push direto). Ver [`docs/CI.md`](./CI.md).

## Dados sanitizados

Pipeline canônico (recriação futura):

1. Dump local → schema throwaway `ccd_stg_sanitize`.
2. `scripts/staging/sanitize-staging-db.sh` + `scripts/staging/sanitize-staging-apply.php` (**serialize-safe**; sem `SQL REPLACE` em `option_value`).
3. Import no MySQL de staging + mídia via volume + (se necessário) pacotes `pt_BR` / apply de apresentação.
4. Admin de staging via `WP_ADMIN_*` **ou** autor de exibição `Beatriz Libonati` / `beatriz@staging.invalid` (senha aleatória, não compartilhada).

### Opções / dados copiados (apresentação pública)

| Grupo | Exemplos (nomes) | Motivo |
|-------|------------------|--------|
| Tema / Customizer | `theme_mods_empowerwp`, `theme_mods_mesmerize` | Menu locations, hero, topbar, overlays, onda/separators, botões |
| Widgets | `sidebars_widgets`, `widget_*` | Barras e blocos de layout |
| CSS | `simple_css` | CSS legado de apresentação |
| Locale / tempo | `WPLANG`, `date_format`, `time_format`, `gmt_offset`, `timezone_string`, `start_of_week` | UI e datas em pt-BR |
| Frente | `show_on_front`, `page_on_front`, `page_for_posts`, `permalink_structure`, `posts_per_page` | Home / blog |
| Identidade pública | `blogname`, `blogdescription` | Título do site (não é corpo editorial de posts) |
| Noptin (público) | flags/schema/`noptin_options` **sem** e-mails/API/cookies/logs | Aparência do formulário; sem lista nem envio |

### Removidos / nunca copiados

| Grupo | Motivo |
|-------|--------|
| `wp_users` / `wp_usermeta` de produção | Senhas e e-mails reais |
| Comentários, assinantes Noptin, logs de e-mail, Action Scheduler | PII / filas reais |
| `admin_email`, SMTP, OAuth, tokens, reCAPTCHA, `ccd_backup*`, `wpforms_*`, `wp_mail_smtp*` | Segredos / integração real |
| `noptin_logged_messages`, opções `*subscriber*`, API keys | PII / credenciais |
| Transients / `cron` / `rewrite_rules` | Regeneráveis; evitam estado sujo |

**Proibido:** `SQL REPLACE` (ou replace linha a linha em dump) sobre `option_value` serializado — isso corrompeu `theme_mods_empowerwp` (len ~37) na 1ª seed e removeu menu/hero/banners. Scripts CJS/`_tmp` antigos de replace em dump estão **deprecated** por esse motivo.

- Contagens típicas pós-sanitização: users ≥1 (autor/admin staging), comments 0, noptin_subscribers 0, posts publish ~188; `theme_mods_empowerwp` deve permanecer com dezenas de chaves e `nav_menu_locations`.
- Checksums editoriais **antes** da sanitização = snapshot `backup-local-20261211-2355` (inalterados no DB local principal).
- Mídia: upload seletivo para `staging-uploads-1g` via `railway volume files` (requer chave SSH registrada no Railway).
- Idioma: packs `pt_BR` não vão no Git (`wordpress/.gitignore`); a imagem instala via `wp language …` no `Dockerfile`. Em emergência, tarball local → volume → extract em `wp-content/languages`.
- **Não** usar `scripts/sync-local-to-railway.ps1` (caminho histórico de produção).

### Noptin / popup no staging

- Sem lista real, sem SMTP, sem gravar assinantes (tabelas truncadas + safe-mode de e-mail).
- **Diferença intencional:** o popup/formulário Noptin fica **desligado** no staging (`post_status=draft` no CPT + filtros em `ccd-staging-safe-mode.php`). Motivo: após a sanitização as opções públicas não reconstituem o copy pt-BR do local com segurança (caía no default EN “JOIN OUR NEWSLETTER”) e qualquer submit poderia gravar e-mail no DB.
- Opções públicas Noptin (flags/schema) podem existir no dump; o front não exibe o opt-in.

## Custos (ordem de grandeza)

- Plano Hobby; sem upgrade.
- Uploads staging: 1 GB; MySQL/Redis staging: 5 GB cada (default template).
- Estimativa total com production + staging: ~**US$ 12–15/mês** (usage sobe após alguns dias com a 2ª stack). Bill projetado imediato no dashboard ainda pode refletir sobretudo a stack antiga até estabilizar.

## Desligar / apagar staging

1. No dashboard Railway → environment **`staging`** → remova ou pause `ccd-staging-wp`, `MySQL-fWcG`, `Redis-1yoE` e volumes associados.
2. Ou delete o environment `staging` inteiro.
3. **Não** tocar em `production`.
4. Opcional: remover chave SSH `ccd-staging-volume` da conta se não for mais necessária.
5. Apagar artefatos locais `local-snapshots/staging-secrets/` e `local-snapshots/staging-data/` (contêm senhas/dumps).

## Pendências

- [ ] Concluir upload de todas as pastas de mídia se algum ano ainda estiver pendente no volume 1 GB.
- [ ] Confirmar no dashboard, após 24–48 h, o usage real vs estimativa US$ 12–15.
- [ ] reCAPTCHA: desativado / sem chaves reais no staging (documentado).
- [ ] Noptin: sem lista/envio real (tabelas truncadas + safe-mode).
- [ ] Opcional: reduzir custo futuro recriando MySQL/Redis com volumes 1 GB (exige delete+recreate; volumes atuais não encolhem).
