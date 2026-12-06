FROM php:8.2-apache

# PDO MySQL driver used by config/database.php
RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html

# Database credentials are injected by docker-compose as environment variables (no .env in the image).
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
