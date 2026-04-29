#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "==> Diretório: $ROOT"

command -v docker >/dev/null || { echo "Docker não encontrado." >&2; exit 1; }

echo "==> docker compose down (contentores antigos; volumes mantêm-se)..."
docker compose -f compose.yaml down --remove-orphans 2>/dev/null || true

echo "==> docker compose build laravel.test (imagem partilhada por app, fila e agendador)..."
docker compose -f compose.yaml build laravel.test

echo "==> docker compose up -d (sem WPPConnect; perfil: docker compose --profile whatsapp up -d)"
docker compose -f compose.yaml up -d mysql redis mailpit laravel.test scheduler queue

echo "==> Aguardar MySQL..."
DB_PASSWORD="${DB_PASSWORD:-password}"
if [[ -f .env ]]; then
  # shellcheck disable=SC2046
  DB_PASSWORD="$(grep -E '^[[:space:]]*DB_PASSWORD=' .env | tail -1 | cut -d= -f2- | tr -d '\r' | sed 's/^["'\'']//;s/["'\'']$//')" || true
fi
for _ in $(seq 1 36); do
  if docker compose -f compose.yaml exec -T mysql mysqladmin ping -h 127.0.0.1 -uroot -p"${DB_PASSWORD}" 2>/dev/null; then
    break
  fi
  sleep 5
done

echo "==> composer install..."
docker compose -f compose.yaml exec -T laravel.test composer install --no-interaction --prefer-dist

echo "==> migrate..."
docker compose -f compose.yaml exec -T laravel.test php artisan migrate --force --no-interaction

echo "==> db:seed..."
docker compose -f compose.yaml exec -T laravel.test php artisan db:seed --force --no-interaction

echo "==> schedule:list"
docker compose -f compose.yaml exec -T laravel.test php artisan schedule:list

APP_PORT=80
if [[ -f .env ]] && grep -qE '^[[:space:]]*APP_PORT=' .env; then
  APP_PORT="$(grep -E '^[[:space:]]*APP_PORT=' .env | tail -1 | cut -d= -f2- | tr -d ' \r')"
fi
if [[ "${APP_PORT}" == "80" ]]; then
  BASE_URL="http://localhost"
else
  BASE_URL="http://localhost:${APP_PORT}"
fi

echo ""
echo "Pronto. App: ${BASE_URL}  |  Login: ${BASE_URL}/login"
echo "Mailpit: http://localhost:8025"
echo "Superadmin (defeito): superadmin@unnicapay.local / SuperAdmin123!"
echo "WhatsApp (WPPConnect): docker compose -f compose.yaml --profile whatsapp up -d --build"
