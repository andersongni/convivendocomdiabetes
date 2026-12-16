/**
 * Auditoria axe-core (WCAG 2.0/2.1/2.2 A+AA) — ferramental TEMPORÁRIO, sem dependência no repo.
 * axe-core vem de um diretório fora do repo:  CCD_AUDIT_DIR (default %TEMP%/ccd-audit, `npm i axe-core` lá).
 * Uso: node scripts/axe-audit.mjs <alvo> <rotulo>
 * Saída: local-baseline-raw/header-baseline/axe/<rotulo>/results.json
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const target = (process.argv[2] || 'http://localhost:8080').replace(/\/$/, '');
const label = process.argv[3] || (/railway/.test(target) ? 'staging' : 'local');
const auditDir = process.env.CCD_AUDIT_DIR || path.join(os.tmpdir(), 'ccd-audit');
const axePath = path.join(auditDir, 'node_modules', 'axe-core', 'axe.min.js');
if (!fs.existsSync(axePath)) throw new Error(`axe-core não encontrado em ${axePath} (npm i axe-core fora do repo)`);
const outDir = path.resolve(__dirname, `../../local-baseline-raw/header-baseline/axe/${label}`);
fs.mkdirSync(outDir, { recursive: true });

const headers =
  /railway/.test(target) && process.env.CCD_STAGING_HTTP_USER
    ? {
        Authorization:
          'Basic ' +
          Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64'),
      }
    : {};

const pages = [
  ['home', '/'],
  ['blog', '/blog/'],
  ['contato', '/contato/'],
  ['categoria', '/category/diabetes/'],
  ['post', '/estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica/'],
  ['busca-vazia', '/?s=zzzzinexistente999'],
  ['busca-resultados', '/?s=cardiovascular+AVC'],
];
const viewports = [
  ['desktop', { width: 1440, height: 900 }],
  ['mobile', { width: 390, height: 844 }],
];
const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const axeSrc = fs.readFileSync(axePath, 'utf8');

const browser = await chromium.launch({ headless: true });
const results = [];
for (const [vpName, vp] of viewports) {
  const ctx = await browser.newContext({ viewport: vp, extraHTTPHeaders: headers });
  for (const [name, url] of pages) {
    const page = await ctx.newPage();
    const resp = await page.goto(`${target}${url}${url.includes('?') ? '&' : '?'}axe=${vpName}`, { waitUntil: 'networkidle' });
    const status = resp ? resp.status() : 0;
    await page.evaluate(() => document.fonts.ready);
    // Popup Noptin fica fora do escopo desta rodada (item próprio da Sprint 1).
    await page.evaluate(() =>
      document
        .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
        .forEach((e) => (e.style.display = 'none'))
    );
    await page.waitForTimeout(500);
    await page.evaluate(axeSrc);
    const r = await page.evaluate(
      async (tagList) => {
        // eslint-disable-next-line no-undef
        const out = await axe.run(document, { runOnly: { type: 'tag', values: tagList }, resultTypes: ['violations', 'incomplete'] });
        const slim = (list) =>
          list.map((v) => ({
            id: v.id,
            impact: v.impact,
            help: v.help,
            nodes: v.nodes.length,
            targets: v.nodes.slice(0, 4).map((n) => n.target.join(' ')),
          }));
        return { violations: slim(out.violations), incomplete: slim(out.incomplete) };
      },
      tags
    );
    results.push({ vp: vpName, page: name, url, status, ...r });
    await page.close();
  }
  // Estado extra: home com a busca do header aberta (teclado/ARIA do controle novo).
  const page = await ctx.newPage();
  await page.goto(`${target}/?axe=open-${vpName}`, { waitUntil: 'networkidle' });
  await page.evaluate(() =>
    document
      .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
      .forEach((e) => (e.style.display = 'none'))
  );
  if ((await page.locator('.ccd-nav-search__toggle:visible').count()) === 0) {
    await page.close();
    await ctx.close();
    continue; // produção ainda não tem a lupa
  }
  await page.locator('.ccd-nav-search__toggle:visible').first().click();
  await page.waitForTimeout(700);
  await page.evaluate(axeSrc);
  const r = await page.evaluate(
    async (tagList) => {
      // eslint-disable-next-line no-undef
      const out = await axe.run(document, { runOnly: { type: 'tag', values: tagList }, resultTypes: ['violations', 'incomplete'] });
      const slim = (list) =>
        list.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length, targets: v.nodes.slice(0, 4).map((n) => n.target.join(' ')) }));
      return { violations: slim(out.violations), incomplete: slim(out.incomplete) };
    },
    tags
  );
  results.push({ vp: vpName, page: 'home-busca-aberta', url: '/', status: 200, ...r });
  await page.close();
  await ctx.close();
}
await browser.close();
fs.writeFileSync(path.join(outDir, 'results.json'), JSON.stringify(results, null, 2));

const impacts = ['critical', 'serious', 'moderate', 'minor'];
console.log('| viewport | página | HTTP | critical | serious | moderate | minor | regras |');
console.log('|---|---|---|---|---|---|---|---|');
for (const r of results) {
  const c = Object.fromEntries(impacts.map((i) => [i, r.violations.filter((v) => v.impact === i).reduce((s, v) => s + v.nodes, 0)]));
  console.log(
    `| ${r.vp} | ${r.page} | ${r.status} | ${c.critical} | ${c.serious} | ${c.moderate} | ${c.minor} | ${r.violations.map((v) => `${v.id}(${v.nodes})`).join(', ') || '—'} |`
  );
}
