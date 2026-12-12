# Inventário — escritas editoriais já gravadas (somente leitura)

Data: 2026-12-12. Ambiente: localhost Docker. Branch: `jornada-melhorias-local`.

Método: apenas `SELECT` no MySQL local. Nenhum `INSERT`/`UPDATE`/`DELETE`, sem WP-CLI de escrita, sem `apply`/`backfill`/cron/admin. Checksums editoriais conferidos **antes e depois** contra `backup-local-20261211-2355-checksums.txt` (idênticos).

Lista completa de IDs/slugs: CSV local ignorado pelo Git  
`local-snapshots/inventario-escritas-editoriais.csv` (103 linhas; SHA-256 `e55fce479d9ef7ba77fdf17ba4d8064cc268314c0a943c182f7cf9649e40d8f9` no momento da geração — regenerar com os SELECTs deste inventário se o arquivo for apagado).

## Legenda de evidência

| Classe | Significado |
|---|---|
| **Confirmado pelo código** | Campo/rotina que o mu-plugin congelado era capaz de gravar (ainda que hoje esteja sob freeze). |
| **Indício no banco** | Registro compatível com escrita automática (marcador, valor alinhado a constante hardcoded, cobertura massiva). |
| **Não comprovável** | Pode ter sido a rotina **ou** edição manual; o banco não guarda autoria. |

Não afirmar autoria humana vs automática quando não houver prova no banco.

---

## 1. Confirmado pelo código — o que as rotinas podiam gravar

### `ccd-seo-editorial`
- `wp_update_post` (título, excerpt, conteúdo, categorias) nos slugs de `ccd_seo_editorial_updates()` / `ccd_seo_editorial_new_posts()`
- Meta `_yoast_wpseo_metadesc`, `_yoast_wpseo_focuskw`
- Marcador `_ccd_seo_editorial` = versão (`CCD_SEO_EDITORIAL_VERSION`, hoje `'5'`)
- `wp_update_term` nas categorias hub (`ccd_seo_editorial_sync_hub_descriptions`)
- Option `ccd_seo_editorial`

### `ccd-seo-content`
- Meta `_yoast_wpseo_metadesc`, `_yoast_wpseo_focuskw` (posts/pages)
- Alt `_wp_attachment_image_alt` em anexos de imagem
- Possível `wp_update_post` do `post_content` só para preencher `alt=""` em tags `wp-image-*`
- Options `ccd_seo_content`, `ccd_seo_content_state`, `ccd_seo_content_last_run`
- Também atualiza tabela Yoast indexable se existir

### `ccd-seo-boost`
- Meta `_yoast_wpseo_title`, `_yoast_wpseo_metadesc` (home, páginas-chave, posts estratégicos)
- Focus via `ccd_seo_sync_yoast_fields` em posts estratégicos
- Alts hardcoded dos anexos **2726** e **2937**
- Possível reescrita de `post_content` da home (alts em HTML)
- `update_term_meta` `_yoast_wpseo_title` / `_yoast_wpseo_metadesc` em categorias
- `wp_update_term` description se vazia (mapa `ccd_seo_category_descriptions`)
- Option `wpseo_titles` (template de title de categoria) e `ccd_seo_boost`

### `ccd-plugin-hygiene` (só strip de `post_content`)
- Remoção de shortcode `[insta-gallery…]` em posts (congelada agora)
- Limpeza de `active_plugins` **não** é escrita editorial de conteúdo

### `ccd-site-logo` / `ccd-site-icon`
- Alt `_wp_attachment_image_alt` **somente se vazio** (valor fixo de marca)
- Options de versão/attachment id; `site_icon`; possível `wpseo_titles.company_logo*`

---

## 2. Contagens gerais (banco local)

### Posts e páginas

| Tipo | Status | N |
|---|---|---|
| page | publish | 8 |
| post | publish | 57 |
| post | draft | 2 |
| post | trash | 3 |

Entre post/page (exceto auto-draft/inherit): **70** itens; **67** com metadesc Yoast preenchida; **67** com focus; **2** com `_yoast_wpseo_title`; **5** com marcador `_ccd_seo_editorial`.

Os **3** sem metadesc são posts em **trash** com slug `__trashed` (pilares novos da editorial): IDs `2995`, `2996`, `2997`.

### Anexos de imagem

| Métrica | N |
|---|---|
| Attachments `image/*` | 526 |
| Com alt não vazio | 526 |
| Sem alt | 0 |

### Termos

| Taxonomia | Termos | Com description |
|---|---|---|
| category | 14 | 13 |
| post_tag | 83 | 0 |
| demais | — | 0 no inventário |

Meta Yoast de termo (`_yoast_wpseo_title` / `_yoast_wpseo_metadesc`): **14** de cada (todas as categorias), nenhum vazio.

### Options `ccd_seo_*` e afins (nomes + versão/estado; sem segredo)

| Option | Valor / estado |
|---|---|
| `ccd_seo_editorial` | `5` |
| `ccd_seo_boost` | `4` |
| `ccd_seo_content` | `2` |
| `ccd_seo_content_last_run` | serializado; `at=2026-10-07T19:28:12+00:00`, `posts=10`, `attachments=0` (tamanho 88) |
| `ccd_plugin_hygiene` | `2` |
| `ccd_site_logo_version` | `20261007` |
| `ccd_site_logo_attachment_id` | `2964` |
| `ccd_site_icon_version` | `20261007` |
| `ccd_site_icon_attachment_id` | `2963` |
| `site_icon` | `2963` |
| `ccd_noptin_form_2859_fixed` | `8` |
| `ccd_uploads_optimize_state` | presente (len=101); ação manual — não inspecionar payload aqui |

---

## 3. Indícios no banco (compatíveis com escrita automática)

### Marcador editorial `_ccd_seo_editorial = 5` (forte)

| ID | Slug | Tipo | Status |
|---|---|---|---|
| 106 | `a-logica-do-cuidado-no-tratamento-de-diabetes` | post | publish |
| 758 | `quantas-vezes-por-dia-devo-medir-minha-glicemia` | post | publish |
| 1132 | `hipoglicemia` | post | publish |
| 1473 | `metade-dos-diabeticos-morre-devido-a-infarto-ou-avc-mas-apenas-3-temem-essa-complicacao` | post | publish |
| 1501 | `entenda-como-o-diabetes-pode-afetar-a-visao` | post | publish |

Só esses 5 têm o marcador. O código de updates lista **8** slugs; new_posts **3**. Slugs-alvo **sem** post publicado atual (só lixo/ trashed ou ausentes):  
`diabetes-tipo-2-o-que-e-e-como-e-feito-diagnostico`, `diabetes-tipo-2-tem-cura-saiba-mais-sobre-os-tratamentos-disponiveis`, `jejum-intermitente-e-diabetes-e-permitido-ou-nao`, e os três pilares `alimentacao-e-diabetes-tipo-2`, `sensor-de-glicose-como-funciona`, `o-que-e-hba1c-hemoglobina-glicada` (existem apenas como trash `2995–2997`).

### Alts hardcoded do boost (forte)

| ID | Slug | Indício |
|---|---|---|
| 2726 | `inicial` | Alt começa com prefixo fixo do código (`Beatriz Libonati, autora do blog…`, len 56) |
| 2937 | (hash no `post_name`) | Alt `Bia Libonati no LinkedIn` (len 24) — igual ao literal do `ccd_seo_boost_apply` |

### Logo / ícone de marca (forte p/ alt de marca)

| ID | Papel (options) | Alt (len) |
|---|---|---|
| 2964 | `ccd_site_logo_attachment_id` | len 23 — texto de marca (não reproduzido) |
| 2963 | `ccd_site_icon_attachment_id` / `site_icon` | len 23 — mesmo padrão de marca |

### Cobertura massiva Yoast + alts (indício de backfill `ccd-seo-content` / boost)

- **67/67** publish+draft post/page com metadesc **e** focus (exceto trash).
- **526/526** imagens com alt.
- `ccd_seo_content=2` e `last_run` em 2026-10-07.

Isso é **indício** de automação em escala; **não** prova post a post (a editora também pode ter preenchido Yoast).

### Categorias

- 13/14 categories com description; vazia: `conte-sua-historia` (term_id 7).
- 14/14 categories com Yoast title + metadesc de termo (indício de `ccd_seo_sync_category_term_seo`).

### Shortcode `insta-gallery`

- Posts contendo `insta-gallery`: **0**
- Options contendo `insta-gallery`: **0**  
Indício: strip já ocorreu **ou** nunca houve; não dá para ver histórico.

### Home

- `page_on_front` → page ID `2453` (`inicio`): Yoast title **e** metadesc preenchidos (alinhado ao que o boost faria na home).

---

## 4. Não comprovável (rotina vs edição manual)

- Qualquer metadesc/focus/title Yoast **sem** marcador `_ccd_seo_editorial` e sem literal hardcoded.
- Conteúdo/`post_content`/`post_excerpt` dos 5 posts marcados: o marcador prova que a rotina editorial **tocou** o post na versão 5, mas não prova que o texto atual ainda é exatamente o do seed do código (pode ter sido editado depois).
- Descriptions de categoria preenchidas: boost/editorial só escrevem sob condições; valor atual pode ser manual.
- Alts genéricos derivados de filename/título: padrão típico do `ccd_seo_alt_from_attachment`, mas indistinguível de alt manual curto.
- Drafts (2) com Yoast preenchido.

Lista completa post/page: CSV local (coluna `post_or_page`).

---

## 5. Itens só para decisão editorial (não inventariados como “gravação congelada”)

| Tema | Situação | Ação inventário |
|---|---|---|
| Aviso / bloco `ccd-eeat` | Disclaimer e caixa E-E-A-T impressos em runtime no singular; texto no código | Registrar pendência de aprovação do texto; **sem** alteração |
| Descrições fixas via filtros boost | Titles/metadescs de termo/página podem ser **filtrados** em runtime sem gravar | Não confundir HTML atual com meta gravada |
| Noptin form 2859 | Option `ccd_noptin_form_2859_fixed=8` indica que a rotina de “fix” já rodou (grava `_noptin_state` / opções) — **fora** do freeze D-1 | Decisão separada; não dump do state |
| `ccd-uploads-optimize` | Option de estado presente; só age por ação manual no admin | Não executar; fora do escopo de SEO auto |

---

## 6. Decisões sugeridas para a editora (não executar)

| ID / escopo | Sugestão | Motivo |
|---|---|---|
| Posts marcados `106, 758, 1132, 1473, 1501` | **Revisar** título, corpo, excerpt, metadesc e focus | Marcador prova passagem da rotina editorial v5 |
| Pilares trash `2995–2997` | **Decidir**: restaurar, recriar ou remover do trash | Alvos de `new_posts` sem publish |
| Slugs editorial ausentes (3 updates) | **Decidir** se ainda devem existir como posts | Código ainda lista; banco sem publish |
| Páginas boost (`blog`, `contato`, `clipping`, `sobre`, `servicos`, …) | **Revisar** metadesc/focus no Yoast | Indício de boost; podem ser manuais |
| Home `2453` | **Revisar** title + metadesc Yoast | Boost aplica na front page |
| Anexos `2726`, `2937` | **Manter ou corrigir** alt | Literal do boost |
| Logo `2964` / ícone `2963` | **Manter** alt de marca se OK | Rotina de marca |
| Category `conte-sua-historia` | **Preencher ou deixar vazia** | Única category sem description |
| Demais posts com Yoast/alt | **Amostrar revisão**; não reverter em massa | Não comprovável individualmente |
| `insta-gallery` | **Nenhuma ação** agora | Zero ocorrências |
| Texto E-E-A-T / Noptin / uploads-optimize | **Fila editorial/produto** aparte | Fora do freeze de SEO |

Opções por item: **manter** · **revisar** · **corrigir manualmente** · **remover** — somente a editora executa.

---

## 7. Checksums (prova de não alteração)

Fonte: `backup-local-20261211-2355-checksums.txt`

| Chave | Valor (antes = depois) |
|---|---|
| posts_count | 1147 |
| posts_hash | `0398e6f00c9d588fe98c6a6ceeca98ff` |
| yoast_meta_count | 163 |
| yoast_meta_hash | `7ccbce4b6ab11f77f7e63a3b88d6d0d1` |
| alt_count | 526 |
| alt_hash | `5a46229d0d0197f9356eff08a20ef68b` |
| term_desc_count | 13 |
| term_desc_hash | `af39f4a56cec6cb9553154bf21e867c2` |

---

## 8. Como regenerar o CSV

1. Manter Docker local no ar (somente SELECT).
2. Reexecutar os SELECTs usados em `local-snapshots/inventario-detail.tsv` / este inventário.
3. Exportar colunas ID/slug/flags para `local-snapshots/inventario-escritas-editoriais.csv` (já no `.gitignore` via `local-snapshots/`).
4. Recalcular SHA-256 e atualizar esta seção se o CSV for republicado localmente.
