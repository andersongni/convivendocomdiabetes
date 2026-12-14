/**
 * Mede estabilidade do header: early (DCL) vs late (+1.2s), e entre páginas.
 * Uso: node e2e/scripts/measure-header-stability.mjs
 * Env: CCD_E2E_BASE_URL, CCD_VIEWPORT_W/H, CCD_PATHS, CCD_OUT_DIR, CCD_AUTH_USER/PASS
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const base = process.env.CCD_E2E_BASE_URL || 'http://127.0.0.1:8080';
const width = Number(process.env.CCD_VIEWPORT_W || 1365);
const height = Number(process.env.CCD_VIEWPORT_H || 900);
const paths = (process.env.CCD_PATHS || '/,/sobre/,/blog/,/servicos/,/clipping/,/contato/,/diabetes/,/?s=glicemia').split(',');
const outDir = process.env.CCD_OUT_DIR || path.join('local-baseline-raw', 'header-stability');
const authUser = process.env.CCD_AUTH_USER || process.env.CCD_STAGING_HTTP_USER || '';
const authPass = process.env.CCD_AUTH_PASS || process.env.CCD_STAGING_HTTP_PASS || '';

fs.mkdirSync(outDir, { recursive: true });

const measureFn = () => {
  const box = (el) => {
    if (!el) return null;
    const r = el.getBoundingClientRect();
    return {
      x: Math.round(r.x * 10) / 10,
      y: Math.round(r.y * 10) / 10,
      w: Math.round(r.width * 10) / 10,
      h: Math.round(r.height * 10) / 10,
    };
  };
  const q = (s) => document.querySelector(s);
  const logoImg = q('.custom-logo, .logo img, .custom-logo-link img');
  const menuLinks = Array.from(
    document.querySelectorAll('#main_menu > li > a, ul.main-menu > li > a')
  ).slice(0, 8);
  return {
    header: box(q('#page-top .navigation-bar, .navigation-bar')),
    logo: box(logoImg),
    logoNatural: logoImg
      ? { nw: logoImg.naturalWidth, nh: logoImg.naturalHeight, complete: logoImg.complete }
      : null,
    buscar: box(q('.ccd-nav-search__toggle')),
    offcanvas: box(q('.hamburger, .menu-toggle, button.navbar-toggle, .force-close-on-mobile')),
    menuItems: menuLinks.map((a) => ({
      text: (a.textContent || '').trim().slice(0, 24),
      box: box(a),
    })),
    menu0: box(menuLinks[0] || null),
    headerH: q('#page-top, .header-top')
      ? Math.round(q('#page-top, .header-top').getBoundingClientRect().height * 10) / 10
      : null,
    pad: getComputedStyle(q('.header-homepage, .header') || document.body).paddingTop,
    font: q('#main_menu > li > a')
      ? getComputedStyle(q('#main_menu > li > a')).fontFamily.slice(0, 64)
      : null,
    fontSize: q('#main_menu > li > a')
      ? getComputedStyle(q('#main_menu > li > a')).fontSize
      : null,
    offsetVar: getComputedStyle(document.documentElement).getPropertyValue('--ccd-header-offset').trim(),
    deploySha: document.querySelector('meta[name="ccd-deploy-sha"]')?.content || null,
  };
};

const deltaBox = (a, b) => {
  if (!a || !b) return null;
  return {
    dx: +(b.x - a.x).toFixed(1),
    dy: +(b.y - a.y).toFixed(1),
    dw: +(b.w - a.w).toFixed(1),
    dh: +(b.h - a.h).toFixed(1),
    maxAbs: Math.max(
      Math.abs(b.x - a.x),
      Math.abs(b.y - a.y),
      Math.abs(b.w - a.w),
      Math.abs(b.h - a.h)
    ),
  };
};

const browser = await chromium.launch();
const context = await browser.newContext({
  viewport: { width, height },
  httpCredentials:
    authUser && authPass ? { username: authUser, password: authPass } : undefined,
});
const page = await context.newPage();

await page.addInitScript(() => {
  window.__ccdCls = [];
  try {
    const po = new PerformanceObserver((list) => {
      for (const e of list.getEntries()) {
        if (e.hadRecentInput) continue;
        window.__ccdCls.push({
          v: e.value,
          t: e.startTime,
          n: e.name,
        });
      }
    });
    po.observe({ type: 'layout-shift', buffered: true });
  } catch (_) {
    /* ignore */
  }
});

const rows = [];
let baselineLate = null;

for (const p of paths) {
  const sep = p.includes('?') ? '&' : '?';
  const url = `${base}${p}${sep}ccdnocache=${Date.now()}`;
  const slug = p.replace(/[/?=&]/g, '_').replace(/^_+|_+$/g, '') || 'home';

  await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 60000 });
  const early = await page.evaluate(measureFn);
  await page.screenshot({
    path: path.join(outDir, `${width}w-${slug}-early.png`),
    clip: { x: 0, y: 0, width, height: Math.min(160, height) },
  });
  await page.waitForTimeout(1200);
  const late = await page.evaluate(measureFn);
  const cls = await page.evaluate(() => window.__ccdCls || []);
  await page.screenshot({
    path: path.join(outDir, `${width}w-${slug}-late.png`),
    clip: { x: 0, y: 0, width, height: Math.min(160, height) },
  });

  const earlyLate = {
    header: deltaBox(early.header, late.header),
    logo: deltaBox(early.logo, late.logo),
    buscar: deltaBox(early.buscar, late.buscar),
    menu0: deltaBox(early.menu0, late.menu0),
    headerH: late.headerH != null && early.headerH != null ? +(late.headerH - early.headerH).toFixed(1) : null,
    pad: `${early.pad}->${late.pad}`,
    offsetVar: `${early.offsetVar}->${late.offsetVar}`,
    font: `${early.font}->${late.font}`,
  };

  const vsHome =
    baselineLate == null
      ? null
      : {
          header: deltaBox(baselineLate.header, late.header),
          logo: deltaBox(baselineLate.logo, late.logo),
          buscar: deltaBox(baselineLate.buscar, late.buscar),
          menu0: deltaBox(baselineLate.menu0, late.menu0),
          headerH:
            late.headerH != null && baselineLate.headerH != null
              ? +(late.headerH - baselineLate.headerH).toFixed(1)
              : null,
        };

  if (baselineLate == null) baselineLate = late;

  const clsSum = cls.reduce((s, x) => s + (x.v || 0), 0);
  rows.push({
    path: p,
    early,
    late,
    earlyLate,
    vsHome,
    clsSum: +clsSum.toFixed(4),
    clsEntries: cls.slice(0, 12),
  });
}

const summary = {
  base,
  width,
  height,
  outDir,
  maxEarlyLate: Math.max(
    0,
    ...rows.flatMap((r) =>
      ['header', 'logo', 'buscar', 'menu0']
        .map((k) => r.earlyLate?.[k]?.maxAbs)
        .filter((n) => typeof n === 'number')
    )
  ),
  maxVsHome: Math.max(
    0,
    ...rows
      .filter((r) => r.vsHome)
      .flatMap((r) =>
        ['header', 'logo', 'buscar', 'menu0']
          .map((k) => r.vsHome?.[k]?.maxAbs)
          .filter((n) => typeof n === 'number')
      )
  ),
  rows,
};

const outFile = path.join(outDir, `measure-${width}w.json`);
fs.writeFileSync(outFile, JSON.stringify(summary, null, 2));
console.log(JSON.stringify({ outFile, maxEarlyLate: summary.maxEarlyLate, maxVsHome: summary.maxVsHome }, null, 2));
await browser.close();
