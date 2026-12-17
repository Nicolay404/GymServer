# NODO SERVIDOR: Apache + PHP 8.2 con la API (router, controladores y modelos). Sin interfaz.
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && apt-get clean && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers ssl \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/zz-hardening.conf \
    && printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\ndate.timezone=America/Guayaquil\n' > /usr/local/etc/php/conf.d/app.ini

COPY docker/servidor/tls.conf /etc/apache2/conf-enabled/zz-tls.conf
COPY config/ /var/www/html/config/
COPY models/ /var/www/html/models/
COPY controllers/ /var/www/html/controllers/
COPY public/ /var/www/html/public/
COPY database/schema.sql database/refresh_tokens.sql docker/servidor/init-db.php /opt/forja/

RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
# AUTO_MIGRATE=1 (nube): crea las tablas en el primer arranque. En Docker Compose lo hace PostgreSQL.
CMD ["sh", "-c", "php /opt/forja/init-db.php && exec apache2-foreground"]
