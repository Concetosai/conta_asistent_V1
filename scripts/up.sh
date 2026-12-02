#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

SAIL_FILES="${SAIL_FILES:-compose.yaml}"
if [ -f compose.local.yaml ]; then
  SAIL_FILES="${SAIL_FILES}:compose.local.yaml"
fi
export SAIL_FILES

if ! docker info >/dev/null 2>&1; then
  echo "Docker no está corriendo. Inícialo y reintenta." >&2
  exit 1
fi

[ -f .env ] || cp .env.example .env

APP_PORT="$(grep -E '^APP_PORT=' .env | tail -n1 | cut -d= -f2- | tr -d '"' || true)"
DB_USERNAME="$(grep -E '^DB_USERNAME=' .env | tail -n1 | cut -d= -f2- | tr -d '"' || true)"
APP_PORT="${APP_PORT:-80}"
DB_USERNAME="${DB_USERNAME:-sail}"

echo "Levantando contenedores..."
vendor/bin/sail up -d --remove-orphans

echo "Esperando a PostgreSQL..."
until vendor/bin/sail exec -T pgsql pg_isready -U "$DB_USERNAME" >/dev/null 2>&1; do
  sleep 1
done

if ! grep -q '^APP_KEY=base64:' .env; then
  vendor/bin/sail artisan key:generate --force
fi

echo "Migrando base de datos..."
vendor/bin/sail artisan migrate --force

if [ "${1:-}" = "--seed" ]; then
  echo "Ejecutando seeders..."
  vendor/bin/sail artisan db:seed --force
fi

if [ ! -f public/build/manifest.json ]; then
  echo "Compilando assets..."
  vendor/bin/sail npm install
  vendor/bin/sail npm run build
fi

vendor/bin/sail ps
echo
echo "Listo. App:  http://localhost:${APP_PORT}"
echo "Panel:      http://localhost:${APP_PORT}/admin"
