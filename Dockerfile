FROM php:8.3-apache

WORKDIR /var/www/html

COPY app/ /var/www/html/

# The demo failure marker is stored in /tmp and disappears when Kubernetes
# restarts the container.
RUN chown -R www-data:www-data /var/www/html \
    && a2enmod headers

ENV APACHE_DOCUMENT_ROOT=/var/www/html
EXPOSE 80

HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
  CMD php -r "exit(@file_get_contents('http://127.0.0.1/health.php') !== false ? 0 : 1);" || exit 1
