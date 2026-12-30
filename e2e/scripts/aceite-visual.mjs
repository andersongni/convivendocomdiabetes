/**
 * Evidências do aceite visual (menu ativo, gradiente do hero, cards): screenshots, geometria e contraste.
 * Uso: node scripts/aceite-visual.mjs <alvo> <rotulo> [css-de-teste.css] [secao=all|hero|menu|cards]
 * Saída: local-baseline-raw/aceite-visual/<rotulo>/
 *
 * Contraste do hero: esconde só os glifos (visibility:hidden) e amostra os pixels reais do fundo
 * atrás de cada linha de texto. Não conta contorno nem sombra do texto (pior caso).
 */
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const target = (process.argv[2] || 'http://localhost:8080').replace(/\/$/, '');
const label = process.argv[3] || 'local';
const extraCss = process.argv[4] && process.argv[4] !== '-' ? fs.readFileSync(process.argv[4], 'utf8') : '';
const only = process.argv[5] || 'all';
const want = (s) => only === 'all' || only === s;
const outDir = path.resolve(__dirname, `../../local-baseline-raw/aceite-visual/${label}`);
fs.mkdirSync(outDir, { recursive: true });

const POST = '/estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica/';
const menuPages = [
  ['home', '/'],
  ['blog', '/blog/'],
  ['categoria', '/diabetes/'],
  ['post', POST],
  ['contato', '/contato/'],
];
const extraPages = [
  ['sobre', '/sobre/'],
  ['portfolio', '/clipping/'],
  ['servicos', '/servicos/'],
  ['busca', '/?s=diabetes'],
  ['404', '/pagina-inexistente-ccd-xyz/'],
];
const cardPages = [
  ['blog', '/blog/'],
  ['categoria', '/diabetes/'],
  ['busca', '/?s=diabetes'],
  ['busca-sem-imagem', '/?s=cardiovascular+AVC'],
];
// Região aproximada do rosto (olhos, nariz e boca) em cada viewport, em px da página.
const heroViews = [
  { name: 'desktop', w: 1440, h: 900, face: { x: 400, y: 220, w: 150, h: 200 } },
  { name: 'mobile', w: 390, h: 844, face: { x: 160, y: 120, w: 110, h: 110 } },
  { name: 'mobile360', w: 360, h: 800, face: { x: 140, y: 120, w: 110, h: 110 } },
  { name: 'tablet', w: 1024, h: 900, face: null },
  { name: 'wide', w: 1912, h: 950, face: null },
];

const lin = (c) => ((c /= 255) <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
const lum = ([r, g, b]) => 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
const ratio = (a, b) => {
  const [x, y] = [lum(a), lum(b)].sort((m, n) => n - m);
  return Math.round(((x + 0.05) / (y + 0.05)) * 100) / 100;
};
const rgb = (s) => (s.match(/[\d.]+/g) || []).slice(0, 3).map(Number);

const browser = await chromium.launch({ headless: true });
const creds = /railway/.test(target)
  ? { httpCredentials: { username: process.env.CCD_STAGING_HTTP_USER, password: process.env.CCD_STAGING_HTTP_PASS, origin: target } }
  : {};
const decoder = await (await browser.newContext()).newPage();

async function open(w, h, url) {
  const ctx = await browser.newContext({ viewport: { width: w, height: h }, ...creds });
  const page = await ctx.newPage();
  await page.goto(target + url, { waitUntil: 'networkidle' });
  await page.addStyleTag({
    content: 'div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]{display:none!important}' + extraCss,
  });
  await page.evaluate(() => document.fonts.ready);
  await page.mouse.move(w - 1, h - 1);
  await page.waitForTimeout(600);
  return { ctx, page };
}

/** Estatísticas de contraste do branco contra os pixels de cada retângulo do PNG. */
async function sample(buf, rects) {
  return decoder.evaluate(
    async ({ b64, rects }) => {
      const img = new Image();
      img.src = 'data:image/png;base64,' + b64;
      await img.decode();
      const c = document.createElement('canvas');
      c.width = img.width;
      c.height = img.height;
      const g = c.getContext('2d');
      g.drawImage(img, 0, 0);
      const lut = Array.from({ length: 256 }, (_, i) => {
        const v = i / 255;
        return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
      });
      const L = (d, i) => 0.2126 * lut[d[i]] + 0.7152 * lut[d[i + 1]] + 0.0722 * lut[d[i + 2]];
      const ratios = [];
      let worstBlock = Infinity;
      let sum = 0;
      for (const r of rects) {
        const x = Math.max(0, Math.round(r.x));
        const y = Math.max(0, Math.round(r.y));
        const w = Math.min(img.width - x, Math.round(r.w));
        const h = Math.min(img.height - y, Math.round(r.h));
        if (w <= 0 || h <= 0) continue;
        const d = g.getImageData(x, y, w, h).data;
        for (let i = 0; i < d.length; i += 4) {
          const l = L(d, i);
          sum += l;
          ratios.push(1.05 / (l + 0.05));
        }
        // pior trecho: média de blocos 24x24 (evita que 1 pixel isolado defina o resultado)
        for (let by = 0; by < h; by += 24)
          for (let bx = 0; bx < w; bx += 24) {
            let s = 0;
            let n = 0;
            for (let yy = by; yy < Math.min(h, by + 24); yy++)
              for (let xx = bx; xx < Math.min(w, bx + 24); xx++) {
                s += L(d, (yy * w + xx) * 4);
                n++;
              }
            if (n > 100) worstBlock = Math.min(worstBlock, 1.05 / (s / n + 0.05));
          }
      }
      ratios.sort((a, b) => a - b);
      const f = (v) => Math.round(v * 100) / 100;
      const p = (q) => f(ratios[Math.min(ratios.length - 1, Math.floor(q * ratios.length))]);
      return {
        min: f(ratios[0]),
        p5: p(0.05),
        median: p(0.5),
        worstBlock: f(worstBlock),
        below3: f(ratios.filter((v) => v < 3).length / ratios.length),
        below45: f(ratios.filter((v) => v < 4.5).length / ratios.length),
        meanLum: Math.round((sum / ratios.length) * 1000) / 1000,
      };
    },
    { b64: buf.toString('base64'), rects }
  );
}

const result = { target, label, hero: {}, menu: {}, contrast: [], geometry: {}, cards: {} };

if (want('hero')) {
  for (const v of heroViews) {
    const { ctx, page } = await open(v.w, v.h, '/');
    await page.screenshot({ path: path.join(outDir, `home-${v.name}.png`) });
    const info = await page.evaluate(() => {
      const box = (e) => {
        const r = e.getBoundingClientRect();
        return { x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height) };
      };
      const hero = document.querySelector('.header-homepage');
      const cs = getComputedStyle(hero);
      const text = (sel) => {
        const e = hero.querySelector(sel);
        const rg = document.createRange();
        rg.selectNodeContents(e);
        const s = getComputedStyle(e);
        return {
          text: e.textContent.trim(),
          box: box(e),
          size: parseFloat(s.fontSize),
          weight: parseInt(s.fontWeight, 10),
          lines: Array.from(rg.getClientRects()).map((q) => ({ x: q.x, y: q.y, w: q.width, h: q.height })),
        };
      };
      return {
        hero: box(hero),
        image: cs.backgroundImage.replace(/^.*\/uploads\//, ''),
        position: cs.backgroundPosition,
        size: cs.backgroundSize,
        links: hero.querySelectorAll('a, button').length,
        title: text('.hero-title'),
        subtitle: text('.header-subtitle'),
      };
    });
    await page.addStyleTag({ content: '.header-homepage .hero-title, .header-homepage .header-subtitle{visibility:hidden!important}' });
    const bg = await page.screenshot({ path: path.join(outDir, `hero-fundo-${v.name}.png`) });
    for (const k of ['title', 'subtitle']) {
      const t = info[k];
      t.need = t.size >= 24 || (t.size >= 18.66 && t.weight >= 700) ? 3 : 4.5;
      t.contrast = await sample(bg, t.lines);
      delete t.lines;
      const c = t.contrast;
      console.log(`hero ${v.name} ${k} (${t.size}px, exige ${t.need}): min ${c.min} | pior bloco ${c.worstBlock} | p5 ${c.p5} | mediana ${c.median} | <3: ${c.below3} | <4.5: ${c.below45}`);
    }
    if (v.face) {
      info.faceLum = (await sample(bg, [v.face])).meanLum;
      console.log(`hero ${v.name} luminância média do rosto: ${info.faceLum}`);
    }
    result.hero[v.name] = info;
    await ctx.close();
  }
}

const readState = (sel) => {
  const e = document.querySelector(sel);
  const s = getComputedStyle(e);
  let bg = 'rgb(255, 255, 255)';
  for (let n = e; n; n = n.parentElement) {
    const c = getComputedStyle(n).backgroundColor;
    if (/^rgb\(/.test(c)) {
      bg = c;
      break;
    }
  }
  return { color: s.color, border: s.borderBottomColor, borderW: parseFloat(s.borderBottomWidth), outline: s.outlineColor, outlineW: parseFloat(s.outlineWidth), outlineStyle: s.outlineStyle, bg, focusVisible: e.matches(':focus-visible') };
};
function push(name, st, kind, focus) {
  const bg = rgb(st.bg);
  const row = { name, color: st.color, bg: st.bg, ratio: ratio(rgb(st.color), bg), need: kind === 'text' ? 4.5 : 3 };
  if (st.borderW > 0 && !/, 0\)$/.test(st.border)) Object.assign(row, { underline: st.border, underlineRatio: ratio(rgb(st.border), bg) });
  if (focus) Object.assign(row, { ring: st.outline, ringW: st.outlineW, ringRatio: ratio(rgb(st.outline), bg), focusVisible: st.focusVisible });
  result.contrast.push(row);
  console.log(`contraste ${name}: ${row.color} = ${row.ratio}` + (row.underline ? ` | sublinhado ${row.underlineRatio}` : '') + (focus ? ` | anel ${row.ringRatio} (${row.ringW}px)` : ''));
}

if (want('menu')) {
  for (const [name, url] of [...menuPages, ...extraPages]) {
    const { ctx, page } = await open(1440, 900, url);
    result.menu[name] = await page.evaluate(() =>
      Array.from(document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a'))
        .map((a) => ({ t: a.textContent.trim(), c: getComputedStyle(a).color, b: getComputedStyle(a).borderBottom, aria: a.getAttribute('aria-current') }))
        .filter((i) => i.c !== 'rgb(31, 42, 51)' || !i.b.startsWith('0px'))
    );
    console.log(`menu ${name}: ${result.menu[name].map((i) => `${i.t} ${i.c} [${i.b}] aria=${i.aria}`).join('; ') || '(nenhum ativo)'}`);
    if (menuPages.some(([n]) => n === name)) await page.screenshot({ path: path.join(outDir, `menu-${name}.png`), clip: { x: 0, y: 0, width: 1440, height: 110 } });
    if (name === 'home') {
      const act = '#main_menu > li:nth-child(1) > a';
      const oth = '#main_menu > li:nth-child(2) > a';
      const lupa = '#main_menu .ccd-nav-search__toggle';
      const st = (s) => page.evaluate(readState, s);
      push('item ativo', await st(act), 'text');
      push('item normal', await st(oth), 'text');
      push('lupa fechada', await st(lupa), 'icon');
      for (const [n, s, k] of [['hover item ativo', act, 'text'], ['hover item normal', oth, 'text'], ['hover lupa', lupa, 'icon']]) {
        await page.hover(s);
        await page.waitForTimeout(700);
        push(n, await st(s), k);
        if (s === oth) await page.screenshot({ path: path.join(outDir, 'menu-hover.png'), clip: { x: 0, y: 0, width: 1440, height: 110 } });
      }
      await page.mouse.move(700, 850);
      await page.evaluate(() => {
        document.querySelectorAll('#main_menu > li.hover').forEach((l) => l.classList.remove('hover'));
        document.querySelector('.custom-logo-link').focus();
      });
      await page.keyboard.press('Tab');
      await page.waitForTimeout(700);
      push('foco item ativo', await st(act), 'text', true);
      await page.keyboard.press('Tab');
      await page.waitForTimeout(700);
      push('foco item normal', await st(oth), 'text', true);
      await page.screenshot({ path: path.join(outDir, 'menu-foco.png'), clip: { x: 0, y: 0, width: 1440, height: 110 } });
      for (let i = 0; i < 5; i++) await page.keyboard.press('Tab');
      await page.waitForTimeout(700);
      push('foco lupa', await st(lupa), 'icon', true);
      await page.keyboard.press('Enter');
      await page.waitForTimeout(700);
      push('lupa aberta', await st(lupa), 'icon');
    }
    await ctx.close();
  }
  for (const w of [1912, 1440, 1280, 1024]) {
    for (const [name, url] of [['home', '/'], ['post', POST]]) {
      const { ctx, page } = await open(w, 900, url);
      result.geometry[`${name}-${w}`] = await page.evaluate(() => {
        const b = (e) => {
          const r = e.getBoundingClientRect();
          return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right };
        };
        const items = Array.from(document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a'));
        const s = getComputedStyle(items[0]);
        const boxes = items.map(b);
        return {
          logo: b(document.querySelector('.custom-logo')),
          headerH: b(document.querySelector('#page-top')).h,
          right: b(document.querySelector('#main_menu .ccd-nav-search__toggle')).r,
          font: `${s.fontFamily} ${s.fontSize} ${s.fontWeight} ${s.lineHeight} ${s.letterSpacing}`,
          gaps: boxes.slice(1).map((q, i) => q.x - boxes[i].r),
          items: boxes,
        };
      });
      await ctx.close();
    }
  }
}

if (want('cards')) {
  for (const [vp, w, h] of [['desktop', 1440, 900], ['mobile', 390, 844]]) {
    for (const [name, url] of cardPages) {
      const { ctx, page } = await open(w, h, url);
      await page.evaluate(async () => {
        const imgs = Array.from(document.querySelectorAll('.post-list img')).slice(0, 6);
        imgs.forEach((i) => (i.loading = 'eager'));
        await Promise.all(imgs.map((i) => i.decode().catch(() => {})));
      });
      await page.waitForTimeout(800);
      const m = await page.evaluate(() => {
        const cards = Array.from(document.querySelectorAll('.post-list > .post-list-item article.blog-post.card')).slice(0, 10);
        return cards.map((c) => {
          const r = c.getBoundingClientRect();
          const more = c.querySelector('.read-more');
          const mr = more.getBoundingClientRect();
          const rg = document.createRange();
          rg.selectNodeContents(more);
          const tr = rg.getBoundingClientRect();
          const af = getComputedStyle(more, '::after');
          const ms = getComputedStyle(more);
          const iconMid =
            af.position === 'absolute'
              ? mr.top + parseFloat(af.top) + parseFloat(af.height) / 2
              : mr.top + parseFloat(ms.paddingTop) + (mr.height - parseFloat(ms.paddingTop) - parseFloat(ms.paddingBottom)) / 2;
          const t = c.querySelector('.entry-title');
          const broken = [];
          const tw = document.createTreeWalker(t, NodeFilter.SHOW_TEXT);
          for (let n = tw.nextNode(); n; n = tw.nextNode()) {
            for (const mt of n.data.matchAll(/[^\s\-–—\/]+/g)) {
              const q = document.createRange();
              q.setStart(n, mt.index);
              q.setEnd(n, mt.index + mt[0].length);
              if (new Set(Array.from(q.getClientRects()).filter((z) => z.width > 0).map((z) => Math.round(z.top))).size > 1) broken.push(mt[0]);
            }
          }
          const th = c.querySelector('.post-thumbnail').getBoundingClientRect();
          return {
            x: Math.round(r.x), y: Math.round(r.y + scrollY), w: Math.round(r.width), h: Math.round(r.height),
            thumbH: Math.round(th.height),
            moreGap: Math.round(r.bottom - mr.bottom),
            iconOffset: Math.round((iconMid - (tr.top + tr.height / 2)) * 10) / 10,
            titleSize: getComputedStyle(t).fontSize, titleW: Math.round(t.getBoundingClientRect().width),
            broken,
          };
        });
      });
      result.cards[`${name}-${vp}`] = m;
      console.log(`cards ${name} ${vp}: alturas ${m.map((c) => c.h).join(',')} | topos ${m.map((c) => c.y).join(',')} | base→Leia mais ${[...new Set(m.map((c) => c.moreGap))]} | » ${m[0].iconOffset}px | título ${m[0].titleSize}/${m[0].titleW}px | quebradas: ${m.flatMap((c) => c.broken).join(',') || 'nenhuma'}`);
      await page.addStyleTag({ content: '#page-top{visibility:hidden!important}' });
      const top = m[0].y - 20;
      const last = m[Math.min(m.length - 1, vp === 'desktop' ? 3 : 1)];
      await page.screenshot({ path: path.join(outDir, `cards-${name}-${vp}.png`), fullPage: true, clip: { x: 0, y: top, width: w, height: last.y + last.h - top + 20 } });
      await ctx.close();
    }
  }
}

await browser.close();
fs.writeFileSync(path.join(outDir, 'results.json'), JSON.stringify(result, null, 2));
