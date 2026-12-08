import { test, expect } from '@playwright/test';
import { assertInteractiveContrast, assertNoHorizontalOverflow, loginAsDemo, runAxe, setTheme, viewports } from './helpers';

test('landing responsiva, acessível, zero erros de console e com metadados', async ({ page }) => {
  const consoleErrors: string[] = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
  });
  page.on('pageerror', (err) => consoleErrors.push(err.message));

  for (const theme of ['light', 'dark'] as const) {
    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await setTheme(page, theme);
      await page.goto('/');
      await expect(page.getByRole('heading', { name: /Seu aluguel na conta/ })).toBeVisible();
      await page.waitForTimeout(450);
      await assertNoHorizontalOverflow(page);
      await runAxe(page, `landing ${theme} ${vp.name}`);
      await assertInteractiveContrast(page, `landing ${theme} ${vp.name}`);
    }
  }

  expect(consoleErrors, `Erros de console na landing: ${consoleErrors.join('\n')}`).toEqual([]);

  await page.setViewportSize({ width: 1440, height: 900 });
  await setTheme(page, 'light');
  await page.goto('/');

  await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /.+/);
  await expect(page.locator('meta[property="og:title"]')).toHaveAttribute('content', /.+/);
  await expect(page.locator('meta[property="og:description"]')).toHaveAttribute('content', /.+/);
  await expect(page.locator('meta[property="og:image"]')).toHaveAttribute('content', /og\.png/);
  await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /http:\/\/127\.0\.0\.1:18030\/?$/);

  const hrefs = await page.evaluate(() => {
    return Array.from(document.querySelectorAll('a[href]'))
      .map((a) => (a as HTMLAnchorElement).href)
      .filter((href) => href.startsWith('http://127.0.0.1:18030'));
  });
  for (const href of [...new Set(hrefs)]) {
    const res = await page.request.get(href);
    expect(res.status(), `link quebrado: ${href}`).toBeLessThan(400);
  }
});

test('auth pages responsivas e acessíveis', async ({ page }) => {
  const pages = [
    { url: '/entrar', heading: 'Entre no seu fluxo' },
    { url: '/registro', heading: 'Criar conta' },
    { url: '/esqueci-senha', heading: 'Esqueci minha senha' },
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

test('painel, imóveis, recibos, relatórios e conta responsivos e acessíveis', async ({ page }) => {
  const consoleErrors: string[] = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
  });
  page.on('pageerror', (err) => consoleErrors.push(err.message));

  await setTheme(page, 'light');
  await loginAsDemo(page);

  const targets = [
    { url: '/painel', heading: /O fluxo de/, name: 'painel' },
    { url: '/imoveis', heading: 'Seus imóveis, um fluxo cada', name: 'imoveis' },
    { url: '/recibos', heading: 'Recibos, sem pular número', name: 'recibos' },
    { url: '/relatorios', heading: 'O ano em números', name: 'relatorios' },
    { url: '/conta', heading: 'Marina Costa', name: 'conta' },
  ];

  for (const target of targets) {
    for (const theme of ['light', 'dark'] as const) {
      for (const vp of viewports) {
        await page.setViewportSize({ width: vp.width, height: vp.height });
        await setTheme(page, theme);
        await page.goto(target.url);
        await expect(page.getByRole('heading', { name: target.heading })).toBeVisible();
        await assertNoHorizontalOverflow(page);
        await runAxe(page, `${target.name} ${theme} ${vp.name}`);
      }
    }
  }

  expect(consoleErrors, `Erros de console nas telas autenticadas: ${consoleErrors.join('\n')}`).toEqual([]);
});

test('sheet de recebimento é acessível e fecha com Esc', async ({ page }) => {
  await setTheme(page, 'light');
  await page.setViewportSize({ width: 1280, height: 900 });
  await loginAsDemo(page);
  // Os testes de fluxo anteriores já quitaram/marcaram dez/2026; usa um mês futuro
  await page.goto('/painel?mes=2027-01');

  const mark = page.getByRole('button', { name: 'Marcar recebido' }).first();
  await mark.click();
  const dialog = page.locator('dialog[open]');
  await expect(dialog.getByLabel('Data do recebimento')).toBeVisible();
  await expect(dialog.getByLabel('Data do recebimento')).toBeFocused();
  await page.waitForTimeout(300);
  await runAxe(page, 'sheet recebimento');
  await page.keyboard.press('Escape');
  await expect(dialog).not.toBeVisible();
});
