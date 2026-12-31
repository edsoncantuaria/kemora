<div align="center">

<img src="public/icon.svg" alt="" width="72">

# Kemora

**Monthly rent control for Brazilian individual landlords: what came in, what is late, what is due, and a numbered receipt for every payment.**

**[English](README.md) · [Português (Brasil)](README.pt-BR.md) · [Español](README.es.md)**

![CI](https://github.com/edsoncantuaria/kemora/actions/workflows/ci.yml/badge.svg)

</div>

![Month view](docs/assets/sistema-1440.png)

## What it is

Kemora is a web application for people who rent out 1–10 properties on their own. Interface in English, Portuguese and Spanish; money is always shown in Brazilian reais.

- **Month:** received, late and upcoming rents in dense rows; full, partial or installment payments (2–12x); static Pix copy-and-paste code and QR code for the open balance.
- **Portfolio:** properties with photo, contracts, yearly line, document checklist, real profit and rent adjustment simulator (IPCA, IGP-M, INPC or fixed value).
- **Receipts:** one per payment, sequential `KM-000001…`, A4 PDF, 30-day signed link, WhatsApp, e-mail and cancellation with reason.
- **Tenant page:** next rent, open balance, Pix and receipt copies, shared by a 30-day signed link (no tenant account). Before any data, the tenant confirms the last 4 digits of the CPF/CNPJ or phone, or the e-mail, registered on the contract (receipt links too). With none of those, sharing creates a 6-digit PIN that the landlord sends separately.
- **Reports:** yearly totals, expenses, estimated Carnê-Leão, CSV and JSON backup.
- **Service agreements:** template generator with validated CPF/CNPJ and PDF.

Receipt declarations, amounts in words and service agreement clauses are Brazilian legal text and stay in Portuguese.

![Walkthrough: landing, month, payment, properties, receipts and reports](docs/assets/preview.gif)

| Landing page                                                                    | 390px                                                                      |
| ------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| <img src="docs/assets/landing-inicial-1440.png" alt="Landing page" width="560"> | <img src="docs/assets/sistema-390.png" alt="Month view 390px" width="200"> |

## What it is not

- It does not move money or confirm a Pix with the bank: each payment is recorded by the landlord (or sent by a system through the signed webhook).
- It does not issue bank slips or tax documents, and does not compute official tax, fines or interest.
- It does not replace a lease agreement, accountant or lawyer. See [LEGAL.md](LEGAL.md).

## Stack

Laravel 13 · PHP 8.4 · Blade · Alpine.js · Tailwind CSS 4 · SQLite · DomPDF · BaconQrCode · PHPUnit · Playwright

## Run locally

PHP 8.4+, Composer and Node.js 22+.

```bash
composer run setup
php artisan serve
```

Optional sample data, for development only (never in production): `php artisan db:seed` creates `demo@kemora.example` / `senha-demo-1234`.

## Production configuration

| Variable                                                                                       | Purpose                                                                 |
| ---------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| `APP_KEY`                                                                                      | Encryption key (`php artisan key:generate --show`)                      |
| `APP_URL`                                                                                      | Public `https://` address; signed links and Secure cookies depend on it |
| `APP_ENV=production`, `APP_DEBUG=false`                                                        | Required outside development                                            |
| `APP_LOCALE`                                                                                   | `en` (default), `pt_BR` or `es`                                         |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Real SMTP for receipts, rent reminders and password recovery            |
| `TRUSTED_PROXIES`                                                                              | Reverse proxy that terminates TLS                                       |
| `KEMORA_WEBHOOK_SECRET`                                                                        | Enables the signed payment webhook; empty keeps it off                  |
| `KEMORA_CNPJ_API_URL`                                                                          | CNPJ lookup (BrasilAPI by default)                                      |
| `KEMORA_RATE_LIMIT`                                                                            | Login attempts per minute (5)                                           |

Without a working SMTP server nothing is sent and the screen says so.

## Deploy

The migration `database/migrations/2026_12_30_000001_add_tenant_pin_to_contracts.php`, applied on start, adds `contracts.tenant_pin`. It stores the encrypted PIN used by tenant and receipt links when the contract has no CPF/CNPJ, phone or e-mail. Keep the same `APP_KEY` so stored PINs remain readable.

The image builds the assets, runs the migrations on start and serves with FrankenPHP. Put it behind a TLS reverse proxy and back up the volume (SQLite database and photos).

```bash
docker build -t kemora .
docker run -d --env-file production.env -p 127.0.0.1:8000:8000 -v kemora-data:/app/storage/app kemora
```

## Integration

Read API under `/api/v1` (`Authorization: Bearer <token>`, generated in **Account**): `me`, `properties`, `competencies`, plus `POST competencies/{id}/payments`. `POST /api/v1/webhooks/payments` accepts `payment.received` signed with `X-Kemora-Signature: sha256=<HMAC of the body>` and ignores repeated event ids.

## Tests

`composer check` runs Pint, PHPStan and PHPUnit. The browser suite covers the whole journey, axe accessibility, ownership isolation and 390px layout in three languages (needs Google Chrome).

```bash
composer check
npm run lint && npm run format:check
npm run test:e2e
```

## License

[MIT](LICENSE) © Edson Cantuaria
