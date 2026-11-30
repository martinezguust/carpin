# =====================================================
# Carpintería Carpin – Dockerfile
# Imagen para publicar el sistema en Railway (plan Hobby):
# PHP 8.3 + Apache, con las extensiones que usa el sistema,
# dependencias de Composer sin las de desarrollo, el sitio
# servido desde public/ y Apache escuchando en el puerto de
# la variable PORT. La configuración se toma de variables de
# entorno (config/config.example.php). En XAMPP no se usa.
# =====================================================

FROM php:8.3-apache

# ===== Extensiones de PHP =====
# pdo_mysql: conexión a la base; gd (JPEG, PNG, WebP y FreeType): imágenes y
# Dompdf; zip: descargas de Composer. mbstring, dom y fileinfo ya vienen incluidas.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip \
    && rm -rf /var/lib/apt/lists/*

# ===== PHP: configuración de producción y límites iguales a XAMPP =====
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php-carpin.ini "$PHP_INI_DIR/conf.d/carpin.ini"

# ===== Apache: un solo MPM (prefork, el de mod_php), mod_rewrite, sitio en
# public/ y puerto de la variable PORT =====
RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork \
    && a2enmod rewrite \
    && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-available/carpin-servidor.conf \
    && a2enconf carpin-servidor
COPY docker/apache-carpin.conf /etc/apache2/sites-available/000-default.conf

# ===== Dependencias de Composer (solo producción) =====
WORKDIR /var/www/html
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

# ===== Código del sistema =====
COPY . .

# config.php se arma con la plantilla (lee las variables de entorno) y se
# guarda una copia de public/uploads (carpetas y .htaccess) para preparar el
# volumen de Railway al arrancar
RUN cp config/config.example.php config/config.php \
    && cp -a public/uploads /opt/carpin-uploads-base \
    && chown -R www-data:www-data public/uploads

# ===== Arranque =====
COPY docker/arranque.sh /usr/local/bin/carpin-arranque
RUN chmod +x /usr/local/bin/carpin-arranque

ENV PORT=80
EXPOSE 80
CMD ["carpin-arranque"]
