# Linha de base local — 2026-12-12

## Metadados

| Campo | Valor |
|---|---|
| Data | 2026-12-12 |
| Branch | `jornada-melhorias-local` |
| Commit medido | `24c9f043` |
| Base URL | `http://127.0.0.1:8080` (também validado `localhost:8080`) |
| Produção | **Nenhuma URL de produção acessada** |
| Safe-mode | ativo (`CCD_LOCAL_SAFE_MODE=1`) |
| Drive | desligado (`drive_allowed=0`) |
| wp-cron | parado (`DISABLE_WP_CRON=1`, perfil compose ausente) |

## Ferramentas e versões

| Ferramenta | Versão |
|---|---|
| Node | v22.16.0 |
| Chrome (sistema) | via `CHROME_PATH` / Program Files |
| Lighthouse | 12.8.2 (em `local-baseline-raw/tools`, fora do Git) |
| Playwright | 1.49.1 |
| axe-core | 4.14.1 |

## Comandos

```bash
bash scripts/baseline-preflight.sh
bash scripts/baseline-run.sh
bash scripts/baseline-postflight.sh
```

## Condições de cache / rede

- Lighthouse: **3 execuções** por página e perfil (`mobile` / `desktop`).
  - Run 1 = **frio** (reset de storage padrão do Lighthouse).
  - Runs 2–3 = **quente** (`--disable-storage-reset`).
  - Scores e métricas nas tabelas = **mediana das 3**.
- Rede: localhost Docker; sem throttling adicional além do preset Lighthouse mobile/desktop.
- Page cache HTML do WordPress pode servir respostas quentes no servidor entre runs — não foi desligado (sem alterar o site).

## Páginas

- `/` (`home`)
- `/sobre/` (`sobre`)
- `/clipping/` (`clipping`)
- `/servicos/` (`servicos`)
- `/blog/` (`blog`)
- `/blog/page/2/` (`blog-page-2`)
- `/hipoglicemia/` (`hipoglicemia`)
- `/diabetes/` (`diabetes`)
- `/contato/` (`contato`)
- `/?s=glicemia` (`search-glicemia`)
- `/pagina-inexistente-baseline-ccd-404/` (`missing-404`)

## Artefatos brutos (fora do Git)

Pasta: `local-baseline-raw/2026-12-12/` (gitignored).

| Tipo | Caminho | Integridade |
|---|---|---|
| Lighthouse JSON/HTML | `local-baseline-raw/2026-12-12/lighthouse/` | SHA-256 por run em `lighthouse-summary.json` |
| axe JSON completo | `local-baseline-raw/2026-12-12/axe/` | SHA-256 em `playwright-summary.json` |
| Screenshots | `local-baseline-raw/2026-12-12/playwright/*.png` | — |
| Sumários JSON | `lighthouse-summary.json`, `playwright-summary.json`, `url-inventory.json` | ver arquivos |

Checksum do diretório bruto: `local-baseline-raw/2026-12-12/RAW-MANIFEST.sha256` (157 entradas de arquivo).  
SHA-256 do próprio manifesto: `6fafa8ba7f675557d288c9bbdfe84098dbb70d7997d90641214a2ca9b9ea2746`.

## Limitações

- Medição somente local; não representa RUM de produção.
- **Nenhuma URL de produção** (`convivendocomdiabetes.com` / Railway) foi acessada.
- INP ausente na maioria das URLs (Lighthouse lab nesta versão).
- URL 404: Lighthouse **recusa** status 404 (sem scores); inventário HTTP e Playwright/axe cobriram a página.
- Popup: observação DOM sem envio de formulário; seletores genéricos.
- Sitemap: locs só seguidos se host local (`localhost` / `127.0.0.1:8080`).
- Fontes em `localhost:8080` pedidas a partir de origem `127.0.0.1:8080` geram CORS no console (artefato de dual-host local).
- Não houve login, newsletter submit nem alteração editorial.
- Checksums editoriais idênticos ao snapshot `backup-local-20261211-2355` antes e depois.

## Índice deste pacote

- [lighthouse.md](./lighthouse.md)
- [axe.md](./axe.md)
- [console-network.md](./console-network.md)
- [images.md](./images.md)
- [urls.md](./urls.md)
- [findings.md](./findings.md)
