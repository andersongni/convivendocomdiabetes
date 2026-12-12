# Staging Railway (D-2 atualizado)

Homologação pública isolada. **Produção permanece intocada** até a publicação final aprovada.

> Estado em 12/12/2026 (Checkpoint A): environment `staging` **ainda não criado**. Este documento descreve a decisão e o plano; URL, credenciais e custos confirmados serão preenchidos após as Fases B–C.

## Decisão

- Branch de código: **`jornada-melhorias-local`** (única de trabalho da jornada).
- Push permitido: **somente** essa branch → `origin` (alimenta staging).
- Proibido: push/merge/`main`, deploy ou escrita no environment **`production`**, sync staging → produção.
- Staging: público na internet, com **autenticação de acesso**, **noindex**, sem SMTP/Drive/newsletter/analytics reais.

## Arquitetura planejada (Fase B)

No **mesmo projeto** Railway `convivendocomdiabetes`, criar environment **`staging`** com resources **próprios** (nada compartilhado com production):

| Resource | Papel |
|----------|--------|
| Service WordPress (Dockerfile do repo) | App; branch `jornada-melhorias-local` |
| MySQL | Banco exclusivo do staging |
| Redis | Object cache exclusivo |
| Volume uploads | `/var/www/html/wp-content/uploads` exclusivo |
| Volume MySQL | datadir exclusivo |
| Volume Redis (se aplicável) | dados exclusivos |

Produção (já existente, **não alterar**): environment `production`, service `convivendocomdiabetes` ← repo `@main`, domínios `convivendocomdiabetes.com` / `www`.

## Como promover código (após staging existir)

1. Desenvolver e validar no localhost (`http://127.0.0.1:8080`).
2. Commit na branch `jornada-melhorias-local`.
3. `git push origin jornada-melhorias-local` (hook + pushurl permitem só essa ref).
4. Acompanhar deploy no environment `staging` (não em `production`).

## Safe-mode e SEO

- `WP_ENVIRONMENT_TYPE=staging`
- `CCD_STAGING_SAFE_MODE=1`
- `noindex,nofollow` global; `robots.txt` bloqueando; sitemap não divulgado a buscadores
- Auth HTTP (ou equivalente) no site inteiro — credencial **fora do Git**
- E-mail: só log (sem SMTP real)
- `CCD_BACKUP_DRIVE_DISABLE` / Drive e OAuth off
- Noptin sem envio externo / sem lista real
- Formulários sem envio real; reCAPTCHA teste ou desligado (documentar)
- Freeze editorial: sem `CCD_EDITORIAL_WRITES_ALLOW`; sem bump `CCD_SEO_*_VERSION`

## Dados

Importar **somente** dump sanitizado (usuários/sessões/e-mails/tokens/integrações removidos ou substituídos; posts/páginas/mídia pública preservados). Procedimento dedicado ao staging — **não** usar `scripts/sync-local-to-railway.ps1` se houver caminho para produção.

## Desligar staging

No dashboard Railway: parar/remover services e volumes do environment `staging` (ou o environment inteiro). Não tocar em `production`.

## Custos / recursos

Ver inventário e estimativa no Checkpoint A (relatório da sessão / abaixo após Fase C). Plano Hobby atual; staging adiciona stack completa → **gasto incremental** — criar só após aprovação explícita do custo.

## Pendências (Checkpoint A)

- [ ] Aprovação do custo incremental estimado
- [ ] Fase B: criar environment + services + vars + auth
- [ ] Fase B: dump sanitizado + import
- [ ] Fase C: deploy da branch + verificação pública
- [ ] Preencher URL pública e operação definitiva neste arquivo (sem senhas)
