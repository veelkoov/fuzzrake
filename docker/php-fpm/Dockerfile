FROM php:8.6.1-fpm-alpine3.25

ARG DEV_MACHINE=no
ENV DEV_MACHINE="$DEV_MACHINE"

ARG DOCKER_UID=1000
ENV DOCKER_UID="$DOCKER_UID"

#
# Packages installation
#

RUN wget https://getcomposer.org/installer -O /tmp/composer_installer \
        && php /tmp/composer_installer --install-dir=/usr/local/bin --filename=composer \
        && rm /tmp/composer_installer

# Git is needed for managing Symfony recipes in the container
# oniguruma(-dev) required by mbstring
RUN apk add --no-cache \
        acl \
        icu \
        libpng \
        libzip \
        oniguruma \
        php-intl \
        pnpm \
        util-linux

# No gh in the container; manual version management & checksum validation
ARG PIE_VERSION=1.6.4
ARG PIE_SHA256_CHECKSUM=16e87b4e3870dc3045690afaf0b6833dab4af23b418cebd121aedb96ffe1946d

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
        icu-dev \
        libpng-dev \
        libzip-dev \
        linux-headers \
        oniguruma-dev \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        gd \
        intl \
        mbstring \
        zip \
    && if [ "$DEV_MACHINE" = "yes" ]; then \
        apk add --no-cache \
            chromium \
            chromium-chromedriver \
            git \
        && curl -sSfL --max-redirs 5 -o /usr/local/bin/pie.phar "https://github.com/php/pie/releases/download/$PIE_VERSION/pie.phar" \
        && chmod a+x /usr/local/bin/pie.phar \
        && echo "$PIE_SHA256_CHECKSUM /usr/local/bin/pie.phar" > /tmp/pie.phar.sha256sum \
        && sha256sum -c /tmp/pie.phar.sha256sum \
        && rm /tmp/pie.phar.sha256sum \
        && pie.phar install xdebug/xdebug:3.6.0alpha1@alpha; \
    fi \
    && apk del .build-deps

#
# 1. Make sure that the reference copies of config files are up-to-date with the originals in the Docker image (diff)
# 2. Set up our versions of the configuration files (cp)
#

RUN --mount=source=php.ini-production.dist,target=/tmp/php.ini-production.dist \
    --mount=source=php.ini,target=/tmp/php.ini \
    diff "/tmp/php.ini-production.dist" "$PHP_INI_DIR/php.ini-production" \
    && cp "/tmp/php.ini" "$PHP_INI_DIR/php.ini"

RUN --mount=source=docker-php-ext-xdebug.ini,target=/tmp/docker-php-ext-xdebug.ini \
    --mount=source=docker-php-ext-xdebug.ini.dist,target=/tmp/docker-php-ext-xdebug.ini.dist \
    if [ "$DEV_MACHINE" = "yes" ]; then \
        diff "/tmp/docker-php-ext-xdebug.ini.dist" "$PHP_INI_DIR/conf.d/docker-php-ext-xdebug.ini" \
        && cp "/tmp/docker-php-ext-xdebug.ini" "$PHP_INI_DIR/conf.d/docker-php-ext-xdebug.ini"; \
    fi

#
# Set up entrypoint
#

COPY entrypoint.sh /entrypoint.sh
CMD ["/entrypoint.sh"]

#
# Set up working directory
#

WORKDIR /var/www/html
VOLUME /var/www/html

#
# Put composer cache in var to keep in between container rebuilds
#

ENV COMPOSER_HOME=/var/www/html/var/composer

#
# Development stuff, but OK to be included in production image
#

ENV PANTHER_CHROME_DRIVER_BINARY=/usr/lib/chromium/chromedriver
ENV PANTHER_NO_SANDBOX=1
ENV CHROME_CONFIG_HOME=/tmp/chromium-config-home
ENV CHROME_USER_DATA_DIR=/tmp/chromium-user-data
