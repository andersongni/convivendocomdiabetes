/**
 * Paridade do menu fechado: produção x alvo (staging/local), descontando a largura da lupa.
 * Uso: node scripts/measure-parity.mjs <alvo> [rotulo]
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const outDir = path.resolve(__dirname, '../../local-baseline-raw/header-baseline/parity');
fs.mkdirSync(outDir, { recursive: true });

const target = (process.argv[2] || 'http://127.0.0.1:8080').replace(/\/$/, '');
const label = process.argv[3] || (/railway/.test(target) ? 'staging' : 'local');
const prod = 'https://convivendocomdiabetes.com';
const widths = [1912, 1440, 1280, 1024];
const headers =
  /railway/.test(target) && process.env.CCD_STAGING_HTTP_USER
    ? {
        Authorization:
          'Basic ' +
          Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64'),
      }
    : {};

const r1 = (n) => Math.round(n * 10) / 10;

async function measure(browser, base, width, hdr) {
  const ctx = await browser.newContext({ extraHTTPHeaders: hdr });
  const page = await ctx.newPage();
  await page.setViewportSize({ width, height: 900 });
  await page.goto(`${base}/?par=${width}`, { waitUntil: 'networkidle' });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(1200);
  const m = await page.evaluate(() => {
    const box = (el) => {
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom, cy: r.y + r.height / 2 };
    };
    const items = [...document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a')].map((a) => {
      const c = getComputedStyle(a);
      return {
        t: a.textContent.trim(),
        box: box(a),
        fs: c.fontSize,
        fw: c.fontWeight,
        lh: c.lineHeight,
        ls: c.letterSpacing,
        ff: c.fontFamily.split(',')[0],
      };
    });
    const tog = document.querySelector('#main_menu .ccd-nav-search__toggle');
    return {
      logo: box(document.querySelector('.custom-logo')),
      header: box(document.querySelector('#page-top')),
      nav: box(document.querySelector('.navigation-wrapper')),
      menu: box(document.querySelector('#main_menu')),
      items,
      lupa: box(tog),
    };
  });
  await ctx.close();
  return m;
}

const browser = await chromium.launch({ headless: true });
const rows = [];
for (const w of widths) {
  const p = await measure(browser, prod, w, {});
  const t = await measure(browser, target, w, headers);
  const lupaW = t.lupa ? t.lupa.w : 0;
  const d = (a, b) => r1(a - b);
  const items = p.items.map((pi, i) => {
    const ti = t.items[i];
    return {
      t: pi.t,
      dX: d(ti.box.x + lupaW, pi.box.x), // alvo deslocado pela lupa
      dW: d(ti.box.w, pi.box.w),
      dH: d(ti.box.h, pi.box.h),
      dCy: d(ti.box.cy, pi.box.cy),
      dBottom: d(ti.box.b, pi.box.b),
      font: ti.fs === pi.fs && ti.fw === pi.fw && ti.ls === pi.ls && ti.lh === pi.lh && ti.ff === pi.ff,
      prodFont: `${pi.fs}/${pi.fw}/${pi.lh}/${pi.ls}`,
      tgtFont: `${ti.fs}/${ti.fw}/${ti.lh}/${ti.ls}`,
    };
  });
  const gaps = (m) => m.items.slice(1).map((it, i) => r1(it.box.x - m.items[i].box.r));
  const row = {
    width: w,
    logo: { dW: d(t.logo.w, p.logo.w), dH: d(t.logo.h, p.logo.h), dX: d(t.logo.x, p.logo.x), dY: d(t.logo.y, p.logo.y) },
    headerH: { prod: r1(p.header.h), tgt: r1(t.header.h), d: d(t.header.h, p.header.h) },
    navRight: { prod: r1(p.nav.r), tgt: r1(t.nav.r), d: d(t.nav.r, p.nav.r) },
    lupa: t.lupa && { x: r1(t.lupa.x), w: r1(t.lupa.w), h: r1(t.lupa.h), r: r1(t.lupa.r), cy: r1(t.lupa.cy), dRightVsNav: d(t.lupa.r, t.nav.r) },
    gapsProd: gaps(p),
    gapsTgt: gaps(t),
    items,
  };
  rows.push(row);
  const worst = Math.max(...items.flatMap((i) => [Math.abs(i.dX), Math.abs(i.dW), Math.abs(i.dH), Math.abs(i.dCy)]));
  console.log(
    w,
    'logo',
    JSON.stringify(row.logo),
    'hdr',
    row.headerH.d,
    'navR',
    row.navRight.d,
    'lupaR-navR',
    row.lupa?.dRightVsNav,
    'worstItemDelta',
    r1(worst),
    'fontOK',
    items.every((i) => i.font)
  );
}
fs.writeFileSync(path.join(outDir, `parity-${label}.json`), JSON.stringify({ target, rows }, null, 2));
await browser.close();
