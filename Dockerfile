# Etapa 1: Compilar frontend Vue 3 + Vite
FROM node:22-alpine AS frontend-build
WORKDIR /app/frontend
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

# Etapa 2: Servidor PHP 8.4 + Apache + CodeIgniter 4
FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j$(nproc) mysqli pdo_mysql intl zip gd bcmath \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY backend/ /var/www/html/backend/
COPY database/ /var/www/html/database/
COPY scripts/railway-start.sh /usr/local/bin/railway-start.sh
COPY --from=frontend-build /app/frontend/dist /var/www/html/backend/public/dist

RUN sed -i 's/\r$//' /usr/local/bin/railway-start.sh \
 && chmod +x /usr/local/bin/railway-start.sh \
 && composer install --working-dir=/var/www/html/backend --no-dev --optimize-autoloader --no-interaction \
 && mkdir -p /var/www/html/backend/writable/cache \
             /var/www/html/backend/writable/logs \
             /var/www/html/backend/writable/session \
             /var/www/html/backend/writable/uploads/evidencias \
 && chown -R www-data:www-data /var/www/html/backend/writable

ENV CI_ENVIRONMENT=production
ENV APACHE_DOCUMENT_ROOT=/var/www/html/backend/public

RUN printf '<VirtualHost *:8080>\n\
    DocumentRoot /var/www/html/backend/public\n\
    <Directory /var/www/html/backend/public>\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
    ErrorLog ${APACHE_LOG_DIR}/error.log\n\
    CustomLog ${APACHE_LOG_DIR}/access.log combined\n\
</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf \
 && sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf

EXPOSE 8080

CMD ["/usr/local/bin/railway-start.sh"]
