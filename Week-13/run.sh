#!/usr/bin/env bash
# Menjalankan project Laravel hello-world dengan Docker (PHP dan Composer tidak perlu dipasang).
#   ./run.sh          composer install (jika perlu) lalu php artisan serve di http://localhost:8093
#   ./run.sh test     php artisan test
#   ./run.sh routes   php artisan route:list
#   ./run.sh stop     hentikan server
set -euo pipefail
cd "$(dirname "$0")/hello-world"

IMG=composer:2
NAMA=pbkk13-laravel
PORT=8093
jalan() { docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "$PWD":/app -w /app "$@"; }

siapkan() {
  [ -d vendor ] || jalan --network host $IMG composer install --no-interaction
  [ -f .env ] || { cp .env.example .env; jalan $IMG php artisan key:generate; }
  [ -f database/database.sqlite ] || { touch database/database.sqlite; jalan $IMG php artisan migrate --force; }
}

case "${1:-serve}" in
  serve)  siapkan
          docker rm -f $NAMA >/dev/null 2>&1 || true
          jalan -d --name $NAMA -p "127.0.0.1:$PORT:8000" $IMG php artisan serve --host=0.0.0.0 --port=8000 >/dev/null
          echo "Laravel -> http://localhost:$PORT" ;;
  test)   siapkan; jalan -t $IMG php artisan test ;;
  routes) jalan -t $IMG php artisan route:list --except-vendor ;;
  stop)   docker rm -f $NAMA >/dev/null ;;
  *) echo "Pemakaian: $0 {serve|test|routes|stop}"; exit 1 ;;
esac
