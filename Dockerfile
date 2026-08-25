dockerfile
FROM php:8.4-apache

RUN apt-get update && \
    apt-get install -y libzip-dev zip \
    && docker-php-ext-install pdo pdo_mysql zip \
    && a2enmod rewrite

RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf
COPY ./src/ /var/www/html/
RUN chown -R www-data:www-data /var/www/html

HEALTHCHECK --interval=5s --timeout=3s \
  CMD curl -f http://localhost/ || exit 1
  
  # --- Stage 1: Build Dependencies ---
FROM php:8.2-fpm-alpine AS builder

# Install system build dependencies
RUN apk add --no-cache \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev

# Install PHP extensions needed for modern applications
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd zip pdo pdo_mysql

# Install Composer securely
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy dependency files first to leverage Docker layer caching
COPY composer.json composer.lock* ./

# Install project dependencies
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-progress

# --- Stage 2: Production Runtime ---
FROM php:8.2-apache-bullseye

# Install runtime system packages
RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip4 \
    libpng16-16 \
    libjpeg62-turbo \
    libfreetype6 \
    && rm -rf /var/lib/apt/lists/*

# Install runtime PHP extensions
RUN docker-php-ext-install -j$(nproc) pdo pdo_mysql

# Enable Apache mod_rewrite for modern PHP routing (e.g., Laravel, Symfony)
RUN a2enmod rewrite

# Update Apache default root to point to /var/www/html
ENV APACHE_DOCUMENT_ROOT /var/www/html
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html

# Copy vendor folders from builder stage
COPY --from=builder /app/vendor/ ./vendor/

# Copy the rest of your application code
COPY . .

# Set strict permissions: Apache user (www-data) owns the files
RUN chown -R www-data:www-data /var/www/html

# Expose HTTP port
EXPOSE 80

# Start Apache in the foreground
CMD ["apache2-foreground"]

  
