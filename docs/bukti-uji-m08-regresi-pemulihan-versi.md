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
