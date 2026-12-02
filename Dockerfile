# Imagen para publicar el sistema en Render (Render no tiene un entorno PHP nativo: se usa Docker).
FROM php:8.3-apache

# Extensión de MySQL, certificados (la base en la nube exige conexión cifrada) y módulos de Apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# PHP en modo producción: no muestra errores en pantalla y no revela la versión
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'date.timezone=America/Argentina/Jujuy\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/zz-app.ini"

# Render indica el puerto con la variable PORT (por defecto 10000): Apache tiene que escuchar ahí
ENV PORT=10000
RUN sed -ri 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/app.conf \
    && a2enconf app

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000
