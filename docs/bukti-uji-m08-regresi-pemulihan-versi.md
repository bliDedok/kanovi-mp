# Bukti Pengujian Mitigasi M08 — Uji Regresi dan Pemulihan Versi

**Aktivitas:** `[M08]` Uji regresi dan pemulihan versi ([Issue #38](https://github.com/bliDedok/kanovi-mp/issues/38))  
**Tanggal:** 23 Desember 2026 (WITA)

---

## 1. Versi Kandidat & Versi Pembanding

| Peran Versi | ID Commit | Ringkasan |
|---|---|---|
| **Kandidat UAT (`main`)** | `2738d21` | Seluruh modul POS, antrean, mutasi stok, peringatan, struk, rekonsiliasi, & dasbor pemilik |
| **Versi Pembanding Stabil** | `348c0e5` | Baseline pasca-migrasi 10 tabel (`#8`) dan konfigurasi pemulihan (`#9`) |

---

## 2. Hasil Uji Regresi Alur Utama pada Kandidat (`2738d21`)

Perintah: `php artisan test`

| Modul / Alur Regresi | Pengujian Terkait | Hasil |
|---|---|---|
| Autentikasi, RBAC & Audit (`#10`, `#33`) | `AuthAndAuditTest`, `PosPermissionsTest` | **Lulus** |
| Katalog, Pesanan & Total (`#11`, `#12`) | `MenuCatalogTest`, `OrderAndTotalTest` | **Lulus** |
| Pembayaran Tunai, QRIS Manual & Pembatalan (`#13`) | `CheckoutTest` | **Lulus** |
| Antrean Pusat, Sinkronisasi & Kirim Ulang (`#14`, `#16`, `#34`) | `QueueTest`, `SyncTest`, `RetryAndCancellationTest` | **Lulus** |
| Persediaan, Mutasi Resep & Peringatan Stok (`#15`, `#17`) | `InventoryServiceTest`, `AlertTest` | **Lulus** |
| Struk Digital & Cetak Ulang (`#18`) | `ReceiptTest` | **Lulus** |
| Laporan Pemilik, Rekonsiliasi & Alur End-to-End (`#19`, `#21`, `#35`) | `OwnerDashboardTest`, `PaymentReconciliationTest`, `PosFlowTest` | **Lulus** |
| **Total Suite Regresi** | **40 tests (1.229 assertions)** | **40/40 Lulus (0 gagal)** |

---

## 3. Prosedur & Log Simulasi Pengembalian Versi (*Rollback*)

```powershell
# 1. Cadangkan data uji sebelum simulasi rollback
php artisan kanovi:backup

# 2. Simulasikan kembali ke versi pembanding stabil di lingkungan uji
git switch --detach 348c0e5
php artisan test

# 3. Kembalikan ke kandidat UAT dan jalankan verifikasi ulang penuh
git switch main
php artisan migrate --force
php artisan test
```

- **Kompatibilitas skema & data:** Skema 10 tabel antara `348c0e5` dan `2738d21` 100% kompatibel (tidak ada migrasi destruktif yang menghapus kolom/tabel).
- **Keputusan:** Tidak ada kegagalan penghambat; kandidat `2738d21` **layak dilanjutkan ke UAT (`#23`)**.
- **Risiko tersisa:** Jika ada perubahan dependensi Composer pada rilis mendatang, `composer install` perlu dijalankan ulang saat berpindah commit.

---

## 4. Verifikasi Ulang Regresi & Log Simulasi Rollback Aktual (`4e4a5a4`)

**Pelaksana:** `troybhareswara`  
**Tanggal:** 27 Desember 2026 (WITA)  
**Lingkungan:** macOS · PHP `8.5.4` · Laravel `12.77.0` · Composer `2.9.5` · SQLite `3.43.2` · Node `v24.10.0` · Python `3.15.2`

Alasan verifikasi ulang: setelah `2738d21`, branch `main` maju ke `4e4a5a4` (termasuk commit redesign UI `f4a8e76` dan PR `#69`–`#75`).

### Hasil Pemeriksaan Prasyarat & Suite Regresi

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Kecocokan ekstensi & runtime | `composer check-platform-reqs` | Lulus (PHP `8.5.4`, seluruh ekstensi terpenuhi) |
| Validasi baseline WBS | `python3 scripts/cek-baseline.py` | Lulus (`38 aktivitas, 172 jam, 9 hari kerja`; Troy `52` jam) |
| Pemeriksaan kesiapan lokal | `php artisan kanovi:cek` & `bash scripts/Kanovi.command --check` | Lulus (`6 menu · 6 bahan · 0 pembayaran tersimpan`) |
| Suite regresi kandidat (`4e4a5a4`) | `vendor/bin/phpunit` | **43/43 lulus (1.301 assertions, 0.937 dtk)** |
| Suite regresi pembanding (`2738d21`) | `vendor/bin/phpunit` (worktree sementara) | **40/40 lulus (1.229 assertions, 0.873 dtk)** |
| Suite regresi baseline awal (`348c0e5`) | `vendor/bin/phpunit` (worktree sementara) | **9/9 lulus (48 assertions, 0.137 dtk)** |
| Diff skema & dependensi (`348c0e5..4e4a5a4`) | `git diff --stat 348c0e5 4e4a5a4 -- database/migrations composer.json composer.lock` | 0 perubahan (kompatibel penuh) |
| Diff skema & dependensi (`2738d21..4e4a5a4`) | `git diff --stat 2738d21 4e4a5a4 -- database/migrations composer.json composer.lock` | 0 perubahan (kompatibel penuh) |

### Log Aktual Backup, Proteksi Restore & Simulasi Rollback

Cadangan dan database tujuan disimpan di luar repositori publik (`<scratch>/`).

1. **Cadangan dari kandidat `4e4a5a4` (`php artisan kanovi:backup`):**
   - Versi skema: `2026_12_16_000010_create_audit_logs_table`
   - Jumlah baris: `locations=2`, `users=3`, `menus=6`, `ingredients=6`, `menu_recipes=15`, `orders=0`, `order_items=0`, `payments=0`, `stock_mutations=0`, `audit_logs=0`.
   - Saldo pembanding: `BHN-01=1000 g`, `BHN-02=4000 ml`, `BHN-03=1000 ml`, `BHN-04=300 g`, `BHN-05=50 pcs`, `BHN-06=20 pcs`.
2. **Uji tolak timpa sumber (`kanovi:restore --target-db=database/kanovi-local.sqlite`):**
   - Ditolak: basis data tujuan sama dengan sumber.
3. **Pemulihan ke database terpisah (`<scratch>/restore-test.sqlite`):**
   - 13 migrasi dijalankan pada DB uji baru, lalu `kanovi:restore` selesai dengan jumlah baris identik pada seluruh 10 tabel.
4. **Simulasi rollback via `git worktree add --detach` ke `348c0e5`:**
   - `php artisan migrate:status` terhadap `<scratch>/restore-test.sqlite` menampilkan seluruh 13 migrasi berstatus `[1] Ran`.
   - `php artisan kanovi:backup` pada `348c0e5` berhasil membaca 10 tabel dan saldo 6 bahan dengan nilai identik.
   - `vendor/bin/phpunit` pada `348c0e5` lulus `9/9 tests (48 assertions)`.
5. **Kembali ke kandidat `4e4a5a4`:**
   - Worktree sementara dihapus, `php artisan migrate:status` tetap menampilkan 13 migrasi `[1] Ran`, dan working tree `main` tetap bersih.

### Catatan Terbuka & Tindak Lanjut

- Tag rilis `v1.0.0-uas-demo` yang dirujuk di `docs/catatan-rilis-demo-uas.md` belum ditemukan di remote GitHub (`git ls-remote --tags origin` kosong). Tim perlu menetapkan apakah tag dibuat di `2738d21` atau `4e4a5a4`.
- Uji regresi manual dengan MySQL 8/9 aktif dan dua tablet pada Wi-Fi LAN tetap diperlukan sebelum serah terima akhir (`#30`).
