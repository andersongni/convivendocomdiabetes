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

1. Validar no localhost.
2. Commit em `jornada-melhorias-local`.
3. `git push origin jornada-melhorias-local` (hook bloqueia `main`).
4. Acompanhar deploy só no environment `staging`.

## Dados sanitizados

- Fonte: dump local → schema throwaway → DELETE usuários/comentários/assinantes/transients/opções de integração → REPLACE de URLs técnicas → dump.
- Contagens típicas pós-sanitização: users 0 (+ admin staging inserido depois), comments 0, noptin_subscribers 0, posts publish ~188, options ~556.
- Checksums editoriais **antes** da sanitização = snapshot `backup-local-20261211-2355` (inalterados no DB local principal).
- Mídia: upload seletivo para `staging-uploads-1g` via `railway volume files` (requer chave SSH registrada no Railway).
- **Não** usar `scripts/sync-local-to-railway.ps1` (caminho histórico de produção).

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
