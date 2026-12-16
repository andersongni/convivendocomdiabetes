import { test, expect, type Page } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const outDir = path.resolve(
  process.env.CCD_OUT_DIR || path.join('..', 'local-baseline-raw', 'header-baseline', 'e2e-shots')
);
fs.mkdirSync(outDir, { recursive: true });

test.skip(
  process.env.CCD_E2E_MINIMAL_SEED === '1',
  'depende de conteúdo/menu/WPForms reais (local e staging); o seed mínimo do CI não os tem'
);

async function prepare(page: Page, w: number, h = 800) {
  await page.setViewportSize({ width: w, height: h });
  await page.goto(`/?navfb=${w}`, { waitUntil: 'networkidle' });
  await page.evaluate(() =>
    document
      .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
      .forEach((e) => ((e as HTMLElement).style.display = 'none'))
  );
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(400);
}

type Box = { x: number; y: number; w: number; h: number; r: number; b: number };

function geometry(page: Page) {
  return page.evaluate(() => {
    const box = (el: Element | null) => {
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom };
    };
    const vis = (el: Element | null) => !!el && el.getClientRects().length > 0;
    const toggle = Array.from(document.querySelectorAll('.ccd-nav-search__toggle')).find(vis) || null;
    const items = Array.from(document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a')).filter(vis);
    const expand = toggle?.closest('.ccd-nav-search')?.querySelector('.ccd-nav-search__expand') || null;
    return {
      logo: box(document.querySelector('.custom-logo')),
      headerH: document.querySelector('#page-top')!.getBoundingClientRect().height,
      toggle: box(toggle),
      expand: box(expand),
      expandPos: expand ? getComputedStyle(expand).position : null,
      items: items.map((a) => box(a)),
      ulRight: document.querySelector('#main_menu')!.getBoundingClientRect().right,
      overflowX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
      font: items[0] ? getComputedStyle(items[0]).fontSize : null,
    };
  });
}

const near = (a: number, b: number, tol = 0.6) => Math.abs(a - b) <= tol;

function intersects(a: Box | null, b: Box | null) {
  if (!a || !b) return false;
  return Math.min(a.r, b.r) - Math.max(a.x, b.x) > 0.5 && Math.min(a.b, b.b) - Math.max(a.y, b.y) > 0.5;
}

test.describe('foco visível por teclado no menu (desktop 1440)', () => {
  test('Tab percorre todos os itens e a lupa com anel de foco visível e não recortado', async ({ page }) => {
    await prepare(page, 1440, 900);
    const labels: string[] = [];
    const seen = new Set<string>();
    for (let i = 0; i < 20; i++) {
      await page.keyboard.press('Tab');
      const info = await page.evaluate(() => {
        const a = document.activeElement as HTMLElement | null;
        if (!a) return null;
        const inMenu = !!a.closest('#main_menu');
        const cs = getComputedStyle(a);
        const r = a.getBoundingClientRect();
        const ow = parseFloat(cs.outlineWidth) || 0;
        const oo = parseFloat(cs.outlineOffset) || 0;
        const grow = Math.max(0, ow + oo); // borda externa do anel em relação à caixa
        const ring = { x: r.x - grow, y: r.y - grow, r: r.right + grow, b: r.bottom + grow };
        // anel recortado por ancestral com overflow != visible?
        let clipped = false;
        for (let p = a.parentElement; p; p = p.parentElement) {
          const pcs = getComputedStyle(p);
          if (/(hidden|clip|auto|scroll)/.test(pcs.overflowX + pcs.overflowY)) {
            const pr = p.getBoundingClientRect();
            if (ring.x < pr.x - 0.5 || ring.r > pr.right + 0.5 || ring.y < pr.y - 0.5 || ring.b > pr.bottom + 0.5) {
              clipped = true;
            }
          }
        }
        return {
          inMenu,
          label: (a.getAttribute('aria-label') || a.textContent || '').trim().replace(/\s+/g, ' '),
          focusVisible: a.matches(':focus-visible'),
          outlineStyle: cs.outlineStyle,
          outlineWidth: ow,
          outlineColor: cs.outlineColor,
          clipped,
        };
      });
      if (!info || !info.inMenu) continue;
      if (seen.has(info.label)) continue;
      seen.add(info.label);
      labels.push(info.label);
      expect(info.focusVisible, `${info.label}: :focus-visible`).toBe(true);
      expect(info.outlineStyle, `${info.label}: outline-style`).not.toBe('none');
      expect(info.outlineWidth, `${info.label}: outline-width`).toBeGreaterThanOrEqual(2);
      expect(info.outlineColor, `${info.label}: outline-color`).not.toMatch(/rgba\(0, 0, 0, 0\)|transparent/);
      expect(info.clipped, `${info.label}: anel recortado por overflow`).toBe(false);
      const box = await page.evaluate(() => {
        const r = (document.activeElement as HTMLElement).getBoundingClientRect();
        return { x: r.x, y: r.y, w: r.width, h: r.height };
      });
      await page.screenshot({
        path: path.join(outDir, `tab-focus-${labels.length}-${info.label.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.png`),
        clip: {
          x: Math.max(0, box.x - 14),
          y: Math.max(0, box.y - 14),
          width: box.w + 28,
          height: box.h + 28,
        },
      });
    }
    // 6 itens de menu + lupa
    expect(labels.length).toBeGreaterThanOrEqual(7);
    expect(labels.some((l) => /buscar/i.test(l))).toBe(true);
  });
});

test.describe('fallback da busca abaixo de 1167px (contrato)', () => {
  // [largura, esperado: 'inline' | 'linha-seguinte']
  const cases: Array<[number, 'inline' | 'linha-seguinte']> = [
    [1170, 'inline'],
    [1167, 'inline'],
    [1166, 'linha-seguinte'],
    [1100, 'linha-seguinte'],
    [1024, 'linha-seguinte'],
    [900, 'linha-seguinte'],
    [768, 'linha-seguinte'],
  ];

  for (const [w, mode] of cases) {
    test(`${w}px: ${mode}, sem overlay/cobrir/overflow, fechar restaura o estado exato`, async ({ page }) => {
      await prepare(page, w);
      const closed = await geometry(page);
      const toggle = page.locator('.ccd-nav-search__toggle:visible').first();
      await toggle.click();
      await expect(toggle).toHaveAttribute('aria-expanded', 'true');
      await page.waitForTimeout(700);
      const open = await geometry(page);

      // Sem overlay, sem item coberto, sem overflow; logo e fonte intactos.
      expect(open.expandPos).not.toBe('absolute');
      expect(open.expandPos).not.toBe('fixed');
      for (const it of open.items) expect(intersects(it as Box, open.expand as Box), 'item coberto').toBe(false);
      expect(open.overflowX).toBeLessThanOrEqual(0);
      expect(near(open.logo!.w, closed.logo!.w, 0.5) && near(open.logo!.h, closed.logo!.h, 0.5)).toBe(true);
      expect(open.font).toBe(closed.font);
      await expect(page.locator('.ccd-nav-search__expand input:visible').first()).toBeFocused();

      if (mode === 'inline') {
        // Mesma linha: a lupa continua na linha dos itens e o header não cresce.
        expect(near(open.headerH, closed.headerH, 0.5)).toBe(true);
        expect(open.expand!.y).toBeLessThan(closed.items[0]!.b);
      } else {
        // Linha seguinte, alinhada à direita; header cresce só enquanto aberto.
        expect(open.toggle!.y).toBeGreaterThan(closed.toggle!.y + 10);
        expect(open.headerH).toBeGreaterThan(closed.headerH + 20);
        expect(open.headerH).toBeLessThan(closed.headerH + 56);
        // borda direita da lupa = borda direita do menu fechado (≥ 961px) ou da coluna do menu (≤ 960px)
        const rightClosedMax = w >= 961 ? Math.max(closed.toggle!.r, ...closed.items.map((i) => i!.r)) : open.ulRight;
        expect(near(open.toggle!.r, rightClosedMax, 1.5)).toBe(true);
        // sem deslocamento horizontal dos itens da linha 1 (≥ 961px; abaixo disso o menu já quebra)
        if (w >= 961) {
          closed.items.forEach((it, i) => expect(near(open.items[i]!.x, it!.x, 0.6), `item ${i} x`).toBe(true));
        }
      }
      await page.screenshot({
        path: path.join(outDir, `fallback-${w}-open.png`),
        clip: { x: 0, y: 0, width: w, height: 260 },
      });

      // Esc: fecha, foco volta à lupa, geometria idêntica à de antes.
      await page.keyboard.type('glicemia');
      await page.keyboard.press('Escape');
      await expect(toggle).toHaveAttribute('aria-expanded', 'false');
      await expect(toggle).toBeFocused();
      await page.waitForTimeout(600);
      const afterEsc = await geometry(page);
      expect(near(afterEsc.headerH, closed.headerH, 0.5)).toBe(true);
      expect(near(afterEsc.logo!.x, closed.logo!.x, 0.5) && near(afterEsc.logo!.y, closed.logo!.y, 0.5)).toBe(true);
      afterEsc.items.forEach((it, i) => {
        const c = closed.items[i]!;
        expect(near(it!.x, c.x, 0.5) && near(it!.y, c.y, 0.5) && near(it!.w, c.w, 0.5), `item ${i}`).toBe(true);
      });
      expect(near(afterEsc.toggle!.x, closed.toggle!.x, 0.5) && near(afterEsc.toggle!.y, closed.toggle!.y, 0.5)).toBe(true);

      // Reabre: termo preservado; clique fora fecha sem mexer no layout.
      await toggle.click();
      await expect(page.locator('.ccd-nav-search__expand input:visible').first()).toHaveValue('glicemia');
      await page.mouse.click(Math.floor(w / 2), 700);
      await expect(toggle).toHaveAttribute('aria-expanded', 'false');
      await page.waitForTimeout(600);
      const afterOutside = await geometry(page);
      expect(near(afterOutside.headerH, closed.headerH, 0.5)).toBe(true);
      expect(near(afterOutside.toggle!.x, closed.toggle!.x, 0.5)).toBe(true);
    });
  }

  for (const w of [430, 390, 360]) {
    test(`${w}px (mobile): campo em linha própria, sem overlay/overflow, restaura ao fechar`, async ({ page }) => {
      await prepare(page, w, 800);
      const closed = await geometry(page);
      const toggle = page.locator('.ccd-nav-search__toggle:visible').first();
      await toggle.click();
      await expect(toggle).toHaveAttribute('aria-expanded', 'true');
      await page.waitForTimeout(700);
      const open = await geometry(page);
      expect(open.expandPos).not.toBe('absolute');
      expect(open.overflowX).toBeLessThanOrEqual(0);
      expect(near(open.logo!.w, closed.logo!.w, 0.5)).toBe(true);
      expect(open.headerH).toBeGreaterThan(closed.headerH + 30);
      expect(open.expand!.w).toBeGreaterThan(w * 0.5);
      await page.keyboard.press('Escape');
      await expect(toggle).toHaveAttribute('aria-expanded', 'false');
      await expect(toggle).toBeFocused();
      await page.waitForTimeout(600);
      const after = await geometry(page);
      expect(near(after.headerH, closed.headerH, 0.5)).toBe(true);
      expect(near(after.toggle!.x, closed.toggle!.x, 0.5) && near(after.toggle!.y, closed.toggle!.y, 0.5)).toBe(true);
    });
  }
});
