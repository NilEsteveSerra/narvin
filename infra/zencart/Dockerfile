ARG PHP_VERSION=8.4

FROM php:${PHP_VERSION}-apache-bookworm AS base

RUN set -eu; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
      libicu-dev \
      libzip-dev \
      libpng-dev \
      libjpeg62-turbo-dev \
      libwebp-dev \
      libfreetype6-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql zip intl gd opcache; \
    rm -rf /var/lib/apt/lists/*

RUN set -eu; \
    a2enmod rewrite headers deflate expires remoteip setenvif autoindex authz_groupfile; \
    a2dismod -f status; \
    printf 'Listen 8080\n' > /etc/apache2/ports.conf; \
    mkdir -p /var/run/apache2 /var/lock/apache2; \
    chown -R www-data:www-data /var/run/apache2 /var/lock/apache2

COPY infra/zencart/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY infra/zencart/apache/security.conf /etc/apache2/conf-available/security.conf
RUN a2enconf security

COPY infra/zencart/php/php.base.ini /usr/local/etc/php/conf.d/zz-10-narvin-base.ini
COPY infra/zencart/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod 0755 /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
USER www-data
EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]

FROM base AS dev

USER root

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN set -eu; \
    pecl install xdebug; \
    docker-php-ext-enable xdebug; \
    rm -rf /tmp/pear; \
    cp /usr/local/etc/php/php.ini-development /usr/local/etc/php/php.ini

COPY infra/zencart/php/php.dev.ini /usr/local/etc/php/conf.d/zz-20-narvin-env.ini

ENV APP_ENV=development \
    XDEBUG_MODE=off

USER www-data

FROM base AS prod

ARG ZC_ADMIN_DIR

USER root

RUN set -eu; \
    if [ -z "${ZC_ADMIN_DIR:-}" ] || [ "${ZC_ADMIN_DIR}" = "admin" ]; then \
      echo "ERROR: ZC_ADMIN_DIR must be set to a non-empty value other than 'admin'" >&2; \
      exit 1; \
    fi; \
    if ! printf '%s' "${ZC_ADMIN_DIR}" | grep -Eq '^[A-Za-z0-9_-]+$'; then \
      echo "ERROR: ZC_ADMIN_DIR must match ^[A-Za-z0-9_-]+$" >&2; \
      exit 1; \
    fi

COPY ./zencart /var/www/html
COPY ./custom/zc_plugins/ /var/www/html/zc_plugins/
COPY ./custom/templates/ /var/www/html/includes/templates/

RUN set -eu; \
    rm -rf \
      /var/www/html/zc_install \
      /var/www/html/composer.json \
      /var/www/html/composer.lock \
      /var/www/html/vendor \
      /var/www/html/.git \
      /var/www/html/not_for_release \
      /var/www/html/zc_plugins/.gitkeep \
      /var/www/html/includes/templates/.gitkeep; \
    find /var/www/html -name '.git' -exec rm -rf {} +; \
    rm -f /var/www/html/logs/*.log; \
    if [ -e "/var/www/html/${ZC_ADMIN_DIR}" ]; then \
      echo "ERROR: ZC_ADMIN_DIR collides with existing path /var/www/html/${ZC_ADMIN_DIR}" >&2; \
      exit 1; \
    fi; \
    mv -T /var/www/html/admin "/var/www/html/${ZC_ADMIN_DIR}"; \
    rm -rf \
      "/var/www/html/${ZC_ADMIN_DIR}/includes/configure.php" \
      "/var/www/html/${ZC_ADMIN_DIR}/includes/local"/configure*.php; \
    mkdir -p /opt/zencart-seed; \
    cp -a /var/www/html/images /opt/zencart-seed/images; \
    cp -a /var/www/html/includes/languages/english/html_includes /opt/zencart-seed/html_includes; \
    cp -a /var/www/html/logs /opt/zencart-seed/logs; \
    cp -a /var/www/html/cache /opt/zencart-seed/cache; \
    cp -a /var/www/html/media /opt/zencart-seed/media; \
    cp -a /var/www/html/pub /opt/zencart-seed/pub; \
    cp -a /var/www/html/download /opt/zencart-seed/download; \
    chown -R www-data:www-data /opt/zencart-seed; \
    chmod -R u+rwX,g+rX,o-rwx /opt/zencart-seed; \
    chown -R root:www-data /var/www/html; \
    find /var/www/html -type d -exec chmod 0750 {} +; \
    find /var/www/html -type f -exec chmod 0640 {} +; \
    mkdir -p \
      /var/www/html/cache \
      /var/www/html/logs \
      /var/www/html/images \
      /var/www/html/pub \
      /var/www/html/media \
      /var/www/html/download \
      /var/www/html/includes/languages/english/html_includes; \
    chown -R www-data:www-data \
      /var/www/html/cache \
      /var/www/html/logs \
      /var/www/html/images \
      /var/www/html/pub \
      /var/www/html/media \
      /var/www/html/download \
      /var/www/html/includes/languages/english/html_includes; \
    chmod -R u+rwX,g+rX,o-rwx \
      /var/www/html/cache \
      /var/www/html/logs \
      /var/www/html/images \
      /var/www/html/pub \
      /var/www/html/media \
      /var/www/html/download \
      /var/www/html/includes/languages/english/html_includes

COPY infra/zencart/configure.prod.php /var/www/html/includes/configure.php
RUN set -eu; \
    chown root:www-data /var/www/html/includes/configure.php; \
    chmod 0444 /var/www/html/includes/configure.php; \
    cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini

COPY infra/zencart/php/php.prod.ini /usr/local/etc/php/conf.d/zz-20-narvin-env.ini

ENV APP_ENV=production

USER www-data
