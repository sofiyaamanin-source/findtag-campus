# FindTag Campus – container for Railway (PHP 8.2 + Apache, so the .htaccess rules still apply)
FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
 && (a2dismod mpm_event mpm_worker || true) \
 && a2enmod mpm_prefork rewrite headers \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && { echo 'upload_max_filesize=4M'; echo 'post_max_size=8M'; echo 'expose_php=Off'; } > /usr/local/etc/php/conf.d/findtag.ini

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads/found && chown -R www-data:www-data /var/www/html/uploads

# At start-up: keep only one Apache MPM (prefork, needed by PHP), listen on Railway's $PORT,
# and let Apache write finder photos to the volume.
CMD rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
 && a2enmod mpm_prefork >/dev/null \
 && sed -ri "s/^Listen [0-9]+$/Listen ${PORT:-80}/" /etc/apache2/ports.conf \
 && sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf \
 && mkdir -p /var/www/html/uploads/found && chown -R www-data:www-data /var/www/html/uploads/found \
 && apache2-foreground
