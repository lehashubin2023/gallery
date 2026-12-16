FROM php:8.5.12-fpm-bookworm

RUN dpkg --add-architecture i386 \
    && sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        git unzip zip rsync wine wine32:i386 wine64 xvfb xauth fonts-liberation \
        libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libicu-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j4 gd intl zip pcntl exif bcmath \
    && echo 'memory_limit=512M' > "$PHP_INI_DIR/conf.d/nativephp.ini"

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:24-bookworm-slim /usr/local/ /usr/local/

RUN useradd --create-home --uid 1000 builder \
    && install -d -o builder -g builder /home/builder/.cache
USER builder
WORKDIR /home/builder
ENV WINEDEBUG=-all \
    COMPOSER_CACHE_DIR=/home/builder/.cache/composer \
    npm_config_cache=/home/builder/.cache/npm \
    npm_config_prefer_offline=true \
    npm_config_audit=false \
    npm_config_fund=false
ENTRYPOINT ["bash", "/source/docker/nativephp/build.sh"]
