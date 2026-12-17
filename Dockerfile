FROM php:8.4-apache-bookworm

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

ARG ACCEPT_ODBC_EULA=N

ENV APACHE_DOCUMENT_ROOT=/var/www/html/web \
    APP_ENV=prod \
    COOKIE_SECURE=true

WORKDIR /var/www/html

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        libfreetype6-dev \
        libgssapi-krb5-2 \
        libicu-dev \
        libjpeg62-turbo-dev \
        libtool \
        libonig-dev \
        libpng-dev \
        libzip-dev \
        unixodbc-dev \
        unzip \
        $PHPIZE_DEPS; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" gd intl mbstring zip; \
    curl -fsSLO https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb; \
    dpkg -i packages-microsoft-prod.deb; \
    rm packages-microsoft-prod.deb; \
    apt-get update; \
    if [ "$ACCEPT_ODBC_EULA" != "Y" ]; then \
        echo "Acepta la licencia de Microsoft ODBC Driver 18 configurando ACCEPT_ODBC_EULA=Y." >&2; \
        exit 1; \
    fi; \
    ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18; \
    curl -fsSL https://github.com/php/pie/releases/latest/download/pie.phar -o /usr/local/bin/pie; \
    chmod 0755 /usr/local/bin/pie; \
    pie install --with-php-config=/usr/local/bin/php-config microsoft/pdo_sqlsrv:5.14.0; \
    docker-php-ext-enable pdo_sqlsrv; \
    apt-get purge -y --auto-remove $PHPIZE_DEPS git libtool; \
    rm -rf /var/lib/apt/lists/*

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --classmap-authoritative --no-scripts

COPY --chown=www-data:www-data . /var/www/html/

RUN set -eux; \
    a2enmod rewrite headers; \
    sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf; \
    sed -ri 's/(CustomLog .*access\.log) combined/\1 yii2_no_query/' /etc/apache2/sites-available/*.conf; \
    printf '<Directory %s>\n    AllowOverride All\n    Require all granted\n</Directory>\n' "$APACHE_DOCUMENT_ROOT" \
        > /etc/apache2/conf-available/yii2-web.conf; \
    printf '%s\n' \
        'LogFormat "%h %l %u %t \"%m %U %H\" %>s %b" yii2_no_query' \
        > /etc/apache2/conf-available/yii2-logs.conf; \
    printf '%s\n' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        > /etc/apache2/conf-available/yii2-security.conf; \
    printf '%s\n' \
        'expose_php=Off' \
        'display_errors=Off' \
        'log_errors=On' \
        'session.use_strict_mode=1' \
        'session.use_only_cookies=1' \
        'session.cookie_httponly=1' \
        'session.cookie_samesite=Lax' \
        > /usr/local/etc/php/conf.d/yii2-security.ini; \
    a2enconf yii2-web yii2-logs yii2-security; \
    mkdir -p /var/www/html/runtime /var/www/html/web/assets; \
    chown -R www-data:www-data /var/www/html/runtime /var/www/html/web/assets; \
    chmod 0775 /var/www/html/runtime /var/www/html/web/assets

EXPOSE 80
