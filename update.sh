#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> [ZefoCrew] Mengambil pembaruan kode dari Git..."
git pull --rebase

echo "==> [ZefoCrew] Membuild ulang aset frontend (Vite)..."
docker run --rm -v "$(pwd):/app" -w /app node:22-alpine sh -c "npm ci && npm run build"

echo "==> [ZefoCrew] Rebuild & restart container Docker..."
docker compose up -d --build

echo "==> [ZefoCrew] Menjalankan migrasi database & membersihkan cache..."
docker exec zefocrew-app php artisan migrate --force
docker exec zefocrew-app php artisan optimize:clear

echo "==> [ZefoCrew] Update selesai!"
