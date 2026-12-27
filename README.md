# ZefoCrew — Your AI Workspace

**ZefoCrew** adalah *Your AI Workspace* berbasis Laravel 13, PostgreSQL 16, Redis 7, Horizon, dan Docker Compose yang menghubungkan multi-agen AI, RAG Knowledge Base, MCP Servers, Playwright Browser MCP, serta channel WhatsApp (ZefoCore) & Telegram dalam satu kendali terpusat.

## Instalasi Cepat (Fresh Install)

Pastikan Docker & Docker Compose sudah terpasang di server, lalu jalankan:

```bash
git clone git@gitlab.com:zefoton/zefocrew.git
cd zefocrew
chmod +x start.sh stop.sh update.sh test.sh
./start.sh
```

Script `./start.sh` otomatis menyiapkan `.env`, membuat `APP_KEY` & kredensial internal secara acak, membuild aset frontend, menjalankan seluruh container, memigrasikan database, dan mengisi akun admin awal.

### Kredensial Default
- **URL**: `http://<IP-SERVER>:5284`
- **Email**: `admin@zefocrew.zefo`
- **Password**: `admin123`

> **Penting:** Segera ubah password Anda di halaman **Profil Saya** setelah login pertama kali.

## Perintah Pengelolaan

- `./start.sh` — Menyalakan ZefoCrew (menjalankan build & seeder otomatis pada instalasi pertama)
- `./stop.sh` — Menghentikan semua container (volume database tetap aman)
- `./update.sh` — `git pull`, rebuild aset & image Docker, serta migrasi database
- `./test.sh` — Menjalankan seluruh PHPUnit test suite
