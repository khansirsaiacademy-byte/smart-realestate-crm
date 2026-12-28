# syntax=docker/dockerfile:1
# SmartRealEstate CRM — EspoCRM 10 + official Real Estate extension (1.8.7)
# Pinned versions verified 29-Dec-2026 from upstream releases.
FROM php:8.4-apache

ARG ESPOCRM_VERSION=10.1.10
ARG REALESTATE_EXT_VERSION=1.8.7
ARG MCP_EXT_VERSION=0.5.0
ARG APP_NAME=SmartRealEstate

ENV APACHE_DOCUMENT_ROOT=/var/www/html

# System deps + PHP extensions required by EspoCRM 10 (composer.json: php >=8.4 <8.6)
RUN apt-get update && apt-get install -y --no-install-recommends \
        unzip curl git cron default-mysql-client libzip-dev libpng-dev \
        libjpeg-dev libfreetype6-dev libxml2-dev libonig-dev libldap2-dev \
        libicu-dev libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mysqli mbstring xml zip gd exif intl ldap curl bcmath \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# EspoCRM release (includes vendor/)
RUN curl -fsSL -o /tmp/espo.zip \
        "https://github.com/espocrm/espocrm/releases/download/${ESPOCRM_VERSION}/EspoCRM-${ESPOCRM_VERSION}.zip" \
    && rm -rf /var/www/html && mkdir -p /var/www/html \
    && unzip -q /tmp/espo.zip -d /tmp/espo-src \
    && cp -a "/tmp/espo-src/EspoCRM-${ESPOCRM_VERSION}/." /var/www/html/ \
    && rm -rf /tmp/espo.zip /tmp/espo-src

# Official Real Estate extension release: overlay files/ onto EspoCRM root.
# (Same thing Admin > Extensions does: copies files/, then a rebuild creates tables.)
RUN curl -fsSL -o /tmp/ext.zip \
        "https://github.com/EspoCRM/ext-real-estate/releases/download/${REALESTATE_EXT_VERSION}/real-estate-${REALESTATE_EXT_VERSION}.zip" \
    && mkdir -p /tmp/ext-src && unzip -q /tmp/ext.zip -d /tmp/ext-src \
    && cp -a /tmp/ext-src/files/. /var/www/html/ \
    && cp /tmp/ext-src/manifest.json /var/www/html/real-estate-manifest.json \
    && rm -rf /tmp/ext.zip /tmp/ext-src

# Official MCP extension (espocrm/ext-mcp): same overlay approach.
# EspoCRM becomes an MCP server for AI agents (Administration > MCP Endpoints).
RUN curl -fsSL -o /tmp/mcp.zip \
        "https://www.espocrm.com/downloads/mcp/mcp-${MCP_EXT_VERSION}.zip" \
    && mkdir -p /tmp/mcp-src && unzip -q /tmp/mcp.zip -d /tmp/mcp-src \
    && cp -a /tmp/mcp-src/files/. /var/www/html/ \
    && cp /tmp/mcp-src/manifest.json /var/www/html/mcp-manifest.json 2>/dev/null || true \
    && rm -rf /tmp/mcp.zip /tmp/mcp-src

# SmartSuite custom module (in-house reports, workflows, BPM, sales/inventory,
# projects, AI tools, booking scheduler, Asterisk VoIP). Synced into the
# persistent custom volumes by the entrypoint before every rebuild.
COPY docker/smart-suite /opt/smart-suite

# Apache: allow .htaccess (EspoCRM ships its own rewrite rules)
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/smartrealestate.ini
COPY docker/apply-branding.php /opt/apply-branding.php
COPY docker/entrypoint.sh /usr/local/bin/smartrealestate-entrypoint
COPY branding/ /opt/branding/

RUN chmod +x /usr/local/bin/smartrealestate-entrypoint \
    && mkdir -p /var/www/html/data /var/www/html/custom /var/www/html/client/custom \
    && chown -R www-data:www-data /var/www/html/data /var/www/html/custom \
    && chmod -R 775 /var/www/html/data /var/www/html/custom

EXPOSE 80
ENTRYPOINT ["smartrealestate-entrypoint"]
CMD ["apache2-foreground"]
