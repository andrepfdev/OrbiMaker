FROM php:8.2-fpm-alpine

# Dependências do sistema necessárias para as extensões PHP
RUN apk add --no-cache \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libxml2-dev \
    icu-dev \
    libzip-dev \
    curl-dev \
    oniguruma-dev

# Extensões PHP
# GD: WebP + JPEG + FreeType (usados por ImageUploadService)
# mysqli + pdo_mysql: CI4 com MySQLi driver
# intl: CI4 requer; mbstring: strings multibyte
# xml: dompdf (certificados PDF); curl: brevo-php (e-mail)
# zip: CI4 / composer; opcache: cache bytecode em produção
RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
        --with-webp \
 && docker-php-ext-install -j"$(nproc)" \
        mysqli \
        pdo \
        pdo_mysql \
        gd \
        mbstring \
        intl \
        xml \
        curl \
        zip \
        opcache

# Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copiar código do backend e instalar dependências de produção
COPY backend/ .
RUN composer install --no-dev --optimize-autoloader --no-interaction \
 && chown -R www-data:www-data writable public/uploads

# Configs PHP e FPM
COPY docker/php/php.ini  /usr/local/etc/php/conf.d/app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf

# Entrypoint: aguarda DB, executa migrations e inicia FPM
COPY docker/php/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

ENTRYPOINT ["/entrypoint.sh"]
