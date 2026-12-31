FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libsqlite3-dev libonig-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite zip mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY . .

RUN printf "upload_max_filesize=512M\npost_max_size=512M\nmemory_limit=512M\nmax_execution_time=300\nmax_input_time=300\n" > /usr/local/etc/php/conf.d/uploads.ini \
    && composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p database storage/framework/sessions storage/framework/views storage/framework/cache \
    && touch database/database.sqlite \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 80
CMD php artisan migrate --force && apache2-foreground
