# Parameterized PHP runtime for Laravel upgrade stages.
# Usage: docker build --build-arg PHP_VERSION=8.3 -t dios-vivo-php:8.3 -f docker/Dockerfile .
# Compatible PHP versions per stage:
#   L8→L9, L9→L10 : 8.1
#   L10→L11, L11→L12 : 8.2
#   L12→L13 : 8.3

ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-cli

# System dependencies (wkhtmltopdf not installed by default; add if Snappy is exercised)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    libgd-dev \
    default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        zip \
        bcmath \
        intl \
        gd \
        exif \
        xml \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composer (pinned to v2)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Mount the checkout via compose volume; do not COPY source here.
# Composer cache dir set to /tmp to avoid permission issues.
ENV COMPOSER_CACHE_DIR=/tmp/composer-cache

CMD ["php", "artisan", "test", "--env=testing"]
