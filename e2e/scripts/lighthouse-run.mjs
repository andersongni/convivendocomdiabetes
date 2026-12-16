/**
 * Lighthouse (ferramenta TEMPORÁRIA; não é dependência do projeto).
 * Instalação fora do repo: cd %TEMP%\ccd-audit && npm i lighthouse chrome-launcher
 * Uso: CCD_AUDIT_DIR=%TEMP%\ccd-audit node scripts/lighthouse-run.mjs <alvo> <rotulo> [runs=3]
 * Mede home e uma página interna, mobile e desktop; reporta a mediana (por Performance) de N rodadas.
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const auditDir = process.env.CCD_AUDIT_DIR || path.join(process.env.TEMP || '/tmp', 'ccd-audit');
const req = createRequire(path.join(auditDir, 'x.js'));
const lighthouse = (await import(pathToFileURL(req.resolve('lighthouse')).href)).default;
const chromeLauncher = await import(pathToFileURL(req.resolve('chrome-launcher')).href);

const target = (process.argv[2] || 'http://localhost:8080').replace(/\/$/, '');
const label = process.argv[3] || (/railway/.test(target) ? 'staging' : /convivendocomdiabetes\.com/.test(target) ? 'prod' : 'local');
const runs = parseInt(process.argv[4] || '3', 10);
const outDir = path.resolve(__dirname, `../../local-baseline-raw/header-baseline/lighthouse/${label}`);
fs.mkdirSync(outDir, { recursive: true });

const extraHeaders =
  /railway/.test(target) && process.env.CCD_STAGING_HTTP_USER
    ? {
        Authorization:
          'Basic ' +
          Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64'),
      }
    : undefined;

const pages = [
  ['home', '/'],
  ['blog', '/blog/'],
];
const median = (xs) => [...xs].sort((a, b) => a - b)[Math.floor(xs.length / 2)];
const results = [];

for (const form of ['mobile', 'desktop']) {
  for (const [name, p] of pages) {
    const rows = [];
    for (let i = 0; i < runs; i++) {
      const chrome = await chromeLauncher.launch({
        chromePath: process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        chromeFlags: ['--headless=new', '--no-sandbox', '--disable-gpu'],
      });
      try {
        const flags = { port: chrome.port, output: 'json', logLevel: 'error', onlyCategories: ['performance', 'accessibility'], extraHeaders };
        const config =
          form === 'desktop'
            ? { extends: 'lighthouse:default', settings: { formFactor: 'desktop', screenEmulation: { mobile: false, width: 1350, height: 940, deviceScaleFactor: 1, disabled: false }, throttling: { rttMs: 40, throughputKbps: 10240, cpuSlowdownMultiplier: 1, requestLatencyMs: 0, downloadThroughputKbps: 0, uploadThroughputKbps: 0 } } }
            : undefined;
        const r = await lighthouse(`${target}${p}`, flags, config);
        const a = r.lhr.audits;
        rows.push({
          perf: Math.round(r.lhr.categories.performance.score * 100),
          a11y: Math.round(r.lhr.categories.accessibility.score * 100),
          lcp: Math.round(a['largest-contentful-paint'].numericValue),
          cls: Math.round(a['cumulative-layout-shift'].numericValue * 1000) / 1000,
          tbt: Math.round(a['total-blocking-time'].numericValue),
          a11yFails: Object.values(r.lhr.audits)
            .filter((x) => x.scoreDisplayMode === 'binary' && x.score === 0 && r.lhr.categories.accessibility.auditRefs.some((ar) => ar.id === x.id))
            .map((x) => x.id),
        });
      } finally {
        await chrome.kill();
      }
    }
    const m = (k) => median(rows.map((x) => x[k]));
    const row = { form, page: name, runs: rows, median: { perf: m('perf'), a11y: m('a11y'), lcp: m('lcp'), cls: m('cls'), tbt: m('tbt') } };
    results.push(row);
    console.log(`| ${form} | ${name} | ${row.median.perf} | ${row.median.a11y} | ${row.median.lcp} ms | ${row.median.cls} | ${row.median.tbt} ms | perf: ${rows.map((x) => x.perf).join('/')} |`);
  }
}
fs.writeFileSync(path.join(outDir, 'results.json'), JSON.stringify(results, null, 2));
