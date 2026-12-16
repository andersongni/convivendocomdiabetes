/**
 * Grava vídeo curto da expansão da busca (itens empurrados) + frames em sequência.
 * Uso: node scripts/record-search-expand.mjs [baseUrl] [width]
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const outDir = path.resolve(__dirname, '../../local-baseline-raw/header-baseline/video');
fs.mkdirSync(outDir, { recursive: true });

const base = process.argv[2] || 'http://127.0.0.1:8080';
const width = Number(process.argv[3] || 1440);
const auth =
  process.env.CCD_STAGING_HTTP_USER && process.env.CCD_STAGING_HTTP_PASS
    ? 'Basic ' + Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64')
    : null;

const browser = await chromium.launch({ headless: true });
const ctx = await browser.newContext({
  viewport: { width, height: 300 },
  recordVideo: { dir: outDir, size: { width, height: 300 } },
  extraHTTPHeaders: /railway\.app/.test(base) && auth ? { Authorization: auth } : {},
});
const page = await ctx.newPage();
await page.goto(`${base}/?rec=${width}`, { waitUntil: 'networkidle' });
await page.evaluate(() =>
  document.querySelectorAll('.noptin-popup,.noptin-popup-overlay').forEach((e) => (e.style.display = 'none'))
);
await page.waitForTimeout(800);
const toggle = page.locator('#main_menu .ccd-nav-search__toggle');
await toggle.hover();
await page.waitForTimeout(500);
await toggle.evaluate((el) => el.click());
await page.waitForTimeout(1200);
await page.locator('#ccd-search-header-field').fill('glicemia');
await page.waitForTimeout(800);
await page.keyboard.press('Escape');
await page.waitForTimeout(1000);
await ctx.close();
await browser.close();
const vids = fs.readdirSync(outDir).filter((f) => f.endsWith('.webm'));
const newest = vids.map((f) => ({ f, t: fs.statSync(path.join(outDir, f)).mtimeMs })).sort((a, b) => b.t - a.t)[0];
if (newest) {
  const dest = path.join(outDir, `expand-${width}.webm`);
  fs.renameSync(path.join(outDir, newest.f), dest);
  console.log('video', dest);
}
