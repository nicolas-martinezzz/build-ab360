# Staging web container — mirrors the production server: Apache serving the
# static export, PHP running the endpoints in api/ and the admin panel.
#
# PHP_VERSION is a build arg so aligning it with the hosting provider's PHP is
# a one-line change in docker-compose.staging.yml.
ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-apache

# pdo_mysql: every endpoint connects through PDO (see public/api/*.php).
# socat:     private/smtp_mailer.php opens a socket to 127.0.0.1:25, the
#            server's own Postfix. The entrypoint forwards that port to the
#            Mailpit container so the mailer itself needs no changes.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends socat; \
    rm -rf /var/lib/apt/lists/*; \
    docker-php-ext-install pdo_mysql; \
    a2enmod rewrite headers

COPY php.ini /usr/local/etc/php/conf.d/zz-staging.ini
COPY site.conf /etc/apache2/sites-available/000-default.conf
COPY admin.conf /etc/apache2/sites-available/admin.conf
COPY entrypoint.sh /usr/local/bin/staging-entrypoint

# The admin panel is its own host in production (admin.yutopias.com), so it
# gets its own vhost here instead of a subdirectory of the site.
RUN set -eux; \
    echo "Listen 8080" >> /etc/apache2/ports.conf; \
    a2ensite admin; \
    # The entrypoint is authored on Windows: a CRLF line ending would make the
    # kernel look for an interpreter named "/bin/sh\r" and fail to start.
    sed -i 's/\r$//' /usr/local/bin/staging-entrypoint; \
    chmod +x /usr/local/bin/staging-entrypoint

ENTRYPOINT ["/usr/local/bin/staging-entrypoint"]
CMD ["apache2-foreground"]
