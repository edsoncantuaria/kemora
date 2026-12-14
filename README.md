<a id="readme-top"></a>

<div align="center">

# Zelo

**Rental cash-flow tracking for individual landlords in Brazil. Mark payments received and issue numbered PDF receipts.**

For landlords with 1–10 properties who want the whole month on one timeline — received, late, upcoming, real profit, and ready receipts — no spreadsheet.

[Quickstart](#quickstart) · [What it is](#what-it-is) · [Tests](#how-to-test) · [License](#license)

**[English](README.md) · [Português (Brasil)](README.pt-BR.md)**

![CI](https://github.com/edsoncantuaria/zelo/actions/workflows/ci.yml/badge.svg)
![License](https://img.shields.io/badge/license-MIT-0A1E33)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-4F5B93)
![Laravel](https://img.shields.io/badge/Laravel-13-D9480F)

</div>

> [!IMPORTANT]
> Zelo is a local-first demo for tracking rent receipts. It does not process payments, issue bank slips, auto-confirm Pix, or replace accounting/legal/tax advice. Do not use real personal data in the public demo.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Zelo flow: live landing board, login, monthly timeline, receive sheet with Pix, reports, and receipts" width="760">
</p>

## What it is

Zelo is a Laravel 13 web app (Blade + Alpine.js + Tailwind v4 + SQLite) for Brazilian individual landlords (1–10 properties). It turns the month into a horizontal timeline and segmented cash-flow bar:

- **Monthly flow (`/painel`)**: 12-month rail, segmented river (received / late / upcoming), due-date timeline with `HOJE` marker, receive sheet supporting full, partial, and installment payments (2–12x for overdue rent) with static Pix copia e cola for the open balance, automatic numbered receipt per payment, per-payment refund, manual amount adjustment, and contract anniversary reminders.
- **Properties & Contracts (`/imoveis`, `/contratos/{id}`)**: mini-river and real monthly profit per property, 12-node annual timeline, competency payment history & installment management, document checklist, and **rent adjustment simulator & scheduler** (IPCA / IGP-M / INPC reference rates or fixed value).
- **Receipts (`/recibos`, `/recibos/{id}`)**: unbroken per-landlord sequence (`ZL-000001…`), one receipt per payment (full, partial, or installment) showing payment type and remaining competency balance, amount in words (pt-BR), receipt lifecycle (Issued → Received → Shared), A4 PDF, 30-day signed public link, WhatsApp share (`wa.me`), and cancellation with reason.
- **Reports & Expenses (`/relatorios`)**: annual KPIs (real received payments, remaining open balance, scheduled installments), monthly bars based on payment dates, real profit per property (received − expenses), per-property expense logging (IPTU, Condominium, Maintenance, Other), **estimated Carnê-Leão** (cash basis, informational estimate only), CSV export, and JSON backup.
- **Service contracts (`/servicos/contratos`)**: educational template generator for PJ/freelancer service agreements embedded in Zelo — parties with validated CPF/CNPJ, scope, amount paid upfront / half upfront plus installments / installments, term, forum, versioned clauses in `clauses/*.md`, sheet preview and PDF with a fixed legal disclaimer (not legal advice, not a rental contract).
- **Tenant Portal (`/portal/{contract}`)**: next rent or installment due, remaining balance, static Pix copia e cola (EMV/BR Code) for the open amount, month-by-month history with partial/installment details, and 2nd copy PDF per receipt.

It does **not** issue bank slips, auto-confirm Pix, charge fines/interest, draft lease agreements, or file official income tax returns.

## What it validates

Input and business rules (CPF/CNPJ, due day 1–28, rent > 0, contract dates, duplicate receipt prevention, 30-day signed public URLs, owner authorization, expense validation, adjustment simulator/scheduler, Carnê-Leão estimate, EMV Pix payload) are covered by automated tests — see the full table in [README.pt-BR.md](README.pt-BR.md#o-que-valida).

## Quickstart

```bash
composer run setup
php artisan db:seed
php artisan serve
```

Expected output (server): `INFO  Server running on [http://127.0.0.1:8000].`

Open `http://127.0.0.1:8000`.

Local demo (created by `DemoSeeder` — 4 properties, 27 sequential receipts `ZL-000001..ZL-000027`, 8 expenses): `demo@zelo.example` / `senha-demo-1234`.

## How to test

```bash
composer check
npm run test:e2e
```

`composer check` runs Pint (`--test`), PHPStan/Larastan (level 5) and PHPUnit. `npm run test:e2e` runs Playwright E2E, Axe accessibility, contrast and overflow checks.

## License

[MIT](LICENSE) © Edson Cantuaria. Full documentation (pt-BR): [README.pt-BR.md](README.pt-BR.md).
