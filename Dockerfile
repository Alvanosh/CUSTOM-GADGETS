FROM php:8.2-apache
RUN a2enmod rewrite \
 && useradd --system --uid 10013 ctf \
 && mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html
WORKDIR /var/www/html
COPY index.php ./
COPY src ./src
COPY public ./public
COPY uploads/.keep ./uploads/.keep
COPY flag.php /tmp/flag.php
ARG CTF_FLAG=OXCODE{CUSTOM_GADGET_CHAIN_ARCHIVE_RENDERER}
RUN printf '%s\n' "$CTF_FLAG" > /run/ctf-flag \
 && chmod 0444 /run/ctf-flag \
 && rm -f /tmp/flag.php \
 && chown -R www-data:www-data /var/www/html \
 && chmod 0750 /var/www/html/uploads
EXPOSE 80
