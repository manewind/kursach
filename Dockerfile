FROM php:8.2-apache

# Enable PDO MySQL and Apache rewrite for clean routes.
RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite

# Use our Apache vhost that points at /var/www/html/public.
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
