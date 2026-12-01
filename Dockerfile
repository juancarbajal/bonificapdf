FROM php:7.2-cli-alpine

RUN apk add --no-cache \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libxml2-dev \
    && docker-php-ext-configure gd \
        --with-freetype-dir=/usr/include/ \
        --with-jpeg-dir=/usr/include/ \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        gd \
        dom \
        xml

WORKDIR /app

COPY . /app

RUN mkdir -p /app/var/smarty/templates_c /app/var/smarty/configs /app/var/smarty/cache /app/var/pdf /app/var/log \
    && chmod -R a+rw /app/var/smarty /app/var/pdf /app/var/log

CMD ["php", "bin/mail-001.php"]
