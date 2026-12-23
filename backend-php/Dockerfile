FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

FROM php:8.3-apache AS runtime
RUN a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/app/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && sed -ri 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/app/public>\n  AllowOverride None\n  Require all granted\n  FallbackResource /index.php\n</Directory>\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/app.conf \
    && a2enconf app \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /var/www/app
COPY --from=vendor /app/vendor ./vendor
COPY composer.json ./
COPY public ./public
COPY src ./src
COPY config ./config
RUN mkdir -p /var/www/app/data /var/www/research && chown -R www-data:www-data /var/www/app/data
ENV DB_PATH=/var/www/app/data/app.db RESEARCH_DIR=/var/www/research
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=10s --retries=5 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/api/dataset/info")===false?1:0);'
