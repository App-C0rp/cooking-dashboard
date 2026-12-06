FROM composer:2.11.3 AS composer

FROM php:8.5.13-fpm-trixie

ARG UID=1000
ARG GID=1000

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev \
        libonig-dev \
        libicu-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libwebp-dev \
        jpegoptim optipng pngquant gifsicle \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring zip exif pcntl bcmath intl gd

COPY --from=composer /usr/bin/composer /usr/bin/composer

RUN groupadd --gid ${GID} laravel \
    && useradd --uid ${UID} --gid ${GID} --create-home --shell /bin/sh laravel \
    && sed -i "s/user = www-data/user = laravel/g; s/group = www-data/group = laravel/g" /usr/local/etc/php-fpm.d/www.conf

USER laravel

EXPOSE 9000
CMD ["php-fpm"]
