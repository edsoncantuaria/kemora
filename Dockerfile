FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM dunglas/frankenphp:1-php8.4
RUN install-php-extensions gd zip intl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/storage/app/kemora.sqlite

VOLUME ["/app/storage/app"]
EXPOSE 8000

HEALTHCHECK CMD curl -fsS http://127.0.0.1:8000/up || exit 1

# APP_KEY, APP_URL e as variáveis MAIL_* são informadas na execução (ver README).
CMD ["sh", "-c", "touch \"$DB_DATABASE\" && php artisan migrate --force && exec frankenphp php-server --root public --listen :8000"]
