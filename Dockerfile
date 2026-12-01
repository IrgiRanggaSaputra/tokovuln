FROM php:8.2-apache

# Install PDO MySQL extension and utilities
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg-dev \
    default-mysql-client \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql mysqli gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Set Apache DocumentRoot to /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Intentional lab misconfiguration: serve backup extensions as plain text & allow verbose PHP errors
RUN printf '<Directory /var/www/html/public>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
    AddType text/plain .bak .save .old\n\
</Directory>\n' > /etc/apache2/conf-available/tokonusantara.conf \
    && a2enconf tokonusantara

RUN printf "display_errors = On\n\
display_startup_errors = On\n\
error_reporting = E_ALL\n\
upload_max_filesize = 10M\n\
post_max_size = 12M\n\
session.cookie_httponly = 0\n\
date.timezone = Asia/Jakarta\n" > /usr/local/etc/php/conf.d/tokonusantara.ini

WORKDIR /var/www/html

COPY src/ /var/www/html/src/
COPY public/ /var/www/html/public/

RUN mkdir -p /var/www/html/public/uploads/products \
    && chown -R www-data:www-data /var/www/html/public/uploads \
    && chmod -R 775 /var/www/html/public/uploads

EXPOSE 80
