FROM node:24-alpine AS editor-build
WORKDIR /editor
COPY package.json package-lock.json ./
RUN npm ci
COPY resources/js/ resources/js/
RUN npm run build

FROM docker:29-cli AS docker-cli
FROM composer:2 AS composer-bin
FROM php:8.3-cli-bookworm

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=docker-cli /usr/local/bin/docker /usr/local/bin/docker
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader

COPY . .
COPY --from=editor-build /editor/public/build/ public/build/
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && chown -R www-data:www-data bootstrap/cache storage

COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/php-sandbox-entrypoint

EXPOSE 8000
ENTRYPOINT ["php-sandbox-entrypoint"]
CMD ["php", "-S", "0.0.0.0:8000", "../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
