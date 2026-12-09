FROM gitea.ads.ecogreenoleo.co.id/ad/golden/php-laravel:8.5.12-fpm-trixie

COPY docker/php/certs/ecogreenoleo-EOBMISC-CA.crt /usr/local/share/ca-certificates/ecogreenoleo-EOBMISC-CA.crt
RUN update-ca-certificates

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

COPY --from=gitea.ads.ecogreenoleo.co.id/ad/mirror/docker.io/composer/composer:2.11.2-bin /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html/backend

COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction --no-progress

ARG SECURITY_REFRESH=""
RUN echo "security refresh: ${SECURITY_REFRESH}"

COPY backend/ .

RUN rm -f bootstrap/cache/*.php && composer dump-autoload --optimize --no-dev --no-scripts

RUN mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

EXPOSE 9000
CMD ["php-fpm"]
