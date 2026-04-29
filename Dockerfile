# Gera public/build (Vite + Tailwind). Sem isto, o .dockerignore remove node_modules e o CSS fica sem utilitários (ex.: bg-blue-*).
FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm install --no-audit --no-fund
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
RUN npm run build

# PHP + Apache
FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    curl \
    libsqlite3-dev

RUN apt-get clean && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd pdo_sqlite

RUN mkdir -p /tmp/php && chmod 777 /tmp/php
RUN echo "sys_temp_dir=/tmp/php" >> /usr/local/etc/php/conf.d/docker-php-temp.ini
RUN echo "upload_tmp_dir=/tmp/php" >> /usr/local/etc/php/conf.d/docker-php-temp.ini

COPY docker/php/php-production.ini /usr/local/etc/php/conf.d/zzz-production.ini

RUN a2enmod rewrite

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

COPY --from=frontend /app/public/build /var/www/html/public/build

RUN mkdir -p /var/www/html/bootstrap/cache
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/unnicapay-entrypoint.sh
RUN chmod +x /usr/local/bin/unnicapay-entrypoint.sh

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/unnicapay-entrypoint.sh"]
CMD ["apache2-foreground"]
