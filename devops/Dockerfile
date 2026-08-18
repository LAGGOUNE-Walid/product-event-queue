FROM php:8.5-cli-alpine

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache bash $PHPIZE_DEPS \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && apk del $PHPIZE_DEPS
WORKDIR /var/www
