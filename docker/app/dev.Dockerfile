FROM php:8.4-fpm-alpine3.23

RUN apk add --no-cache \
    bash \
    git \
    curl \
    libzip-dev \
    libpng-dev \
    postgresql-dev \
    autoconf \
    g++ \
    make \
    linux-headers \
    icu-dev \
    oniguruma-dev

RUN docker-php-ext-install \
    pdo_pgsql \
    pgsql \
    bcmath \
    sockets \
    intl \
    mbstring \
    opcache \
    zip

RUN pecl install redis \
    && docker-php-ext-enable redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

ARG UID=1000
ARG GID=1000
RUN addgroup -g ${GID} app && adduser -D -u ${UID} -G app app
RUN chown -R app:app /var/www/html
USER app

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]

EXPOSE 8000