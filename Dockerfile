# Imagem só para hospedar a demonstração (Render). No dia a dia o projeto roda sem Docker.

# 1) CSS e JS (Vite + Tailwind)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources
RUN npm ci && npm run build

# 2) Dependências PHP, sem as de desenvolvimento (Behat, PHPUnit, Pint)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

# 3) Aplicação
FROM php:8.4-cli
WORKDIR /app

# A configuração vem daqui (o .env não vai para a imagem). APP_KEY é gerada ao iniciar.
ENV APP_NAME="Radar do Mercado" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_LOCALE=pt_BR \
    APP_FALLBACK_LOCALE=pt_BR \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    PHP_CLI_SERVER_WORKERS=4

COPY --from=vendor /usr/bin/composer /usr/bin/composer
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev \
    && sed -i 's/\r$//' docker/iniciar.sh \
    && chmod +x docker/iniciar.sh

EXPOSE 10000
CMD ["docker/iniciar.sh"]
