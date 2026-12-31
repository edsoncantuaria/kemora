<div align="center">

<img src="public/icon.svg" alt="" width="72">

# Kemora

**Control mensual de alquileres para propietarios particulares en Brasil: lo cobrado, lo atrasado, lo que vence y un recibo numerado por cada pago.**

**[English](README.md) · [Português (Brasil)](README.pt-BR.md) · [Español](README.es.md)**

![CI](https://github.com/edsoncantuaria/kemora/actions/workflows/ci.yml/badge.svg)

</div>

![Panel del mes](docs/assets/sistema-1440.png)

## Qué es

Kemora es una aplicación web para quien alquila por su cuenta de 1 a 10 inmuebles. Interfaz en español, inglés y portugués; importes siempre en reales brasileños.

- **Mes:** alquileres cobrados, atrasados y por vencer en filas densas; pago total, parcial o en cuotas (2–12x); código Pix estático y QR del saldo pendiente.
- **Cartera:** inmuebles con foto, contratos, el año en una línea, control de documentos, beneficio real y simulador de reajuste (IPCA, IGP-M, INPC o valor fijo).
- **Recibos:** uno por pago, secuencia `KM-000001…`, PDF A4, enlace firmado de 30 días, WhatsApp, correo y anulación con motivo.
- **Página del inquilino:** próximo alquiler, saldo, Pix y copia del recibo, mediante enlace firmado de 30 días (sin cuenta). Antes de mostrar datos, el inquilino confirma los 4 últimos dígitos del CPF/CNPJ o del teléfono, o el correo del contrato (también en el enlace del recibo). Sin ninguno de esos datos, al compartir se crea un PIN de 6 dígitos que quien alquila envía aparte.
- **Informes:** totales del año, gastos, Carnê-Leão estimado, CSV y copia JSON.
- **Contratos de servicios:** generador de modelo con CPF/CNPJ validado y PDF.

La declaración del recibo, el importe en letras y las cláusulas del contrato de servicios son texto legal brasileño y se mantienen en portugués.

![Recorrido: inicio, mes, pago, inmuebles, recibos e informes](docs/assets/preview.gif)

| Página de inicio                                                                    | 390px                                                                         |
| ----------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| <img src="docs/assets/landing-inicial-1440.png" alt="Página de inicio" width="560"> | <img src="docs/assets/sistema-390.png" alt="Panel del mes 390px" width="200"> |

## Qué no es

- No mueve dinero ni confirma el Pix con el banco: cada pago lo registra quien alquila (o lo envía un sistema por el webhook firmado).
- No emite boletos ni documentos fiscales y no calcula impuestos oficiales, multas o intereses.
- No sustituye el contrato de alquiler, al contador ni al abogado. Ver [LEGAL.md](LEGAL.md).

## Tecnología

Laravel 13 · PHP 8.4 · Blade · Alpine.js · Tailwind CSS 4 · SQLite · DomPDF · BaconQrCode · PHPUnit · Playwright

## Ejecutar en local

PHP 8.4+, Composer y Node.js 22+.

```bash
composer run setup
php artisan serve
```

Datos de ejemplo opcionales, solo para desarrollo (nunca en producción): `php artisan db:seed` crea `demo@kemora.example` / `senha-demo-1234`.

## Configuración de producción

| Variable                                                                                       | Para qué                                                                               |
| ---------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `APP_KEY`                                                                                      | Clave de cifrado (`php artisan key:generate --show`)                                   |
| `APP_URL`                                                                                      | Dirección pública `https://`; de ella dependen los enlaces firmados y la cookie Secure |
| `APP_ENV=production`, `APP_DEBUG=false`                                                        | Obligatorio fuera de desarrollo                                                        |
| `APP_LOCALE`                                                                                   | `en` (por defecto), `pt_BR` o `es`                                                     |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP real para recibos, recordatorios y recuperación de contraseña                     |
| `TRUSTED_PROXIES`                                                                              | Proxy inverso que termina TLS                                                          |
| `KEMORA_WEBHOOK_SECRET`                                                                        | Activa el webhook firmado de pagos; vacío lo mantiene apagado                          |
| `KEMORA_CNPJ_API_URL`                                                                          | Consulta de CNPJ (BrasilAPI por defecto)                                               |
| `KEMORA_RATE_LIMIT`                                                                            | Intentos de acceso por minuto (5)                                                      |

Sin un SMTP en funcionamiento no se envía nada y la pantalla lo indica.

## Despliegue

La migración `database/migrations/2026_12_30_000001_add_tenant_pin_to_contracts.php`, aplicada al iniciar, añade `contracts.tenant_pin`. Este campo guarda cifrado el PIN usado en los enlaces del inquilino y de los recibos cuando el contrato no tiene CPF/CNPJ, teléfono o correo. Conserve la misma `APP_KEY` para que los PIN almacenados sigan siendo legibles.

La imagen compila los assets, ejecuta las migraciones al arrancar y sirve con FrankenPHP. Se coloca detrás de un proxy inverso con TLS; conviene respaldar el volumen (base SQLite y fotos).

```bash
docker build -t kemora .
docker run -d --env-file production.env -p 127.0.0.1:8000:8000 -v kemora-data:/app/storage/app kemora
```

## Integración

API en `/api/v1` (`Authorization: Bearer <token>`, generado en **Cuenta**): `me`, `properties`, `competencies` y `POST competencies/{id}/payments`. `POST /api/v1/webhooks/payments` acepta `payment.received` firmado con `X-Kemora-Signature: sha256=<HMAC del cuerpo>` e ignora identificadores de evento repetidos.

## Pruebas

`composer check` ejecuta Pint, PHPStan y PHPUnit. La suite de navegador cubre el recorrido completo, accesibilidad con axe, aislamiento por propietario y diseño a 390px en tres idiomas (requiere Google Chrome).

```bash
composer check
npm run lint && npm run format:check
npm run test:e2e
```

## Licencia

[MIT](LICENSE) © Edson Cantuaria
