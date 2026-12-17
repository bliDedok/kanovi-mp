# Panduan Lingkungan Aplikasi Lokal & Koneksi Tablet (LAN)

**Aktivitas:** `[3.1.1]` Lingkungan aplikasi lokal ([Issue #7](https://github.com/bliDedok/kanovi-mp/issues/7))  
**Acuan terkait:** [README](../README.md), [Arsitektur & Kontrak Modul](arsitektur-dan-kontrak-modul.md), [Struktur Folder Tim](struktur-folder-tim.md)

---

## 1. Versi Perangkat Lunak yang Digunakan

| Komponen | Versi Acuan | Keterangan |
|---|---|---|
| PHP | `8.2.x` (teruji pada `8.2.12`) | Ekstensi wajib: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json` |
| Composer | `2.x` (teruji pada `2.9.2`) | Pengelola dependensi PHP |
| Laravel | `12.x` (`laravel/framework 12.77.0`) | Aplikasi web monolit modular pada root repo |
| Basis Data | MySQL `8.x` / MariaDB `10.4+` | Basis data terpusat di laptop server |
| Bootstrap | `5.3.3` (lokal di `public/vendor/bootstrap/`) | Disajikan penuh secara lokal tanpa CDN internet |

---

## 2. Instalasi dari Clone Bersih

```powershell
# 1. Salin repositori
git clone https://github.com/bliDedok/kanovi-mp.git
cd kanovi-mp

# 2. Pasang dependensi PHP
composer install

# 3. Buat berkas konfigurasi lokal dari templat tanpa rahasia
copy .env.example .env

# 4. Bangkitkan APP_KEY
php artisan key:generate
```

### Pemisahan Basis Data Uji vs Operasional
1. Buat basis data uji terpisah di MySQL lokal:
   ```sql
   CREATE DATABASE IF NOT EXISTS kanovi_pos_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Pastikan `.env` mengarah ke `DB_DATABASE=kanovi_pos_test` dan `KANOVI_DATA_MODE=testing`.
3. **Jangan pernah** memasukkan berkas `.env`, kredensial pribadi, atau berkas cadangan `.sql` ke Git (`.gitignore` sudah mengecualikannya).
4. Jalankan migrasi basis data (dan seeder data contoh setelah Issue `#8` selesai):
   ```powershell
   php artisan migrate
   ```

---

## 3. Menjalankan Server & Menghubungkan Kedua Tablet via Wi-Fi Lokal

1. Hubungkan **Laptop Server**, **Tablet 1 (Kasir `LOC-RESTART`)**, dan **Tablet 2 (Barista `LOC-PUSAT`)** ke **Wi-Fi lokal yang sama**.
2. Cari alamat IP LAN laptop server:
   ```powershell
   ipconfig
   ```
   Catat alamat **IPv4 Address** pada adaptor Wi-Fi (contoh disamarkan: `192.168.x.x`).
3. Jalankan aplikasi agar menerima koneksi dari jaringan lokal:
   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```
4. Jika Windows Firewall memblokir akses dari tablet, izinkan port TCP `8000` pada profil **Private Network** (PowerShell Administrator):
   ```powershell
   New-NetFirewallRule -DisplayName "KANOVI POS Local 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private
   ```
5. Buka browser di masing-masing perangkat dengan alamat IP laptop server:
   - **Tablet 1 (Kasir):** `http://192.168.x.x:8000/` atau `http://192.168.x.x:8000/cashier`
   - **Tablet 2 (Barista):** `http://192.168.x.x:8000/barista`
   - **Perangkat Pemilik:** `http://192.168.x.x:8000/owner`
   - **Cek Kesehatan Koneksi:** `http://192.168.x.x:8000/health`

---

## 4. Prosedur & Catatan Uji Tanpa Internet (Wi-Fi Aktif, Internet Terputus)

1. Pastikan server berjalan di `0.0.0.0:8000` dan kedua tablet terhubung ke Wi-Fi lokal.
2. Putuskan akses internet pada router/hotspot (biarkan Wi-Fi lokal tetap menyala).
3. Buka `http://192.168.x.x:8000/` dan `http://192.168.x.x:8000/health` dari Tablet 1 dan Tablet 2.
4. Periksa di *DevTools / Network* bahwa seluruh aset UI (`/vendor/bootstrap/bootstrap.min.css` dan `/vendor/bootstrap/bootstrap.bundle.min.js`) dimuat dari server lokal dengan status `200 OK` tanpa permintaan ke CDN eksternal.

| Pemeriksaan | Target | Hasil Uji Lokal (Laptop Server) | Hasil Uji 2 Tablet (Diisi saat Demo LAN) |
|---|---|---|---|
| `GET /` (tampilan Bootstrap 5 lokal, 0 CDN) | HTTP `200`, tampilan utuh | Lulus (`php artisan test` & uji HTTP lokal) | *(Diisi saat uji 2 tablet di Wi-Fi lokal)* |
| `GET /health` (status aplikasi & koneksi DB) | HTTP `200`, JSON `status: ok` | Lulus (`php artisan test` & uji HTTP lokal) | *(Diisi saat uji 2 tablet di Wi-Fi lokal)* |
| Aset `public/vendor/bootstrap/*` | Tersedia lokal di repo | Lulus (`bootstrap.min.css` & `bootstrap.bundle.min.js`) | *(Diisi saat uji tanpa internet)* |
