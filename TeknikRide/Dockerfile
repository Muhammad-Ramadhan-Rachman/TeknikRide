FROM php:8.3-apache

# Ekstensi PHP yang dibutuhkan (PDO MySQL). fileinfo, curl, mbstring, openssl sudah bawaan image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

COPY . /var/www/html

# Konfigurasi Apache: aktifkan .htaccess dan deteksi HTTPS dari proxy Railway
COPY docker/apache-teknikride.conf /etc/apache2/conf-available/teknikride.conf
RUN a2enconf teknikride \
    && a2enmod headers \
    && chmod +x /var/www/html/docker/entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]
