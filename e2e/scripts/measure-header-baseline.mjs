/**
 * Baseline header: produção vs staging em vários viewports.
 * Env: CCD_STAGING_HTTP_USER/PASS
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const outDir = path.resolve('local-baseline-raw/header-baseline');
fs.mkdirSync(outDir, { recursive: true });

const widths = (process.env.CCD_WIDTHS || '1912,1440,1280,1024').split(',').map(Number);
const targets = [
  { id: 'prod', base: 'https://convivendocomdiabetes.com', auth: null },
  {
    id: 'stg',
    base: process.env.STAGING_BASE || 'https://ccd-staging-wp-staging.up.railway.app',
    auth:
      process.env.CCD_STAGING_HTTP_USER && process.env.CCD_STAGING_HTTP_PASS
        ? {
            username: process.env.CCD_STAGING_HTTP_USER,
            password: process.env.CCD_STAGING_HTTP_PASS,
          }
        : null,
  },
];

const measureFn = () => {
  const box = (el) => {
    if (!el) return null;
    const r = el.getBoundingClientRect();
    return {
      x: Math.round(r.x * 10) / 10,
      y: Math.round(r.y * 10) / 10,
      w: Math.round(r.width * 10) / 10,
      h: Math.round(r.height * 10) / 10,
      right: Math.round((r.x + r.width) * 10) / 10,
    };
  };
  const q = (s) => document.querySelector(s);
  const nav = q('#page-top .navigation-wrapper, .navigation-wrapper, .navigation-bar .row');
  const logo = q('.custom-logo, .custom-logo-link img, .logo img');
  const menu = q('#main_menu, ul.main-menu');
  const items = [...document.querySelectorAll('#main_menu > li > a, ul.main-menu > li > a')].map((a) => ({
    t: (a.textContent || '').trim().slice(0, 24),
    box: box(a),
  }));
  const buscar = q('.ccd-nav-search__toggle, .ccd-nav-search');
  const header = q('#page-top, .header-top');
  const cs = logo ? getComputedStyle(logo) : null;
  const a0 = items[0] ? document.querySelector('#main_menu > li > a') : null;
  return {
    viewport: { w: window.innerWidth, h: window.innerHeight },
    header: box(header),
    headerH: header ? Math.round(header.getBoundingClientRect().height * 10) / 10 : null,
    nav: box(nav),
    logo: box(logo),
    logoNatural: logo ? { nw: logo.naturalWidth, nh: logo.naturalHeight } : null,
    logoCss: cs
      ? { h: cs.height, maxH: cs.maxHeight, maxW: cs.maxWidth, w: cs.width }
      : null,
    menu: box(menu),
    menuJustify: menu ? getComputedStyle(menu).justifyContent : null,
    menuDisplay: menu ? getComputedStyle(menu).display : null,
    items,
    buscar: box(buscar),
    menuFont: a0
      ? {
          ff: getComputedStyle(a0).fontFamily.slice(0, 40),
          fs: getComputedStyle(a0).fontSize,
          fw: getComputedStyle(a0).fontWeight,
        }
      : null,
  };
};

const browser = await chromium.launch();
const report = { capturedAt: new Date().toISOString(), widths, rows: [] };

for (const t of targets) {
  const context = await browser.newContext({
    httpCredentials: t.auth || undefined,
    ignoreHTTPSErrors: true,
  });
  const page = await context.newPage();
  for (const w of widths) {
    await page.setViewportSize({ width: w, height: 900 });
    await page.goto(`${t.base}/?ccdnocache=${Date.now()}`, {
      waitUntil: 'domcontentloaded',
      timeout: 60000,
    });
    await page.waitForTimeout(800);
    const data = await page.evaluate(measureFn);
    await page.screenshot({
      path: path.join(outDir, `${t.id}-${w}w-closed.png`),
      clip: { x: 0, y: 0, width: w, height: 140 },
    });
    report.rows.push({ target: t.id, width: w, ...data });
    console.log(
      t.id,
      w,
      'logo',
      JSON.stringify(data.logo),
      'menuR',
      data.menu?.right,
      'navR',
      data.nav?.right,
      'buscar',
      JSON.stringify(data.buscar)
    );
  }
  await context.close();
}

fs.writeFileSync(path.join(outDir, 'baseline.json'), JSON.stringify(report, null, 2));
console.log('wrote', path.join(outDir, 'baseline.json'));
await browser.close();
