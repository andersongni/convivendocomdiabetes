import { test, expect, type Page } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const outDir = path.resolve(
  process.env.CCD_OUT_DIR || path.join('..', 'local-baseline-raw', 'header-stability', 'buscar')
);
fs.mkdirSync(outDir, { recursive: true });

async function menuBoxes(page: Page) {
  return page.evaluate(() => {
    const box = (el: Element | null) => {
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return {
        x: Math.round(r.x * 10) / 10,
        y: Math.round(r.y * 10) / 10,
        w: Math.round(r.width * 10) / 10,
        h: Math.round(r.height * 10) / 10,
      };
    };
    return {
      logo: box(document.querySelector('.custom-logo, .custom-logo-link img')),
      menu0: box(document.querySelector('#main_menu > li > a')),
      header: box(document.querySelector('#page-top .navigation-bar, .navigation-bar')),
      headerH: document.querySelector('#page-top, .header-top')
        ? Math.round(
            (document.querySelector('#page-top, .header-top') as HTMLElement).getBoundingClientRect()
              .height * 10
          ) / 10
        : null,
    };
  });
}

function maxDelta(
  a: Record<string, { x: number; y: number; w: number; h: number } | null | number>,
  b: typeof a
) {
  let m = 0;
  for (const k of ['logo', 'menu0', 'header'] as const) {
    const aa = a[k] as { x: number; y: number; w: number; h: number } | null;
    const bb = b[k] as { x: number; y: number; w: number; h: number } | null;
    if (!aa || !bb) continue;
    m = Math.max(m, Math.abs(aa.x - bb.x), Math.abs(aa.y - bb.y), Math.abs(aa.w - bb.w), Math.abs(aa.h - bb.h));
  }
  if (typeof a.headerH === 'number' && typeof b.headerH === 'number') {
    m = Math.max(m, Math.abs(a.headerH - b.headerH));
  }
  return m;
}

async function shot(page: Page, name: string) {
  await page.screenshot({
    path: path.join(outDir, name),
    clip: { x: 0, y: 0, width: page.viewportSize()?.width || 1280, height: 140 },
  });
}

async function dismissNoptin(page: Page) {
  await page.evaluate(() => {
    document.querySelectorAll<HTMLElement>('.noptin-popup, .noptin-popup-overlay, .noptin-optin-form-wrapper').forEach((el) => {
      el.style.display = 'none';
      el.classList.remove('noptin-popup-opened');
    });
  });
}

test.describe('Buscar lupa inline', () => {
  test('desktop: abrir, digitar, Esc, fora, reabrir, enviar', async ({ page }) => {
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
    const before = await menuBoxes(page);

    await toggle.focus();
    await expect(toggle).toBeFocused();
    await toggle.evaluate((el: HTMLElement) => el.click());
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    const input = page.locator('#ccd-search-header-field');
    await expect(input).toBeVisible();
    await expect(input).toBeFocused();
    await shot(page, 'desktop-open.png');

    const during = await menuBoxes(page);
    expect(maxDelta(before, during)).toBeLessThanOrEqual(1);

    await input.fill('glicemia');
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

  test('mobile 390: lupa, expansão sem overflow, menu estável', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/blog/?ccdnocache=buscar2', { waitUntil: 'domcontentloaded' });
    await dismissNoptin(page);

    const toggle = page.locator('.ccd-nav-search--mobile .ccd-nav-search__toggle');
    await expect(toggle).toBeVisible();
    await shot(page, 'mobile-closed.png');
    const before = await menuBoxes(page);

    await toggle.evaluate((el: HTMLElement) => el.click());
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    await shot(page, 'mobile-open.png');

    const during = await menuBoxes(page);
    expect(maxDelta(before, during)).toBeLessThanOrEqual(1);

    const overflow = await page.evaluate(() => {
      const doc = document.documentElement;
      return Math.max(doc.scrollWidth, document.body.scrollWidth) - Math.max(doc.clientWidth, window.innerWidth);
    });
    expect(overflow).toBeLessThanOrEqual(1);

    await page.locator('#ccd-search-mobile-field').fill('diabetes');
    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('#ccd-search-mobile-field')).toHaveValue('diabetes');
  });
});
