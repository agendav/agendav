FROM --platform=$BUILDPLATFORM php:8.5-cli AS builder

RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    gnupg \
    libicu-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-install -j"$(nproc)" intl zip \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

# Add the mandatory files the image needs, so that local dont end up in the image
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-autoloader
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY app app
COPY bin bin
COPY config/default.settings.php config/settings.template.php config/
COPY migrations.yml vite.config.mjs ./
COPY public/index.php public/.htaccess public/
COPY resources/private resources/private
COPY resources/public/assets/img resources/public/assets/img
COPY src src

# Build the app
RUN composer dump-autoload --no-dev --optimize \
    && npm run build:css \
    && npm run build:js \
    && npm run build:app \
    && rm -rf node_modules \
    && ln -s ../resources/public/assets public/assets \
    && mkdir var

FROM php:8.5-apache AS runtime

RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev \
    libicu-dev \
    libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql intl zip \
    && rm -rf /var/lib/apt/lists/*

# PHP production settings: no error output in pages, errors go to the log
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

RUN a2enmod rewrite

ENV APACHE_DOCUMENT_ROOT=/app/public

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf \
    /etc/apache2/apache2.conf \
    /etc/apache2/conf-available/*.conf

COPY docker/agendav/agendav.conf /etc/apache2/conf-available/agendav.conf
RUN a2enconf agendav

WORKDIR /app

COPY --from=builder --chown=www-data:www-data /app /app

# Empty settings.php, mount your own over it for general settings
COPY --chown=www-data:www-data docker/agendav/settings.php /app/config/settings.php
COPY docker/agendav/entrypoint.sh /usr/local/bin/agendav-entrypoint

# Config and runtime state readable only for www-data
RUN mkdir -p /app/var /app/config && chmod -R 750 /app/var /app/config

# Production image: enforce production mode
ENV AGENDAV_ENVIRONMENT=prod

# Logs go to standard output instead of local files
ENV AGENDAV_LOG_FILE=php://stdout

LABEL org.opencontainers.image.title="AgenDAV" \
      org.opencontainers.image.description="CalDAV web client" \
      org.opencontainers.image.source="https://github.com/agendav/agendav" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"

# Sessions, caches and the session key, keep them across updates
VOLUME /app/var

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD php -r 'exit(file_get_contents("http://localhost" . rtrim(getenv("AGENDAV_BASE_PATH"), "/") . "/login") === false ? 1 : 0);'

ENTRYPOINT ["agendav-entrypoint"]
CMD ["apache2-foreground"]
