FROM php:8.2-apache

# Install ekstensi mysqli dan pdo_mysql untuk koneksi ke Aiven
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Aktifkan mod_rewrite Apache
RUN a2enmod rewrite

# Salin seluruh file project ke folder web server Apache
COPY . /var/www/html/

# Atur izin akses folder
RUN chown -R www-data:www-data /var/www/html