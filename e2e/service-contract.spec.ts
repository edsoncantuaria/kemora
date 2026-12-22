import { expect, test } from '@playwright/test';
import { assertNoHorizontalOverflow, loginAsDemo, runAxe } from './helpers';

test.describe('contrato de prestação de serviços', () => {
    test('gera com metade + parcelas, revisa e baixa PDF', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await loginAsDemo(page);

        await page.getByRole('link', { name: 'Serviços' }).first().click();
        await expect(page.getByRole('heading', { name: 'Contratos de serviço' })).toBeVisible();
        await page.getByRole('link', { name: 'Novo contrato de serviço' }).click();

        await page.getByLabel('Contratante', { exact: true }).fill('Padaria do Cedro LTDA');
        await page.getByLabel('CPF ou CNPJ do contratante').fill('11.222.333/0001-81');
        await page.getByLabel('Contratado(a)').fill('Ateliê Fictício de Costura MEI');
        await page.getByLabel('CPF ou CNPJ do contratado').fill('12.345.678/0001-95');
        await page
            .getByLabel('Objeto do serviço')
            .fill('Confecção de uniformes sob medida para a equipe da padaria.');
        await page.getByLabel('Valor total (R$)').fill('300000');
        await expect(page.getByRole('button', { name: /^Quantidade de parcelas/ })).toContainText(
            '3'
        );
        await page.getByLabel('Cidade do foro').fill('Niterói');
        await page.getByLabel('UF do foro').fill('RJ');
        await page.getByRole('button', { name: 'Gerar contrato' }).click();

        await expect(
            page.getByRole('heading', { name: 'Contrato de prestação de serviços', exact: true })
        ).toBeVisible();
        await expect(page.getByText('Modelo educacional').first()).toBeVisible();
        await expect(page.getByText('Entrada (metade)').first()).toBeVisible();
        await expect(page.getByText('Parcela 3 de 3 (restante)').first()).toBeVisible();
        await expect(page.getByText('Cláusula 7ª — Foro')).toBeVisible();
        await assertNoHorizontalOverflow(page);
        await page.waitForTimeout(700);
        await runAxe(page, 'preview contrato serviço 1440');

        const downloadPromise = page.waitForEvent('download');
        await page.getByRole('link', { name: 'Baixar PDF' }).click();
        const download = await downloadPromise;
        expect(download.suggestedFilename()).toMatch(/contrato-servico-\d+\.pdf/);
    });

    test('lista e formulário cabem no celular', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await loginAsDemo(page);

        await page.locator('.bottombar').getByRole('button', { name: 'Mais' }).click();
        await page.locator('.bottombar').getByRole('link', { name: 'Serviços' }).click();
        await expect(page.getByRole('heading', { name: 'Contratos de serviço' })).toBeVisible();
        await page.getByRole('link', { name: 'Novo contrato de serviço' }).click();
        await expect(page.getByRole('button', { name: 'Gerar contrato' })).toBeVisible();
        await assertNoHorizontalOverflow(page);
        await page.waitForTimeout(700);
        await runAxe(page, 'form contrato serviço 390');
    });
});
