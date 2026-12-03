# PHP image for running the test suite and php -l without a local PHP install.
# Built by .claude/scripts/phpunit.sh as huitzilopochtli-test:php7.4.
# Matches CI (.circleci/config.yml): PHP 7.4, PostgreSQL driver, Composer 2.7.7.
FROM php:7.4-cli-alpine

RUN apk add --no-cache libpq-dev git unzip \
    && docker-php-ext-install pdo_pgsql pgsql

COPY --from=composer:2.7.7 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app
