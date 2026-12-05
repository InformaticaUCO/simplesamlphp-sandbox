ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-fpm

ARG SSP_VERSION=2.5.5

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx libicu-dev libldap2-dev libpq-dev openssl \
    && docker-php-ext-install intl ldap pdo_mysql pdo_pgsql bcmath \
    && rm -rf /var/lib/apt/lists/*

# Bundled SimpleSAMLphp, used when no module is mounted at /app.
RUN curl -fsSL "https://github.com/simplesamlphp/simplesamlphp/releases/download/v${SSP_VERSION}/simplesamlphp-${SSP_VERSION}-full.tar.gz" \
    | tar -xz -C /opt \
    && mv "/opt/simplesamlphp-${SSP_VERSION}" /opt/simplesamlphp

COPY sandbox/ /sandbox/
RUN mv /sandbox/php-fpm.conf /usr/local/etc/php-fpm.d/zz-sandbox.conf \
    && rm /etc/nginx/sites-enabled/default \
    && ln -sf /dev/stdout /var/log/nginx/access.log \
    && ln -sf /dev/stderr /var/log/nginx/error.log \
    && ln -s /sandbox/smoke.sh /usr/local/bin/smoke

ENV APP_ENV=dev \
    SSP_BASEURL=http://localhost:8080 \
    SSP_ADMIN_PASSWORD=admin \
    SSP_MODULES= \
    SSP_LOG_LEVEL=info

HEALTHCHECK --interval=5s --timeout=5s --retries=20 \
    CMD curl -fsS -o /dev/null http://localhost/simplesaml/module.php/saml/idp/metadata || exit 1

ENTRYPOINT ["/sandbox/entrypoint.sh"]
CMD ["/sandbox/serve.sh"]
