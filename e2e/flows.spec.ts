import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { assertNoHorizontalOverflow, loginAsDemo, setTheme } from './helpers';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

test.use({ viewport: { width: 1280, height: 900 } });

test('landing ao vivo: clicar imóvel e marcar recebido emite recibo ali', async ({ page }) => {
  await setTheme(page, 'light');
  await page.goto('/');

  await expect(page.getByRole('heading', { name: /Seu aluguel na conta/ })).toBeVisible();
  await page.locator('.hero-key', { hasText: 'Kitnet Centro' }).click();
  await expect(page.getByRole('button', { name: 'Marcar recebido agora (Pix)' })).toBeVisible();
  await page.getByRole('button', { name: 'Marcar recebido agora (Pix)' }).click();
  await expect(page.locator('.hero-receipt')).toContainText('ZL-000028');
  await expect(page.locator('.hero-receipt')).toContainText('mil e cem reais');
});

test('painel: metade parcial, pill PARCIAL, parcelar o atrasado em 3x e baixar a 1ª parcela', async ({
    page,
}) => {
  await setTheme(page, 'light');
  await loginAsDemo(page);

  // Recebe metade do aluguel a vencer (Casa do Cedro · R$ 1.800,00)
  const cedroRow = page.locator('.fluxo-row', { hasText: 'Casa do Cedro' });
  await cedroRow.getByRole('button', { name: 'Marcar recebido' }).click();
  const receiveSheet = page.locator('dialog[open]');
  await expect(receiveSheet.getByLabel('Valor recebido')).toHaveValue(/1\.800,00/);
  await receiveSheet.getByRole('button', { name: 'Metade' }).click();
  await expect(receiveSheet.getByLabel('Valor recebido')).toHaveValue(/900,00/);
  await expect(receiveSheet.locator('.amount-preview')).toContainText('R$ 900,00');
  await receiveSheet.getByLabel('Emitir recibo numerado agora').uncheck();
  await receiveSheet.getByRole('button', { name: 'Confirmar recebimento' }).click();
  await expect(page.getByRole('status').first()).toContainText('Recebimento parcial registrado');
    await expect(cedroRow.locator('.pill', { hasText: 'PARCIAL' })).toContainText(
        'falta R$ 900,00'
    );
  await expect(cedroRow.getByText('recebido R$ 900,00 · falta R$ 900,00').first()).toBeVisible();

  // Parcelar o atrasado (Kitnet Centro · R$ 1.100,00) em 3x via menu ...
  const kitnetRow = page.locator('.fluxo-row', { hasText: 'Kitnet Centro' });
  await expect(kitnetRow.locator('.pill', { hasText: 'ATRASADO' })).toBeVisible();
  await kitnetRow.getByRole('button', { name: 'Mais ações para Kitnet Centro' }).click();
  await kitnetRow.getByRole('menuitem', { name: 'Parcelar' }).click();
  const installmentSheet = page.locator('dialog[open]');
    await expect(
        installmentSheet.getByRole('button', { name: 'Número de parcelas' })
    ).toContainText('3x');
  await expect(installmentSheet.getByLabel('Primeiro vencimento')).toHaveValue('2027-01-03');
  await expect(installmentSheet.locator('.parcelas-preview')).toContainText('R$ 366,68'); // resto na última
  await installmentSheet.getByRole('button', { name: 'Criar parcelamento' }).click();
  await expect(page.getByRole('status').first()).toContainText('Parcelamento em 3x criado');

  const parcelasBox = page.locator('[aria-label="Parcelamento de Kitnet Centro"]');
  await expect(parcelasBox).toContainText('0/3 pagas');
  await expect(parcelasBox.getByText('AGENDADA').first()).toBeVisible();

  // Baixa a 1ª parcela com recibo próprio
  await parcelasBox.getByRole('button', { name: 'Baixar parcela' }).first().click();
  const baixaSheet = page.locator('dialog[open]');
  await expect(baixaSheet.getByText('Valor da parcela')).toBeVisible();
  await expect(baixaSheet.locator('.resumo-linha')).toContainText('R$ 366,66');
  await baixaSheet.getByRole('button', { name: 'Confirmar recebimento' }).click();

  await expect(page.getByRole('heading', { name: 'Recebimento registrado' })).toBeVisible();
  const reciboCard = page.locator('.recibo-card');
  await expect(reciboCard).toContainText('ZL-000028');
  await expect(reciboCard).toContainText('Parcela 1/3');
  await expect(reciboCard).toContainText('Resta R$ 733,34 desta competência');

  // Estado final: Kitnet parcial com 1/3 pagas
    await expect(page.getByRole('status').first()).toContainText(
        'Parcela 1/3 recebida · recibo ZL-000028 emitido'
    );
    await expect(kitnetRow.locator('.pill', { hasText: 'PARCIAL' })).toContainText(
        'falta R$ 733,34'
    );
  await expect(parcelasBox).toContainText('1/3 pagas');
});

test('painel: mês anterior, tema escuro, marcar recebido e recibo nasce', async ({ page }) => {
  await setTheme(page, 'light');
  await loginAsDemo(page);

  await expect(page.getByRole('heading', { name: /O fluxo de/ })).toBeVisible();
  await expect(page.getByText('Previsto no mês')).toBeVisible();

  // Tema escuro alterna
  const themeBtn = page.getByRole('button', { name: /Usar tema escuro|Usar tema claro/ });
  await themeBtn.click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await themeBtn.click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');

  // Navegar para mês anterior (Novembro/2026) e testar combobox de meses
  await page.getByRole('link', { name: 'Mês anterior' }).click();
  await expect(page).toHaveURL(/mes=2026-11/);
  await expect(page.locator('.mes-titulo')).toContainText('Novembro/2026');
  await expect(page.getByText('RECEBIDO COM ATRASO')).toBeVisible();

  // Voltar para Dezembro/2026 pelo combobox de meses e marcar recebido → recibo nasce
  // (ZL-000028 já foi emitido pelo teste anterior: recibo da 1ª parcela do Kitnet)
  await page.getByRole('button', { name: /Selecionar mês/ }).click();
  await page.getByRole('option', { name: /Dezembro\/2026/ }).click();
  await expect(page.locator('.mes-titulo')).toContainText('Dezembro/2026');

  const mark = page.getByRole('button', { name: 'Marcar recebido' }).first();
  await expect(mark).toBeVisible();
  await mark.click();

  const dialog = page.locator('dialog[open]');
  await expect(dialog.getByLabel('Data do recebimento')).toBeVisible();
    await expect(dialog.getByRole('button', { name: 'Forma de pagamento' })).toBeVisible();
  await expect(dialog.locator('.pix-code')).toContainText('br.gov.bcb.pix');
    await dialog.getByRole('button', { name: 'Forma de pagamento' }).click();
    await dialog.getByRole('option', { name: 'Pix' }).click();
  await dialog.getByRole('button', { name: 'Confirmar recebimento' }).click();

  await expect(page.getByRole('heading', { name: 'Recebimento registrado' })).toBeVisible();
  await expect(page.locator('.recibo-card').getByText('ZL-000029')).toBeVisible();
});

test('imóveis, simulador de reajuste, portal do inquilino e lançar despesa', async ({ page }) => {
  await setTheme(page, 'light');
  await loginAsDemo(page);

  await page.goto('/imoveis');
  await expect(page.getByRole('heading', { name: 'Seus imóveis, um fluxo cada' })).toBeVisible();
  await expect(page.getByText('Casa do Cedro')).toBeVisible();
  await expect(page.getByText('Kitnet Centro')).toBeVisible();

  // Contrato Casa do Cedro + simulador de reajuste IPCA 4,68% → R$ 1.884,24
    await page
        .locator('.imovel-card', { hasText: 'Casa do Cedro' })
        .getByRole('link', { name: 'Contrato e reajuste' })
        .click();
  await expect(page.getByRole('heading', { name: 'Casa do Cedro' })).toBeVisible();
  await expect(page.locator('#simulador')).toContainText('1.884,24');
  await expect(page.locator('#simulador')).toContainText('84,24');
    await page.getByRole('button', { name: 'Aplicar a partir de' }).click();
    await page.getByRole('option', { name: 'Junho/2027' }).click();
  await page.getByRole('button', { name: 'Agendar reajuste' }).click();
  await expect(page.getByRole('status').first()).toContainText('Reajuste agendado');
  await expect(page.locator('#simulador')).toContainText('Reajuste agendado:');

  // Portal do inquilino
  await page.getByRole('link', { name: 'Portal do inquilino' }).click();
    await expect(
        page.getByRole('heading', { name: 'Seu aluguel, sem ligar para ninguém' })
    ).toBeVisible();
  await expect(page.locator('#portal-pix-code')).toContainText('marina.costa@zelo.example');

  // Relatórios + lançar despesa em modal (KPIs em regime de caixa; números exatos são
  // cobertos pelo PHPUnit, pois aqui o estado acumula dos testes anteriores)
  await page.goto('/relatorios');
  await expect(page.getByRole('heading', { name: 'O ano em números' })).toBeVisible();
  await expect(page.getByText('A receber (restos)')).toBeVisible();
  await expect(page.getByText('R$ 1.195,00')).toBeVisible();
  await page.getByRole('button', { name: 'Lançar despesa' }).click();
  const expenseDialog = page.locator('dialog[open]');
  await expenseDialog.getByLabel('Valor (R$)').fill('135.00');
  await expenseDialog.getByLabel('Descrição').fill('Reparo torneira teste e2e');
  await expenseDialog.getByRole('button', { name: 'Salvar despesa' }).click();
  await expect(page.getByRole('status').first()).toContainText('Despesa lançada');
  await expect(page.getByText('Reparo torneira teste e2e')).toBeVisible();

  // Cadastrar novo imóvel
  await page.goto('/imoveis/novo');
  await page.getByLabel('Apelido do imóvel').fill('Studio Teste');
  await page.getByLabel('Endereço').fill('Rua Teste, 10');
  await page.getByLabel('Cidade').fill('Belo Horizonte');
    await page.getByRole('button', { name: 'UF' }).click();
    await page.getByRole('option', { name: 'MG' }).click();
  await page.getByRole('button', { name: 'Salvar imóvel' }).click();
  await expect(page.getByRole('status').first()).toContainText('Imóvel cadastrado.');
  await expect(page.getByText('Studio Teste')).toBeVisible();

  // Recibos + filtro cancelados
  await page.goto('/recibos');
  await expect(page.getByRole('heading', { name: 'Recibos, sem pular número' })).toBeVisible();
  await page.getByRole('link', { name: 'Cancelados' }).click();
  await expect(page.getByText('ZL-000016')).toBeVisible();
});

test('mobile 390 com tab bar inferior e zero overflow', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await setTheme(page, 'light');
  await loginAsDemo(page);

  await expect(page.locator('.tabbar')).toBeVisible();
  await assertNoHorizontalOverflow(page);

  await page.locator('.tabbar').getByRole('link', { name: 'Relatórios' }).click();
  await expect(page).toHaveURL(/\/relatorios/);
  await assertNoHorizontalOverflow(page);

  await page.locator('.tabbar').getByRole('link', { name: 'Recibos' }).click();
  await expect(page).toHaveURL(/\/recibos/);
  await assertNoHorizontalOverflow(page);
});

test('fluxo completo de recuperação de senha lendo o link do log', async ({ page }) => {
  const logPath = path.resolve(__dirname, '../storage/logs/laravel.log');
  fs.writeFileSync(logPath, '');

  const email = `recupera-${Date.now()}@zelo.example`;
  await page.goto('/registro');
  await page.getByLabel('Seu nome').fill('Pessoa Teste');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha', { exact: true }).fill('senha-original-1234');
  await page.getByLabel('Confirme a senha').fill('senha-original-1234');
  await page.getByRole('button', { name: 'Criar conta' }).click();
  await page.waitForURL(/\/primeiros-passos/);

  await page.context().clearCookies();
  fs.writeFileSync(logPath, '');

  await page.goto('/esqueci-senha');
  await page.getByLabel('E-mail').fill(email);
  await page.getByRole('button', { name: 'Enviar link' }).click();
  await expect(page.getByRole('status').first()).toContainText('Link de redefinição de senha enviado');

  const log = fs.readFileSync(logPath, 'utf-8');
  const match = log.match(/http:\/\/127\.0\.0\.1:18030\/redefinir-senha\/[^\s"'>]+/);
  expect(match, 'link de redefinição deve estar no log').toBeTruthy();
  const resetUrl = match![0].replace(/\\u0026/g, '&').replace(/&amp;/g, '&');

  await page.goto(resetUrl);
  await expect(page.getByRole('heading', { name: 'Definir nova senha' })).toBeVisible();

  const newPassword = 'nova-senha-12345';
  await page.getByLabel('Nova senha', { exact: true }).fill(newPassword);
  await page.getByLabel('Confirme a nova senha').fill(newPassword);
  await page.getByRole('button', { name: 'Salvar nova senha' }).click();

  await expect(page).toHaveURL(/\/entrar/);
  await expect(page.getByRole('status').first()).toContainText('Sua senha foi redefinida.');

  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha').fill(newPassword);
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
        logradouro: 'RUA DAS FLORES',
      },
        })
  );

  await page.goto('/imoveis');
    await page
        .locator('.imovel-card', { hasText: 'Casa do Cedro' })
        .getByRole('link', { name: 'Contrato e reajuste' })
        .click();
  await page.getByRole('link', { name: 'Editar', exact: true }).click();
  await page.getByLabel('Nome do inquilino').fill('');
  const doc = page.getByLabel('CPF ou CNPJ do inquilino (opcional)');
  await doc.fill('11222333000181');
  await expect(doc).toHaveValue('11.222.333/0001-81');
  await page.getByRole('button', { name: 'Buscar CNPJ' }).click();

  await expect(page.getByLabel('Nome do inquilino')).toHaveValue('Padaria do Cedro');
    await expect(page.locator('#tenant_document_status')).toContainText(
        'PADARIA DO CEDRO LTDA — situação ativa — NITEROI/RJ'
    );
  await doc.fill('111.444.777-35');
  await expect(page.getByRole('button', { name: 'Buscar CNPJ' })).toBeHidden();
});
