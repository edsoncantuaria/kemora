# Kemora — guide

Laravel 13 (PHP 8.3+, SQLite) rental-tracking app for individual landlords (pt-BR UI).

## Commands

- Setup: `composer run setup`
- Dev: `php artisan serve` (and `npm run dev` for Vite hot reload)
- Check (CI): `composer check` (Pint --test + PHPStan/Larastan level 5 + `php artisan test`)
- Tests only: `composer test` or `php artisan test`
- Format PHP: `./vendor/bin/pint`
- E2E: `npm run test:e2e` (Playwright, port 18030, isolated `database/e2e.sqlite`)
- Build: `npm run build`
- Screenshots: `npm run screenshots`

## Conventions

- Thin controllers; validation in Form Requests (`app/Http/Requests`); business rules in `app/Domain` or `app/Services`; authorization in Policies.
- Money stored as integer cents (`*_cents`); dates as immutable dates.
- User-facing text uses `__()` with Portuguese keys; keep `lang/en.json` and `lang/es.json` complete. No real personal data in seeds/screenshots.
- Do not commit secrets or `.env`.
