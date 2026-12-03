# Environnement d'exécution fidèle à la production de SERVAL (PHP 7.4, SQLite)
FROM php:7.4-cli

# Debian 11 n'est plus maintenue: ses paquets sont sur archive.debian.org 
RUN printf 'deb http://archive.debian.org/debian bullseye main\ndeb http://archive.debian.org/debian-security bullseye-security main\n' > /etc/apt/sources.list \
 && printf 'Acquire::Check-Valid-Until "false";\n' > /etc/apt/apt.conf.d/99archive \
 && apt-get update && apt-get install -y --no-install-recommends \
      git unzip sqlite3 libzip-dev libpng-dev \
 && docker-php-ext-install zip gd \
 && pecl install pcov && docker-php-ext-enable pcov \
 && rm -rf /var/lib/apt/lists/*

# Version de Composer figée pour la reproductibilité
COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer
ENV TZ=Europe/Paris
# Configuration PHP de production (docs/exploitation/php.ini.prod, relevé du 12/09/2024)
RUN printf '%s\n' \
      'date.timezone = "Europe/Paris"' \
      'display_errors = Off' \
      'log_errors = On' \
      'error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE' \
      'memory_limit = 256M' \
      'default_charset = "UTF-8"' \
      > /usr/local/etc/php/conf.d/zz-production.ini
      
WORKDIR /app

