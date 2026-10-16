
FROM php:8.3-apache

# Définir l'environnement avant la configuration d'Apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV APP_ENV=prod
ENV APP_DEBUG=0

# Installer les bibliothèques système et extensions PHP nécessaires
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libicu-dev libzip-dev libonig-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql intl zip opcache gd mbstring \
    && a2enmod rewrite \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/apache2.conf \
        /etc/apache2/conf-available/*.conf \
    && printf '%s\n' \
        '<Directory /var/www/html/public>' \
        '    AllowOverride None' \
        '    Require all granted' \
        '    FallbackResource /index.php' \
        '</Directory>' \
        > /etc/apache2/conf-available/symfony.conf \
    && a2enconf symfony \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Installer Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copier le projet
COPY . .


# Créer un fichier .env vide pour Symfony
# Les vraies variables seront fournies par Render
RUN touch .env

# Installer uniquement les dépendances de production
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --optimize-autoloader \
    --no-scripts

# Préparer les dossiers de cache et de logs Symfony
RUN mkdir -p var/cache var/log \
    && rm -rf var/cache/* \
    && chown -R www-data:www-data var \
    && chmod -R u+rwX,g+rwX var
EXPOSE 80

CMD ["sh", "-c", "su -s /bin/sh www-data -c 'php bin/console doctrine:query:sql \"SELECT COUNT(*) AS total_tables FROM information_schema.tables WHERE table_schema = DATABASE()\"' 2>&1; exec apache2-foreground"]