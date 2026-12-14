# NODO SERVIDOR: Apache + PHP 8.2 con la aplicación MVC (modelos, controladores, vistas)
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && apt-get clean && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/zz-hardening.conf \
    && printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\ndate.timezone=America/Guayaquil\n' > /usr/local/etc/php/conf.d/app.ini

COPY config/ /var/www/html/config/
COPY models/ /var/www/html/models/
COPY controllers/ /var/www/html/controllers/
COPY views/ /var/www/html/views/
COPY public/ /var/www/html/public/

RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
