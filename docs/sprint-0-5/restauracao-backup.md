# Restauração de backup — ambiente descartável (Item 3b)

Data: 2026-12-12. Branch: `jornada-melhorias-local`.  
Projeto Docker descartável: **`ccd-restore`**. Ambiente principal (`localhost:8080`) não é alterado.

## Procedimento reproduzível

```bash
# 1) Subir só o descartável (portas 127.0.0.1:8081 / 3307)
docker compose -p ccd-restore -f docker-compose.restore.yml up -d

# 2) Teste A — snapshot SQL (UTF-16 → ASCII; strip CREATE/USE)
bash scripts/restore-helpers.sh prep-sql
bash scripts/restore-helpers.sh import-sql
bash scripts/restore-helpers.sh set-urls
bash scripts/restore-test-a-verify.sh

# 3) Recriar volumes do ZERO (somente ccd-restore_*)
docker volume ls | grep -E 'ccd-restore_|convivendocomdiabetes_'
docker compose -p ccd-restore -f docker-compose.restore.yml down -v
# Confirmar que convivendocomdiabetes_db_data e convivendocomdiabetes_wp_content permanecem

# 4) Teste B — .ccdbackup via plugin (run_sync, sem Drive)
# Pré-requisito: local-snapshots/localhost-2026-12-12-032720.ccdbackup
#   (copiar do volume principal se preciso)
bash scripts/restore-test-b.sh

# 5) Derrubar só o descartável
docker compose -p ccd-restore -f docker-compose.restore.yml down -v
```

Safe-mode: `CCD_LOCAL_SAFE_MODE=1`. Drive: `CCD_BACKUP_DRIVE_DISABLE=1`. Mail: log local (`CCD_LOCAL_MAILPIT=0`). `DISABLE_WP_CRON` no `docker/wp-config.restore.php`. Sem secrets/tokens reais.

## Teste A — snapshot SQL

| Campo | Valor |
|---|---|
| Arquivo | `backup-local-20261211-2355.sql` (UTF-16 LE → ASCII ~120 577 001 bytes após conversão) |
| Tempo de importação | ~32,9 s (mysql no container `ccd-restore-db-1`) + relocação de schema ~26 s na 1ª tentativa |
| `siteurl` / `home` | `http://127.0.0.1:8081` (só neste banco) |
| Checksums | Idênticos ao snapshot `backup-local-20261211-2355-checksums.txt` |
| HTTP | Home 200; post interno 200 (`estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica`) |

Checksums (Teste A):

```
posts_count	1147
posts_hash	0398e6f00c9d588fe98c6a6ceeca98ff
yoast_meta_count	163
yoast_meta_hash	7ccbce4b6ab11f77f7e63a3b88d6d0d1
alt_count	526
alt_hash	5a46229d0d0197f9356eff08a20ef68b
term_desc_count	13
term_desc_hash	af39f4a56cec6cb9553154bf21e867c2
```

## Teste B — `.ccdbackup`

| Campo | Valor |
|---|---|
| Arquivo | `localhost-2026-12-12-032720.ccdbackup` |
| Tamanho | 358338607 bytes |
| SHA-256 | `05aced54f53490cac30670e965d37fa1c480ea4871a3fb935b0fea52a2676185` |
| Caminho | `CCD_Backup_Import::run_sync()` (explícito; default async inalterado) |
| Tempo total | ~1934 s (~32 min) — fases: bootstrap SQL → wipe DB → SQL do zip → files → finalize + realign URLs |
| `home` / `siteurl` | `http://127.0.0.1:8081` (não 8080, não produção) |
| Checksums | Idênticos ao snapshot editorial |
| HTTP | Home 200 (95406); post 200 (116585) |
| Uploads | 6284 arquivos; amostra `uploads/2016/03/insulina-*.jpg` |
| Drive | `drive_allowed=0`; sem menções Google/OAuth nos logs recentes |

## Limitações encontradas

1. Dump SQL local está em **UTF-16 LE** — exige `iconv` antes do mysql.
2. Dump contém `CREATE DATABASE`/`USE convivend62e9f3c_ccd` — scripts removem essas linhas / fazem `reset-db` para `ccd_restore`.
3. Restore async via loopback sofre o mesmo stall do export (Item 3a) — usar **`run_sync`** no descartável.
4. Wipe do schema no 1º tick de import: job precisa ficar em **memória** durante `drain_ticks` (options some).
5. Dump grande: `wpdb->flush()` + `memory_limit=-1` no CLI de restore; timeout do `kick_async` (1 s) e wipe/realign afetam produção futura — validar na publicação.
6. Comparação com o principal via `COMPOSE_FILE=` vazio quebra o CLI — usar `env -u COMPOSE_FILE`.

## Correções mínimas no plugin (commits separados)

- `run_sync` / `drain_ticks` no Import (espelha Export).
- Wipe de tabelas no início da fase database.
- Job em memória durante drain síncrono.
- `realign_site_urls()` no finalize (`WP_HOME`/`WP_SITEURL`).
- Limpeza de job residual quando `$sync=true`.
- `wpdb` flush/suppress_errors no import SQL.

## Rollback

| Alvo | Como |
|---|---|
| Código | `git revert` dos commits locais do Item 3b (sem push). |
| Banco principal | **Não tocado**. Se necessário no futuro: importar `backup-local-20261211-2355.sql` só no ambiente desejado. |
| Descartável | `docker compose -p ccd-restore -f docker-compose.restore.yml down -v` — remove só `ccd-restore_restore_db_data` e `ccd-restore_restore_wp_content`. |

## Remover somente o ambiente descartável

```bash
docker compose -p ccd-restore -f docker-compose.restore.yml down -v
docker volume ls | grep ccd-restore   # deve ficar vazio
docker volume ls | grep convivendocomdiabetes_   # deve permanecer
```

Não remover: `.ccdbackup`, snapshot SQL, volumes `convivendocomdiabetes_*`.
