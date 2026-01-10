FROM php:8.4-apache

# Setze Arbeitsverzeichnis
WORKDIR /var/www/html

# Aktiviere Apache mod_rewrite
RUN a2enmod rewrite

# PHP Error Logging konfigurieren
RUN echo "error_reporting = E_ALL" >> /usr/local/etc/php/conf.d/error-logging.ini \
    && echo "display_errors = Off" >> /usr/local/etc/php/conf.d/error-logging.ini \
    && echo "display_startup_errors = Off" >> /usr/local/etc/php/conf.d/error-logging.ini \
    && echo "log_errors = On" >> /usr/local/etc/php/conf.d/error-logging.ini \
    && echo "error_log = /var/www/html/logs/php-error.log" >> /usr/local/etc/php/conf.d/error-logging.ini

# Session-Verzeichnis erstellen
RUN mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions

# Apache-Konfiguration fuer .htaccess erlauben
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Berechtigungen setzen
RUN chown -R www-data:www-data /var/www/html

# Healthcheck
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -f http://localhost/paccess.php || exit 1

EXPOSE 80
