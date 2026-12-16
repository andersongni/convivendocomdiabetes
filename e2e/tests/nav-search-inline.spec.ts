import { test, expect, type Page } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const outDir = path.resolve(
  process.env.CCD_OUT_DIR || path.join('..', 'local-baseline-raw', 'header-stability', 'buscar')
);
fs.mkdirSync(outDir, { recursive: true });

type Box = { x: number; y: number; w: number; h: number; right: number };

async function headerMetrics(page: Page) {
  return page.evaluate(() => {
    const box = (el: Element | null): Box | null => {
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
    const items = Array.from(
      document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a')
    ).map((a) => ({
      t: (a.textContent || '').replace(/\s+/g, ' ').trim(),
      box: box(a),
    }));
    const expand = document.querySelector('#main_menu .ccd-nav-search__expand');
    const cs = expand ? getComputedStyle(expand) : null;
    return {
      logo: box(document.querySelector('.custom-logo, .custom-logo-link img')),
      header: box(document.querySelector('#page-top .navigation-bar, .navigation-bar')),
      headerH: document.querySelector('#page-top, .header-top')
        ? Math.round(
            (document.querySelector('#page-top, .header-top') as HTMLElement).getBoundingClientRect()
              .height * 10
          ) / 10
        : null,
      nav: box(document.querySelector('#page-top .navigation-wrapper, .navigation-wrapper')),
      toggle: box(document.querySelector('#main_menu .ccd-nav-search__toggle')),
      expand: box(expand),
      expandPos: cs ? cs.position : null,
      items,
    };
  });
}

async function shot(page: Page, name: string) {
  await page.screenshot({
    path: path.join(outDir, name),
    clip: { x: 0, y: 0, width: page.viewportSize()?.width || 1280, height: 160 },
  });
}

async function dismissNoptin(page: Page) {
  await page.evaluate(() => {
    document
      .querySelectorAll<HTMLElement>('.noptin-popup, .noptin-popup-overlay, .noptin-optin-form-wrapper')
      .forEach((el) => {
        el.style.display = 'none';
        el.classList.remove('noptin-popup-opened');
      });
  });
}

test.describe('Buscar lupa inline', () => {
  test('desktop: fluxo empurra menu, sem overlay, Esc/fora/enviar', async ({ page }) => {
    await page.setViewportSize({ width: 1365, height: 900 });
    await page.goto('/?ccdnocache=buscar1', { waitUntil: 'domcontentloaded' });
    await dismissNoptin(page);

    const toggle = page.locator('#main_menu .ccd-nav-search__toggle').first();
    await expect(toggle).toBeVisible();
    await expect(toggle).toHaveAttribute('aria-label', 'Buscar');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('#main_menu .ccd-nav-search__toggle-label')).toHaveCount(0);
    await expect(page.locator('#main_menu .ccd-nav-search__panel')).toHaveCount(0);

    await shot(page, 'desktop-closed.png');
    const before = await headerMetrics(page);
    expect(before.logo).toBeTruthy();
    expect(before.toggle).toBeTruthy();
    expect(before.expandPos === 'static' || before.expandPos === 'relative').toBeTruthy();

    const closedBorder = await toggle.evaluate((el) => getComputedStyle(el).borderBottomColor);
    // Fechado sem hover: sublinhado transparente (não permanente azul).
    expect(closedBorder === 'rgba(0, 0, 0, 0)' || closedBorder === 'transparent').toBeTruthy();

    await toggle.focus();
    await expect(toggle).toBeFocused();
    await shot(page, 'desktop-focus.png');
    await toggle.evaluate((el: HTMLElement) => el.click());
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    const input = page.locator('#ccd-search-header-field');
    await expect(input).toBeVisible();
    await expect(input).toBeFocused();
    await shot(page, 'desktop-open.png');

    const during = await headerMetrics(page);
    expect(during.expandPos === 'static' || during.expandPos === 'relative').toBeTruthy();
    expect(during.expand && during.expand.w).toBeGreaterThanOrEqual(180);
    expect(during.expand && during.expand.w).toBeLessThanOrEqual(280);

    // Logo e altura do header inalterados (±1px).
    expect(Math.abs((during.logo?.w || 0) - (before.logo?.w || 0))).toBeLessThanOrEqual(1);
    expect(Math.abs((during.logo?.h || 0) - (before.logo?.h || 0))).toBeLessThanOrEqual(1);
    expect(Math.abs((during.logo?.x || 0) - (before.logo?.x || 0))).toBeLessThanOrEqual(1);
    expect(Math.abs((during.headerH || 0) - (before.headerH || 0))).toBeLessThanOrEqual(1);

    // Borda direita da lupa fixa (±2px).
    expect(Math.abs((during.toggle?.right || 0) - (before.toggle?.right || 0))).toBeLessThanOrEqual(2);

    // Itens deslocam ≈ largura do campo (para a esquerda).
    const fieldW = during.expand?.w || 0;
    for (let i = 0; i < before.items.length; i++) {
      const b = before.items[i].box;
      const d = during.items[i]?.box;
      expect(b && d).toBeTruthy();
      if (!b || !d) continue;
      const shift = b.x - d.x;
      expect(shift).toBeGreaterThanOrEqual(fieldW * 0.7);
      expect(shift).toBeLessThanOrEqual(fieldW + 24);
      expect(d.y).toBeCloseTo(b.y, 0);
    }

    // Nenhum item some / quebra de linha.
    expect(during.items.length).toBe(before.items.length);
    const ys = during.items.map((it) => it.box?.y).filter((y): y is number => typeof y === 'number');
    expect(Math.max(...ys) - Math.min(...ys)).toBeLessThanOrEqual(2);

    await input.fill('glicemia');
    await shot(page, 'desktop-open-term.png');
    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(toggle).toBeFocused();
    await expect(input).toHaveValue('glicemia');

    await toggle.evaluate((el: HTMLElement) => el.click());
    await expect(input).toHaveValue('glicemia');

    await page.evaluate(() => {
      document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    });
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(input).toHaveValue('glicemia');

    await toggle.evaluate((el: HTMLElement) => el.click());
    await Promise.all([
      page.waitForURL(/[?&]s=glicemia/),
      toggle.evaluate((el: HTMLElement) => el.click()),
    ]);
  });

  // Baseline produção (medido em docs/baseline): logo 210×70, header 102, lupa na borda direita do container.
  for (const width of [1912, 1440, 1280, 1024]) {
    test(`fechado ${width}px: logo/altura = produção e lupa na borda direita`, async ({ page }) => {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(`/?ccdnocache=closed${width}`, { waitUntil: 'networkidle' });
      await dismissNoptin(page);
      const m = await headerMetrics(page);
      // Produção: logo 70px de altura (não 59px) — sem lock que encolha.
      expect(Math.abs((m.logo?.h || 0) - 70)).toBeLessThanOrEqual(2);
      expect(m.logo?.w || 0).toBeGreaterThan(190);
      expect(Math.abs((m.toggle?.right || 0) - (m.nav?.right || -99))).toBeLessThanOrEqual(2);
      const border = await page
        .locator('#main_menu .ccd-nav-search__toggle')
        .evaluate((el) => getComputedStyle(el).borderBottomColor);
      expect(border === 'rgba(0, 0, 0, 0)' || border === 'transparent').toBeTruthy();
      // Lupa fora do <li> de página atual.
      const inCurrent = await page.evaluate(
        () => !!document.querySelector('.current-menu-item .ccd-nav-search, .current_page_item .ccd-nav-search')
      );
      expect(inCurrent).toBe(false);
    });
  }

  for (const width of [1912, 1440, 1280]) {
    test(`aberto ${width}px: itens empurrados, sem quebra, borda direita fixa`, async ({ page }) => {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(`/?ccdnocache=open${width}`, { waitUntil: 'networkidle' });
      await dismissNoptin(page);
      const before = await headerMetrics(page);
      await page.locator('#main_menu .ccd-nav-search__toggle').evaluate((el: HTMLElement) => el.click());
      await page.waitForTimeout(320);
      const during = await headerMetrics(page);
      expect(during.expandPos).toBe('static');
      expect(during.expand?.w || 0).toBeGreaterThanOrEqual(180);
      expect(during.expand?.w || 0).toBeLessThanOrEqual(280);
      expect(Math.abs((during.headerH || 0) - (before.headerH || 0))).toBeLessThanOrEqual(1);
      expect(Math.abs((during.logo?.w || 0) - (before.logo?.w || 0))).toBeLessThanOrEqual(1);
      expect(Math.abs((during.toggle?.right || 0) - (before.toggle?.right || 0))).toBeLessThanOrEqual(1);
      const ys = during.items.map((i) => i.box?.y || 0);
      expect(Math.max(...ys) - Math.min(...ys)).toBeLessThanOrEqual(1);
      const first = during.items[0].box!;
      const logoRight = during.logo!.right;
      expect(first.x).toBeGreaterThan(logoRight);
    });
  }

  test('navegação entre páginas mantém header (≤1px)', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/?ccdnocache=navhome', { waitUntil: 'networkidle' });
    await dismissNoptin(page);
    const hrefs = await page.evaluate(() =>
      Array.from(document.querySelectorAll<HTMLAnchorElement>('#main_menu > li:not(.ccd-nav-search) > a'))
        .map((a) => a.getAttribute('href') || '')
        .filter((h) => h && !h.startsWith('#'))
    );
    const base = await headerMetrics(page);
    for (const href of hrefs.slice(0, 6)) {
      await page.goto(href, { waitUntil: 'networkidle' });
      await dismissNoptin(page);
      const m = await headerMetrics(page);
      expect(Math.abs((m.logo?.w || 0) - (base.logo?.w || 0))).toBeLessThanOrEqual(1);
      expect(Math.abs((m.logo?.x || 0) - (base.logo?.x || 0))).toBeLessThanOrEqual(1);
      expect(Math.abs((m.headerH || 0) - (base.headerH || 0))).toBeLessThanOrEqual(1);
      expect(Math.abs((m.toggle?.right || 0) - (base.toggle?.right || 0))).toBeLessThanOrEqual(1);
    }
  });

  test('mobile 390: lupa no fluxo, sem overflow/overlay', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/blog/?ccdnocache=buscar2', { waitUntil: 'domcontentloaded' });
    await dismissNoptin(page);

    const toggle = page.locator('.ccd-nav-search--mobile .ccd-nav-search__toggle');
    await expect(toggle).toBeVisible();
    await shot(page, 'mobile-closed.png');
    const beforeLogo = await page.evaluate(() => {
      const el = document.querySelector('.custom-logo, .custom-logo-link img');
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return { w: r.width, h: r.height, x: r.x };
    });

    await toggle.evaluate((el: HTMLElement) => el.click());
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    await page.waitForTimeout(280);
    await shot(page, 'mobile-open.png');

    const during = await page.evaluate(() => {
      const expand = document.querySelector('.ccd-nav-search--mobile .ccd-nav-search__expand');
      const logo = document.querySelector('.custom-logo, .custom-logo-link img');
      const cs = expand ? getComputedStyle(expand) : null;
      const er = expand?.getBoundingClientRect();
      const lr = logo?.getBoundingClientRect();
      const doc = document.documentElement;
      return {
        pos: cs?.position || null,
        expandW: er?.width || 0,
        logo: lr ? { w: lr.width, h: lr.height, x: lr.x } : null,
        overflow:
          Math.max(doc.scrollWidth, document.body.scrollWidth) -
          Math.max(doc.clientWidth, window.innerWidth),
      };
    });

    expect(during.pos === 'static' || during.pos === 'relative').toBeTruthy();
    expect(during.expandW).toBeGreaterThan(120);
    expect(during.overflow).toBeLessThanOrEqual(1);
    if (beforeLogo && during.logo) {
      expect(Math.abs(during.logo.w - beforeLogo.w)).toBeLessThanOrEqual(1);
      expect(Math.abs(during.logo.h - beforeLogo.h)).toBeLessThanOrEqual(1);
      expect(Math.abs(during.logo.x - beforeLogo.x)).toBeLessThanOrEqual(1);
    }

    await page.locator('#ccd-search-mobile-field').fill('diabetes');
    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('#ccd-search-mobile-field')).toHaveValue('diabetes');
  });
});
