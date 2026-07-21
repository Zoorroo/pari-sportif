#!/bin/sh
set -e

cd /app

# Symfony Runtime exige un fichier .env (.gitignore → absent de l'image Git)
if [ ! -f .env ]; then
  if [ -f .env.example ]; then
    cp .env.example .env
  else
    printf '%s\n' \
      'APP_ENV=prod' \
      'APP_DEBUG=0' \
      'APP_SECRET=change_me_in_render' \
      'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"' \
      'MAILER_DSN=null://null' \
      'MESSENGER_TRANSPORT_DSN=sync://' \
      > .env
  fi
fi

# IMPORTANT — php -S (serveur intégré) n'expose PAS les variables shell dans
# $_SERVER / $_ENV. Symfony Dotenv ne voit donc que le fichier .env.
# Si .env.example laisse APP_ENV=dev, le Kernel charge DebugBundle alors que
# composer install --no-dev ne l'a pas installé → 500 sur Render.
awk '
  BEGIN { e = 0; d = 0 }
  /^APP_ENV=/ { print "APP_ENV=prod"; e = 1; next }
  /^APP_DEBUG=/ { print "APP_DEBUG=0"; d = 1; next }
  { print }
  END {
    if (!e) print "APP_ENV=prod"
    if (!d) print "APP_DEBUG=0"
  }
' .env > .env.tmp && mv .env.tmp .env

grep -q '^DATABASE_URL=' .env || echo 'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"' >> .env
grep -q '^MAILER_DSN=' .env || echo 'MAILER_DSN=null://null' >> .env
grep -q '^MESSENGER_TRANSPORT_DSN=' .env || echo 'MESSENGER_TRANSPORT_DSN=sync://' >> .env

# APP_SECRET : Render (env) > déjà présent dans .env > génération
if [ -n "${APP_SECRET:-}" ]; then
  awk -v s="$APP_SECRET" '
    BEGIN { f = 0 }
    /^APP_SECRET=/ { print "APP_SECRET=" s; f = 1; next }
    { print }
    END { if (!f) print "APP_SECRET=" s }
  ' .env > .env.tmp && mv .env.tmp .env
elif ! grep -qE '^APP_SECRET=.+' .env 2>/dev/null; then
  APP_SECRET="$(php -r 'echo bin2hex(random_bytes(16));')"
  echo "APP_SECRET=${APP_SECRET}" >> .env
fi

# Répertoires Symfony + SQLite (var/ exclu de l'image via .dockerignore)
mkdir -p var/cache var/log
chmod -R ugo+rwX var

# Cache prod obligatoire (proxies Doctrine non auto-générés en prod)
php bin/console cache:clear --env=prod --no-warmup --no-interaction
php bin/console cache:warmup --env=prod --no-interaction

# SQLite : pas de doctrine:database:create (non supporté) — migrate crée le fichier
php bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing --env=prod

PORT="${PORT:-8000}"
exec php -S "0.0.0.0:${PORT}" -t public
