/**
 * Contraste AA MEDIDO (não estimado): pares de cor lidos do DOM renderizado (computed style),
 * com composição de alfa sobre o fundo efetivo; para o hero (texto sobre imagem), amostra os
 * pixels reais atrás do texto via screenshot (pior caso = 5º percentil de luminância do fundo).
 * Uso: node scripts/contrast-audit.mjs <alvo> <rotulo>
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const target = (process.argv[2] || 'http://localhost:8080').replace(/\/$/, '');
const label = process.argv[3] || (/railway/.test(target) ? 'staging' : 'local');
const outDir = path.resolve(__dirname, `../../local-baseline-raw/header-baseline/contrast/${label}`);
fs.mkdirSync(outDir, { recursive: true });
const headers =
  /railway/.test(target) && process.env.CCD_STAGING_HTTP_USER
    ? {
        Authorization:
          'Basic ' +
          Buffer.from(`${process.env.CCD_STAGING_HTTP_USER}:${process.env.CCD_STAGING_HTTP_PASS}`).toString('base64'),
      }
    : {};

const lin = (c) => {
  c /= 255;
  return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
};
const lum = ([r, g, b]) => 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
const ratio = (a, b) => {
  const [hi, lo] = lum(a) >= lum(b) ? [a, b] : [b, a];
  return (lum(hi) + 0.05) / (lum(lo) + 0.05);
};
const parse = (s) => {
  const m = s.match(/rgba?\(([^)]+)\)/);
  if (!m) return null;
  const p = m[1].split(',').map((x) => parseFloat(x));
  return { rgb: p.slice(0, 3), a: p.length > 3 ? p[3] : 1 };
};
const over = (fg, bg) => fg.rgb.map((c, i) => Math.round(c * fg.a + bg[i] * (1 - fg.a)));
const f1 = (n) => Math.round(n * 100) / 100;

/** PNG (RGBA 8-bit, sem interlace) -> pixels. Suficiente para screenshots do Chromium. */
function decodePng(buf) {
  let off = 8;
  let w = 0;
  let h = 0;
  let ctype = 6;
  const idat = [];
  while (off < buf.length) {
    const len = buf.readUInt32BE(off);
    const type = buf.toString('ascii', off + 4, off + 8);
    const data = buf.subarray(off + 8, off + 8 + len);
    if (type === 'IHDR') {
      w = data.readUInt32BE(0);
      h = data.readUInt32BE(4);
      ctype = data[9];
    } else if (type === 'IDAT') idat.push(data);
    off += 12 + len;
  }
  const raw = zlib.inflateSync(Buffer.concat(idat));
  const bpp = ctype === 6 ? 4 : 3; // 6 = RGBA, 2 = RGB (Playwright/Chromium)
  const stride = w * bpp;
  const px = Buffer.alloc(h * stride);
  for (let y = 0; y < h; y++) {
    const f = raw[y * (stride + 1)];
    const row = raw.subarray(y * (stride + 1) + 1, (y + 1) * (stride + 1));
    for (let x = 0; x < stride; x++) {
      const a = x >= bpp ? px[y * stride + x - bpp] : 0;
      const b = y > 0 ? px[(y - 1) * stride + x] : 0;
      const c = x >= bpp && y > 0 ? px[(y - 1) * stride + x - bpp] : 0;
      let v = row[x];
      if (f === 1) v += a;
      else if (f === 2) v += b;
      else if (f === 3) v += (a + b) >> 1;
      else if (f === 4) {
        const p = a + b - c;
        const pa = Math.abs(p - a);
        const pb = Math.abs(p - b);
        const pc = Math.abs(p - c);
        v += pa <= pb && pa <= pc ? a : pb <= pc ? b : c;
      }
      px[y * stride + x] = v & 255;
    }
  }
  return { w, h, px, bpp };
}

const browser = await chromium.launch({ headless: true });
const ctx = await browser.newContext({ extraHTTPHeaders: headers, viewport: { width: 1440, height: 900 } });
const rows = [];

async function pair(page, name, selector, opts = {}) {
  const r = await page.evaluate(
    ({ selector, prop, bgProp }) => {
      const el = document.querySelector(selector);
      if (!el) return null;
      const cs = getComputedStyle(el);
      // fundo efetivo: primeiro ancestral com alfa > 0 (compondo alfas parciais)
      const stack = [];
      for (let n = el; n; n = n.parentElement) {
        const bg = getComputedStyle(n).backgroundColor;
        stack.push(bg);
        const m = bg.match(/rgba?\(([^)]+)\)/);
        const a = m ? (m[1].split(',').length > 3 ? parseFloat(m[1].split(',')[3]) : 1) : 0;
        if (a === 1) break;
      }
      return { fg: cs[prop], bgStack: stack, bgProp: bgProp ? cs[bgProp] : null, fontSize: cs.fontSize, fontWeight: cs.fontWeight };
    },
    { selector, prop: opts.prop || 'color', bgProp: opts.bgProp || null }
  );
  if (!r) {
    rows.push({ name, selector, error: 'elemento não encontrado' });
    return;
  }
  let bg = [255, 255, 255];
  for (const s of r.bgStack.reverse()) {
    const p = parse(s);
    if (p && p.a > 0) bg = over(p, bg);
  }
  if (opts.bgOverride) bg = opts.bgOverride;
  const fgp = parse(r.fg);
  const fg = fgp.a < 1 ? over(fgp, bg) : fgp.rgb;
  const cr = ratio(fg, bg);
  const size = parseFloat(r.fontSize);
  const large = size >= 24 || (size >= 18.66 && parseInt(r.fontWeight, 10) >= 700);
  const need = opts.nonText ? 3 : large ? 3 : 4.5;
  rows.push({ name, selector, fg: fg.join(','), bg: bg.join(','), ratio: f1(cr), need, pass: cr >= need, size: r.fontSize, weight: r.fontWeight });
}

// --- Home: hero (texto sobre imagem) ---
const page = await ctx.newPage();
await page.goto(`${target}/?ct=1`, { waitUntil: 'networkidle' });
await page.evaluate(() => document.fonts.ready);
await page.evaluate(() =>
  document
    .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
    .forEach((e) => (e.style.display = 'none'))
);
await page.waitForTimeout(800);

async function heroSample(selector, name) {
  const info = await page.evaluate((sel) => {
    const el = document.querySelector(sel);
    if (!el) return null;
    const r = el.getBoundingClientRect();
    const cs = getComputedStyle(el);
    const rg = document.createRange();
    rg.selectNodeContents(el);
    const rects = Array.from(rg.getClientRects()).map((q) => ({ x: q.x, y: q.y + window.scrollY, w: q.width, h: q.height }));
    return { color: cs.color, rects, size: cs.fontSize, weight: cs.fontWeight, shadow: cs.textShadow };
  }, selector);
  if (!info || !info.rects.length) {
    rows.push({ name, selector, error: 'não encontrado' });
    return;
  }
  // Esconde o texto (color transparent + sem sombra) e amostra o fundo real atrás de cada linha de texto.
  await page.addStyleTag({ content: `${selector}, ${selector} *{visibility:hidden !important}` });
  await page.screenshot({ path: path.join(outDir, `${name.replace(/\W+/g, '_')}-sem-texto.png`) });
  const lums = [];
  for (const q of info.rects) {
    const buf = await page.screenshot({
      clip: { x: Math.max(0, q.x), y: q.y, width: Math.max(1, Math.min(q.w, 1440 - q.x)), height: Math.max(1, q.h) },
    });
    const { w, h, px, bpp } = decodePng(buf);
    for (let i = 0; i < w * h; i++) lums.push([px[i * bpp], px[i * bpp + 1], px[i * bpp + 2]]);
  }
  await page.reload({ waitUntil: 'networkidle' });
  await page.evaluate(() => document.fonts.ready);
  await page.evaluate(() =>
    document
      .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
      .forEach((e) => (e.style.display = 'none'))
  );
  const fgp = parse(info.color);
  const fg = fgp.rgb;
  const ratios = lums.map((bgp) => ratio(fg, bgp)).sort((a, b) => a - b);
  const p = (q) => ratios[Math.min(ratios.length - 1, Math.floor(q * ratios.length))];
  const size = parseFloat(info.size);
  const large = size >= 24 || (size >= 18.66 && parseInt(info.weight, 10) >= 700);
  const need = large ? 3 : 4.5;
  rows.push({
    name,
    selector,
    fg: fg.join(','),
    bg: `${lums.length}px amostrados atrás do texto`,
    ratio: f1(p(0.05)),
    ratioMin: f1(ratios[0]),
    ratioMedian: f1(p(0.5)),
    need,
    pass: p(0.05) >= need,
    size: info.size,
    weight: info.weight,
    fracBelow3: f1(ratios.filter((x) => x < 3).length / ratios.length),
    note: `fundo real com o text-shadow do tema mantido (sombra pintada, texto oculto); pixels do retângulo de cada linha`,
  });
}

await heroSample('.header-homepage .hero-title', 'hero título (fundo real, p5)');
await heroSample('.header-homepage .header-subtitle', 'hero subtítulo (fundo real, p5)');

await pair(page, 'menu item (cor padrão)', '#main_menu > li:not(.current-menu-item):not(.current_page_item) > a');
await pair(page, 'menu item ativo (#03a9f4)', '#main_menu > li.current-menu-item > a, #main_menu > li.current_page_item > a');
await pair(page, 'lupa ícone (fechada)', '.ccd-nav-search__toggle', {});
await page.close();

// --- Foco da busca (campo aberto) ---
const p2 = await ctx.newPage();
await p2.goto(`${target}/?ct=2`, { waitUntil: 'networkidle' });
await p2.evaluate(() =>
  document
    .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
    .forEach((e) => (e.style.display = 'none'))
);
const hasSearch = (await p2.locator('.ccd-nav-search__toggle:visible').count()) > 0; // produção ainda não tem a lupa
if (hasSearch) {
await p2.locator('.ccd-nav-search__toggle:visible').first().click();
await p2.waitForTimeout(700);
const focusInfo = await p2.evaluate(() => {
  const exp = Array.from(document.querySelectorAll('.ccd-nav-search__expand')).find((e) => e.getClientRects().length);
  const input = exp.querySelector('input');
  const cs = getComputedStyle(exp);
  const ics = getComputedStyle(input);
  return {
    focused: document.activeElement === input,
    border: cs.borderTopColor,
    borderW: cs.borderTopWidth,
    shadow: cs.boxShadow,
    inputColor: ics.color,
    inputBg: ics.backgroundColor,
    placeholder: getComputedStyle(input, '::placeholder').color,
    toggleOpen: getComputedStyle(document.querySelector('.ccd-nav-search.is-open .ccd-nav-search__toggle')).color,
    toggleBorder: getComputedStyle(document.querySelector('.ccd-nav-search.is-open .ccd-nav-search__toggle')).borderBottomColor,
  };
});
const white = [255, 255, 255];
const bor = parse(focusInfo.border);
const ringColor = parse((focusInfo.shadow.match(/rgba?\([^)]+\)/) || ['rgb(0,0,0)'])[0]);
rows.push({ name: 'busca: borda do campo em foco (não-texto, 3:1)', selector: '.ccd-nav-search__expand:focus-within', fg: bor.rgb.join(','), bg: '255,255,255', ratio: f1(ratio(bor.rgb, white)), need: 3, pass: ratio(bor.rgb, white) >= 3, note: `border ${focusInfo.borderW}, box-shadow ${focusInfo.shadow}` });
rows.push({ name: 'busca: anel interno (box-shadow inset) em foco', selector: '.ccd-nav-search__expand:focus-within', fg: ringColor.rgb.join(','), bg: '255,255,255', ratio: f1(ratio(ringColor.rgb, white)), need: 3, pass: ratio(ringColor.rgb, white) >= 3 });
const inc = parse(focusInfo.inputColor);
rows.push({ name: 'busca: texto digitado', selector: 'input', fg: inc.rgb.join(','), bg: '255,255,255', ratio: f1(ratio(inc.rgb, white)), need: 4.5, pass: ratio(inc.rgb, white) >= 4.5 });
const ph = parse(focusInfo.placeholder);
rows.push({ name: 'busca: placeholder', selector: 'input::placeholder', fg: ph.rgb.join(','), bg: '255,255,255', ratio: f1(ratio(ph.rgb, white)), need: 4.5, pass: ratio(ph.rgb, white) >= 4.5 });
const tc = parse(focusInfo.toggleOpen);
rows.push({ name: 'busca: ícone da lupa aberta (não-texto, 3:1)', selector: '.is-open .ccd-nav-search__toggle', fg: tc.rgb.join(','), bg: '255,255,255', ratio: f1(ratio(tc.rgb, white)), need: 3, pass: ratio(tc.rgb, white) >= 3 });
// Anel de foco do teclado (menu/lupa): outline 3px
await p2.keyboard.press('Escape');
await p2.keyboard.press('Tab');
const ring = await p2.evaluate(() => getComputedStyle(document.activeElement).outlineColor);
const rg = parse(ring);
rows.push({ name: 'anel de foco do teclado (outline, não-texto, 3:1)', selector: ':focus-visible', fg: rg.rgb.join(','), bg: '255,255,255', ratio: f1(ratio(rg.rgb, white)), need: 3, pass: ratio(rg.rgb, white) >= 3 });
// Botão buscar (resultados): texto branco
await p2.goto(`${target}/?s=zzzzinexistente999&ct=3`, { waitUntil: 'networkidle' });
await pair(p2, 'botão Buscar (página de busca): texto branco sobre fundo', '.ccd-search-form__submit', { bgOverride: undefined });
const btn = await p2.evaluate(() => {
  const b = document.querySelector('.ccd-search-form__submit');
  const cs = getComputedStyle(b);
  return { c: cs.color, bg: cs.backgroundColor };
});
const bf = parse(btn.c);
const bb = parse(btn.bg);
rows.pop();
rows.push({ name: 'botão Buscar (página de busca): texto sobre fundo do botão', selector: '.ccd-search-form__submit', fg: bf.rgb.join(','), bg: bb.rgb.join(','), ratio: f1(ratio(bf.rgb, bb.rgb)), need: 4.5, pass: ratio(bf.rgb, bb.rgb) >= 4.5 });
}
await p2.close();
await browser.close();

fs.writeFileSync(path.join(outDir, 'results.json'), JSON.stringify(rows, null, 2));
console.log('| item | fg | bg | razão | exigido | AA |');
console.log('|---|---|---|---|---|---|');
for (const r of rows) {
  if (r.error) console.log(`| ${r.name} | — | — | — | — | ${r.error} |`);
  else
    console.log(
      `| ${r.name} | ${r.fg} | ${r.bg} | ${r.ratio}${r.ratioMin ? ` (mín ${r.ratioMin}, mediana ${r.ratioMedian}, <3: ${r.fracBelow3})` : ''} | ${r.need} | ${r.pass ? 'OK' : 'FALHA'} |`
    );
}
