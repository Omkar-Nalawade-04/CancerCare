FROM php:8.3-apache

LABEL maintainer="CancerCare AI"
LABEL description="CancerCare AI — PHP 8.3 + Apache production image"

# ── System dependencies ──────────────────────────────────────────────────────
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libzip-dev \
    libssl-dev \
    libcurl4-openssl-dev \
    libxml2-dev \
    unzip \
    git \
 && rm -rf /var/lib/apt/lists/*

# ── PHP extensions ───────────────────────────────────────────────────────────
RUN docker-php-ext-configure gd \
        --with-jpeg \
        --with-webp \
 && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        gd \
        zip \
        bcmath \
        opcache \
        curl \
        xml \
        mbstring

# ── Apache: enable mod_rewrite, disable default site ────────────────────────
RUN a2enmod rewrite headers \
 && a2dissite 000-default

# ── PHP production config ────────────────────────────────────────────────────
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && sed -i "s/expose_php = On/expose_php = Off/"           "$PHP_INI_DIR/php.ini" \
 && sed -i "s/upload_max_filesize = 2M/upload_max_filesize = 20M/" "$PHP_INI_DIR/php.ini" \
 && sed -i "s/post_max_size = 8M/post_max_size = 25M/"     "$PHP_INI_DIR/php.ini" \
 && sed -i "s/memory_limit = 128M/memory_limit = 256M/"    "$PHP_INI_DIR/php.ini"

# ── OPcache tuning ────────────────────────────────────────────────────────────
RUN echo "opcache.enable=1\n\
opcache.memory_consumption=128\n\
opcache.max_accelerated_files=10000\n\
opcache.revalidate_freq=0\n\
opcache.validate_timestamps=0" >> "$PHP_INI_DIR/conf.d/opcache.ini"

# ── Apache VirtualHost ────────────────────────────────────────────────────────
COPY <<'EOF' /etc/apache2/sites-available/cancercare.conf
<VirtualHost *:80>
    ServerName cancercare.app
    DocumentRoot /var/www/html/public

    <Directory /var/www/html/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog  ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

RUN a2ensite cancercare

# ── App source ────────────────────────────────────────────────────────────────
WORKDIR /var/www/html

COPY . .

# ── Private storage directory (writable by www-data) ─────────────────────────
RUN mkdir -p /var/www/storage/private \
 && chown -R www-data:www-data /var/www/storage \
 && chmod -R 750 /var/www/storage

# ── Set storage path in environment (override .env at runtime) ───────────────
ENV STORAGE_PATH=/var/www/storage/private

# ── Remove development files from image ─────────────────────────────────────
RUN rm -f .env .env.example && \
    find . -name "*.md" -not -path "./vendor/*" -delete 2>/dev/null || true

EXPOSE 80

CMD ["apache2-foreground"]

