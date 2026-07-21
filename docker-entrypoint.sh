#!/bin/sh
set -e

mkdir -p /app/var

# Symfony Runtime exige un fichier .env (absent en image : .gitignore)
if [ ! -f /app/.env ]; then
  if [ -f /app/.env.example ]; then
    cp /app/.env.example /app/.env
  else
    printf 'APP_ENV=prod\nAPP_SECRET=change_me_in_render\n' > /app/.env
  fi
fi

# Sur Render / en prod, forcer prod si APP_ENV n'est pas déjà défini par la plateforme
: "${APP_ENV:=prod}"
export APP_ENV

PORT="${PORT:-8000}"
exec php -S "0.0.0.0:${PORT}" -t public
