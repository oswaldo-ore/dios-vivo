# Select PHP from the approved upgrade matrix; 8.1 is the Laravel 8 baseline.
ARG PHP_VERSION=8.1
FROM php:${PHP_VERSION}-cli-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    fonts-dejavu-core \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        zip \
        bcmath \
        intl \
        gd \
        exif \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11.3@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f /usr/bin/composer /usr/bin/composer

ENV COMPOSER_HOME=/tmp/composer-home \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    COMPOSER_CACHE_FILES_DIR=/composer-downloads \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

CMD ["php", "--version"]
