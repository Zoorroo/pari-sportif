# Image Paribet — compatible GitLab Registry + Render
FROM composer:2

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p var \
    && chmod +x docker-entrypoint.sh \
    && if [ ! -f .env ] && [ -f .env.example ]; then cp .env.example .env; fi

# Render injecte $PORT ; en local on garde 8000
EXPOSE 8000
ENTRYPOINT ["./docker-entrypoint.sh"]
