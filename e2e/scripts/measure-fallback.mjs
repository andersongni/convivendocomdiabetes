/**
 * Contrato do fallback da busca (< 1167px): medições fechado/aberto/fechado em cada largura,
 * sem overlay, sem item coberto, sem overflow, logo/fonte intactos, fechar restaura o estado exato.
 * Uso: node scripts/measure-fallback.mjs [alvo] [rotulo]
 * Saída: local-baseline-raw/header-baseline/fallback/<rotulo>/{results.json,<w>-closed.png,<w>-open.png}
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const target = (process.argv[2] || 'http://localhost:8080').replace(/\/$/, '');
const label = process.argv[3] || (/railway/.test(target) ? 'staging' : 'local');
const outDir = path.resolve(__dirname, `../../local-baseline-raw/header-baseline/fallback/${label}`);
fs.mkdirSync(outDir, { recursive: true });

const widths = (process.env.CCD_WIDTHS || '1280,1170,1167,1166,1100,1024,900,768,767,430,390,360')
  .split(',')
  .map(Number);
const headers =
  /railway/.test(target) && process.env.CCD_STAGING_HTTP_USER
    ? {
        Authorization:
          'Basic ' +
          Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64'),
      }
    : {};

const r1 = (n) => Math.round(n * 10) / 10;

/** Estado geométrico do header (tudo que deve voltar idêntico ao fechar). */
function snapshot() {
  const box = (el) => {
    if (!el) return null;
    const r = el.getBoundingClientRect();
    return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom };
  };
  const vis = (el) => !!el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
  const toggle = Array.from(document.querySelectorAll('.ccd-nav-search__toggle')).find(vis) || null;
  const items = Array.from(document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a')).filter(vis);
  const hamb = Array.from(document.querySelectorAll('.navigation-wrapper .offcanvas_menu_toggle, a.mobile-menu-toggle, .menu-toggle, [data-component="offcanvas"]')).find(vis) || null;
  const header = document.querySelector('#page-top .navigation-bar') || document.querySelector('.navigation-bar');
  const wrapper = document.querySelector('#page-top .navigation-wrapper') || document.querySelector('.navigation-wrapper');
  const logo = document.querySelector('.custom-logo');
  const shell = toggle ? toggle.closest('.ccd-nav-search') : null;
  const expand = shell ? shell.querySelector('.ccd-nav-search__expand') : null;
  const fs0 = items[0] ? getComputedStyle(items[0]) : null;
  return {
    toggleOpen: toggle ? toggle.getAttribute('aria-expanded') : null,
    logo: box(logo),
    header: box(header),
    wrapper: box(wrapper),
    headerH: document.querySelector('#page-top') ? document.querySelector('#page-top').getBoundingClientRect().height : null,
    items: items.map((a) => box(a)),
    hamb: box(hamb),
    toggle: box(toggle),
    expand: box(expand),
    expandPos: expand ? getComputedStyle(expand).position : null,
    shellFlex: shell ? getComputedStyle(shell).flex : null,
    font: fs0 ? `${fs0.fontSize}/${fs0.fontWeight}/${fs0.lineHeight}` : null,
    overflowX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
  };
}

function intersects(a, b) {
  if (!a || !b) return false;
  const w = Math.min(a.r, b.r) - Math.max(a.x, b.x);
  const h = Math.min(a.b, b.b) - Math.max(a.y, b.y);
  return w > 0.5 && h > 0.5;
}

function diffBoxes(a, b) {
  const keys = ['x', 'y', 'w', 'h'];
  let worst = 0;
  const cmp = (p, q) => {
    if (!p || !q) return;
    for (const k of keys) worst = Math.max(worst, Math.abs(p[k] - q[k]));
  };
  cmp(a.logo, b.logo);
  cmp(a.header, b.header);
  cmp(a.toggle, b.toggle);
  cmp(a.hamb, b.hamb);
  (a.items || []).forEach((it, i) => cmp(it, (b.items || [])[i]));
  worst = Math.max(worst, Math.abs((a.headerH || 0) - (b.headerH || 0)));
  return r1(worst);
}

const browser = await chromium.launch({ headless: true });
const results = [];
for (const width of widths) {
  const ctx = await browser.newContext({ extraHTTPHeaders: headers, viewport: { width, height: 800 } });
  const page = await ctx.newPage();
  await page.goto(`${target}/?fb=${width}`, { waitUntil: 'networkidle' });
  await page.evaluate(() => document.fonts.ready);
  await page.evaluate(() =>
    document
      .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
      .forEach((e) => (e.style.display = 'none'))
  );
  await page.waitForTimeout(800);
  const clip = { x: 0, y: 0, width, height: Math.min(360, 800) };

  const closed = await page.evaluate(snapshot);
  await page.screenshot({ path: path.join(outDir, `${width}-closed.png`), clip });

  // Abrir (clique na lupa visível).
  const toggle = page.locator('.ccd-nav-search__toggle:visible').first();
  await toggle.click();
  await page.waitForTimeout(900);
  const open = await page.evaluate(snapshot);
  const activeIsInput = await page.evaluate(
    () => document.activeElement && document.activeElement.classList.contains('ccd-search-form__input') || document.activeElement?.type === 'search'
  );
  await page.screenshot({ path: path.join(outDir, `${width}-open.png`), clip });

  // Sem item coberto, sem overlay.
  const covered = (open.items || []).map((it) => intersects(it, open.expand)).some(Boolean);
  const elAtCenter = await page.evaluate(() => {
    const exp = Array.from(document.querySelectorAll('.ccd-nav-search__expand')).find((e) => e.getClientRects().length);
    if (!exp) return null;
    const r = exp.getBoundingClientRect();
    const el = document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2);
    return el ? el.closest('.ccd-nav-search__expand') !== null : false;
  });
  const secondLine = !!(open.toggle && closed.toggle && open.toggle.y > closed.toggle.y + 10);
  const itemShift = r1(Math.max(0, ...(closed.items || []).map((it, i) => (open.items[i] ? Math.max(Math.abs(it.x - open.items[i].x), Math.abs(it.y - open.items[i].y)) : 0))));

  // Digitar, fechar com Esc → restaura e devolve o foco à lupa.
  await page.keyboard.type('glicemia');
  await page.keyboard.press('Escape');
  await page.waitForTimeout(700);
  const afterEsc = await page.evaluate(snapshot);
  const focusOnToggle = await page.evaluate(() => document.activeElement && document.activeElement.classList.contains('ccd-nav-search__toggle'));

  // Reabrir e fechar por clique fora.
  await toggle.click();
  await page.waitForTimeout(700);
  const termKept = await page.evaluate(() => {
    const i = Array.from(document.querySelectorAll('.ccd-nav-search__expand input')).find((e) => e.getClientRects().length);
    return i ? i.value : null;
  });
  await page.mouse.click(Math.max(4, Math.floor(width / 2)), 700);
  await page.waitForTimeout(700);
  const afterOutside = await page.evaluate(snapshot);

  results.push({
    width,
    closed,
    open,
    inlineOrSecondLine: width < 768 ? 'linha própria (mobile)' : secondLine ? 'linha seguinte' : 'mesma linha (inline)',
    itemShiftWhileOpen: itemShift,
    headerGrowth: r1((open.headerH || 0) - (closed.headerH || 0)),
    covered,
    overlayFree: open.expandPos !== 'absolute' && open.expandPos !== 'fixed' && elAtCenter === true,
    overflowOpen: open.overflowX,
    logoSame: closed.logo && open.logo ? Math.abs(closed.logo.w - open.logo.w) < 0.5 && Math.abs(closed.logo.h - open.logo.h) < 0.5 : null,
    fontSame: closed.font === open.font,
    inputFocused: !!activeIsInput,
    restoreEscDelta: diffBoxes(closed, afterEsc),
    escState: afterEsc.toggleOpen,
    focusOnToggleAfterEsc: !!focusOnToggle,
    termKept,
    restoreOutsideDelta: diffBoxes(closed, afterOutside),
    outsideState: afterOutside.toggleOpen,
  });
  await ctx.close();
}
await browser.close();

fs.writeFileSync(path.join(outDir, 'results.json'), JSON.stringify(results, null, 2));
console.log('| w | modo | itens deslocados (px) | header +px | coberto | overlay-free | overflow | logo igual | fonte igual | input foco | Esc Δ | foco lupa | cliqueFora Δ | termo |');
console.log('|---|---|---|---|---|---|---|---|---|---|---|---|---|---|');
for (const r of results) {
  console.log(
    `| ${r.width} | ${r.inlineOrSecondLine} | ${r.itemShiftWhileOpen} | ${r.headerGrowth} | ${r.covered ? 'SIM' : 'não'} | ${r.overlayFree ? 'ok' : 'FALHA'} | ${r.overflowOpen} | ${r.logoSame ? 'sim' : 'NÃO'} | ${r.fontSame ? 'sim' : 'NÃO'} | ${r.inputFocused ? 'sim' : 'NÃO'} | ${r.restoreEscDelta} (${r.escState}) | ${r.focusOnToggleAfterEsc ? 'sim' : 'NÃO'} | ${r.restoreOutsideDelta} (${r.outsideState}) | ${r.termKept} |`
  );
}
