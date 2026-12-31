import { test, expect, type Page } from '@playwright/test';

/**
 * Aceite visual header/busca: cor do item ativo, Blog ativo em categoria/post,
 * gradiente do hero, grade de cards e títulos sem quebra no meio da palavra.
 */
const BLUE = 'rgb(2, 119, 189)'; // #0277bd
const POST = '/estudo-premiado-indica-melhor-metodo-para-tratar-retinopatia-diabetica/';
const LISTINGS = ['/blog/', '/diabetes/', '/?s=diabetes', '/?s=cardiovascular+AVC'];

test.skip(
  process.env.CCD_E2E_MINIMAL_SEED === '1',
  'depende de conteúdo/menu reais (local e staging); o seed mínimo do CI não os tem'
);

async function open(page: Page, url: string, width: number) {
  await page.setViewportSize({ width, height: 900 });
  await page.goto(url, { waitUntil: 'load' });
  await page.addStyleTag({
    content: 'div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]{display:none!important}',
  });
  await page.evaluate(() => document.fonts.ready);
  await page.mouse.move(width - 1, 899);
}

function activeItems(page: Page) {
  return page.evaluate(() =>
    Array.from(document.querySelectorAll('#main_menu > li:not(.ccd-nav-search) > a'))
      .map((a) => {
        const s = getComputedStyle(a);
        return { text: a.textContent!.trim(), color: s.color, line: s.borderBottomColor, lineW: s.borderBottomWidth };
      })
      .filter((i) => i.lineW !== '0px' || i.color !== 'rgb(31, 42, 51)')
  );
}

function cards(page: Page) {
  return page.evaluate(() =>
    Array.from(document.querySelectorAll('.post-list > .post-list-item')).map((item) => {
      const card = item.querySelector('article.blog-post.card')!;
      const r = card.getBoundingClientRect();
      const more = card.querySelector('.read-more')!;
      const m = more.getBoundingClientRect();
      return {
        pos: getComputedStyle(item).position,
        top: Math.round(r.top),
        h: r.height,
        moreBottom: m.bottom,
        gap: r.bottom - m.bottom,
        icon: getComputedStyle(more, '::after').position,
      };
    })
  );
}

function brokenWords(page: Page) {
  return page.evaluate(() => {
    const out: string[] = [];
    for (const t of Array.from(document.querySelectorAll('.post-list .blog-post.card .entry-title'))) {
      if (t.scrollWidth > t.clientWidth + 1) out.push(`overflow: ${t.textContent!.trim()}`);
      const tw = document.createTreeWalker(t, NodeFilter.SHOW_TEXT);
      for (let n = tw.nextNode() as Text | null; n; n = tw.nextNode() as Text | null) {
        for (const mt of n.data.matchAll(/[^\s\-–—\/]+/g)) {
          const q = document.createRange();
          q.setStart(n, mt.index!);
          q.setEnd(n, mt.index! + mt[0].length);
          const tops = new Set(Array.from(q.getClientRects()).filter((z) => z.width > 0).map((z) => Math.round(z.top)));
          if (tops.size > 1) out.push(mt[0]);
        }
      }
    }
    return out;
  });
}

test.describe('aceite visual', () => {
  test('menu: item ativo em #0277bd e Blog aceso só em blog, categoria e post', async ({ page }) => {
    const expected: Array<[string, string | null]> = [
      ['/', 'Início'],
      ['/blog/', 'Blog'],
      ['/diabetes/', 'Blog'],
      [POST, 'Blog'],
      ['/contato/', 'Contato'],
      ['/sobre/', 'Sobre a Bia'],
      ['/?s=diabetes', null],
      ['/pagina-inexistente-ccd-xyz/', null],
    ];
    for (const [url, text] of expected) {
      await open(page, url, 1440);
      expect(await activeItems(page), url).toEqual(text ? [{ text, color: BLUE, line: BLUE, lineW: '3px' }] : []);
    }
  });

  test('lupa: sublinhado na mesma coordenada fracionária de CONTATO', async ({ page }) => {
    for (const width of [1912, 1920, 1440, 1280, 1024]) {
      await open(page, '/contato/', width);
      const hover = page.locator('#main_menu .ccd-nav-search__toggle');
      await hover.hover();
      const edges = () =>
        page.evaluate(() => {
          const a = document.querySelector('#main_menu .current-menu-item > a, #main_menu .current_page_item > a')!;
          const t = document.querySelector('#main_menu .ccd-nav-search__toggle')!;
          const ab = parseFloat(getComputedStyle(a).borderBottomWidth);
          const tb = parseFloat(getComputedStyle(t).borderBottomWidth);
          const ar = a.getBoundingClientRect();
          const tr = t.getBoundingClientRect();
          return { aTop: ar.bottom - ab, aBot: ar.bottom, tTop: tr.bottom - tb, tBot: tr.bottom, sameLine: Math.abs(ar.top - tr.top) < 0.01 };
        });
      const h = await edges();
      expect(h.sameLine, `${width} hover`).toBeTruthy();
      expect(h.tTop, `${width} hover topo`).toBe(h.aTop);
      expect(h.tBot, `${width} hover base`).toBe(h.aBot);
      if (width === 1024) continue;
      await hover.click();
      await page.waitForTimeout(350);
      const o = await edges();
      expect(o.tTop, `${width} aberto topo`).toBe(o.aTop);
      expect(o.tBot, `${width} aberto base`).toBe(o.aBot);
    }
  });

  test('menu: hover em #0277bd e anel de foco por Tab', async ({ page }) => {
    await open(page, '/', 1440);
    const link = page.locator('#main_menu > li:nth-child(2) > a');
    await link.hover();
    await expect(link).toHaveCSS('color', BLUE);
    await page.mouse.move(700, 850);
    await page.locator('.custom-logo-link').first().focus();
    await page.keyboard.press('Tab');
    const active = page.locator('#main_menu > li:nth-child(1) > a');
    await expect(active).toBeFocused();
    await expect(active).toHaveCSS('outline-style', 'solid');
    await expect(active).toHaveCSS('color', BLUE);
  });

  for (const [width, kind, height] of [[1440, 'radial-gradient', 800], [390, 'linear-gradient', 704]] as const) {
    test(`hero ${width}px: gradiente localizado com área real e altura preservada`, async ({ page }) => {
      await open(page, '/', width);
      const h = await page.evaluate(() => {
        const hero = document.querySelector('.header-homepage')!;
        const s = getComputedStyle(hero.querySelector('.align-holder.right')!, '::before');
        return {
          height: hero.getBoundingClientRect().height,
          w: parseFloat(s.width),
          bg: s.backgroundImage,
          solid: s.backgroundColor,
          global: parseFloat(getComputedStyle(hero, '::before').width) || 0,
        };
      });
      expect(Math.abs(h.height - height)).toBeLessThanOrEqual(2);
      expect(h.w).toBeGreaterThan(200);
      expect(h.bg).toContain(kind);
      expect(h.bg).toMatch(/rgba\([^)]*, 0\)/);
      expect(h.solid).toBe('rgba(0, 0, 0, 0)');
      expect(h.global).toBe(0);
    });
  }

  test('cards desktop: linhas alinhadas, Leia mais na base e seta no fluxo', async ({ page }) => {
    for (const url of LISTINGS) {
      await open(page, url, 1440);
      const list = await cards(page);
      expect(list.length, url).toBeGreaterThan(1);
      for (const c of list) {
        expect(c.pos, url).not.toBe('absolute');
        expect(c.icon, url).toBe('static');
        expect(c.gap, url).toBeGreaterThanOrEqual(0);
        expect(c.gap, url).toBeLessThanOrEqual(20);
      }
      for (let i = 0; i + 1 < list.length; i += 2) {
        expect(list[i + 1].top, url).toBe(list[i].top);
        expect(Math.abs(list[i + 1].h - list[i].h), url).toBeLessThanOrEqual(1);
        expect(Math.abs(list[i + 1].moreBottom - list[i].moreBottom), url).toBeLessThanOrEqual(1);
      }
    }
  });

  for (const width of [390, 360, 1024]) {
    test(`cards ${width}px: nenhum título do blog quebra no meio da palavra`, async ({ page }) => {
      for (const url of LISTINGS) {
        await open(page, url, width);
        expect(await brokenWords(page), url).toEqual([]);
      }
      // Todos os títulos do blog, renderizados no mesmo card (só no DOM do teste).
      await open(page, '/blog/', width);
      const titles = await page.evaluate(async () => {
        const all: string[] = [];
        for (let n = 1; n <= 12; n++) {
          const res = await fetch(n === 1 ? '/blog/' : `/blog/page/${n}/`);
          if (!res.ok) break;
          const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
          doc.querySelectorAll('.post-list .entry-title').forEach((t) => all.push(t.textContent!.trim()));
        }
        return all;
      });
      expect(titles.length).toBeGreaterThan(10);
      const words = Array.from(new Set(titles.join(' ').split(/\s+/))).filter((w) => w.length >= 9);
      await page.evaluate((text) => {
        document.querySelector('.post-list .entry-title a')!.textContent = text;
      }, words.join(' '));
      expect(await brokenWords(page)).toEqual([]);
    });
  }
});
