# Imagem de PRODUCAO para deploy no Render. Nao substitui o Sail,
# que continua sendo o ambiente de desenvolvimento local (ver compose.yaml).
#
# richarvey/nginx-php-fpm (sugerida originalmente) esta parada ha anos e so
# tem PHP 8.2.7, incompativel com o composer.lock atual (symfony 8.x exige
# PHP >= 8.4.1; o container Sail de desenvolvimento roda PHP 8.5.9). Por isso
# a imagem final parte de php:8.5-fpm-alpine e a config de Nginx/Supervisor
# e escrita a mao em docker/.

# ---- Estagio 1: build dos assets front-end (Vite + Bootstrap) ----
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# ---- Estagio 2: imagem final PHP-FPM + Nginx ----
FROM php:8.5-fpm-alpine

# opcache ja vem pronto nesta imagem base, nao precisa instalar de novo.
# docker-php-ext-install com varias extensoes na mesma chamada falha nesta
# imagem base (erro "cp: can't stat 'modules/*'"), entao cada uma roda sozinha.
RUN apk add --no-cache bash nginx supervisor libpq icu-libs libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev icu-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql \
    && docker-php-ext-install intl \
    && docker-php-ext-install zip \
    && docker-php-ext-install bcmath \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY scripts/00-laravel-deploy.sh /usr/local/bin/00-laravel-deploy.sh
RUN chmod +x /usr/local/bin/00-laravel-deploy.sh

ENV APP_ENV=production
ENV APP_DEBUG=false

EXPOSE 80

CMD ["/bin/bash", "-c", "/usr/local/bin/00-laravel-deploy.sh && exec supervisord -c /etc/supervisord.conf -n"]
