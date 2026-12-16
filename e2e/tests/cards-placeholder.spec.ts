import { test, expect, type Page } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

/**
 * Cards sem imagem destacada (post conhecido: slug "metade-dos-diabeticos-...", ID 1473).
 * Placeholder de marca 3:2 (sem imagem editorial), "Leia mais" sempre presente abaixo do resumo.
 */
const SLUG = 'metade-dos-diabeticos-morre-devido-a-infarto-ou-avc-mas-apenas-3-temem-essa-complicacao';
const outDir = path.resolve(
  process.env.CCD_OUT_DIR || path.join('..', 'local-baseline-raw', 'cards-placeholder')
);
fs.mkdirSync(outDir, { recursive: true });

test.skip(
  process.env.CCD_E2E_MINIMAL_SEED === '1',
  'depende de conteúdo/menu/WPForms reais (local e staging); o seed mínimo do CI não os tem'
);

async function dismissNoptin(page: Page) {
  await page.evaluate(() => {
    document
      .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
      .forEach((e) => ((e as HTMLElement).style.display = 'none'));
  });
}

async function cardMetrics(page: Page) {
  return page.evaluate((slug) => {
    const card = Array.from(document.querySelectorAll('article.blog-post.card')).find((a) =>
      a.querySelector(`a[href*="${slug}"]`)
    ) as HTMLElement | undefined;
    if (!card) return null;
    const r = (el: Element | null) => {
      if (!el) return null;
      const b = el.getBoundingClientRect();
      return { x: b.x, y: b.y, w: b.width, h: b.height, bottom: b.bottom, right: b.right };
    };
    const thumbA = card.querySelector('a.post-list-item-thumb') as HTMLElement | null;
    const text = card.querySelector('.ccd-excerpt-text');
    const more = card.querySelector('.read-more');
    return {
      thumb: r(thumbA),
      thumbAriaHidden: thumbA?.getAttribute('aria-hidden'),
      thumbTabindex: thumbA?.getAttribute('tabindex'),
      thumbHasImg: !!thumbA?.querySelector('img'),
      thumbHasSvg: !!thumbA?.querySelector('svg.mesmerize-post-list-item-thumb-placeholder'),
      logoVar: getComputedStyle(document.documentElement).getPropertyValue('--ccd-card-ph-logo').trim(),
      excerpt: r(text),
      more: r(more),
      moreDisplay: more ? getComputedStyle(more).display : null,
      moreText: more?.textContent?.trim(),
      card: r(card),
    };
  }, SLUG);
}

async function findOnBlog(page: Page) {
  for (let n = 1; n <= 12; n++) {
    await page.goto(n === 1 ? '/blog/' : `/blog/page/${n}/`, { waitUntil: 'domcontentloaded' });
    if ((await page.locator(`article.blog-post.card a[href*="${SLUG}"]`).count()) > 0) return n;
  }
  return 0;
}

const viewports = [
  { name: 'desktop', width: 1440, height: 900 },
  { name: 'mobile', width: 390, height: 844 },
];

for (const vp of viewports) {
  test.describe(`cards sem imagem ${vp.name}`, () => {
    test.use({ viewport: { width: vp.width, height: vp.height } });

    const listings: Array<{ id: string; url: string | null }> = [
      { id: 'busca', url: '/?s=cardiovascular+AVC' },
      { id: 'categoria', url: '/category/diabetes/' },
      { id: 'blog', url: null },
    ];

    for (const l of listings) {
      test(`${l.id}: placeholder 3:2 de marca + Leia mais abaixo do resumo`, async ({ page }) => {
        if (l.url) {
          let found = false;
          for (let n = 1; n <= 12 && !found; n++) {
            const u = n === 1 ? l.url : l.url.includes('?') ? `/page/${n}/${l.url.slice(l.url.indexOf('?'))}` : `${l.url}page/${n}/`;
            const resp = await page.goto(u, { waitUntil: 'domcontentloaded' });
            if (!resp || resp.status() >= 400) break;
            found = (await page.locator(`article.blog-post.card a[href*="${SLUG}"]`).count()) > 0;
          }
          expect(found, `card ${SLUG} não encontrado em ${l.id}`).toBeTruthy();
        } else {
          expect(await findOnBlog(page), 'card não encontrado no blog').toBeGreaterThan(0);
        }
        await page.waitForLoadState('networkidle');
        await dismissNoptin(page);
        const m = await cardMetrics(page);
        expect(m, 'métricas do card').not.toBeNull();
        if (!m) return;

        // placeholder: sem imagem fake, SVG do tema, proporção 3:2, fora da tabulação/a11y
        expect(m.thumbHasImg).toBe(false);
        expect(m.thumbHasSvg).toBe(true);
        expect(m.thumbAriaHidden).toBe('true');
        expect(m.thumbTabindex).toBe('-1');
        expect(m.thumb!.w).toBeGreaterThan(200);
        expect(Math.abs(m.thumb!.w / m.thumb!.h - 1.5)).toBeLessThan(0.03);
        expect(m.logoVar).toContain('url(');

        // Leia mais: presente, em linha própria abaixo do resumo, alvo >= 44px, dentro do card
        expect(m.moreText).toBe('Leia mais');
        expect(m.more!.h).toBeGreaterThanOrEqual(43.5);
        expect(m.more!.y).toBeGreaterThanOrEqual(m.excerpt!.bottom - 1);
        expect(m.more!.bottom).toBeLessThanOrEqual(m.card!.bottom + 1);
        expect(m.moreDisplay).toMatch(/flex/);

        await page
          .locator(`article.blog-post.card:has(a[href*="${SLUG}"])`)
          .first()
          .screenshot({ path: path.join(outDir, `card-${l.id}-${vp.name}.png`) });
      });
    }

    test('toda a listagem do blog: todo card tem Leia mais abaixo do resumo e sem overflow', async ({
      page,
    }) => {
      await page.goto('/blog/page/2/', { waitUntil: 'networkidle' });
      await dismissNoptin(page);
      const res = await page.evaluate(() => {
        const cards = Array.from(document.querySelectorAll('article.blog-post.card'));
        return {
          n: cards.length,
          bad: cards
            .map((c) => {
              const t = c.querySelector('.ccd-excerpt-text');
              const m = c.querySelector('.read-more');
              if (!t || !m) return { id: c.id, reason: 'sem resumo/leia mais' };
              const tb = t.getBoundingClientRect();
              const mb = m.getBoundingClientRect();
              return mb.y >= tb.bottom - 1 ? null : { id: c.id, reason: 'leia mais não está abaixo' };
            })
            .filter(Boolean),
          overflowX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
        };
      });
      expect(res.n).toBeGreaterThan(3);
      expect(res.bad).toEqual([]);
      expect(res.overflowX).toBeLessThanOrEqual(1);
    });
  });
}
