# Diagnóstico ccd-backup (Item 3a) — export local

Data: 2026-12-12. Branch: `jornada-melhorias-local`. Ambiente: Docker localhost (`http://localhost:8080`). Safe-mode ativo; perfil `wp-cron` parado; Drive desligado no local.

Sem valores de segredos neste documento: apenas nomes de variáveis/options e presença/ausência.

## 1. Estado do plugin

| Checagem | Resultado |
|---|---|
| Plugin `ccd-backup` ativo | Sim (estava inativo no inventário; ativado para o diagnóstico) |
| `CCD_LOCAL_SAFE_MODE` | Presente / verdadeiro |
| `CCD_BACKUP_DRIVE_DISABLE` | Presente no `.env.example`; no Compose local pode ficar ausente (Drive já cai por safe-mode + localhost) |
| `CCD_Backup_Settings::drive_allowed()` | `false` |
| `home_is_local()` | `true` (`WP_HOME` localhost) |
| Options Drive (`ccd_backup_settings` / `ccd_backup_secrets`) | Não inspecionados em valor; trava de código impede upload/OAuth/sync |
| ZipArchive | Presente |
| curl | Presente |
| Volume `wp-content/ccd-backups/` | Gravável |

## 2. Sintomas (reprodução async)

Caminho real: `CCD_Backup_Export::start()` → `kick_async()` → POST loopback `admin-ajax.php?action=ccd_backup_tick`.

| Observação | Detalhe |
|---|---|
| Job após start | Ficava em `phase=init` |
| Após espera | Job órfão; depois estado `error` em tentativa async |
| Loopback HTTP | Resposta 200 no host reescrito |
| Tick no mesmo processo | Avançava (`init` → `database` …) |
| Logs | Mensagens de progresso; sem dump de tokens/secrets |

## 3. Hipóteses testadas

| Hipótese | Resultado |
|---|---|
| Plugin inativo | Confirmado no inventário; corrigido ativando o plugin |
| ZipArchive / curl ausentes | Descartada — ambos OK |
| Paths/permissões do volume | Descartada — diretório gravável; sync host→volume OK |
| Secret/lock inválido | Descartada como causa única — tick direto com secret avança |
| Job órfão bloqueando novo start | Confirmado como agravante — job preso em `init`/`database` |
| Loopback URL (`localhost:8080` vs Apache `:80`) | Parcial — `fix_loopback_url` reescreve host local; sozinho não bastava |
| Cadeia curl aninhada (kick espera tick que chama kick) | **Confirmada** — deadlock/stall na cadeia async |
| Geração SQL / memória / tempo | Não era o bloqueio inicial; export síncrono completo ~8 min / ~358 MB OK |
| Credencial Drive / Railway | Não necessária para gerar `.ccdbackup` local; trava mantida |

## 4. Causa raiz

O export **assíncrono** depende de loopback HTTP em que cada tick dispara o próximo via `curl` com espera. No Docker local essa cadeia **não avança** de forma confiável (job preso em `init`). O processamento de tick **no mesmo processo** funciona.

## 5. Correção mínima aplicada

1. **Drive off no local** (commit separado): `drive_allowed()` por `CCD_BACKUP_DRIVE_DISABLE` ou `CCD_LOCAL_SAFE_MODE` + URL localhost; guards em upload/sync/rotação/bundle/OAuth/callback/cron; notice no admin. Safe-mode continua como segunda trava HTTP Google/Drive.
2. **`fix_loopback_url`**: qualquer host local (`localhost` / `127.0.0.1` / `::1`, com ou sem colchetes) → `http://127.0.0.1` + path/query, sem porta publicada.
3. **`kick_async`**: timeout curto (1 s) fire-and-forget — evita esperar a cadeia completa.
4. **`clear_stale_job()`**: remove job/locks com idade ≥ `STALE_JOB_TTL` (7200 s) e lock de tick > 120 s.
5. **`run_sync()` / `start(..., $sync=true)` / `drain_ticks()`**: caminho **explícito** CLI/smoke; padrão de produção permanece async (`$sync` default `false`). Ticks internos usam `tick(null)` para não reencadear loopback.

## 6. Artefato local gerado (fora do Git)

| Campo | Valor |
|---|---|
| Arquivo | `wordpress/wp-content/ccd-backups/localhost-2026-12-12-032720.ccdbackup` |
| Tamanho | 358338607 bytes |
| SHA-256 | `05aced54f53490cac30670e965d37fa1c480ea4871a3fb935b0fea52a2676185` |
| Entradas ZIP | 16856 |
| `manifest.json` | Presente (`format=ccdbackup`, `format_version=1`) |
| `database.sql` | Presente; ~265897843 bytes; header `-- CCD Backup SQL dump` |
| Arquivos de conteúdo | 16854 (além de manifest + SQL) |
| Drive | Nenhum upload |

Restauração **não** executada neste item.

## 7. Impacto em produção (decisão na publicação)

| Mudança | Risco / nota |
|---|---|
| `kick_async` timeout 1 s | Comportamento futuro em produção: fire-and-forget; ticks precisam auto-encadear sem o caller bloquear. Validar na publicação que o async em produção ainda completa. |
| `fix_loopback_url` generalizado | Afeta só hosts locais; produção apex inalterada. |
| `run_sync` / flag `$sync` | Explícito; default async preservado. |
| `clear_stale_job` TTL 2 h | Pode limpar job travado também em produção — desejável; confirmar TTL na publicação. |
| Trava Drive local | Não afeta produção se `CCD_LOCAL_SAFE_MODE`/`CCD_BACKUP_DRIVE_DISABLE` ausentes e home não for localhost. |

## 8. Testes deste item

- Unitários: `tests/Unit/BackupDriveAndExportTest.php` (`drive_allowed`, `fix_loopback_url`, stale job, default `$sync=false`).
- Smoke: `scripts/smoke-ccd-backup-local.sh` (valida `.ccdbackup` + `drive_allowed=0`, sem HTTP Google).
- `composer test`, `editorial-freeze-check`, checksums editoriais vs snapshot, HTTP 200, safe-mode, wp-cron parado.
