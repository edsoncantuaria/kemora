# Progresso

## Entregue

- Base Laravel 13 configurada para pt_BR, fuso `America/Sao_Paulo`, SQLite.
- Domínio: `User` (locador), `Property`, `Contract`, `Competency`, `Receipt`.
- Serviço de geração de competências (`App\Domain\Rent\Competencies`) e sincronização sem sobrescrever ajustes manuais.
- Valor por extenso (`App\Domain\Money\AmountInWords`).
- Numeração sequencial de recibo por locador (`ZL-000001`).
- Autenticação completa: registro, login, recuperação real, alteração de senha, exclusão de conta.
- Quadro do mês, imóveis/contratos, histórico, ajuste de valor, recebimento, recibo, cancelamento.
- Pagamentos na tabela `payments`: recebimento integral/parcial, parcelamento de atrasados (2–12x) com baixa por parcela, estorno por pagamento e recibo numerado por pagamento.
- URL assinada pública do recibo (30 dias) e PDF A4.
- Exportações CSV/JSON.
- Cabeçalhos de segurança e rate limit por `config/zelo.php` (`ZELO_RATE_LIMIT`).
- PWA básica (manifest, service worker, ícones, offline).
- UI com identidade própria do Zelo e fontes self-hosted via `@fontsource`.
- Testes: PHPUnit, Playwright+axe, Pint, Larastan.

## Contagens reais

- PHPUnit: 68 testes, 359 asserções.
- Playwright: 11 testes.
- Larastan: 0 erros (nível 5).
- Rotas: 54.
- Capturas: 9 arquivos em `docs/screenshots/`.

## Pendências / limites conhecidos

- Sem cálculo automático de reajuste por índice (o simulador traz taxas de referência editáveis).
- Dockerfile criado, mas não buildado.
- Concorrência de numeração validada de forma simples (sem corrida multi-processo).
- Envio de e-mail validado por log/notificação, não SMTP real.
