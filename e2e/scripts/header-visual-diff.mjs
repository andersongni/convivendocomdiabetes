/**
 * Regressão visual do recorte do header (estado fechado): produção x alvo.
 * A lupa é ocultada no alvo só para comparar o menu "como produção"
 * (o <li> da lupa é a única adição prevista). Relata % de pixels diferentes.
 *
 * Uso: node scripts/header-visual-diff.mjs <baseUrlAlvo>
 */
import { chromium } from '@playwright/test';
import { createRequire } from 'node:module';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const { PNG } = require('playwright-core/lib/utilsBundle');

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const outDir = path.resolve(__dirname, '../../local-baseline-raw/header-baseline/visual-diff');
fs.mkdirSync(outDir, { recursive: true });

const target = process.argv[2] || 'http://127.0.0.1:8080';
const prod = 'https://convivendocomdiabetes.com';
const widths = [1912, 1440, 1280, 1024];
const auth =
  process.env.CCD_STAGING_HTTP_USER && process.env.CCD_STAGING_HTTP_PASS
    ? 'Basic ' + Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64')
    : null;

async function grab(browser, base, width, hideLupa, headers) {
  const ctx = await browser.newContext({ extraHTTPHeaders: headers });
  const page = await ctx.newPage();
  await page.setViewportSize({ width, height: 900 });
  await page.goto(`${base}/?vd=${width}`, { waitUntil: 'networkidle' });
  await page.evaluate((hide) => {
    document
      .querySelectorAll('.noptin-popup,.noptin-popup-overlay,.noptin-optin-form-wrapper')
      .forEach((e) => (e.style.display = 'none'));
    if (hide) {
      document.querySelectorAll('.ccd-nav-search--desktop').forEach((e) => (e.style.display = 'none'));
    }
  }, hideLupa);
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(2500);
  const buf = await page.screenshot({ clip: { x: 0, y: 0, width, height: 102 } });
  await ctx.close();
  return buf;
}

function diff(a, b) {
  const A = PNG.sync.read(a);
  const B = PNG.sync.read(b);
  const w = Math.min(A.width, B.width);
  const h = Math.min(A.height, B.height);
  const D = new PNG({ width: w, height: h });
  let bad = 0;
  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const ia = (A.width * y + x) << 2;
      const ib = (B.width * y + x) << 2;
      const d =
        Math.abs(A.data[ia] - B.data[ib]) +
        Math.abs(A.data[ia + 1] - B.data[ib + 1]) +
        Math.abs(A.data[ia + 2] - B.data[ib + 2]);
      const o = (w * y + x) << 2;
      if (d > 48) {
        bad++;
        D.data[o] = 255;
        D.data[o + 1] = 0;
        D.data[o + 2] = 0;
        D.data[o + 3] = 255;
      } else {
        D.data[o] = A.data[ia];
        D.data[o + 1] = A.data[ia + 1];
        D.data[o + 2] = A.data[ia + 2];
        D.data[o + 3] = 90;
      }
    }
  }
  return { pct: Math.round((bad / (w * h)) * 10000) / 100, png: PNG.sync.write(D) };
}

const browser = await chromium.launch({ headless: true });
const isStaging = /railway\.app/.test(target);
const report = [];
for (const w of widths) {
  const a = await grab(browser, prod, w, false, {});
  const b = await grab(browser, target, w, true, isStaging && auth ? { Authorization: auth } : {});
  fs.writeFileSync(path.join(outDir, `prod-${w}.png`), a);
  fs.writeFileSync(path.join(outDir, `target-${w}.png`), b);
  const d = diff(a, b);
  fs.writeFileSync(path.join(outDir, `diff-${w}.png`), d.png);
  report.push({ width: w, diffPct: d.pct });
  console.log(w, 'diff%', d.pct);
}
fs.writeFileSync(path.join(outDir, 'report.json'), JSON.stringify({ target, report }, null, 2));
await browser.close();

