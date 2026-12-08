FROM public.ecr.aws/docker/library/composer:2.9 AS composer
FROM public.ecr.aws/docker/library/php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev unzip git \
    && docker-php-ext-install -j2 pdo_mysql pcntl zip bcmath \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html
RUN git config --system --add safe.directory /var/www/html
USER www-data

