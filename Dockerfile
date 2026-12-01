FROM php:8.2-cli-alpine

RUN apk add --no-cache \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libxml2-dev \
    unzip \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        gd \
        dom \
        xml

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock* /app/
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

COPY . /app

RUN mkdir -p /app/var/smarty/templates_c /app/var/smarty/configs /app/var/smarty/cache /app/var/pdf /app/var/log \
    && chmod -R a+rw /app/var/smarty /app/var/pdf /app/var/log

CMD ["php", "bin/mail-001.php"]
