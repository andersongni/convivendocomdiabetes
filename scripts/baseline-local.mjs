#!/usr/bin/env node
/**
 * Linha de base local (Sprint 0.5 Item 2).
 * Somente http://127.0.0.1:8080 — nunca produção.
 *
 * Uso (a partir da raiz do repo):
 *   node local-baseline-raw/tools/node_modules/lighthouse/...  (via runner)
 *   node --import ./local-baseline-raw/tools/register.mjs scripts/baseline-local.mjs
 * Ou: bash scripts/baseline-run.sh
 */
import { spawn } from 'node:child_process';
import { createHash } from 'node:crypto';
import { promises as fs } from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = 'http://127.0.0.1:8080';
const DATE = '2026-12-12';
const RAW = path.join(ROOT, 'local-baseline-raw', DATE);
const DOCS = path.join(ROOT, 'docs', 'baseline', DATE);
const TOOLS = path.join(ROOT, 'local-baseline-raw', 'tools');
const CHROME =
  process.env.CHROME_PATH ||
  'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

const PAGES = [
  { id: 'home', path: '/' },
  { id: 'sobre', path: '/sobre/' },
  { id: 'clipping', path: '/clipping/' },
  { id: 'servicos', path: '/servicos/' },
  { id: 'blog', path: '/blog/' },
  { id: 'blog-page-2', path: '/blog/page/2/' },
  { id: 'hipoglicemia', path: '/hipoglicemia/' },
  { id: 'diabetes', path: '/diabetes/' },
  { id: 'contato', path: '/contato/' },
  { id: 'search-glicemia', path: '/?s=glicemia' },
  { id: 'missing-404', path: '/pagina-inexistente-baseline-ccd-404/' },
];

const URL_PROBE = [
  '/sitemap_index.xml',
  '/page-sitemap.xml',
  '/post-sitemap.xml',
  '/category-sitemap.xml',
  '/clipping/',
  '/diabetes/',
  '/category/diabetes/',
  '/wp-login.php',
  '/login',
  '/portfolio/',
  '/category/hipoglicemia/',
  '/hipoglicemia/',
];

function assertLocal(url) {
  const u = new URL(url, BASE);
  if (u.hostname !== '127.0.0.1' && u.hostname !== 'localhost') {
    throw new Error(`URL não local bloqueada: ${url}`);
  }
  const port = u.port || '80';
  if (port !== '8080') {
    throw new Error(`Somente porta 8080 local permitida: ${url}`);
  }
}

function median(nums) {
  const a = [...nums].filter((n) => Number.isFinite(n)).sort((x, y) => x - y);
  if (!a.length) return null;
  const m = Math.floor(a.length / 2);
  return a.length % 2 ? a[m] : (a[m - 1] + a[m]) / 2;
}

function sha256File(buf) {
  return createHash('sha256').update(buf).digest('hex');
}

async function ensureDirs() {
  for (const d of [
    RAW,
    path.join(RAW, 'lighthouse'),
    path.join(RAW, 'axe'),
    path.join(RAW, 'playwright'),
    DOCS,
  ]) {
    await fs.mkdir(d, { recursive: true });
  }
}

function run(cmd, args, opts = {}) {
  return new Promise((resolve, reject) => {
    const child = spawn(cmd, args, {
      cwd: opts.cwd || ROOT,
      env: { ...process.env, ...(opts.env || {}) },
      shell: false,
      stdio: ['ignore', 'pipe', 'pipe'],
    });
    let out = '';
    let err = '';
    child.stdout.on('data', (b) => {
      out += b.toString();
    });
    child.stderr.on('data', (b) => {
      err += b.toString();
    });
    child.on('error', reject);
    child.on('close', (code) => {
      resolve({ code, out, err });
    });
  });
}

async function loadTools() {
  const playwright = await import(pathToFileURL(path.join(TOOLS, 'node_modules/playwright/index.mjs')).href);
  const axePath = path.join(TOOLS, 'node_modules/axe-core/axe.min.js');
  return { chromium: playwright.chromium, axePath };
}

async function lighthouseThrice(page, formFactor) {
  const results = [];
  for (let i = 1; i <= 3; i++) {
    const url = BASE + page.path;
    assertLocal(url);
    const outBase = path.join(RAW, 'lighthouse', `${page.id}-${formFactor}-run${i}`);
    const args = [
      path.join(TOOLS, 'node_modules/lighthouse/cli/index.js'),
      url,
      '--chrome-flags=--headless=new --no-sandbox --disable-dev-shm-usage',
      `--chrome-path=${CHROME}`,
      formFactor === 'desktop' ? '--preset=desktop' : '--form-factor=mobile',
      '--output=json',
      '--output=html',
      `--output-path=${outBase}`,
      '--quiet',
      '--only-categories=performance,accessibility,best-practices,seo',
    ];
    // cold: default storage reset; runs 2–3: warm (keep storage)
    if (i > 1) args.push('--disable-storage-reset');
    const r = await run(process.execPath, args, {
      env: { CHROME_PATH: CHROME },
    });
    if (r.code !== 0) {
      results.push({
        run: i,
        cache: i === 1 ? 'cold' : 'warm',
        error: (r.err || r.out || `exit ${r.code}`).slice(0, 500),
      });
      continue;
    }
    const jsonPath = outBase + '.report.json';
    const raw = await fs.readFile(jsonPath);
    const report = JSON.parse(raw.toString('utf8'));
    const cats = report.categories || {};
    const audits = report.audits || {};
    const n = (id) => (audits[id] && typeof audits[id].numericValue === 'number' ? audits[id].numericValue : null);
    const score = (id) => (cats[id] && typeof cats[id].score === 'number' ? Math.round(cats[id].score * 100) : null);
    results.push({
      run: i,
      cache: i === 1 ? 'cold' : 'warm',
      performance: score('performance'),
      accessibility: score('accessibility'),
      bestPractices: score('best-practices'),
      seo: score('seo'),
      lcp: n('largest-contentful-paint'),
      cls: n('cumulative-layout-shift'),
      tbt: n('total-blocking-time'),
      inp: n('interaction-to-next-paint'),
      tti: n('interactive'),
      bytes: n('total-byte-weight'),
      requests: audits['network-requests']?.details?.items?.length ?? null,
      jsonSha256: sha256File(raw),
      jsonPath: path.relative(ROOT, jsonPath).replace(/\\/g, '/'),
    });
  }
  const pick = (key) => median(results.map((r) => r[key]).filter((v) => v != null));
  return {
    page: page.id,
    path: page.path,
    formFactor,
    runs: results,
    median: {
      performance: pick('performance'),
      accessibility: pick('accessibility'),
      bestPractices: pick('bestPractices'),
      seo: pick('seo'),
      lcp: pick('lcp'),
      cls: pick('cls'),
      tbt: pick('tbt'),
      inp: pick('inp'),
      bytes: pick('bytes'),
      requests: pick('requests'),
    },
  };
}

async function runLighthouseAll() {
  const all = [];
  for (const page of PAGES) {
    for (const ff of ['mobile', 'desktop']) {
      console.error(`[lh] ${page.id} ${ff}`);
      all.push(await lighthouseThrice(page, ff));
    }
  }
  await fs.writeFile(path.join(RAW, 'lighthouse-summary.json'), JSON.stringify(all, null, 2));
  return all;
}

async function runPlaywrightAndAxe({ chromium, axePath }) {
  const axeSource = await fs.readFile(axePath, 'utf8');
  const browser = await chromium.launch({
    channel: 'chrome',
    headless: true,
  });
  const out = [];
  try {
    for (const page of PAGES) {
      const url = BASE + page.path;
      assertLocal(url);
      console.error(`[pw+axe] ${page.id}`);
      const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        userAgent:
          'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36 CCDBaseline/1.0',
      });
      const p = await context.newPage();
      const consoleMsgs = [];
      const failed = [];
      const responses = [];
      p.on('console', (msg) => {
        consoleMsgs.push({ type: msg.type(), text: msg.text().slice(0, 300) });
      });
      p.on('pageerror', (err) => {
        consoleMsgs.push({ type: 'pageerror', text: String(err).slice(0, 300) });
      });
      p.on('response', (res) => {
        const status = res.status();
        const req = res.request();
        responses.push({
          url: res.url().slice(0, 300),
          status,
          resourceType: req.resourceType(),
        });
        if (status >= 400) {
          failed.push({ url: res.url().slice(0, 300), status, resourceType: req.resourceType() });
        }
      });

      let navStatus = null;
      let finalUrl = url;
      try {
        const resp = await p.goto(url, { waitUntil: 'networkidle', timeout: 90000 });
        navStatus = resp ? resp.status() : null;
        finalUrl = p.url();
        assertLocal(finalUrl);
      } catch (e) {
        consoleMsgs.push({ type: 'navigation-error', text: String(e).slice(0, 300) });
      }

      // Imagens
      const images = await p.evaluate(() => {
        const imgs = [...document.querySelectorAll('img')];
        return imgs.map((img) => {
          const alt = img.getAttribute('alt');
          const generic =
            alt != null &&
            /^(image|img|foto|photo|picture|imagem|banner|logo|dsc|img_\d+)/i.test(alt.trim());
          return {
            src: (img.currentSrc || img.src || '').slice(0, 200),
            naturalWidth: img.naturalWidth,
            naturalHeight: img.naturalHeight,
            widthAttr: img.getAttribute('width'),
            heightAttr: img.getAttribute('height'),
            hasAlt: alt !== null,
            altEmpty: alt === '',
            altGeneric: !!generic,
            altSample: alt == null ? null : alt.slice(0, 80),
          };
        });
      });

      // Popup newsletter — observação sem submit
      const popup = await p.evaluate(async () => {
        const find = () => {
          const nodes = [...document.querySelectorAll('div,section,aside,dialog')];
          return nodes.find((el) => {
            const t = (el.innerText || '').toLowerCase();
            return (
              (t.includes('newsletter') || t.includes('inscreva') || t.includes('e-mail') || t.includes('email')) &&
              el.querySelector('form, input[type="email"]')
            );
          });
        };
        let el = find();
        const observed = {
          visibleOnLoad: !!(el && el.offsetParent !== null),
          closeControl: null,
          closedWithoutSubmit: null,
          reappearedInSession: null,
        };
        if (!el) {
          // wait a bit for delayed popup
          await new Promise((r) => setTimeout(r, 2500));
          el = find();
          observed.visibleOnLoad = !!(el && el.offsetParent !== null);
        }
        if (el) {
          const btn =
            el.querySelector('button[aria-label*="ech" i], button[aria-label*="close" i], .close, [data-dismiss], button.close') ||
            [...el.querySelectorAll('button, a')].find((b) => /fechar|close|×|x/i.test((b.textContent || '') + (b.getAttribute('aria-label') || '')));
          observed.closeControl = btn
            ? { tag: btn.tagName, text: (btn.textContent || '').trim().slice(0, 40), aria: btn.getAttribute('aria-label') }
            : null;
          if (btn) {
            btn.click();
            await new Promise((r) => setTimeout(r, 800));
            const again = find();
            observed.closedWithoutSubmit = !(again && again.offsetParent !== null);
            await new Promise((r) => setTimeout(r, 1500));
            const third = find();
            observed.reappearedInSession = !!(third && third.offsetParent !== null);
          }
        }
        return observed;
      });

      // axe
      await p.evaluate(axeSource);
      const axeResult = await p.evaluate(async () => {
        // eslint-disable-next-line no-undef
        return await axe.run(document, {
          resultTypes: ['violations'],
        });
      });
      const axeOut = {
        url: finalUrl,
        path: page.path,
        id: page.id,
        timestamp: axeResult.timestamp,
        violations: (axeResult.violations || []).map((v) => ({
          id: v.id,
          impact: v.impact,
          description: v.description,
          help: v.help,
          helpUrl: v.helpUrl,
          nodes: v.nodes.length,
          targets: v.nodes.slice(0, 5).map((n) => (n.target || []).join(' ')),
        })),
      };
      const axeFile = path.join(RAW, 'axe', `${page.id}.json`);
      await fs.writeFile(axeFile, JSON.stringify(axeResult, null, 2));

      const shot = path.join(RAW, 'playwright', `${page.id}.png`);
      await p.screenshot({ path: shot, fullPage: false });

      const entry = {
        id: page.id,
        path: page.path,
        navStatus,
        finalUrl,
        console: consoleMsgs.filter((m) => m.type === 'error' || m.type === 'warning' || m.type === 'pageerror'),
        consoleAllCount: consoleMsgs.length,
        failedRequests: failed.slice(0, 30),
        responseStatusCounts: responses.reduce((acc, r) => {
          const k = String(r.status);
          acc[k] = (acc[k] || 0) + 1;
          return acc;
        }, {}),
        images: {
          total: images.length,
          missingWidthHeight: images.filter((i) => !i.widthAttr || !i.heightAttr).length,
          missingAlt: images.filter((i) => !i.hasAlt).length,
          emptyAlt: images.filter((i) => i.altEmpty).length,
          genericAlt: images.filter((i) => i.altGeneric).length,
          examplesMissingDims: images
            .filter((i) => !i.widthAttr || !i.heightAttr)
            .slice(0, 5)
            .map((i) => i.src),
          examplesMissingAlt: images
            .filter((i) => !i.hasAlt)
            .slice(0, 5)
            .map((i) => i.src),
          examplesGenericAlt: images
            .filter((i) => i.altGeneric)
            .slice(0, 5)
            .map((i) => ({ src: i.src, alt: i.altSample })),
          weightHints: images.slice(0, 15).map((i) => ({
            src: i.src,
            naturalWidth: i.naturalWidth,
            naturalHeight: i.naturalHeight,
          })),
        },
        popup,
        axe: {
          violationCount: axeOut.violations.length,
          byImpact: axeOut.violations.reduce((acc, v) => {
            acc[v.impact || 'unknown'] = (acc[v.impact || 'unknown'] || 0) + 1;
            return acc;
          }, {}),
          rules: axeOut.violations.map((v) => ({
            id: v.id,
            impact: v.impact,
            nodes: v.nodes,
            help: v.help,
          })),
        },
        screenshot: path.relative(ROOT, shot).replace(/\\/g, '/'),
        axeRaw: path.relative(ROOT, axeFile).replace(/\\/g, '/'),
        axeRawSha256: sha256File(await fs.readFile(axeFile)),
      };
      out.push(entry);
      await context.close();
    }
  } finally {
    await browser.close();
  }
  await fs.writeFile(path.join(RAW, 'playwright-summary.json'), JSON.stringify(out, null, 2));
  return out;
}

async function fetchNoFollow(url) {
  assertLocal(url);
  const res = await fetch(url, {
    method: 'GET',
    redirect: 'manual',
    headers: { 'User-Agent': 'CCDBaseline/1.0' },
  });
  const location = res.headers.get('location');
  return { status: res.status, location, headers: res.headers };
}

async function fetchFollow(url, max = 5) {
  let current = url;
  let hops = 0;
  let firstStatus = null;
  let firstLocation = null;
  for (let i = 0; i <= max; i++) {
    assertLocal(current);
    const res = await fetch(current, {
      method: 'GET',
      redirect: 'manual',
      headers: { 'User-Agent': 'CCDBaseline/1.0' },
    });
    if (i === 0) {
      firstStatus = res.status;
      firstLocation = res.headers.get('location');
    }
    if (res.status >= 300 && res.status < 400 && res.headers.get('location')) {
      const next = new URL(res.headers.get('location'), current).href;
      assertLocal(next);
      current = next;
      hops++;
      continue;
    }
    const buf = Buffer.from(await res.arrayBuffer());
    const text = buf.toString('utf8');
    let canonical = null;
    const m = text.match(/<link[^>]+rel=["']canonical["'][^>]*>/i);
    if (m) {
      const href = m[0].match(/href=["']([^"']+)["']/i);
      canonical = href ? href[1] : null;
    }
    if (canonical) {
      const abs = canonical.startsWith('http') ? canonical : new URL(canonical, BASE).href;
      try {
        assertLocal(abs);
      } catch {
        canonical = `${canonical} (host não local — não seguido)`;
      }
    }
    return {
      firstStatus,
      firstLocation,
      finalStatus: res.status,
      finalUrl: current,
      numRedirects: hops,
      canonical,
      bodySnippet: text.slice(0, 2000),
    };
  }
  return {
    firstStatus,
    firstLocation,
    finalStatus: null,
    finalUrl: current,
    numRedirects: hops,
    canonical: null,
    note: 'max redirects',
  };
}

async function probeUrls() {
  const results = [];
  const urls = [...new Set([...URL_PROBE, ...PAGES.map((p) => p.path)])];
  for (const pth of urls) {
    const url = BASE + pth;
    try {
      const followed = await fetchFollow(url);
      results.push({
        path: pth,
        firstStatus: String(followed.firstStatus),
        firstLocation: followed.firstLocation || null,
        finalStatus: String(followed.finalStatus),
        finalUrl: followed.finalUrl,
        numRedirects: String(followed.numRedirects),
        canonical: followed.canonical,
        note: followed.note || null,
      });
    } catch (e) {
      results.push({
        path: pth,
        firstStatus: 'ERROR',
        firstLocation: null,
        finalStatus: null,
        finalUrl: null,
        note: String(e.message || e).slice(0, 200),
      });
    }
  }

  assertLocal(`${BASE}/sitemap_index.xml`);
  const sm = await fetch(`${BASE}/sitemap_index.xml`, { headers: { 'User-Agent': 'CCDBaseline/1.0' } });
  const smText = await sm.text();
  const locs = [...smText.matchAll(/<loc>([^<]+)<\/loc>/g)].map((x) => x[1]);
  for (const loc of locs) {
    try {
      assertLocal(loc);
    } catch {
      results.push({
        path: '(sitemap loc)',
        firstStatus: 'NON_LOCAL_BLOCKED',
        firstLocation: null,
        finalStatus: null,
        finalUrl: loc.slice(0, 200),
        note: 'sitemap apontou host não local — não seguido',
      });
    }
  }
  results.push({
    path: '(sitemap_index locs)',
    sitemapLocs: locs.slice(0, 30),
    sitemapLocCount: locs.length,
  });

  await fs.writeFile(path.join(RAW, 'url-inventory.json'), JSON.stringify(results, null, 2));
  return results;
}

function mdTable(headers, rows) {
  const esc = (v) => String(v ?? '').replace(/\|/g, '\\|');
  const lines = [
    `| ${headers.join(' | ')} |`,
    `| ${headers.map(() => '---').join(' | ')} |`,
    ...rows.map((r) => `| ${r.map(esc).join(' | ')} |`),
  ];
  return lines.join('\n');
}

function fmtMs(v) {
  if (v == null) return '—';
  return `${Math.round(v)}`;
}
function fmtCls(v) {
  if (v == null) return '—';
  return Number(v).toFixed(3);
}
function fmtBytes(v) {
  if (v == null) return '—';
  return `${Math.round(v / 1024)} KiB`;
}

async function writeDocs({ commit, lh, pw, urls, toolsMeta }) {
  const axeRows = [];
  for (const p of pw) {
    for (const rule of p.axe.rules) {
      axeRows.push([p.path, rule.id, rule.impact, rule.nodes, rule.help]);
    }
  }

  const lhRows = lh.map((x) => [
    x.path,
    x.formFactor,
    x.median.performance,
    x.median.accessibility,
    x.median.bestPractices,
    x.median.seo,
    fmtMs(x.median.lcp),
    fmtCls(x.median.cls),
    fmtMs(x.median.tbt),
    fmtMs(x.median.inp),
    fmtBytes(x.median.bytes),
    x.median.requests ?? '—',
  ]);

  const consoleRows = pw.map((p) => [
    p.path,
    p.navStatus,
    p.console.filter((c) => c.type === 'error' || c.type === 'pageerror').length,
    p.console.filter((c) => c.type === 'warning').length,
    p.failedRequests.length,
    (p.console.find((c) => c.type === 'error' || c.type === 'pageerror') || {}).text?.slice(0, 80) || '—',
  ]);

  const imgRows = pw.map((p) => [
    p.path,
    p.images.total,
    p.images.missingWidthHeight,
    p.images.missingAlt,
    p.images.emptyAlt,
    p.images.genericAlt,
    (p.images.examplesMissingDims[0] || '—').slice(0, 60),
  ]);

  const urlRows = urls
    .filter((u) => u.path && !String(u.path).startsWith('('))
    .map((u) => [
      u.path,
      u.firstStatus?.replace(/\s+/g, ' ').slice(0, 40) || '—',
      u.firstLocation || '—',
      u.finalStatus || '—',
      (u.finalUrl || '—').replace(BASE, ''),
      u.canonical || '—',
    ]);

  const findings = [];
  for (const p of pw) {
    if (p.navStatus && p.navStatus >= 400) {
      findings.push({
        sev: 'alta',
        area: 'http',
        page: p.path,
        note: `Navegação retornou ${p.navStatus}`,
      });
    }
    for (const rule of p.axe.rules.filter((r) => r.impact === 'critical' || r.impact === 'serious')) {
      findings.push({
        sev: rule.impact === 'critical' ? 'alta' : 'média',
        area: 'a11y',
        page: p.path,
        note: `${rule.id}: ${rule.help} (${rule.nodes} nós)`,
      });
    }
    if (p.images.missingWidthHeight > 0) {
      findings.push({
        sev: 'média',
        area: 'imagens',
        page: p.path,
        note: `${p.images.missingWidthHeight} imgs sem width/height`,
      });
    }
    if (p.images.missingAlt > 0 || p.images.genericAlt > 0) {
      findings.push({
        sev: 'média',
        area: 'imagens',
        page: p.path,
        note: `alt ausente=${p.images.missingAlt}, genérico=${p.images.genericAlt}`,
      });
    }
    for (const c of p.console.filter((x) => x.type === 'error' || x.type === 'pageerror').slice(0, 3)) {
      findings.push({ sev: 'média', area: 'console', page: p.path, note: c.text.slice(0, 120) });
    }
  }
  for (const x of lh) {
    if (x.median.performance != null && x.median.performance < 50) {
      findings.push({
        sev: 'alta',
        area: 'perf',
        page: `${x.path} (${x.formFactor})`,
        note: `Performance mediana ${x.median.performance}`,
      });
    }
  }

  const readme = `# Linha de base local — ${DATE}

## Metadados

| Campo | Valor |
|---|---|
| Data | ${DATE} |
| Branch | \`jornada-melhorias-local\` |
| Commit medido | \`${commit}\` |
| Base URL | \`http://127.0.0.1:8080\` (também validado \`localhost:8080\`) |
| Produção | **Nenhuma URL de produção acessada** |
| Safe-mode | ativo (\`CCD_LOCAL_SAFE_MODE=1\`) |
| Drive | desligado (\`drive_allowed=0\`) |
| wp-cron | parado (\`DISABLE_WP_CRON=1\`, perfil compose ausente) |

## Ferramentas e versões

| Ferramenta | Versão |
|---|---|
| Node | ${process.version} |
| Chrome (sistema) | via \`CHROME_PATH\` / Program Files |
| Lighthouse | ${toolsMeta.lighthouse} (em \`local-baseline-raw/tools\`, fora do Git) |
| Playwright | ${toolsMeta.playwright} |
| axe-core | ${toolsMeta.axe} |

## Comandos

\`\`\`bash
bash scripts/baseline-preflight.sh
bash scripts/baseline-run.sh
bash scripts/baseline-postflight.sh
\`\`\`

## Condições de cache / rede

- Lighthouse: **3 execuções** por página e perfil (\`mobile\` / \`desktop\`).
  - Run 1 = **frio** (reset de storage padrão do Lighthouse).
  - Runs 2–3 = **quente** (\`--disable-storage-reset\`).
  - Scores e métricas nas tabelas = **mediana das 3**.
- Rede: localhost Docker; sem throttling adicional além do preset Lighthouse mobile/desktop.
- Page cache HTML do WordPress pode servir respostas quentes no servidor entre runs — não foi desligado (sem alterar o site).

## Páginas

${PAGES.map((p) => `- \`${p.path}\` (\`${p.id}\`)`).join('\n')}

## Artefatos brutos (fora do Git)

Pasta: \`local-baseline-raw/${DATE}/\` (gitignored).

| Tipo | Caminho | Integridade |
|---|---|---|
| Lighthouse JSON/HTML | \`local-baseline-raw/${DATE}/lighthouse/\` | SHA-256 por run em \`lighthouse-summary.json\` |
| axe JSON completo | \`local-baseline-raw/${DATE}/axe/\` | SHA-256 em \`playwright-summary.json\` |
| Screenshots | \`local-baseline-raw/${DATE}/playwright/*.png\` | — |
| Sumários JSON | \`lighthouse-summary.json\`, \`playwright-summary.json\`, \`url-inventory.json\` | ver arquivos |

Checksum do diretório bruto (lista de arquivos): ver \`local-baseline-raw/${DATE}/RAW-MANIFEST.sha256\`.

## Limitações

- Medição somente local; não representa RUM de produção.
- INP pode vir ausente em algumas URLs (Lighthouse lab).
- Popup: observação DOM sem envio de formulário; seletores genéricos.
- Sitemap: locs seguidos só se forem host local.
- Não houve login, newsletter submit nem alteração editorial.

## Índice deste pacote

- [lighthouse.md](./lighthouse.md)
- [axe.md](./axe.md)
- [console-network.md](./console-network.md)
- [images.md](./images.md)
- [urls.md](./urls.md)
- [findings.md](./findings.md)
`;

  await fs.writeFile(path.join(DOCS, 'README.md'), readme);
  await fs.writeFile(
    path.join(DOCS, 'lighthouse.md'),
    `# Lighthouse (mediana de 3 runs)\n\n` +
      mdTable(
        ['Página', 'Perfil', 'Perf', 'A11y', 'BP', 'SEO', 'LCP ms', 'CLS', 'TBT ms', 'INP ms', 'Peso', 'Req'],
        lhRows
      ) +
      `\n\nCondição: run1 frio, runs 2–3 quentes; mediana das três. Detalhes em \`local-baseline-raw/${DATE}/lighthouse-summary.json\`.\n`
  );
  await fs.writeFile(
    path.join(DOCS, 'axe.md'),
    `# axe-core — violações\n\n` +
      mdTable(['Página', 'Regra', 'Impacto', 'Nós', 'Ajuda'], axeRows.length ? axeRows : [['—', '—', '—', '0', 'sem violações']]) +
      `\n`
  );
  await fs.writeFile(
    path.join(DOCS, 'console-network.md'),
    `# Console e rede\n\n` +
      mdTable(['Página', 'HTTP nav', 'Erros console', 'Warnings', 'Req falhas', 'Exemplo erro'], consoleRows) +
      `\n\n## Popup newsletter (sem submit)\n\n` +
      mdTable(
        ['Página', 'Visível', 'Controle fechar', 'Fechou', 'Reabriu na sessão'],
        pw.map((p) => [
          p.path,
          p.popup.visibleOnLoad,
          p.popup.closeControl ? JSON.stringify(p.popup.closeControl) : '—',
          p.popup.closedWithoutSubmit,
          p.popup.reappearedInSession,
        ])
      ) +
      `\n`
  );
  await fs.writeFile(
    path.join(DOCS, 'images.md'),
    `# Imagens\n\n` +
      mdTable(['Página', 'Total', 'Sem WxH', 'Sem alt', 'Alt vazio', 'Alt genérico', 'Ex. sem dims'], imgRows) +
      `\n`
  );
  await fs.writeFile(
    path.join(DOCS, 'urls.md'),
    `# Inventário de URLs / redirects (local)\n\n` +
      mdTable(['Path', '1º status', 'Location', 'Final', 'URL final', 'Canonical'], urlRows) +
      `\n\nSitemap index locs: ver \`url-inventory.json\`.\n`
  );
  await fs.writeFile(
    path.join(DOCS, 'findings.md'),
    `# Achados priorizados (somente observação)\n\n` +
      `Nenhuma correção neste item.\n\n` +
      mdTable(
        ['Severidade', 'Área', 'Página', 'Nota'],
        findings.slice(0, 80).map((f) => [f.sev, f.area, f.page, f.note])
      ) +
      `\n`
  );
}

async function writeManifest() {
  const lines = [];
  async function walk(dir) {
    const entries = await fs.readdir(dir, { withFileTypes: true });
    for (const ent of entries) {
      const full = path.join(dir, ent.name);
      if (ent.isDirectory()) {
        if (ent.name === 'node_modules') continue;
        await walk(full);
      } else if (ent.isFile()) {
        const buf = await fs.readFile(full);
        const rel = path.relative(RAW, full).replace(/\\/g, '/');
        lines.push(`${sha256File(buf)}  ${rel}`);
      }
    }
  }
  await walk(RAW);
  lines.sort();
  await fs.writeFile(path.join(RAW, 'RAW-MANIFEST.sha256'), lines.join('\n') + '\n');
}

async function main() {
  const commit = (await run('git', ['rev-parse', '--short', 'HEAD'])).out.trim();
  await ensureDirs();

  const pkg = JSON.parse(await fs.readFile(path.join(TOOLS, 'package.json'), 'utf8'));
  const toolsMeta = {
    lighthouse: pkg.dependencies?.lighthouse || pkg.devDependencies?.lighthouse || 'installed',
    playwright: pkg.dependencies?.playwright || 'installed',
    axe: pkg.dependencies?.['axe-core'] || 'installed',
  };
  // resolve real versions
  try {
    toolsMeta.lighthouse = JSON.parse(await fs.readFile(path.join(TOOLS, 'node_modules/lighthouse/package.json'), 'utf8')).version;
    toolsMeta.playwright = JSON.parse(await fs.readFile(path.join(TOOLS, 'node_modules/playwright/package.json'), 'utf8')).version;
    toolsMeta.axe = JSON.parse(await fs.readFile(path.join(TOOLS, 'node_modules/axe-core/package.json'), 'utf8')).version;
  } catch {
    /* keep */
  }

  console.error('== URL inventory ==');
  const urls = await probeUrls();
  console.error('== Playwright + axe ==');
  const tools = await loadTools();
  const pw = await runPlaywrightAndAxe(tools);
  console.error('== Lighthouse ==');
  const lh = await runLighthouseAll();
  await writeDocs({ commit, lh, pw, urls, toolsMeta });
  try {
    await writeManifest();
  } catch (e) {
    console.error('manifest warn', e.message);
  }
  console.error('DONE');
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
