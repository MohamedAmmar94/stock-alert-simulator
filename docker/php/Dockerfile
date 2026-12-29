
FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install \
        pdo_mysql \
        mysqli \
        opcache \
        zip \
    && pecl install opentelemetry \
    && docker-php-ext-enable opentelemetry \
    && a2enmod rewrite \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri \
    -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/000-default.conf \
    /etc/apache2/apache2.conf

WORKDIR /var/www/html

RUN printf '%s\n' \
    'memory_limit=512M' \
    'max_execution_time=60' \
    'opcache.enable=1' \
    'opcache.validate_timestamps=1' \
    > /usr/local/etc/php/conf.d/app.ini
# RUN printf '%s\n' \
#     'memory_limit=512M' \
#     'max_execution_time=60' \
#     'opcache.enable=1' \
#     'opcache.validate_timestamps=0' \
#     'opcache.memory_consumption=192' \
#     'opcache.max_accelerated_files=20000' \
#     'realpath_cache_size=4096K' \
#     'realpath_cache_ttl=600' \
#     > /usr/local/etc/php/conf.d/app.ini
EXPOSE 80
