# Bukti Pengujian Mitigasi M02 — Uji Pemulihan Cadangan

**Aktivitas:** `[M02]` Uji pemulihan cadangan ([Issue #32](https://github.com/bliDedok/kanovi-mp/issues/32))  
**Penanggung jawab:** Paul Yang  
**Tanggal pengujian:** 17 Desember 2026 (WITA)  
**Versi kode dasar (commit):** `348c0e5` (`main` pasca-merge `#9`)  
**Pengujian otomatis:** [`tests/Feature/Inventory/RestoreVerificationM02Test.php`](../tests/Feature/Inventory/RestoreVerificationM02Test.php)  
**Panduan acuan:** [`docs/panduan-pencadangan-dan-pemulihan.md`](panduan-pencadangan-dan-pemulihan.md)

> **Catatan keamanan:** Berkas cadangan hasil uji dibuat secara sementara di lingkungan lokal dan langsung dihapus / dikecualikan oleh `.gitignore`. Tidak ada berkas cadangan maupun kredensial yang diunggah ke repositori publik.

---

## 1. Verifikasi Pemisahan Basis Data Tujuan

Sebelum pemulihan dijalankan, mekanisme pengaman pada `php artisan kanovi:restore` diuji dengan memasukkan nama database tujuan yang sama dengan sumber:

- **Perintah uji negatif:** `php artisan kanovi:restore <file> --target-db=<source_db>`
- **Hasil aktual:** Exit code `1` — perintah menolak eksekusi dengan pesan *"Pemulihan ditolak: basis data tujuan sama dengan sumber. Gunakan basis data uji terpisah (mis. kanovi_pos_restore_test)."*
- **Tujuan pemulihan yang digunakan:** `kanovi_pos_restore_test` (terpisah dari sumber).

---

## 2. Tabel Perbandingan Sumber vs Hasil Pemulihan

Pengujian memuat seluruh data master (`KanoviMasterSeeder`) ditambah 1 sampel transaksi lengkap **`ORD-01` / `TRX-T01`** (`1x Americano Iced`, Tunai `Rp 20.000`, `paid`, mutasi `BHN-01: -18 g` dan `BHN-05: -1 pcs`).

### 2.1 Perbandingan Skema & Jumlah Baris per Tabel

| Tabel | Ada di Skema Pemulihan | Jumlah Baris Sumber | Jumlah Baris Hasil Pemulihan | Selisih | Status |
|---|:---:|---:|---:|---:|:---:|
| `locations` | Ya | 2 | 2 | 0 | **Cocok** |
| `users` | Ya | 3 | 3 | 0 | **Cocok** |
| `menus` | Ya | 6 | 6 | 0 | **Cocok** |
| `ingredients` | Ya | 6 | 6 | 0 | **Cocok** |
| `menu_recipes` | Ya | 15 | 15 | 0 | **Cocok** |
| `orders` | Ya | 1 | 1 | 0 | **Cocok** |
| `order_items` | Ya | 1 | 1 | 0 | **Cocok** |
| `payments` | Ya | 1 | 1 | 0 | **Cocok** |
| `stock_mutations` | Ya | 2 | 2 | 0 | **Cocok** |
| `audit_logs` | Ya | 0 | 0 | 0 | **Cocok** |

### 2.2 Perbandingan Sampel Transaksi, Relasi Menu–Resep, dan Saldo Bahan

| Aspek Pemeriksaan | Nilai Sumber | Nilai Hasil Pemulihan | Selisih | Status |
|---|---|---|---|---|
| Sampel transaksi `TRX-T01` (`ORD-01`) | `amount = 20000`, `payment_status = paid`, `1 item` (`MNU-01`) | `amount = 20000`, `payment_status = paid`, `1 item` (`MNU-01`) | 0 | **Cocok** |
| Relasi menu–resep `MNU-02` (Kopi Susu Gula Aren) | 4 baris resep (`BHN-01`, `BHN-02`, `BHN-03`, `BHN-05`) | 4 baris resep identik | 0 | **Cocok** |
| Saldo `BHN-01` (Biji Kopi Espresso, g) | `982,00` (1000 − 18) | `982,00` | 0,00 | **Cocok** |
| Saldo `BHN-02` (Susu Fresh Milk, ml) | `4000,00` | `4000,00` | 0,00 | **Cocok** |
| Saldo `BHN-03` (Sirup Gula Aren, ml) | `1000,00` | `1000,00` | 0,00 | **Cocok** |
| Saldo `BHN-04` (Bubuk Matcha, g) | `300,00` | `300,00` | 0,00 | **Cocok** |
| Saldo `BHN-05` (Cup Plastik 16oz, pcs) | `49,00` (50 − 1) | `49,00` | 0,00 | **Cocok** |
| Saldo `BHN-06` (Butter Croissant, pcs) | `20,00` | `20,00` | 0,00 | **Cocok** |
| Koneksi aplikasi uji (`GET /` & `GET /health`) | HTTP `200`, `db_connected: true` | HTTP `200`, `db_connected: true` | — | **Lulus** |

---

## 3. Ringkasan Log Pengujian (Tanpa Rahasia)

```text
Command : php artisan test --filter=RestoreVerificationM02Test
Result  : PASS  Tests\Feature\Inventory\RestoreVerificationM02Test
          ✓ m02 full restore verification with sample transaction and app read
Status  : Seluruh 10 tabel, sampel transaksi TRX-T01, relasi resep, saldo stok,
          dan pembacaan aplikasi melalui GET / serta GET /health lulus tanpa selisih.
```

---

## 4. Risiko Tersisa & Mitigasi Lanjutan

| Risiko Tersisa | Dampak | Mitigasi yang Ditetapkan |
|---|---|---|
| Pemulihan MySQL penuh pada laptop demo bergantung pada layanan MySQL lokal yang aktif dan versi `mysqldump`/`mysql` yang sama. | Pemulihan bisa tertunda bila layanan MySQL belum dinyalakan sebelum demo. | Lakukan satu kali latihan ulang `scripts/backup-mysql.ps1` → `scripts/restore-mysql.ps1` di laptop demo fisik sebelum UAT (`#23`). |
| Penyimpanan lokal di satu laptop rentan terhadap kerusakan perangkat. | Cadangan hilang jika laptop bermasalah. | Simpan salinan cadangan terenkripsi/terbatas di media sekunder internal tim (di luar Git publik). |
