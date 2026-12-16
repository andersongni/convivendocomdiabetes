/**
 * Mede header local/staging pós-fix vs baseline produção (closed + open).
 * Uso: node scripts/measure-header-after.mjs [baseUrl]
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const outDir = path.resolve(
  __dirname,
  '../../local-baseline-raw/header-baseline',
  process.env.CCD_AFTER_DIR || 'after'
);
fs.mkdirSync(outDir, { recursive: true });

const base =
  process.argv[2] ||
  process.env.CCD_BASE_URL ||
  'http://127.0.0.1:8080';
const widths = (process.env.CCD_WIDTHS || '1912,1440,1280,1200,1024,900,768,430,390,360').split(',').map(Number);

function authHeader() {
  const u = process.env.CCD_STAGING_HTTP_USER;
  const p = process.env.CCD_STAGING_HTTP_PASS;
  if (!u || !p) return null;
  return 'Basic ' + Buffer.from(`${u}:${p}`).toString('base64');
}

async function metrics(page) {
  return page.evaluate(() => {
    const box = (el) => {
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return {
        x: Math.round(r.x * 10) / 10,
        y: Math.round(r.y * 10) / 10,
        w: Math.round(r.width * 10) / 10,
        h: Math.round(r.height * 10) / 10,
        right: Math.round(r.right * 10) / 10,
      };
    };
    const menu = document.querySelector('#main_menu, ul.main-menu');
    const items = Array.from(
      document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a')
    ).map((a) => ({
      t: (a.textContent || '').replace(/\s+/g, ' ').trim(),
      box: box(a),
    }));
    const expand = document.querySelector(
      '#main_menu .ccd-nav-search__expand, .ccd-nav-search--mobile .ccd-nav-search__expand'
    );
    const toggle = document.querySelector(
      '#main_menu .ccd-nav-search__toggle, .ccd-nav-search--mobile .ccd-nav-search__toggle'
    );
    const logo = document.querySelector('.custom-logo, .custom-logo-link img');
    const cs = expand ? getComputedStyle(expand) : null;
    const tcs = toggle ? getComputedStyle(toggle) : null;
    return {
      headerH: document.querySelector('#page-top, .header-top')
        ? Math.round(
            document.querySelector('#page-top, .header-top').getBoundingClientRect().height * 10
          ) / 10
        : null,
      nav: box(document.querySelector('.navigation-wrapper')),
      logo: box(logo),
      logoCss: logo
        ? {
            h: getComputedStyle(logo).height,
            maxH: getComputedStyle(logo).maxHeight,
            maxW: getComputedStyle(logo).maxWidth,
            w: getComputedStyle(logo).width,
          }
        : null,
      menu: box(menu),
      menuJustify: menu ? getComputedStyle(menu).justifyContent : null,
      items,
      buscar: box(toggle),
      expand: box(expand),
      expandPos: cs?.position || null,
      toggleBorder: tcs?.borderBottomColor || null,
    };
  });
}

async function dismiss(page) {
  await page.evaluate(() => {
    document
      .querySelectorAll('.noptin-popup, .noptin-popup-overlay, .noptin-optin-form-wrapper')
      .forEach((el) => {
        el.style.display = 'none';
      });
  });
}

const rows = [];
const browser = await chromium.launch({ headless: true });
const context = await browser.newContext();
const auth = authHeader();
if (auth) {
  await context.setExtraHTTPHeaders({ Authorization: auth });
}
const page = await context.newPage();

for (const width of widths) {
  await page.setViewportSize({ width, height: 900 });
  await page.goto(`${base}/?ccdnocache=after-${width}`, { waitUntil: 'networkidle' });
  await dismiss(page);
  await page.waitForTimeout(400);

  const closed = await metrics(page);
  await page.screenshot({
    path: path.join(outDir, `${width}w-closed.png`),
    clip: { x: 0, y: 0, width, height: 140 },
  });

  const toggleSel =
    width <= 767
      ? '.ccd-nav-search--mobile .ccd-nav-search__toggle'
      : '#main_menu .ccd-nav-search__toggle';
  const toggle = page.locator(toggleSel).first();
  let open = null;
  if (await toggle.count()) {
    await toggle.evaluate((el) => el.click());
    await page.waitForTimeout(280);
    open = await metrics(page);
    await page.screenshot({
      path: path.join(outDir, `${width}w-open.png`),
      clip: { x: 0, y: 0, width, height: width <= 767 ? 220 : 140 },
    });
    // frames for push evidence
    await page.keyboard.press('Escape');
    await page.waitForTimeout(50);
    await toggle.evaluate((el) => el.click());
    for (const ms of [0, 70, 140, 220]) {
      await page.waitForTimeout(ms === 0 ? 0 : 70);
      await page.screenshot({
        path: path.join(outDir, `${width}w-expand-f${ms}.png`),
        clip: { x: 0, y: 0, width, height: 140 },
      });
    }
  }

  const row = { width, closed, open };
  rows.push(row);
  console.log(
    width,
    'logo',
    closed.logo,
    'menuR',
    closed.menu?.right,
    'navR',
    closed.nav?.right,
    'buscarR',
    closed.buscar?.right,
    'justify',
    closed.menuJustify,
    'openW',
    open?.expand?.w,
    'pos',
    open?.expandPos
  );
}

fs.writeFileSync(path.join(outDir, 'after.json'), JSON.stringify({ base, rows }, null, 2));
console.log('wrote', path.join(outDir, 'after.json'));
await browser.close();

