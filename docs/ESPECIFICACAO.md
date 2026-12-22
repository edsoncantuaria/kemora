# Kemora — especificação

## Público

Locador pessoa física no Brasil, com 1 a 10 imóveis.

## Regras

- Valores em centavos inteiros; datas imutáveis; fuso `America/Sao_Paulo`.
- Vencimento entre os dias 1 e 28; aluguel maior que zero.
- Recibo sequencial por locador (`KM-000001`), um por pagamento; cancelamento preserva o número.
- Recebimento integral, parcial ou parcelado em 2 a 12 vezes (somente atrasados).
- Cada locador acessa apenas os próprios dados (Policies).
- Recuperação de senha por link de uso único enviado por e-mail.
- Nenhum envio é simulado: sem SMTP configurado, a tela informa a falha.

## Fora do escopo

Cobrança bancária, confirmação de pagamento junto ao banco, documento fiscal e assessoria jurídica.
