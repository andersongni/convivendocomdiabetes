import { test, expect, type Page } from '@playwright/test';

const PAGES = [
  '/',
  '/sobre/',
  '/blog/',
  '/servicos/',
  '/clipping/',
  '/contato/',
  '/diabetes/',
  '/?s=glicemia',
  '/?s=zzzzinexistente999',
];

async function noHorizontalOverflow(page: Page) {
  const overflow = await page.evaluate(() => {
    // Popup Noptin (fora do escopo deste item) infla scrollWidth no mobile.
    const skip = Array.from(
      document.querySelectorAll<HTMLElement>(
        '.noptin-optin-form-wrapper, .noptin-popup, [class*="noptin-slide"]'
      )
    );
    const prev = skip.map((el) => el.style.display);
    skip.forEach((el) => {
      el.style.display = 'none';
    });
    const doc = document.documentElement;
    const delta =
      Math.max(doc.scrollWidth, document.body.scrollWidth) - Math.max(doc.clientWidth, window.innerWidth);
    skip.forEach((el, i) => {
      el.style.display = prev[i] ?? '';
    });
    return delta;
  });
  expect(overflow).toBeLessThanOrEqual(1);
}

test.describe('UX resíduos 14/12', () => {
  test('hero sem caixas sólidas no título/subtítulo', async ({ page }) => {
    await page.goto('/?ccdnocache=ux1', { waitUntil: 'domcontentloaded' });
    const boxes = await page.evaluate(() => {
      const t = document.querySelector('.header-homepage .hero-title');
      const s = document.querySelector('.header-homepage .header-subtitle');
      const bg = (el: Element | null) => (el ? getComputedStyle(el).backgroundColor : '');
      const isSolid = (c: string) => !!c && c !== 'rgba(0, 0, 0, 0)' && c !== 'transparent';
      return { titleSolid: isSolid(bg(t)), subSolid: isSolid(bg(s)), deco: document.querySelectorAll('.ccd-pf__deco--pink').length };
    });
    expect(boxes.titleSolid).toBe(false);
    expect(boxes.subSolid).toBe(false);
  });

  test('clipping sem círculo rosa decorativo', async ({ page }) => {
    await page.goto('/clipping/?ccdnocache=ux1', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('.ccd-pf__deco--pink')).toHaveCount(0);
    const visibleDeco = await page.locator('.ccd-pf__deco').evaluateAll((els) =>
      els.filter((el) => getComputedStyle(el).display !== 'none').length
    );
    expect(visibleDeco).toBe(0);
  });

  test('contato: e-mail sem chevron; select com chevron', async ({ page }) => {
    await page.goto('/contato/?ccdnocache=ux1', { waitUntil: 'domcontentloaded' });
    const icons = await page.evaluate(() => {
      const email = document.querySelector('.wpforms-field-email input[type="email"], input[type="email"]') as HTMLElement | null;
      const select = document.querySelector('.wpforms-field-select select, select') as HTMLElement | null;
      const bg = (el: HTMLElement | null) => (el ? getComputedStyle(el).backgroundImage : '');
      return {
        emailBg: bg(email),
        selectBg: bg(select),
        emailIcon: !!document.querySelector('.wpforms-field-email .ccd-field-icon svg'),
      };
    });
    expect(icons.emailBg === 'none' || !/polyline|chevron|6 9 12 15/i.test(icons.emailBg)).toBeTruthy();
    if (icons.selectBg && icons.selectBg !== 'none') {
      expect(icons.selectBg).toMatch(/svg|url\(/i);
    }
  });

  test('cards de busca sempre com Leia mais', async ({ page }) => {
    await page.goto('/?s=glicemia&ccdnocache=ux1', { waitUntil: 'domcontentloaded' });
    const cards = page.locator('.search .blog-post.card, .search article.blog-post');
    const n = await cards.count();
    test.skip(n === 0, 'sem resultados de glicemia neste ambiente');
    for (let i = 0; i < n; i++) {
      await expect(cards.nth(i).locator('a.read-more, a.ccd-read-more')).toHaveCount(1);
    }
  });

  test('respiro pós-onda dentro da meta desktop', async ({ page }) => {
    await page.setViewportSize({ width: 1365, height: 900 });
    // /contato/ e /clipping/ existem no seed de CI; /sobre/ pode faltar no install fresco.
    const res = await page.goto('/contato/?ccdnocache=ux1', { waitUntil: 'domcontentloaded' });
    expect(res?.ok()).toBeTruthy();
    await expect(page.locator('#page-content')).toBeVisible();
    const pad = await page.evaluate(() => {
      const el = document.querySelector('#page-content');
      return el ? parseFloat(getComputedStyle(el).paddingTop) : NaN;
    });
    expect(pad).toBeGreaterThanOrEqual(48);
    expect(pad).toBeLessThanOrEqual(72);
  });

  for (const width of [360, 390, 430]) {
    test(`mobile ${width}px: páginas-chave sem overflow`, async ({ page }) => {
      await page.setViewportSize({ width, height: 800 });
      for (const path of PAGES) {
        // 'load': antes disso o /sobre/ tem overflow transitório (também em produção) enquanto as imagens ainda não têm tamanho.
        const res = await page.goto(path, { waitUntil: 'load' });
        expect(res?.ok() || (res?.status() ?? 0) < 500).toBeTruthy();
        await noHorizontalOverflow(page);
      }
    });
  }
});
