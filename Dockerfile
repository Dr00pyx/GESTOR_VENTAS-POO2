FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/public/img /var/www/html/storage/logs \
    && chown -R www-data:www-data /var/www/html/public/img /var/www/html/storage \
    && chmod -R 775 /var/www/html/public/img /var/www/html/storage

EXPOSE 80
