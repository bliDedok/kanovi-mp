# Bukti Verifikasi Lokal Kualitas, Sinkronisasi & Kesiapan Instalasi

**Aktivitas terkait:** `[5.1.3]` Bukti kualitas sistem ([#22](https://github.com/bliDedok/kanovi-mp/issues/22)), `[4.3.2]` Sinkronisasi dan notifikasi ([#16](https://github.com/bliDedok/kanovi-mp/issues/16)), `[7.1.1]` Dokumentasi teknis final ([#28](https://github.com/bliDedok/kanovi-mp/issues/28))  
**Pelaksana:** `troybhareswara`  
**Tanggal:** 27 Desember 2026 (WITA)  
**Commit yang diuji:** `4e4a5a4` (`main`)

---

## 1. Lingkungan Uji Lokal

| Komponen | Versi / Status |
|---|---|
| OS | macOS (arm64) |
| PHP | `8.5.4` (CLI; `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `xml`, `ctype`, `fileinfo` tersedia) |
| Laravel | `12.77.0` |
| Composer | `2.9.5` (`composer check-platform-reqs` lulus) |
| Basis data uji | SQLite `3.43.2` (daemon MySQL lokal sedang tidak berjalan pada `/tmp/mysql.sock`) |
| Node / Python | Node `v24.10.0` / Python `3.15.2` |

---

## 2. Pengukuran Waktu Respons Lokal (Server Kernel)

Pengukuran dijalankan melalui Laravel HTTP Kernel dengan token CSRF sesi terhadap basis data uji SQLite terpisah (`5` sampel per aksi, target `<= 3.000 ms`).

| Endpoint | HTTP | Rata-rata (ms) | Maksimum (ms) | Status | Catatan |
|---|---:|---:|---:|---|---|
| `GET /health` | 200 | 0.23 | 0.28 | Lulus | `db_connected=true` |
| `GET /` | 200 | 1.38 | 5.43 | Lulus | Halaman awal login lokal |
| `GET /cashier` | 200 | 2.77 | 9.29 | Lulus | Katalog menu kasir |
| `POST /api/v1/orders` (tunai) | 201 | 4.57 | 9.24 | Lulus | 5 pesanan unik (`BENCH-01` s.d. `BENCH-05`) |
| `POST /api/v1/orders` (replay) | 200 | 1.17 | 1.93 | Lulus | `idempotent_replay=true` |
| `GET /api/v1/queue` | 200 | 0.82 | 1.25 | Lulus | `jumlah_antrean=5` |
| `GET /barista` | 200 | 1.19 | 1.45 | Lulus | Layar antrean barista |
| `PATCH /api/v1/queue/{id}/status` | 200 | 1.58 | 1.75 | Lulus | Transisi `in_progress` → `ready` |
| `GET /cashier/history` | 200 | 1.40 | 2.20 | Lulus | Label `Siap diambil` tampil |
| `GET /owner` | 200 | 1.97 | 2.53 | Lulus | Dasbor pemilik |
| `GET /api/v1/owner/reports/summary` | 200 | 0.35 | 0.37 | Lulus | Ringkasan laporan |
| `GET /api/v1/owner/inventory/alerts` | 200 | 0.35 | 0.37 | Lulus | Peringatan stok |

### Pemeriksaan Integritas Data, Sinkronisasi & Hak Akses

- **Idempotensi kirim ulang:** 5 pengiriman ulang `BENCH-01` menghasilkan `HTTP 200` dengan `idempotent_replay=true`; jumlah akhir tetap `5` pesanan, `5` pembayaran, dan `20` mutasi stok (`4` bahan resep `MNU-02` × `5` pesanan).
- **Penolakan lintas peran (RBAC):**
  - `barista → POST /api/v1/orders`: `HTTP 403`
  - `kasir → GET /api/v1/owner/reports/summary`: `HTTP 403`
  - `pemilik → PATCH /api/v1/queue/BENCH-01/status`: `HTTP 403`
- **Sintaks skrip klien:** `node --check public/js/sync.js` dan `node --check public/js/cashier.js` lulus.

---

## 3. Verifikasi Paket Rilis & Prasyarat Operasi (`#28`)

- `php artisan kanovi:cek`: lulus (`6 menu · 6 bahan · 0 pembayaran tersimpan`).
- `bash scripts/Kanovi.command --check`: lulus.
- `python3 scripts/paket-uas.py 4e4a5a4`: membentuk `kanovi-mp-4e4a5a42d355.zip` (`214` berkas terlacak, lolos cek berkas terlarang).
- `shasum -a 256 -c kanovi-mp-4e4a5a42d355.sha256`: `OK`.

---

## 4. Status Item yang Belum Diuji (Perlu Perangkat / Anggota Lain)

Pengukuran di atas adalah waktu proses **server lokal** dan belum mencakup latensi jaringan Wi-Fi, rendering browser tablet, maupun interval polling 2 detik pada klien.

| Item | Status | Keterangan |
|---|---|---|
| Uji dua tablet LAN tanpa internet + rekaman ID sama (`#16`) | Belum diuji | Perlu 2 tablet fisik pada Wi-Fi yang sama |
| Pengukuran sentuh → tampil di tablet & cek keterbacaan visual (`#22`) | Belum diuji | Perlu perangkat fisik + tangkapan layar 3 peran |
| Instalasi bersih MySQL oleh anggota kedua dari tag rilis (`#28`) | Belum diuji | Menunggu tag `v1.0.0-uas-demo` tersedia di GitHub & MySQL aktif |
