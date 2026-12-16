import { test, expect, type Page } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

/**
 * /contato/: o campo "Seu e-mail" mostra um envelope COMPLETO (ou nenhum ícone), nunca um chevron.
 *
 * Causa raiz do "chevron": o reset do WPForms (".wpforms-form * {width:auto;height:auto}") zerava
 * a geometria CSS do <rect> do envelope; sobrava só a aba em V. O teste mede a geometria pintada
 * (getBBox), então falha se o envelope voltar a ficar sem a caixa ou se algum chevron for adicionado
 * por background/pseudo-elemento. Não envia o formulário.
 */
const outDir = path.resolve(
  process.env.CCD_OUT_DIR || path.join('..', 'local-baseline-raw', 'contato-email')
);
fs.mkdirSync(outDir, { recursive: true });

test.skip(
  process.env.CCD_E2E_MINIMAL_SEED === '1',
  'depende de conteúdo/menu/WPForms reais (local e staging); o seed mínimo do CI não os tem'
);

async function prepare(page: Page) {
  await page.goto('/contato/?ccdnocache=email1', { waitUntil: 'networkidle' });
  await page.evaluate(() => {
    document
      .querySelectorAll('div.noptin-popup, div.noptin-popup-overlay, div[class*="noptin-popup"]')
      .forEach((e) => ((e as HTMLElement).style.display = 'none'));
  });
  await page.waitForSelector('.wpforms-field-email .ccd-field-wrap input[type="email"]');
}

for (const vp of [
  { name: 'desktop', width: 1440, height: 900 },
  { name: 'mobile', width: 390, height: 844 },
]) {
  test.describe(`contato e-mail ${vp.name}`, () => {
    test.use({ viewport: { width: vp.width, height: vp.height }, deviceScaleFactor: 4 });

    test('campo e-mail: sem chevron (background/pseudo) e envelope completo', async ({ page }) => {
      await prepare(page);
      const r = await page.evaluate(() => {
        const input = document.querySelector(
          '.wpforms-field-email input[type="email"]'
        ) as HTMLInputElement;
        const wrap = input.closest('.ccd-field-wrap') as HTMLElement;
        const field = input.closest('.wpforms-field') as HTMLElement;
        const chevron = /polyline|chevron|6 9 12 15|M6 9l6 6 6-6/i;
        const pseudo = (el: Element, p: '::before' | '::after') => {
          const cs = getComputedStyle(el, p);
          return { content: cs.content, bg: cs.backgroundImage, mask: (cs as any).maskImage || '' };
        };
        const nodes: Element[] = [input, wrap, field];
        const hits: string[] = [];
        for (const n of nodes) {
          const cs = getComputedStyle(n);
          if (cs.backgroundImage !== 'none' && chevron.test(decodeURIComponent(cs.backgroundImage)))
            hits.push(`${(n as HTMLElement).className}: background-image`);
          for (const p of ['::before', '::after'] as const) {
            const ps = pseudo(n, p);
            const painted = ps.bg !== 'none' || (ps.mask && ps.mask !== 'none');
            if (painted && ps.content !== 'none') hits.push(`${(n as HTMLElement).className}${p}`);
          }
        }
        const icons = Array.from(field.querySelectorAll('.ccd-field-icon svg'));
        const svg = icons[0] as SVGSVGElement | undefined;
        const rect = svg?.querySelector('rect') as SVGGraphicsElement | null;
        const bb = svg ? svg.getBBox() : null;
        const rb = rect ? rect.getBBox() : null;
        const sel = document.querySelector('.wpforms-field-select select') as HTMLElement | null;
        return {
          hits,
          iconCount: icons.length,
          appearance: getComputedStyle(input).appearance,
          paddingLeft: parseFloat(getComputedStyle(input).paddingLeft),
          svgBBox: bb && { w: bb.width, h: bb.height },
          rectBBox: rb && { w: rb.width, h: rb.height },
          selectBg: sel ? getComputedStyle(sel).backgroundImage : '',
          selectCursor: sel ? getComputedStyle(sel).cursor : '',
        };
      });

      expect(r.hits, 'sem chevron por background/pseudo-elemento no e-mail').toEqual([]);
      expect(r.iconCount).toBe(1);
      // Envelope completo: caixa do <rect> com geometria (não zerada) e bbox cobrindo a caixa toda.
      expect(r.rectBBox, 'rect do envelope').not.toBeNull();
      expect(r.rectBBox!.w).toBeGreaterThanOrEqual(16);
      expect(r.rectBBox!.h).toBeGreaterThanOrEqual(12);
      expect(r.svgBBox!.h).toBeGreaterThanOrEqual(12); // só a aba em V teria ~6
      expect(r.appearance).toBe('none');
      // "Assunto" continua claramente um select (chevron próprio).
      expect(r.selectBg).toMatch(/svg/i);
      expect(r.selectCursor).toBe('pointer');
    });

    test('screenshot ampliado do campo e-mail + assunto', async ({ page }) => {
      await prepare(page);
      const email = page.locator('.wpforms-field-email .ccd-field-wrap').first();
      await email.scrollIntoViewIfNeeded();
      await email.screenshot({ path: path.join(outDir, `email-${vp.name}.png`) });
      const icon = page.locator('.wpforms-field-email .ccd-field-icon').first();
      const box = (await icon.boundingBox())!;
      // Zoom 4x via device scale (recorte do ícone).
      await page.screenshot({
        path: path.join(outDir, `email-icon-zoom-${vp.name}.png`),
        clip: { x: box.x - 8, y: box.y - 8, width: box.width + 16, height: box.height + 16 },
        scale: 'device',
      });
      const select = page.locator('.wpforms-field-select .ccd-field-wrap').first();
      await select.screenshot({ path: path.join(outDir, `assunto-${vp.name}.png`) });
    });
  });
}
