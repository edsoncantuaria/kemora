import { expect, test } from '@playwright/test';
import { assertNoHorizontalOverflow, loginAsDemo, runAxe, setTheme } from './helpers';

test('landing: carimbo sem sobrepor texto e seis colunas no desktop', async ({ page }) => {
    for (const width of [1440, 390]) {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/');
        await page.waitForTimeout(1100);
        const boxes = await page.evaluate(() => {
            const box = (el: Element) => el.getBoundingClientRect().toJSON() as DOMRect;
            const latest = document.querySelector('.stub.is-latest')!;
            const track = document.querySelector('.receipts-track')!;

            return {
                stamp: box(latest.querySelector('.stamp')!),
                texts: [...latest.querySelectorAll('.receipt-no, .money, .stub-name, .status')].map(
                    box
                ),
                stubs: [...document.querySelectorAll('.stub')].map(box),
                hero: box(document.querySelector('.landing-hero')!),
                scrollLeft: track.scrollLeft,
            };
        });
        for (const text of boxes.texts) {
            const overlaps =
                boxes.stamp.left < text.right &&
                boxes.stamp.right > text.left &&
                boxes.stamp.top < text.bottom &&
                boxes.stamp.bottom > text.top;
            expect(overlaps, `carimbo sobre texto em ${width}`).toBe(false);
        }
        expect(boxes.scrollLeft).toBe(0);
        if (width === 1440) {
            const widths = boxes.stubs.map((stub) => Math.round(stub.width));
            expect(new Set(widths).size).toBe(1);
            expect(Math.abs(boxes.stubs[0].left - boxes.hero.left)).toBeLessThanOrEqual(1);
            expect(Math.abs(boxes.stubs[5].right - boxes.hero.right)).toBeLessThanOrEqual(1);
        }
    }
});

test('casca: barra superior fixa, carteira independente e um scroll por área', async ({ page }) => {
    await setTheme(page, 'light');
    await page.setViewportSize({ width: 1440, height: 600 });
    await loginAsDemo(page);
    await page.goto('/relatorios');

    await page.mouse.move(500, 400);
    await page.mouse.wheel(0, 2000);
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBeGreaterThan(0);
    expect((await page.locator('.topbar').boundingBox())!.y).toBe(0);
    expect((await page.locator('#wallet').boundingBox())!.y).toBeCloseTo(58, 0);

    const nested = await page.evaluate(() =>
        [...document.querySelectorAll('.main, .main *')]
            .filter(
                (el) =>
                    el.scrollHeight > el.clientHeight + 1 &&
                    ['auto', 'scroll'].includes(getComputedStyle(el).overflowY)
            )
            .map((el) => el.className)
    );
    expect(nested).toEqual([]);
});

test('mobile: o fim de cada tela fica acima da barra inferior', async ({ page }) => {
    await setTheme(page, 'light');
    await page.setViewportSize({ width: 390, height: 844 });
    await loginAsDemo(page);

    for (const url of ['/painel', '/imoveis', '/recibos', '/relatorios', '/conta']) {
        await page.goto(url);
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        const gap = await page.evaluate(
            () =>
                document.querySelector('.bottombar')!.getBoundingClientRect().top -
                document.querySelector('#content')!.lastElementChild!.getBoundingClientRect().bottom
        );
        expect(gap, url).toBeGreaterThanOrEqual(0);
    }
});

test('cartões, telefone e abas do contrato', async ({ page }) => {
    await setTheme(page, 'light');
    await page.setViewportSize({ width: 390, height: 844 });
    await loginAsDemo(page);
    await page.goto('/imoveis');

    const card = page.locator('.unit').first();
    const body = (await card.locator('.unit-body').boundingBox())!;
    const photo = (await card.locator('.thumb-lg').boundingBox())!;
    expect(photo.width).toBeCloseTo(body.width - 32, 0);
    expect(photo.height).toBe(120);

    await page
        .locator('.unit', { hasText: 'Casa do Cedro' })
        .getByRole('link', { name: 'Abrir contrato' })
        .click();
    await expect(page.locator('#panel-overview')).toContainText(/\(\d{2}\) \d{4,5}-\d{4}/);
    await page.getByRole('tab', { name: 'Visão geral' }).focus();
    await page.keyboard.press('ArrowRight');
    await expect(page).toHaveURL(/tab=documents/);
    await page.reload();
    await expect(page.getByRole('tab', { name: 'Documentos' })).toHaveAttribute(
        'aria-selected',
        'true'
    );
    await page.getByRole('button', { name: 'Salvar documentos' }).click();
    await expect(page.locator('#panel-documents')).toBeVisible();
});

test('sem dados do inquilino: o locador vê o PIN e o inquilino entra com ele', async ({
    page,
    browser,
}) => {
    await setTheme(page, 'light');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/registro');
    await page.getByLabel('Nome').fill('Rui Teles');
    await page.getByLabel('E-mail').fill(`pin-${Date.now()}@kemora.example`);
    await page.getByLabel('Senha', { exact: true }).fill('senha-do-pin-1234');
    await page.getByLabel('Confirmar senha').fill('senha-do-pin-1234');
    await page.getByRole('button', { name: 'Criar conta' }).click();
    await page.waitForURL(/\/primeiros-passos/);
    await page.getByLabel('Cidade de quem recebe').fill('Niterói');
    await page.getByRole('button', { name: 'Continuar' }).click();
    await page.getByLabel('Apelido do imóvel').fill('Sala do Porto');
    await page.getByLabel('Endereço').fill('Rua do Porto, 8');
    await page.getByLabel('Cidade', { exact: true }).fill('Niterói');
    await page.getByLabel('Nome do inquilino (opcional)').fill('Lia Prado');
    await page.getByLabel('Aluguel mensal (opcional)').fill('90000');
    await page.getByRole('button', { name: /^Dia do vencimento/ }).click();
    await page.getByRole('option', { name: '1', exact: true }).click();
    await page.getByRole('button', { name: 'Abrir o mês' }).click();
    await page.waitForURL(/\/painel/);

    await page.getByRole('link', { name: 'Sala do Porto' }).first().click();
    await page.getByRole('link', { name: 'Portal do inquilino' }).first().click();
    const pin = (await page.locator('[data-tenant-pin]').innerText()).trim();
    expect(pin).toMatch(/^\d{6}$/);
    const share = (await page.locator('#portal-share-url').innerText()).trim();
    expect(share).not.toContain(pin);
    await assertNoHorizontalOverflow(page);
    await runAxe(page, 'portal com PIN 390');
    await page.screenshot({ path: 'test-results/pin-locador.png' });

    const tenant = await browser.newContext({
        locale: 'pt-BR',
        viewport: { width: 390, height: 844 },
    });
    const visitor = await tenant.newPage();
    await visitor.goto(share);
    await expect(visitor.getByText(pin)).toHaveCount(0);
    await runAxe(visitor, 'confirmação por PIN 390');
    await visitor.screenshot({ path: 'test-results/pin-inquilino.png' });
    await visitor.getByLabel('PIN de 6 dígitos informado por quem aluga').fill(pin);
    await visitor.getByRole('button', { name: 'Ver documento' }).click();
    await expect(visitor.getByRole('heading', { name: 'Portal do inquilino' })).toBeVisible();
    await tenant.close();
});
