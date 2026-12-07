# ΑΡΙΑΔΝΗ: PHP-FPM with the application inside the image. No database server, no front-end build: the archive is
# read from the folder mounted at /archive (read-only), the pages are plain Blade with a local Bootstrap stylesheet.
FROM ubuntu:26.04
ARG PHP_VERSION=8.5
ENV DEBIAN_FRONTEND=noninteractive PHP_VERSION=${PHP_VERSION} COMPOSER_ALLOW_SUPERUSER=1
RUN printf 'Acquire::Retries "5";\nAcquire::http::Timeout "30";\nAcquire::https::Timeout "30";\n' > /etc/apt/apt.conf.d/80-retries \
 && apt-get update \
 && apt-get install -y --no-install-recommends ca-certificates tzdata unzip \
      php${PHP_VERSION}-fpm php${PHP_VERSION}-cli php${PHP_VERSION}-sqlite3 php${PHP_VERSION}-mbstring \
      php${PHP_VERSION}-xml php${PHP_VERSION}-intl php${PHP_VERSION}-curl composer \
 && apt-get clean && rm -rf /var/lib/apt/lists/*
# PHP-FPM on TCP 9000 for the nginx container, logs to stderr, the environment kept
RUN sed -i -e 's|^listen = .*|listen = 9000|' -e 's|^;clear_env = no|clear_env = no|' \
           -e 's|^;request_terminate_timeout = .*|request_terminate_timeout = 200s|' /etc/php/${PHP_VERSION}/fpm/pool.d/www.conf \
 && sed -i -e 's|^error_log = .*|error_log = /proc/self/fd/2|' /etc/php/${PHP_VERSION}/fpm/php-fpm.conf \
 && ln -s /usr/sbin/php-fpm${PHP_VERSION} /usr/local/sbin/php-fpm && mkdir -p /run/php
COPY docker/php/local.ini /etc/php/${PHP_VERSION}/fpm/conf.d/99-ariadne.ini
COPY docker/php/local.ini /etc/php/${PHP_VERSION}/cli/conf.d/99-ariadne.ini
WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader \
 && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 9000
CMD ["php-fpm", "-F"]
