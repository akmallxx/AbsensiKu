# Stage 1: Base runtime (PHP 8.3 FPM + Nginx + OPcache + Redis + required extensions)
FROM php:8.3-fpm-alpine AS runtime

RUN apk add --no-cache \
        nginx \
        curl \
        su-exec \
        tzdata \
        icu-libs \
        libzip \
        libpng \
        libjpeg-turbo \
        freetype \
        oniguruma \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        intl \
        mbstring \
        mysqli \
        pdo_mysql \
        gd \
        zip \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && php -m | grep -qi '^curl$' \
    && apk del .build-deps \
    && rm -rf /tmp/pear /var/cache/apk/*

# Stage 2: Install production PHP dependencies on exact PHP 8.3 + ext-intl runtime
FROM runtime AS vendor
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --no-scripts

# Stage 3: Final production image
FROM runtime

ENV TZ=Asia/Jakarta
WORKDIR /var/www/html

COPY docker/php.ini /usr/local/etc/php/conf.d/99-absensiku.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-absensiku.conf
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        /run/nginx \
        /usr/local/share/absensiku \
        writable/cache writable/logs writable/session writable/uploads \
        public/uploads/logos public/uploads/stamps public/uploads/signatures \
        public/uploads/faces public/uploads/reimbursements \
        public/uploads/corrections public/uploads/ketidakhadiran \
        public/profile \
    && cp -f public/profile/nopp.png /usr/local/share/absensiku/nopp.png \
    && chown -R www-data:www-data writable public/uploads public/profile

EXPOSE 8080
STOPSIGNAL SIGQUIT

HEALTHCHECK --interval=10s --timeout=3s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/healthz || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
