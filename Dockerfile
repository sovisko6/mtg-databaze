# Použijeme oficiální PHP obraz s webovým serverem Apache
FROM php:8.2-apache

# Instalace systémových závislostí a PHP rozšíření (MongoDB a Redis)
RUN apt-get update && apt-get install -y \
    libssl-dev \
    libcurl4-openssl-dev \
    unzip \
    git \
    && pecl install mongodb redis \
    && docker-php-ext-enable mongodb redis

# Nastavení pracovního adresáře
WORKDIR /var/www/html
