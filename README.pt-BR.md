<div align="center">

<img src="public/icon.svg" alt="" width="72">

# Kemora

**Controle de aluguéis do mês para locador pessoa física: o que entrou, o que atrasou, o que vence e um recibo numerado para cada pagamento.**

**[English](README.md) · [Português (Brasil)](README.pt-BR.md) · [Español](README.es.md)**

![CI](https://github.com/edsoncantuaria/kemora/actions/workflows/ci.yml/badge.svg)

</div>

![Painel do mês](docs/assets/sistema-1440.png)

## O que é

Kemora é uma aplicação web para quem aluga por conta própria de 1 a 10 imóveis. Interface em português, inglês e espanhol; valores sempre em reais.

- **Mês:** aluguéis recebidos, atrasados e a vencer em linhas densas; recebimento integral, parcial ou parcelado (2–12x); Pix copia e cola estático e QR Code do saldo em aberto.
- **Carteira:** imóveis com foto, contratos, o ano em uma linha, conferência de documentos, lucro real e simulador de reajuste (IPCA, IGP-M, INPC ou valor fixo).
- **Recibos:** um por pagamento, sequência `KM-000001…`, PDF A4, link assinado de 30 dias, WhatsApp, e-mail e cancelamento com motivo.
- **Página do inquilino:** próximo aluguel, saldo, Pix e 2ª via do recibo, por link assinado de 30 dias (sem conta). Antes de ver os dados, o inquilino confirma os 4 últimos dígitos do CPF/CNPJ ou do telefone, ou o e-mail do contrato (vale também para o link do recibo). Sem nenhum desses dados, o compartilhamento cria um PIN de 6 dígitos, que quem aluga envia à parte.
- **Relatórios:** totais do ano, despesas, carnê-leão estimado, CSV e backup JSON.
- **Contratos de serviço:** gerador de modelo com CPF/CNPJ validado e PDF.

Declaração do recibo, valor por extenso e cláusulas do contrato de serviços são texto legal brasileiro e permanecem em português.

![Percurso: landing, mês, recebimento, imóveis, recibos e relatórios](docs/assets/preview.gif)

| Landing                                                                    | 390px                                                                         |
| -------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| <img src="docs/assets/landing-inicial-1440.png" alt="Landing" width="560"> | <img src="docs/assets/sistema-390.png" alt="Painel do mês 390px" width="200"> |

## O que não é

- Não movimenta dinheiro nem confirma Pix no banco: cada recebimento é registrado por quem aluga (ou enviado por um sistema pelo webhook assinado).
- Não emite boleto nem documento fiscal e não calcula imposto oficial, multa ou juros.
- Não substitui contrato de locação, contador ou advogado. Ver [LEGAL.md](LEGAL.md).

## Tecnologia

Laravel 13 · PHP 8.4 · Blade · Alpine.js · Tailwind CSS 4 · SQLite · DomPDF · BaconQrCode · PHPUnit · Playwright

## Rodar localmente

PHP 8.4+, Composer e Node.js 22+.

```bash
composer run setup
php artisan serve
```

Dados de exemplo opcionais, só para desenvolvimento (nunca em produção): `php artisan db:seed` cria `demo@kemora.example` / `senha-demo-1234`.

## Configuração de produção

| Variável                                                                                       | Para quê                                                                   |
| ---------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| `APP_KEY`                                                                                      | Chave de criptografia (`php artisan key:generate --show`)                  |
| `APP_URL`                                                                                      | Endereço público `https://`; links assinados e cookie Secure dependem dele |
| `APP_ENV=production`, `APP_DEBUG=false`                                                        | Obrigatório fora de desenvolvimento                                        |
| `APP_LOCALE`                                                                                   | `en` (padrão), `pt_BR` ou `es`                                             |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP real para recibos, lembretes e recuperação de senha                   |
| `TRUSTED_PROXIES`                                                                              | Proxy reverso que termina o TLS                                            |
| `KEMORA_WEBHOOK_SECRET`                                                                        | Liga o webhook assinado de pagamentos; vazio mantém desligado              |
| `KEMORA_CNPJ_API_URL`                                                                          | Consulta de CNPJ (BrasilAPI por padrão)                                    |
| `KEMORA_RATE_LIMIT`                                                                            | Tentativas de acesso por minuto (5)                                        |

Sem um SMTP funcionando nada é enviado, e a tela avisa.

## Deploy

A migração `database/migrations/2026_12_30_000001_add_tenant_pin_to_contracts.php`, aplicada ao iniciar, adiciona `contracts.tenant_pin`. Esse campo guarda criptografado o PIN usado nos links do inquilino e dos recibos quando o contrato não tem CPF/CNPJ, telefone ou e-mail. Mantenha a mesma `APP_KEY` para que os PINs armazenados continuem legíveis.

A imagem compila os assets, roda as migrações ao iniciar e serve com FrankenPHP. Coloque atrás de um proxy reverso com TLS e faça backup do volume (banco SQLite e fotos).

```bash
docker build -t kemora .
docker run -d --env-file production.env -p 127.0.0.1:8000:8000 -v kemora-data:/app/storage/app kemora
```

## Integração

API em `/api/v1` (`Authorization: Bearer <token>`, gerado em **Conta**): `me`, `properties`, `competencies` e `POST competencies/{id}/payments`. `POST /api/v1/webhooks/payments` aceita `payment.received` assinado com `X-Kemora-Signature: sha256=<HMAC do corpo>` e ignora id de evento repetido.

## Testes

`composer check` roda Pint, PHPStan e PHPUnit. A suíte de navegador cobre a jornada inteira, acessibilidade com axe, isolamento por dono e layout em 390px nos três idiomas (precisa do Google Chrome).

```bash
composer check
npm run lint && npm run format:check
npm run test:e2e
```

## Licença

[MIT](LICENSE) © Edson Cantuaria
