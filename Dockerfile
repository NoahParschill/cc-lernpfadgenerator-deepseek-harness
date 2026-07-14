FROM php:8.1-apache

# 1. System-Abhängigkeiten installieren
RUN apt-get update && apt-get install -y \
    libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libicu-dev libxml2-dev curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install mysqli zip gd intl soap exif \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 2. PHP-Limit für Moodle erhöhen
RUN echo "max_input_vars = 5000" > /usr/local/etc/php/conf.d/moodle.ini

# 3. Moodle herunterladen und entpacken (KORRIGIERTE URL)
RUN curl -L https://download.moodle.org/download.php/direct/stable403/moodle-latest-403.tgz -o moodle.tgz \
    && tar -xzf moodle.tgz -C /var/www/html --strip-components=1 \
    && rm moodle.tgz

# 4. Daten-Ordner anlegen und Rechte für den Apache-Webserver setzen
RUN mkdir /var/www/moodledata \
    && chown -R www-data:www-data /var/www/html /var/www/moodledata \
    && chmod -R 755 /var/www/html \
    && chmod -R 770 /var/www/moodledata

# 5. Apache umask setzen: 022 = neue Dateien werden 644 (world-readable)
#    PHP (via mod_php/Apache) respektiert den Apache-umask.
#    Verhindert Permission-Denied auf config.php nach Moodle-Installation.
RUN echo "umask 022" >> /etc/apache2/envvars