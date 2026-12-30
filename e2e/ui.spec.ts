import { test, expect } from '@playwright/test';
import {
    assertInteractiveContrast,
    assertNoHorizontalOverflow,
    loginAsDemo,
    runAxe,
    setTheme,
    viewports,
} from './helpers';

const HEADLINE = 'Cada aluguel do mês, do vencimento ao recibo.';

function watchErrors(page: import('@playwright/test').Page) {
    const errors: string[] = [];
    page.on('console', (msg) => {
        if (msg.type() === 'error') errors.push(msg.text());
    });
    page.on('pageerror', (err) => errors.push(err.message));

    return errors;
}

test('landing responsiva, acessível, sem erros de console e com metadados', async ({ page }) => {
    const errors = watchErrors(page);

    for (const theme of ['light', 'dark'] as const) {
        for (const vp of viewports) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await setTheme(page, theme);
            await page.goto('/');
            await expect(page.getByRole('heading', { name: HEADLINE })).toBeVisible();
            await page.waitForTimeout(2800);
            await assertNoHorizontalOverflow(page);
            await runAxe(page, `landing ${theme} ${vp.name}`);
            await assertInteractiveContrast(page, `landing ${theme} ${vp.name}`);
        }
    }

    expect(errors, errors.join('\n')).toEqual([]);

    await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /.+/);
    await expect(page.locator('meta[property="og:title"]')).toHaveAttribute('content', /Kemora/);
    await expect(page.locator('meta[property="og:image"]')).toHaveAttribute('content', /og\.png/);
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
        'href',
        /http:\/\/127\.0\.0\.1:18030\/?$/
    );

    const hrefs = await page.evaluate(() =>
        Array.from(document.querySelectorAll('a[href]'))
            .map((a) => (a as HTMLAnchorElement).href)
            .filter((href) => href.startsWith('http://127.0.0.1:18030'))
    );
    for (const href of [...new Set(hrefs)]) {
        const res = await page.request.get(href);
        expect(res.status(), `link quebrado: ${href}`).toBeLessThan(400);
    }
});

test('telas de acesso responsivas e acessíveis', async ({ page }) => {
    test.setTimeout(90_000);
    const pages = [
        { url: '/entrar', heading: 'Entrar' },
        { url: '/registro', heading: 'Criar conta' },
        { url: '/esqueci-senha', heading: 'Recuperar senha' },
    ];

    for (const p of pages) {
        for (const theme of ['light', 'dark'] as const) {
            for (const vp of viewports) {
                await page.setViewportSize({ width: vp.width, height: vp.height });
                await setTheme(page, theme);
                await page.goto(p.url);
                await expect(page.getByRole('heading', { name: p.heading })).toBeVisible();
                await assertNoHorizontalOverflow(page);
                await runAxe(page, `${p.url} ${theme} ${vp.name}`);
            }
        }
    }
});

test('telas internas responsivas e acessíveis', async ({ page }) => {
    test.setTimeout(180_000);
    const errors = watchErrors(page);
    await setTheme(page, 'light');
    await loginAsDemo(page);

    await page.goto('/imoveis');
    const contract = await page
        .locator('.unit', { hasText: 'Casa do Cedro' })
        .getByRole('link', { name: 'Abrir contrato' })
        .getAttribute('href');

    const targets = [
        '/painel',
        '/imoveis',
        '/imoveis/novo',
        contract as string,
        `${contract}?tab=documents`,
        `${contract}?tab=adjustment`,
        (contract as string).replace(/.*\/contratos\//, '/portal/'),
        '/recibos',
        '/relatorios',
        '/relatorios?tab=tax',
        '/servicos/contratos',
        '/conta',
    ];

    for (const theme of ['light', 'dark'] as const) {
        for (const vp of viewports) {
            await page.setViewportSize({ width: vp.width, height: vp.height });
            await setTheme(page, theme);
            for (const url of targets) {
                const res = await page.goto(url);
                expect(res?.status(), url).toBeLessThan(400);
                await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
                await page.waitForTimeout(650);
                await assertNoHorizontalOverflow(page);
                await runAxe(page, `${url} ${theme} ${vp.name}`);
            }
        }
    }

    expect(errors, errors.join('\n')).toEqual([]);
});

test('diálogo de recebimento é acessível e fecha com Esc', async ({ page }) => {
    await setTheme(page, 'light');
    await page.setViewportSize({ width: 1280, height: 900 });
    await loginAsDemo(page);
    await page.getByRole('button', { name: 'Registrar recebimento' }).click();
    await page.locator('dialog[open] .combo-option').first().click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog.getByLabel('Valor recebido')).toBeFocused();
    await page.waitForTimeout(300);
    await runAxe(page, 'diálogo de recebimento');
    await page.keyboard.press('Escape');
    await expect(page.locator('dialog[open]')).toHaveCount(0);
});

test('inglês e espanhol cabem em 390px sem cortar o conteúdo', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 390, height: 844 });
    await setTheme(page, 'light');
    await loginAsDemo(page);

    for (const locale of ['en', 'es'] as const) {
        await page.goto(`/idioma/${locale}?redirect=%2Fpainel`);
        await expect(page.locator('html')).toHaveAttribute('lang', locale);
        for (const url of [
            '/',
            '/painel',
            '/imoveis',
            '/imoveis/novo',
            '/recibos',
            '/relatorios',
            '/servicos/contratos',
            '/servicos/contratos/novo',
            '/conta',
        ]) {
            await page.goto(url);
            await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
            await assertNoHorizontalOverflow(page);
        }
        // Larguras em que a barra superior com rótulos fica mais apertada.
        for (const width of [901, 1024, 360]) {
            await page.setViewportSize({ width, height: 800 });
            await page.goto('/painel');
            await assertNoHorizontalOverflow(page);
        }
        await page.setViewportSize({ width: 390, height: 844 });
    }
});
