FROM php:8.2-apache

# Instalar extensiones PHP necesarias para MySQL, FPDF y manejo de textos/imágenes
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg-dev \
        libwebp-dev \
        libonig-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install mysqli pdo pdo_mysql mbstring gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configuración PHP optimizada para producción
RUN { \
    echo "date.timezone = America/Mexico_City"; \
    echo "default_charset = UTF-8"; \
    echo "upload_max_filesize = 10M"; \
    echo "post_max_size = 12M"; \
    echo "display_errors = Off"; \
    echo "log_errors = On"; \
    echo "error_log = /proc/self/fd/2"; \
    echo "session.cookie_httponly = 1"; \
    echo "session.use_strict_mode = 1"; \
} > /usr/local/etc/php/conf.d/nexus-pc.ini

# Configurar Apache para servir index.html e index.php y usar la variable PORT de Railway
RUN printf '<Directory /var/www/html>\n\
    Options -Indexes +FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
    DirectoryIndex index.html index.php\n\
</Directory>\n' > /etc/apache2/conf-available/nexus-pc.conf \
    && a2enconf nexus-pc

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/uploads/comprobantes \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 8080

CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
