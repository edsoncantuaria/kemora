# Contributing to Kemora

Thanks for your interest. This guide gets you from clone to a pull request.

## Setup

Requirements: PHP 8.3+ (extensions: sqlite, mbstring, xml, curl, gd), Composer, Node.js 20+.

```bash
git clone <this-repository>
cd kemora
composer run setup
```

`composer run setup` installs PHP/Node dependencies, creates `.env`, generates the app key, runs migrations, and builds assets.

## Run locally

```bash
php artisan serve
# or, with Vite hot reload in another terminal:
npm run dev
```

Demo credentials (after `php artisan migrate --seed`): `demo@kemora.example` / `senha-demo-1234`.

## Before opening a pull request

Run the same checks CI runs:

```bash
composer check
npm run build
```

`composer check` runs Pint (style), PHPStan/Larastan (static analysis) and the PHPUnit suite.

For end-to-end tests (Playwright):

```bash
npx playwright install chromium
npm run test:e2e
```

The e2e suite starts a local server on port `18030` with an isolated SQLite database (`database/e2e.sqlite`).

## Project layout

- `app/Domain/` — pure domain rules (CPF/CNPJ, amount in words, competency generation).
- `app/Http/Controllers/` — thin HTTP controllers.
- `app/Http/Requests/` — form validation.
- `app/Models/` — Eloquent models.
- `app/Policies/` — authorization (owner-only).
- `app/Services/` — application services (competency sync, CNPJ lookup).
- `resources/views/` — Blade views (landing + app).
- `tests/Unit/` and `tests/Feature/` — PHPUnit tests.
- `e2e/` — Playwright end-to-end tests.

## Guidelines

- Keep controllers thin; put business rules in `app/Domain` or services and validation in Form Requests.
- Add or update tests for behavior changes (positive, negative and edge cases).
- Run `./vendor/bin/pint` before committing PHP changes.
- Keep user-facing text in Portuguese (pt-BR); this product targets Brazilian landlords.
- Do not commit secrets, real personal data, or generated artifacts.
