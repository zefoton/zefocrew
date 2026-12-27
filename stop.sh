#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

echo "==> [ZefoCrew] Menghentikan semua container..."
docker compose down
echo "==> [ZefoCrew] Selesai. Volume database & redis tetap aman tersimpan."
