FROM node:24-bookworm-slim AS frontend
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY tsconfig.json vite.config.ts ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM composer:2 AS dependencies
WORKDIR /build
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-plugins --optimize-autoloader

FROM php:8.5-apache-bookworm
WORKDIR /var/www/tenth
COPY --from=dependencies /build/vendor ./vendor
COPY artisan composer.json ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY public ./public
COPY resources/views ./resources/views
COPY routes ./routes
COPY --from=frontend /build/public/build ./public/build
COPY docker/demo/site.conf /etc/apache2/sites-available/000-default.conf
COPY docker/demo/start.sh /usr/local/bin/start-tenth-demo

RUN sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && a2enmod rewrite \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x /usr/local/bin/start-tenth-demo

ENV APP_ENV=production APP_DEBUG=false APP_NAME=Tenth \
    DB_CONNECTION=sqlite DB_DATABASE=/var/www/tenth/storage/demo.sqlite \
    SESSION_DRIVER=database SESSION_SECURE_COOKIE=true CACHE_STORE=database \
    MAIL_MAILER=array QUEUE_CONNECTION=sync TENTH_DEMO=true TENTH_DEMO_ONLY=true
EXPOSE 10000
CMD ["start-tenth-demo"]
