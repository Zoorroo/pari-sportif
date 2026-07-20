# Base avec PHP + Composer (évite apt-get, souvent fragile en local)
FROM composer:2

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --optimize

EXPOSE 8000

# Important : l'image composer a un entrypoint "composer".
# Sans ça → "exec format error" au docker run avec php -S
ENTRYPOINT ["php", "-S", "0.0.0.0:8000", "-t", "public"]
