# ZefoCrew — Your AI Workspace

**ZefoCrew** adalah **Your AI Workspace** berbasis **Laravel 13**, **PostgreSQL 16**, **Redis 7**, **Laravel Horizon**, dan **Docker Compose** yang dirancang untuk berjalan 24/7. Aplikasi ini menggabungkan orkestrasi multi-agen AI, RAG Knowledge Base, MCP Servers, Browser Automation (`microsoft/playwright-mcp`), integrasi WhatsApp (ZefoCore) & Telegram, WA Web langsung di dashboard, Google Calendar & Email, serta kontrol keamanan granular.

---

## Daftar Isi
1. [Fitur Utama](#fitur-utama)
2. [Arsitektur Container & Jaringan](#arsitektur-container--jaringan)
3. [Persyaratan Sistem](#persyaratan-sistem)
4. [Instalasi Cepat (Fresh Install)](#instalasi-cepat-fresh-install)
5. [Script Pengelolaan](#script-pengelolaan)
6. [Panduan Konfigurasi Awal](#panduan-konfigurasi-awal)
7. [Daftar Perintah WhatsApp & Telegram](#daftar-perintah-whatsapp--telegram)
8. [Keamanan, RBAC & Backup Terenkripsi](#keamanan-rbac--backup-terenkripsi)
9. [Pengujian (Testing)](#pengujian-testing)
10. [Lisensi & Merek](#lisensi--merek)

---

## Fitur Utama

### 1. Multi-Agent, Assistants & Kolaborasi AI
- **Agents & Org Chart Drag-and-Drop**: Buat agen dengan peran, divisi (`router`, `research`, `ops`, `custom`), model AI spesifik, `system_prompt`, dan atur hierarki atasan-bawahan secara visual lewat Drag & Drop.
- **Detail & Chat Khusus Agent**: Buka halaman detail tiap agent untuk melihat statistik eksekusi, MCP tools yang terhubung, dan chat langsung secara *ephemeral* (riwayat chat tidak disimpan ke database).
- **Assistants (Khusus Grup WhatsApp & Telegram)**:
  - Double whitelist: **Whitelist Group ID** dan **Whitelist Nomor/User ID Anggota** di dalam grup.
  - Pengaturan **Wajib di-tag di Grup**, **Hanya Catat yang Di-Tag**, **Rate Limit per Menit** (kosong/0 = unlimited), serta **Memori Konteks Grup** (`context_window_messages`).
  - Pencarian internet otomatis saat ditanya berita/info terkini atau diberi URL.
- **Cross-Review Antar-Agen**: Output riset dan naskah dapat melalui peninjauan silang maksimal 2 putaran (`LOLOS` atau revisi) sebelum dikirim.
- **Playground AI**: Ruang uji coba model secara *ephemeral* tanpa menyimpan riwayat percakapan.

### 2. Channel Komunikasi & WA Web
- **WA Web (ZefoCore)**: Antarmuka WhatsApp Web langsung di dashboard dengan panel split-pane (viewport terkunci agar hanya daftar chat, daftar kontak, dan area pesan yang bisa di-scroll), pencarian chat/kontak, foto profil ter-cache & patuh CSP, status kontak, dan balas pesan langsung.
- **ZefoCore WhatsApp & Telegram**: Dukungan koneksi WhatsApp via QR Code (Linked Device) dan Telegram Bot, pemilihan channel default, serta pengaturan notifikasi & silent mode per event.
- **Pemrosesan Lampiran Media WhatsApp**: Mendukung transkripsi **Voice Note** (STT), ekstraksi teks **PDF**, dan analisis **Gambar** secara otomatis.
- **Log WhatsApp**: Riwayat pesan masuk & keluar lengkap dengan status (`replied`, `ignored_not_tagged`, `ignored_sender_not_whitelisted`, `ignored_rate_limited`), filter arah, pencarian, batas baris dinamis (`15/30/50/100`), dan modal detail pesan.

### 3. Pengetahuan, Internet & Integrasi
- **Knowledge Base (RAG)**: Unggah dokumen `.pdf`, `.txt`, `.md`, `.csv`, tempel teks SOP, atau ambil konten dari URL publik. Dokumen otomatis dipecah menjadi chunks dengan hybrid retrieval (vector similarity + keyword matching) untuk disuntikkan ke Agent, Assistant, dan perintah `/riset` / `/cari`.
- **MCP Servers Hub**: Daftarkan endpoint MCP HTTP JSON-RPC, sinkronkan daftar tools (`tools/list`), uji pemanggilan tool (`tools/call`), dan bagikan aksesnya ke Agent maupun Assistant tertentu.
- **AI Browser (`playwright-mcp`)**: Container browser Chromium headless terisolasi yang terhubung lewat MCP untuk pencarian internet real-time dan pembacaan halaman web dinamis (SPA/JavaScript).
- **Google Calendar & Email**:
  - **Setup Cepat (Tanpa Google Cloud)**: Tempel **Private iCal URL** untuk membaca agenda Google Calendar dan **Email + App Password (IMAP SSL)** untuk membaca email masuk.
  - **Opsi Lanjutan Google Cloud OAuth 2.0**: Dukungan pilihan scope dinamis (`calendar.readonly`, `calendar.events`, `gmail.readonly`, `gmail.compose`, `drive.readonly`) dengan deteksi otomatis kebutuhan OAuth ulang jika scope diubah.
  - Kontrol **Toggle Akses Google per Agent** (terkunci nonaktif otomatis selama Google belum disetup).

### 4. Operasional, Analitik & Tata Kelola
- **Briefing Pagi (07.00 WIB) & Rangkuman Malam (21.00 WIB)**: Ringkasan otomatis status server, tugas & deadline, leads jatuh tempo, persetujuan tertunda, agenda kalender, dan email masuk (fallback ke data mentah jika API AI tidak tersedia).
- **Jobs & Routines**: Penjadwal tugas otomatis (harian, mingguan, bulanan, per jam) tanpa menulis sintaks cron manual.
- **Usage & Analytics**: Grafik pemakaian token harian (Prompt vs Completion), filter periode cepat (Harian, Mingguan, Bulanan, Rentang Kustom), breakdown per model/divisi, dan batas kuota token harian dinamis.
- **Leads & Klien + Memori Jangka Panjang**: Halaman CRUD lengkap dengan pencarian, filter status/kategori, dan modal konfirmasi.

---

## Arsitektur Container & Jaringan

ZefoCrew berjalan menggunakan 8 container Docker dengan pembatasan CPU & RAM serta isolasi jaringan:

| Container | Fungsi | Jaringan | Batas Resource |
| :--- | :--- | :--- | :--- |
| `zefocrew-nginx` | Reverse proxy HTTP (`0.0.0.0:5284 -> 80`) | `zefocrew-internal` | `128m` / `0.25 CPU` |
| `zefocrew-app` | Laravel 13 PHP-FPM (Console, API, Webhook) | `zefocrew-internal`, `zefocrew-browser-net` | `512m` / `0.75 CPU` |
| `zefocrew-horizon` | Queue worker antrean Redis | `zefocrew-internal`, `zefocrew-browser-net` | `512m` / `0.75 CPU` |
| `zefocrew-scheduler` | `php artisan schedule:work` (Briefing, Tick, Backup) | `zefocrew-internal` | `256m` / `0.25 CPU` |
| `zefocrew-postgres` | PostgreSQL 16 (volume persisten `postgres_data`) | `zefocrew-internal` | `512m` / `0.50 CPU` |
| `zefocrew-redis` | Redis 7 untuk antrean, cache, dan rate limiter | `zefocrew-internal` | `256m` / `0.25 CPU` |
| `zefocrew-gowa` | Gateway WhatsApp Multi-Device (`127.0.0.1:3000`) | `zefocrew-internal` | `256m` / `0.25 CPU` |
| `zefocrew-browser` | `mcr.microsoft.com/playwright/mcp` (`:8931`, headless) | `zefocrew-browser-net` *(terisolasi dari DB/Redis/GOWA)* | `960m` / `1.00 CPU` |

---

## Persyaratan Sistem

- OS Linux (Ubuntu 22.04 / 24.04 direkomendasikan)
- Minimal **2 vCPU / 4 GB RAM** (+ disarankan **4 GB Swap** untuk kestabilan Chromium headless)
- **Docker** & **Docker Compose v2**
- Port `5284` terbuka (atau arahkan reverse proxy HTTPS seperti Cloudflare Tunnel / Nginx host ke `127.0.0.1:5284`)

---

## Instalasi Cepat (Fresh Install)

```bash
git clone https://github.com/zefoton/zefocrew.git
cd zefocrew
chmod +x start.sh stop.sh update.sh test.sh
./start.sh
```

Script `./start.sh` secara otomatis akan:
1. Membuat file `.env` dari `.env.example` (jika belum ada).
2. Mengisi `APP_KEY`, `DB_PASSWORD`, `REDIS_PASSWORD`, dan `WHATSAPP_WEBHOOK_SECRET` secara acak dan aman.
3. Membuild aset frontend Vite (`resources/css/app.css`, `resources/js/app.js`, serta font lokal `@fontsource`).
4. Menjalankan seluruh container dengan `docker compose up -d --build`.
5. Menjalankan migrasi database (`migrate --force`) dan seeder awal (`db:seed --force`).

### Kredensial Login Default
- **URL**: `http://<IP-SERVER>:5284`
- **Email**: `admin@zefocrew.zefo`
- **Password**: `admin123`

> **Penting:** Segera ganti email & password Anda melalui menu **Profil Saya** (klik kartu user di pojok kiri bawah sidebar) setelah login pertama kali.

---

## Script Pengelolaan

| Script | Perintah | Fungsi |
| :--- | :--- | :--- |
| `./start.sh` | `./start.sh` (atau `./start.sh --build`) | Menyiapkan `.env`, build frontend, menyalakan container, migrasi & seeder |
| `./stop.sh` | `./stop.sh` | Menghentikan seluruh container (`docker compose down`) tanpa menghapus volume data |
| `./update.sh` | `./update.sh` | Menarik update Git (`git pull --rebase`), rebuild aset & container, migrasi, dan clear cache |
| `./test.sh` | `./test.sh` (mendukung `--filter=...`) | Menjalankan PHPUnit test suite di dalam container `zefocrew-app` |

---

## Panduan Konfigurasi Awal

1. **AI Provider & Models (`Pengaturan → AI Providers`)**:
   - Pilih template provider (OpenAI, DeepSeek, Google, Anthropic, atau Custom OpenAI-Compatible), masukkan Base URL & API Key, klik **Test & Load Models**, lalu simpan. Model otomatis masuk ke katalog **Models**.
2. **Channel WhatsApp / Telegram (`Pengaturan → Channels & Default`)**:
   - Untuk WhatsApp, isi nomor pemilik lalu scan **QR Code** perangkat tertaut.
   - Untuk Telegram, masukkan Bot Token dan daftar Chat ID yang diizinkan.
3. **Google Calendar & Email (`Pengaturan → Google Calendar & Email`)**:
   - Tempel **Secret address in iCal format** dari Google Calendar dan/atau **Email + App Password** IMAP (`imap.gmail.com:993`), lalu klik **Tes Koneksi Kalender & Email**.
   - Setelah terkonfigurasi, aktifkan toggle **Akses Google** hanya pada Agent yang membutuhkannya.
4. **Knowledge Base & MCP Servers**:
   - Unggah SOP/materi bisnis di **Knowledge Base (RAG)** agar AI memahami konteks kerja Anda.
   - Pastikan **Playwright Browser MCP** (`http://browser:8931/mcp`) aktif di **MCP Servers** untuk pencarian & browsing internet.

---

## Daftar Perintah WhatsApp & Telegram

Selain bahasa bebas (yang otomatis diproses oleh sistem), Anda dapat mengirim perintah langsung:

| Perintah | Fungsi |
| :--- | :--- |
| `/status` | Cek ringkasan status sistem, antrean tugas, dan pemakaian token harian |
| `/tugas <judul / instruksi>` | Membuat tugas baru dan memasukkannya ke antrean |
| `/riset <topik>` | Riset topik menggunakan Live Web Search, Browser MCP, dan Knowledge Base RAG |
| `/baca <url>` | Membaca dan merangkum isi halaman web dari URL publik |
| `/cari <kata kunci>` | Mencari potongan dokumen relevan langsung di Knowledge Base (RAG) |
| `/naskah <instruksi>` | Membuat draf naskah/konten dengan alur saling review |
| `/agenda` | Menampilkan jadwal Google Calendar hari ini & besok |
| `/email` | Menampilkan ringkasan email masuk terbaru |
| `/lead <perintah>` | Mencatat atau mengecek prospek/klien |
| `/memori <perintah>` | Melihat, menyimpan, atau menghapus memori jangka panjang |
| `/jadwal <perintah>` | Mengelola jadwal rutin |
| `/server <aksi>` | Permintaan operasi server (membuat kode persetujuan) |
| `OK <KODE>` / `BATAL <KODE>` | Menyetujui atau membatalkan aksi berisiko yang tertunda |

---

## Keamanan, RBAC & Backup Terenkripsi

- **Autentikasi & Sesi**:
  - Menggunakan *Encrypted Session Cookie*, *Entrance Token* unik per sesi saat login (`/` → `/login/{entranceToken}`), serta *Session URL Token* (`/s/{sessionToken}/console/...`) dengan hitung mundur masa aktif dan opsi perpanjang sesi di navbar.
- **Content Security Policy (CSP) & SSRF Guard**:
  - Header keamanan ketat (`X-Frame-Options: DENY`, `nosniff`, `script-src 'self'`, `img-src 'self' data:`), seluruh font & aset dibundel lokal tanpa CDN eksternal.
  - Validasi URL publik pada Web Reader, AI Providers, MCP Servers, dan iCal URL untuk mencegah SSRF ke jaringan internal/metadata cloud.
- **RBAC Granular & Limit Token Per User (`Users & Roles`)**:
  - Akun dengan role **`USER`** bersifat **100% Read-Only** secara default dan diblokir (`403 Forbidden`) dari **Users & Roles** serta **Pengaturan Sistem**.
  - Admin dapat mengatur per-user melalui tombol **Atur Izin & Limit**:
    - Izin edit fitur umum secara terpisah (`tasks`, `approvals`, `playground`, `models`, `jobs`, `memories`, `leads`, `org_reorder`, `wa_web`, `knowledge`, `mcp`).
    - Izin edit per-**Assistant** spesifik dan per-**Agent** spesifik.
    - Batas pemakaian token AI harian per user (`daily_token_limit`, kosong = unlimited).
- **Security Audit Log (`Pengaturan → Audit Log`)**:
  - Mencatat aktivitas login (berhasil/gagal), logout, perubahan profil/password, perubahan izin user, provider, assistant, agent, memori, leads, knowledge, MCP, dan backup/restore.
- **Backup Terenkripsi & Bertanda Tangan (`Pengaturan → Backup & Restore`)**:
  - Dump PostgreSQL dikompresi gzip, dienkripsi dengan **AES-256-GCM**, dan ditandatangani dengan **HMAC-SHA256** (kunci turunan HKDF dari `APP_KEY`) menjadi file `.zfbackup`.
  - Verifikasi signature HMAC dijalankan sebelum dekripsi dan restore — file yang dimodifikasi atau korup otomatis ditolak.
  - Mendukung retensi otomatis (`max_backups`, auto-prune file terlama), jadwal harian `02.00 WIB` (`zefocrew:backup`), upload, download, dan restore langsung dari dashboard.

---

## Pengujian (Testing)

Jalankan seluruh PHPUnit test suite melalui:

```bash
./test.sh
```

Suite pengujian mencakup autentikasi & session token, webhook signature & deduplikasi, cross-review, limit token global & per-user, RBAC granular, WhatsApp assistant routing & rate limit, WA Web, SSRF guard & PDF extraction, Knowledge Base RAG, MCP Servers, Google Calendar/OAuth, Profile/Admin Edit User, serta enkripsi & verifikasi HMAC backup.

---

## Lisensi & Merek

Kode sumber aplikasi ini dirilis di bawah lisensi **GNU Affero General Public License v3.0 (AGPL-3.0)** — lihat berkas [LICENSE](LICENSE) untuk ketentuan lengkapnya.

Nama dan aset logo **Zefoton** adalah milik **Zefoton Technologies** — apabila Anda melakukan fork atau distribusi ulang untuk produk sendiri, silakan ganti logo default melalui `public/images/zefoton-icon-white.png` dan sesuaikan identitas workspace Anda.
