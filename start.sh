#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> [ZefoCrew] Menyiapkan environment..."
if [ ! -f .env ]; then
    cp .env.example .env
    echo "    .env dibuat dari .env.example"
fi

# Generate APP_KEY jika masih kosong
if ! grep -q '^APP_KEY=base64:' .env; then
    KEY="base64:$(openssl rand -base64 32)"
    if grep -q '^APP_KEY=' .env; then
        sed -i "s|^APP_KEY=.*|APP_KEY=${KEY}|" .env
    else
        echo "APP_KEY=${KEY}" >> .env
    fi
    echo "    APP_KEY baru telah dibuat"
fi

# Generate random DB/Redis/Webhook secrets jika masih placeholder default
if grep -q '^DB_PASSWORD=change_me_db_password' .env; then
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$(openssl rand -hex 16)|" .env
fi
if grep -q '^REDIS_PASSWORD=change_me_redis_password' .env; then
    sed -i "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=$(openssl rand -hex 16)|" .env
fi
if grep -q '^WHATSAPP_WEBHOOK_SECRET=change_me_webhook_secret' .env; then
    sed -i "s|^WHATSAPP_WEBHOOK_SECRET=.*|WHATSAPP_WEBHOOK_SECRET=$(openssl rand -hex 24)|" .env
fi

echo "==> [ZefoCrew] Membuild aset frontend (Vite)..."
if [ ! -d public/build ] || [ "${1:-}" = "--build" ]; then
    docker run --rm -v "$(pwd):/app" -w /app node:22-alpine sh -c "npm ci && npm run build"
fi

echo "==> [ZefoCrew] Menjalankan container Docker..."
docker compose up -d --build

echo "==> [ZefoCrew] Menunggu database siap & menjalankan migrasi + seeder..."
sleep 4
docker exec zefocrew-app php artisan migrate --force
docker exec zefocrew-app php artisan db:seed --force
docker exec zefocrew-app php artisan optimize:clear

echo ""
echo "=========================================="
echo " ZefoCrew siap digunakan!"
echo " URL      : http://0.0.0.0:5284"
echo " Email    : admin@zefocrew.zefo"
echo " Password : admin123"
echo " (Segera ganti password setelah login)"
echo "=========================================="
