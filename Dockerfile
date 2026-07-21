# Image Paribet — compatible GitLab Registry + Render
FROM composer:2

# Extensions absentes de composer:2 par défaut → 500 Symfony/Doctrine sinon
# (install-php-extensions n'est pas dans l'image officielle : on l'ajoute)
ADD --chmod=0755 https://github.com/mlocati/php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_sqlite bcmath intl

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p var/cache var/log \
    && chmod +x docker-entrypoint.sh \
    && if [ ! -f .env ] && [ -f .env.example ]; then cp .env.example .env; fi

# Render injecte $PORT ; en local on garde 8000
EXPOSE 8000
ENTRYPOINT ["./docker-entrypoint.sh"]
