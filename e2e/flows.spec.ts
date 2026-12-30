import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import {
    assertNoHorizontalOverflow,
    assertTouchTargets,
    loginAsDemo,
    runAxe,
    setTheme,
} from './helpers';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const HEADLINE = 'Cada aluguel do mês, do vencimento ao recibo.';

function watchErrors(page: import('@playwright/test').Page) {
    const errors: string[] = [];
    page.on('console', (msg) => {
        if (msg.type() === 'error') errors.push(msg.text());
    });
    page.on('pageerror', (err) => errors.push(err.message));

    return errors;
}

test('landing: faixa de recibos, um CTA e troca de idioma', async ({ page }) => {
    await setTheme(page, 'light');
    await page.goto('/');

    await expect(page.getByRole('heading', { name: HEADLINE })).toBeVisible();
    await expect(page.locator('.stub')).toHaveCount(6);
    await expect(page.locator('.stub.is-latest')).toContainText('KM-000006');
    await expect(page.locator('.landing .btn-primary.btn-lg')).toHaveCount(2);

    const header = page.locator('.public-head');
    await header.getByRole('link', { name: 'English (US)' }).click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(
        page.getByRole('heading', { name: 'Every rent of the month, from due date to receipt.' })
    ).toBeVisible();

    await header.getByRole('link', { name: 'Español' }).click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'es');

    await header.getByRole('link', { name: 'Português (Brasil)' }).click();
    await page.getByRole('link', { name: 'Criar conta' }).first().click();
    await expect(page).toHaveURL(/\/registro/);
});

test('jornada completa: cadastro, imóvel com foto, recebimentos, recibos e volta', async ({
    page,
    browser,
}) => {
    test.setTimeout(90_000);
    const errors = watchErrors(page);
    const email = `jornada-${Date.now()}@kemora.example`;
    const password = 'senha-jornada-1234';

    await setTheme(page, 'light');
    await page.goto('/registro');
    await page.getByLabel('Nome').fill('Rita Lemos');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill(password);
    await page.getByLabel('Confirmar senha').fill(password);
    await page.getByRole('button', { name: 'Criar conta' }).click();
    await page.waitForURL(/\/primeiros-passos/);

    await page.getByLabel('Cidade de quem recebe').fill('Niterói');
    await page.getByLabel('Chave Pix para receber (opcional)').fill(email);
    await page.getByRole('button', { name: 'Continuar' }).click();

    await page.locator('input[type="file"]').setInputFiles('public/icon-192.png');
    await expect(page.getByRole('img', { name: 'Prévia da foto' })).toBeVisible();
    await page.getByLabel('Apelido do imóvel').fill('Casa da Figueira');
    await page.getByLabel('Endereço').fill('Rua das Figueiras, 12');
    await page.getByLabel('Cidade', { exact: true }).fill('Niterói');
    await page.getByLabel('Nome do inquilino (opcional)').fill('Caio Prado');
    await page.getByLabel('E-mail do inquilino (opcional)').fill('caio@kemora.example');
    await page.getByLabel('Aluguel mensal (opcional)').fill('200000');
    await page.getByRole('button', { name: /^Dia do vencimento/ }).click();
    await page.getByRole('option', { name: '1', exact: true }).click();
    await page.getByRole('button', { name: 'Abrir o mês' }).click();

    await page.waitForURL(/\/painel/);
    const line = page.locator('.line', { hasText: 'Casa da Figueira' });
    await expect(line.getByRole('img', { name: 'Foto de Casa da Figueira' })).toBeVisible();
    await expect(line).toContainText('R$ 2.000,00');

    // Metade agora, com recibo
    await line.getByRole('button', { name: 'Receber' }).click();
    const dialog = page.locator('dialog[open]');
    await dialog.getByRole('button', { name: 'Metade' }).click();
    await expect(dialog.getByLabel('Valor recebido')).toHaveValue(/1\.000,00/);
    await dialog.getByRole('button', { name: 'Confirmar recebimento' }).click();
    await expect(dialog).toContainText('KM-000001');
    await dialog.getByRole('button', { name: 'Voltar ao mês' }).click();
    await expect(line).toContainText('Parcial');

    // Parcela o restante e baixa a primeira
    await line.getByRole('button', { name: 'Mais ações para Casa da Figueira' }).click();
    await line.getByRole('button', { name: 'Parcelar' }).click();
    await page.locator('dialog[open]').getByRole('button', { name: 'Criar parcelamento' }).click();
    await expect(line.locator('.plan')).toContainText('0 de 3 pagas');
    await line.getByRole('button', { name: 'Baixar parcela' }).first().click();
    await page
        .locator('dialog[open]')
        .getByRole('button', { name: 'Confirmar recebimento' })
        .click();
    await expect(page.locator('dialog[open]')).toContainText('KM-000002');
    await page.keyboard.press('Escape');

    // Contrato, reajuste agendado e portal
    await line.getByRole('link', { name: 'Casa da Figueira' }).click();
    await page.getByRole('tab', { name: 'Reajuste' }).click();
    await expect(page).toHaveURL(/tab=adjustment/);
    await expect(page.locator('#simulador')).toContainText('2.093,60');
    await page.getByRole('button', { name: 'Agendar reajuste' }).click();
    await expect(page.locator('#simulador')).toContainText('Reajuste agendado:');
    const contractUrl = page.url();
    await page.getByRole('link', { name: 'Portal do inquilino' }).first().click();
    await expect(page.locator('#portal-pix-code')).toContainText(email);
    await expect(page.getByRole('link', { name: 'Baixar 2ª via em PDF' })).toBeVisible();

    // Despesa, relatório e exportações
    await page.goto('/relatorios');
    await page.getByRole('button', { name: 'Lançar despesa' }).first().click();
    const expense = page.locator('dialog[open]');
    await expense.getByLabel('Valor (R$)').fill('13500');
    await expense.getByLabel('Descrição').fill('Reparo da torneira');
    await expense.getByRole('button', { name: 'Salvar despesa' }).click();
    await expect(page.getByRole('cell', { name: /Reparo da torneira/ }).first()).toBeVisible();

    for (const name of ['Exportar CSV', 'Backup JSON']) {
        const download = page.waitForEvent('download');
        await page.getByRole('link', { name }).click();
        expect((await download).suggestedFilename()).toMatch(/\.(csv|json)$/);
    }

    // Remover despesa pede confirmação própria
    await page.getByRole('button', { name: 'Remover despesa Reparo da torneira' }).click();
    await page.locator('dialog[open]').getByRole('button', { name: 'Remover' }).click();
    await expect(page.getByRole('cell', { name: /Reparo da torneira/ })).toHaveCount(0);
    await page.getByRole('button', { name: 'Desfazer' }).click();
    await expect(page.getByRole('cell', { name: /Reparo da torneira/ }).first()).toBeVisible();

    // Inquilino abre o link assinado sem conta
    await page.goto(contractUrl.replace('/contratos/', '/portal/'));
    const share = await page.locator('#portal-share-url').innerText();
    const tenant = await browser.newContext({ locale: 'pt-BR' });
    const tenantPage = await tenant.newPage();
    await tenantPage.goto(share.trim());
    await expect(tenantPage.getByText('Caio Prado')).toHaveCount(0);
    await tenantPage.setViewportSize({ width: 390, height: 844 });
    await assertNoHorizontalOverflow(tenantPage);
    await runAxe(tenantPage, 'confirmação de identidade 390');
    await tenantPage
        .getByLabel('E-mail do inquilino cadastrado no contrato')
        .fill('caio@kemora.example');
    await tenantPage.getByRole('button', { name: 'Ver documento' }).click();
    await expect(tenantPage.getByRole('heading', { name: 'Portal do inquilino' })).toBeVisible();
    await expect(tenantPage.getByRole('link', { name: 'Baixar 2ª via em PDF' })).toBeVisible();
    await tenant.close();

    // Comando rápido
    await page.keyboard.press('Control+k');
    await page.getByRole('combobox', { name: 'Buscar ou ir para…' }).fill('Figueira');
    await expect(page.getByRole('option', { name: /Casa da Figueira/ }).first()).toBeVisible();
    await page.keyboard.press('Escape');

    // Outra conta não acessa o contrato
    const other = await browser.newContext({ locale: 'pt-BR' });
    const intruder = await other.newPage();
    await loginAsDemo(intruder);
    const denied = await intruder.goto(contractUrl);
    expect(denied?.status()).toBe(403);
    await other.close();

    // Sai, volta e os dados continuam
    await page.goto('/conta');
    await page.getByRole('button', { name: 'Sair da conta' }).click();
    await page.goto('/entrar');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha').fill(password);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await page.waitForURL(/\/painel/);
    await expect(page.locator('.line', { hasText: 'Casa da Figueira' })).toContainText(
        '1 de 3 pagas'
    );
    await page.goto('/recibos');
    await page.getByRole('link', { name: 'KM-000002' }).click();

    // Cancelamento com motivo e filtro de cancelados
    await page.getByRole('button', { name: 'Cancelar recibo' }).click();
    const cancel = page.locator('dialog[open]');
    await cancel.getByLabel('Motivo do cancelamento').fill('Valor lançado por engano');
    await cancel.getByRole('button', { name: 'Cancelar recibo' }).click();
    await page.goto('/recibos?status=cancelados');
    await expect(page.getByRole('link', { name: 'KM-000002' })).toBeVisible();

    expect(errors, errors.join('\n')).toEqual([]);
});

test('mês anterior, seletor de mês, tema e carteira persistem', async ({ page }) => {
    await setTheme(page, 'light');
    await page.setViewportSize({ width: 1440, height: 900 });
    await loginAsDemo(page);
    const current = await page.getByRole('button', { name: /^Mês de referência/ }).innerText();

    await page.getByRole('link', { name: 'Mês anterior' }).click();
    await expect(page).toHaveURL(/mes=\d{4}-\d{2}/);
    await page.getByRole('button', { name: /^Mês de referência/ }).click();
    await page.getByRole('option', { name: current.trim() }).click();
    await expect(page.getByRole('button', { name: /^Mês de referência/ })).toContainText(
        current.trim()
    );

    await page.getByRole('button', { name: 'Mostrar ou ocultar a carteira' }).click();
    await expect(page.locator('#wallet')).toBeHidden();
    await page.reload();
    await expect(page.locator('#wallet')).toBeHidden();
    await page.getByRole('button', { name: 'Mostrar ou ocultar a carteira' }).click();
    await expect(page.locator('#wallet')).toBeVisible();

    const html = page.locator('html');
    await page.getByRole('button', { name: /^Conta / }).click();
    await page.getByRole('button', { name: 'Usar tema escuro' }).click();
    await expect(html).toHaveAttribute('data-theme', 'dark');
    await page.getByRole('button', { name: 'Usar tema claro' }).click();
    await expect(html).toHaveAttribute('data-theme', 'light');
});

test('mobile 390: barra inferior, carteira em gaveta e zero overflow', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await setTheme(page, 'light');
    await loginAsDemo(page);

    const bar = page.locator('.bottombar');
    await expect(bar).toBeVisible();
    await test.step('painel sem overflow', () => assertNoHorizontalOverflow(page));
    await test.step('alvos de toque', () => assertTouchTargets(page, '.topbar, .bottombar'));
    for (const [name, url] of [
        ['Relatórios', /\/relatorios/],
        ['Recibos', /\/recibos/],
        ['Imóveis', /\/imoveis/],
        ['Serviços', /\/servicos/],
    ] as const) {
        await bar.getByRole('link', { name }).click();
        await expect(page).toHaveURL(url);
        await test.step(name, () => assertNoHorizontalOverflow(page));
    }
    await page.getByRole('button', { name: 'Carteira', exact: true }).click();
    await expect(page.locator('dialog.drawer[open]')).toContainText('Casa do Cedro');
});

test('recuperação de senha lendo o link do log', async ({ page }) => {
    const logPath = path.resolve(__dirname, '../storage/logs/laravel.log');
    const email = `recupera-${Date.now()}@kemora.example`;
    await page.goto('/registro');
    await page.getByLabel('Nome').fill('Pessoa Teste');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill('senha-original-1234');
    await page.getByLabel('Confirmar senha').fill('senha-original-1234');
    await page.getByRole('button', { name: 'Criar conta' }).click();
    await page.waitForURL(/\/primeiros-passos/);

    await page.context().clearCookies();
    fs.writeFileSync(logPath, '');

    await page.goto('/esqueci-senha');
    await page.getByLabel('E-mail').fill(email);
    await page.getByRole('button', { name: 'Enviar link' }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Link de redefinição' })).toBeVisible();

    const match = fs
        .readFileSync(logPath, 'utf-8')
        .match(/http:\/\/127\.0\.0\.1:18030\/redefinir-senha\/[^\s"'>]+/);
    expect(match, 'link de redefinição deve estar no log').toBeTruthy();
    await page.goto(match![0].replace(/\\u0026/g, '&').replace(/&amp;/g, '&'));
    await expect(page.getByRole('heading', { name: 'Definir nova senha' })).toBeVisible();

    await page.getByLabel('Nova senha', { exact: true }).fill('nova-senha-12345');
    await page.getByLabel('Confirmar nova senha').fill('nova-senha-12345');
    await page.getByRole('button', { name: 'Salvar nova senha' }).click();
    await expect(page).toHaveURL(/\/entrar/);
    await expect(page.getByRole('status').filter({ hasText: 'redefinida' })).toBeVisible();

    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha').fill('nova-senha-12345');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await page.waitForURL(/\/(primeiros-passos|painel)/);
});

test('contrato com inquilino PJ: busca de CNPJ preenche o nome e mostra a situação', async ({
    page,
}) => {
    await loginAsDemo(page);
    await page.route('**/consulta/cnpj/*', (route) =>
        route.fulfill({
            json: {
                cnpj: '11.222.333/0001-81',
                razao_social: 'PADARIA DO CEDRO LTDA',
                nome_fantasia: 'Padaria do Cedro',
                situacao: 'ATIVA',
                municipio: 'NITEROI',
                uf: 'RJ',
            },
        })
    );

    await page.goto('/imoveis');
    await page
        .locator('.unit', { hasText: 'Casa do Cedro' })
        .getByRole('link', { name: 'Abrir contrato' })
        .click();
    await page.getByRole('button', { name: 'Mais ações do contrato' }).click();
    await page.getByRole('link', { name: 'Editar contrato' }).click();
    await page.getByLabel('Nome do inquilino').fill('');
    const doc = page.getByLabel('CPF ou CNPJ do inquilino (opcional)');
    await doc.fill('11222333000181');
    await expect(doc).toHaveValue('11.222.333/0001-81');
    await page.getByRole('button', { name: 'Buscar CNPJ' }).click();

    await expect(page.getByLabel('Nome do inquilino')).toHaveValue('Padaria do Cedro');
    await expect(
        page.getByText('PADARIA DO CEDRO LTDA — situação ativa — NITEROI/RJ')
    ).toBeVisible();
    await doc.fill('111.444.777-35');
    await expect(page.getByRole('button', { name: 'Buscar CNPJ' })).toBeHidden();
});
