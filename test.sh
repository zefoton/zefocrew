#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> [ZefoCrew] Menjalankan PHPUnit test suite..."
docker exec \
  -e APP_ENV=testing \
  -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=:memory: \
  -e CACHE_STORE=array \
  -e SESSION_DRIVER=array \
  -e QUEUE_CONNECTION=sync \
  zefocrew-app vendor/bin/phpunit "$@"
