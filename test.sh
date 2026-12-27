#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> [ZefoCrew] Menjalankan PHPUnit test suite..."
docker exec zefocrew-app php artisan test "$@"
