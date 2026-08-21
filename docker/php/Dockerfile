FROM composer:2.7 AS dependencies

WORKDIR /app

COPY backend/composer.json ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader

FROM php:7.4-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers rewrite ssl

WORKDIR /var/www/app

COPY --from=dependencies /app/vendor ./vendor
COPY --from=dependencies /app/thinkphp ./thinkphp
COPY backend/ ./
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

# ThinkPHP 5.0.24 uses curly-brace string offsets, which PHP 7.4 flags as a
# compile-time deprecation; think\Error turns it into a fatal exception on the
# first Db query. Rewrite the single offending expression to bracket syntax.
RUN sed -i 's/ord($value{0})/ord($value[0])/' thinkphp/library/think/db/Query.php \
    && grep -q 'ord($value\[0\])' thinkphp/library/think/db/Query.php

RUN mkdir -p /tmp/meiyile-runtime \
    && chown -R www-data:www-data /tmp/meiyile-runtime \
    && find /var/www/app -type d -exec chmod 755 {} \; \
    && find /var/www/app -type f -exec chmod 644 {} \;

ENV RUNTIME_PATH=/tmp/meiyile-runtime

EXPOSE 80
