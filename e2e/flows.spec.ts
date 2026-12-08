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

test('painel: mês anterior, popover Esc, tema escuro, marcar recebido e recibo nasce', async ({ page }) => {
  await setTheme(page, 'light');
  await loginAsDemo(page);

  await expect(page.getByRole('heading', { name: /O fluxo de/ })).toBeVisible();
  await expect(page.getByText('Previsto no mês')).toBeVisible();

  // Popover ⓘ abre e fecha com Esc
  const infoBtn = page.getByRole('button', { name: 'Sobre recebimento integral' });
  await infoBtn.click();
  await expect(infoBtn).toHaveAttribute('aria-expanded', 'true');
  await page.keyboard.press('Escape');
  await expect(infoBtn).toHaveAttribute('aria-expanded', 'false');

  // Tema escuro alterna
  const themeBtn = page.getByRole('button', { name: /Usar tema escuro|Usar tema claro/ });
  await themeBtn.click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await themeBtn.click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');

  // Navegar para mês anterior (Novembro/2026)
  await page.getByRole('link', { name: 'Mês anterior' }).click();
  await expect(page).toHaveURL(/mes=2026-11/);
  await expect(page.locator('.mes-titulo')).toContainText('Novembro/2026');
  await expect(page.getByText('RECEBIDO COM ATRASO')).toBeVisible();

  // Voltar para Dezembro/2026 e marcar recebido → recibo ZL-000028 nasce
  await page.getByRole('link', { name: 'Próximo mês' }).click();
  await expect(page.locator('.mes-titulo')).toContainText('Dezembro/2026');

  const mark = page.getByRole('button', { name: 'Marcar recebido' }).first();
  await expect(mark).toBeVisible();
  await mark.click();

  const dialog = page.locator('dialog[open]');
  await expect(dialog.getByLabel('Data do recebimento')).toBeVisible();
  await expect(dialog.getByLabel('Forma de pagamento')).toBeVisible();
  await expect(dialog.locator('.pix-code')).toContainText('br.gov.bcb.pix');
  await dialog.getByLabel('Forma de pagamento').selectOption('pix');
  await dialog.getByRole('button', { name: 'Confirmar recebimento' }).click();

  await expect(page.getByRole('heading', { name: 'Recebimento registrado' })).toBeVisible();
  await expect(page.locator('.recibo-card').getByText('ZL-000028')).toBeVisible();
});

test('imóveis, simulador de reajuste, portal do inquilino e lançar despesa', async ({ page }) => {
  await setTheme(page, 'light');
  await loginAsDemo(page);

  await page.goto('/imoveis');
  await expect(page.getByRole('heading', { name: 'Seus imóveis, um fluxo cada' })).toBeVisible();
  await expect(page.getByText('Casa do Cedro')).toBeVisible();
  await expect(page.getByText('Kitnet Centro')).toBeVisible();

  // Contrato Casa do Cedro + simulador de reajuste IPCA 4,68% → R$ 1.884,24
  await page.locator('.imovel-card', { hasText: 'Casa do Cedro' }).getByRole('link', { name: 'Contrato e reajuste' }).click();
  await expect(page.getByRole('heading', { name: 'Casa do Cedro' })).toBeVisible();
  await expect(page.locator('#simulador')).toContainText('1.884,24');
  await expect(page.locator('#simulador')).toContainText('84,24');
  await page.locator('#sim-mes').selectOption('2027-06');
  await page.getByRole('button', { name: 'Agendar reajuste' }).click();
  await expect(page.getByRole('status').first()).toContainText('Reajuste agendado');
  await expect(page.locator('#simulador')).toContainText('Reajuste agendado:');

  // Portal do inquilino
  await page.getByRole('link', { name: 'Portal do inquilino' }).click();
  await expect(page.getByRole('heading', { name: 'Seu aluguel, sem ligar para ninguém' })).toBeVisible();
  await expect(page.locator('#portal-pix-code')).toContainText('marina.costa@zelo.example');

  // Relatórios + lançar despesa
  await page.goto('/relatorios');
  await expect(page.getByRole('heading', { name: 'O ano em números' })).toBeVisible();
  await expect(page.getByText('R$ 947,88')).toBeVisible();
  await page.getByLabel('Valor (R$)').fill('135.00');
  await page.getByLabel('Descrição').fill('Reparo torneira teste e2e');
  await page.getByRole('button', { name: 'Lançar despesa' }).click();
  await expect(page.getByRole('status').first()).toContainText('Despesa lançada');
  await expect(page.getByText('Reparo torneira teste e2e')).toBeVisible();

  // Cadastrar novo imóvel
  await page.goto('/imoveis/novo');
  await page.getByLabel('Apelido do imóvel').fill('Studio Teste');
  await page.getByLabel('Endereço').fill('Rua Teste, 10');
  await page.getByLabel('Cidade').fill('Belo Horizonte');
  await page.getByLabel('UF').selectOption('MG');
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
  await expect(page.getByRole('status').first()).toContainText('Enviamos o link de redefinição');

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

test('contrato com inquilino PJ: busca de CNPJ preenche o nome e mostra a situação', async ({ page }) => {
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
    }),
  );

  await page.goto('/imoveis');
  await page.locator('.imovel-card', { hasText: 'Casa do Cedro' }).getByRole('link', { name: 'Contrato e reajuste' }).click();
  await page.getByRole('link', { name: 'Editar', exact: true }).click();
  await page.getByLabel('Nome do inquilino').fill('');
  const doc = page.getByLabel('CPF ou CNPJ do inquilino (opcional)');
  await doc.fill('11222333000181');
  await expect(doc).toHaveValue('11.222.333/0001-81');
  await page.getByRole('button', { name: 'Buscar CNPJ' }).click();

  await expect(page.getByLabel('Nome do inquilino')).toHaveValue('Padaria do Cedro');
  await expect(page.locator('#tenant_document_status')).toContainText('PADARIA DO CEDRO LTDA — situação ativa — NITEROI/RJ');
  await doc.fill('111.444.777-35');
  await expect(page.getByRole('button', { name: 'Buscar CNPJ' })).toBeHidden();
});
