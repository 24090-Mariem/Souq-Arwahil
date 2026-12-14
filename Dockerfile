# Souq Arwahil — image de production (PHP 8.2 + Apache).
# Les réglages (.env) ne sont PAS copiés dans l'image : passez-les en variables d'environnement
# (sur Render : onglet « Environment »). Voir docs/DEPLOIEMENT.md.
FROM php:8.2-apache

# Extensions exigées par composer.json : pdo_mysql, gd (JPEG, PNG, WebP), intl, mbstring, fileinfo.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev libicu-dev libonig-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd intl mbstring \
 && rm -rf /var/lib/apt/lists/*

# PHP en mode production : pas d'affichage d'erreurs, version masquée, envois jusqu'à 6 Mo par fichier.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && { \
      echo 'expose_php = Off'; \
      echo 'upload_max_filesize = 6M'; \
      echo 'post_max_size = 40M'; \
      echo 'max_file_uploads = 10'; \
      echo 'memory_limit = 256M'; \
      echo 'date.timezone = Africa/Nouakchott'; \
      echo 'session.use_strict_mode = 1'; \
    } > "$PHP_INI_DIR/conf.d/souq.ini"

# Apache : seul public/ est exposé ; écoute sur le port fourni par l'hébergeur ($PORT, 10000 sur Render).
ENV PORT=10000 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public \
    APP_ENV=production \
    APP_DEBUG=false \
    TRUST_PROXY=true
RUN a2enmod rewrite expires deflate headers \
 && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!<Directory /var/www/>!<Directory ${APACHE_DOCUMENT_ROOT}/>!; s!AllowOverride None!AllowOverride All!' /etc/apache2/apache2.conf \
 && sed -ri 's!^Listen 80$!Listen ${PORT}!' /etc/apache2/ports.conf \
 && sed -ri 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!' /etc/apache2/sites-available/000-default.conf \
 && { echo 'ServerTokens Prod'; echo 'ServerSignature Off'; echo 'ServerName localhost'; } > /etc/apache2/conf-available/souq.conf \
 && a2enconf souq

WORKDIR /var/www/html
COPY . .

# Seuls les dossiers d'écriture appartiennent au serveur web ; le code reste en lecture seule.
RUN chown -R root:root /var/www/html \
 && chown -R www-data:www-data storage public/uploads \
 && find /var/www/html -type d -exec chmod 755 {} + \
 && find /var/www/html -type f -exec chmod 644 {} +

EXPOSE 10000
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s CMD curl -fsS "http://127.0.0.1:${PORT}/" -o /dev/null || exit 1
