# Catatan Rilis Versi Demonstrasi UAS (`v1.0.0-uas-demo`)

**Aktivitas:** `[6.1.2]` Rilis versi demonstrasi ([Issue #26](https://github.com/bliDedok/kanovi-mp/issues/26))  
**Tag rilis target:** `v1.0.0-uas-demo`  
**ID Commit acuan:** `2738d21` (`main`)

---

## 1. Ringkasan Rilis & Kesiapan UAT

- Seluruh 40 pengujian otomatis (`1.229 assertions`) lulus pada commit `2738d21`, mencakup alur lengkap 10 transaksi tunai + 10 QRIS manual, sinkronisasi Restart–Pusat, idempotensi kirim ulang, mutasi resep + koreksi batal, peringatan stok, struk digital + cetak ulang, dan laporan rekonsiliasi pemilik.
- Tidak ada temuan penghambat pada transaksi, keamanan peran, maupun konsistensi data.

### Batasan yang Diketahui (Di Luar Lingkup UAS)
1. Pembayaran QRIS menggunakan konfirmasi manual oleh kasir (bukan integrasi gateway QRIS otomatis).
2. Aplikasi berjalan pada jaringan Wi-Fi LAN lokal (bukan mode luring penuh tanpa server lokal).
3. Pemasangan pada hosting internet (mis. Hostinger) berada di luar target rilis demo UAS.

---

## 2. Langkah Instalasi Ulang dari Tag Rilis (`v1.0.0-uas-demo`)

```powershell
# 1. Clone bersih dan checkout tag rilis
git clone https://github.com/bliDedok/kanovi-mp.git
cd kanovi-mp
git checkout v1.0.0-uas-demo

# 2. Pasang dependensi & konfigurasi contoh tanpa rahasia
composer install
copy .env.example .env
php artisan key:generate

# 3. Migrasi & isi data awal tervalidasi (pastikan DB kanovi_pos_test siap)
php artisan migrate:fresh --seed

# 4. Jalankan server pada jaringan Wi-Fi lokal
php artisan serve --host=0.0.0.0 --port=8000
```

---

## 3. Daftar Verifikasi Instalasi Rilis

| Pemeriksaan | Hasil |
|---|---|
| Akses 3 peran (`kasir_restart`, `barista_pusat`, `owner_kanovi`) | Terverifikasi (`AuthAndAuditTest` & `PosPermissionsTest` lulus) |
| 1 transaksi contoh dari kasir → antrean Pusat → mutasi stok → laporan pemilik | Terverifikasi (`PosFlowTest` lulus) |
| Aset Bootstrap 5 disajikan lokal tanpa CDN | Terverifikasi (`LocalEnvironmentTest` & `PosEntryTest` lulus) |
| Kredensial & data transaksi asli tidak masuk repositori | Terverifikasi (`.gitignore` mengecualikan `.env`, `*.sql`, `storage/backups/*`) |
