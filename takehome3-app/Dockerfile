FROM php:8.5-apache

RUN docker-php-ext-install pdo pdo_mysql

WORKDIR /var/www/html

COPY src/ /var/www/html/

EXPOSE 80