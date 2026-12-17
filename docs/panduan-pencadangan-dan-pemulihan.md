# Panduan Pencadangan dan Pemulihan Basis Data KANOVI POS

**Aktivitas:** `[3.1.2]` Konfigurasi pemulihan ([Issue #9](https://github.com/bliDedok/kanovi-mp/issues/9))  
**Prasyarat untuk:** `[M02]` Uji pemulihan cadangan ([Issue #32](https://github.com/bliDedok/kanovi-mp/issues/32))  
**Acuan terkait:** [Model Data & Konsistensi](model-data-dan-konsistensi.md), [Panduan Lingkungan Lokal](panduan-lingkungan-lokal.md)

---

## 1. Kebijakan Pencadangan (Cakupan, Penyimpanan, PIC, dan Jadwal)

| Aspek | Ketentuan |
|---|---|
| **Data yang dicadangkan** | Seluruh skema + data 10 tabel operasional (`locations`, `users`, `menus`, `ingredients`, `menu_recipes`, `orders`, `order_items`, `payments`, `stock_mutations`, `audit_logs`) beserta tabel `migrations`. |
| **Lokasi penyimpanan terbatas** | 1) Direktori lokal `storage/backups/` di laptop server (otomatis dikecualikan oleh `.gitignore` sehingga **tidak pernah** masuk repositori Git publik).<br>2) Salinan sekunder di media penyimpanan internal tim (flashdisk / folder terproteksi milik PM) tanpa kredensial `.env`. |
| **Penanggung jawab** | Pembuatan konfigurasi & jadwal: **Troy / Paul**; Uji pemulihan (M02): **Paul**; Pengawasan arsip UAS: **Dedy**. |
| **Waktu pembuatan salinan** | 1) Setelah validasi data awal (`#8`, `#24`).<br>2) Sebelum & sesudah pengujian integrasi (`#21`) dan UAT (`#23`).<br>3) Sebelum rilis demonstrasi (`#26`) dan pasca-uji operasional (`#29`). |

---

## 2. Ringkasan Pembuatan Cadangan Data Contoh (Acuan M02 / `#32`)

Cadangan baseline dibuat dari hasil migrasi bersih + `KanoviMasterSeeder` (Issue `#8`):

- **Versi skema terakhir (`migrations`):** `2026_12_16_000010_create_audit_logs_table`
- **Basis data sumber:** `kanovi_pos_test` (mode `testing`)
- **Basis data tujuan pemulihan (terpisah):** `kanovi_pos_restore_test`
- **Perintah pembuatan cadangan:**
  - Via Artisan (snapshot portabel JSON): `php artisan kanovi:backup`
  - Via MySQL (`mysqldump`): `.\scripts\backup-mysql.ps1 -Database kanovi_pos_test`

### 2.1 Jumlah Baris Pembanding per Tabel

| Tabel | Jumlah Baris Acuan |
|---|---:|
| `locations` | 2 |
| `users` | 3 |
| `menus` | 6 |
| `ingredients` | 6 |
| `menu_recipes` | 15 |
| `orders` | 0 |
| `order_items` | 0 |
| `payments` | 0 |
| `stock_mutations` | 0 |
| `audit_logs` | 0 |

### 2.2 Saldo Bahan Pembanding (Baseline Awal)

| Kode | Nama Bahan | Satuan | Saldo Awal Pembanding | Ambang Minimum |
|---|---|---|---:|---:|
| `BHN-01` | Biji Kopi Espresso | `g` | 1000,00 | 500,00 |
| `BHN-02` | Susu Fresh Milk | `ml` | 4000,00 | 1000,00 |
| `BHN-03` | Sirup Gula Aren | `ml` | 1000,00 | 500,00 |
| `BHN-04` | Bubuk Matcha | `g` | 300,00 | 210,00 |
| `BHN-05` | Cup Plastik 16oz | `pcs` | 50,00 | 25,00 |
| `BHN-06` | Butter Croissant (Siap Saji) | `pcs` | 20,00 | 10,00 |

---

## 3. Prosedur Pemulihan ke Basis Data Uji Terpisah

### Langkah 1 — Memilih Berkas Cadangan
1. Buka direktori `storage/backups/` pada laptop server (di luar Git).
2. Pilih berkas cadangan terbaru yang valid berdasarkan stempel waktu (mis. `kanovi_pos_test_YYYYMMDD_HHMMSS.sql` atau `kanovi_backup_YYYYMMDD_HHMMSS.json`).
3. Pastikan ukuran berkas > 0 byte dan tidak rusak.

### Langkah 2 — Menyiapkan Tujuan Pemulihan Terpisah
1. **Wajib** gunakan nama basis data tujuan yang berbeda dari sumber, yaitu **`kanovi_pos_restore_test`** (dilarang menimpa `kanovi_pos_test`).
2. Baik skrip `scripts/restore-mysql.ps1` maupun perintah `php artisan kanovi:restore` memiliki **pengecekan otomatis** yang menolak eksekusi bila nama tujuan sama dengan sumber.

### Langkah 3 — Menjalankan Pemulihan
- **Opsi A (MySQL dump):**
  ```powershell
  .\scripts\restore-mysql.ps1 -BackupFile storage\backups\kanovi_pos_test_YYYYMMDD_HHMMSS.sql -SourceDatabase kanovi_pos_test -TargetDatabase kanovi_pos_restore_test
  ```
- **Opsi B (Artisan JSON snapshot pada basis data tujuan yang sudah dimigrasi):**
  ```powershell
  php artisan kanovi:restore storage/backups/kanovi_backup_YYYYMMDD_HHMMSS.json --target-db=kanovi_pos_restore_test
  ```

### Langkah 4 — Memeriksa Hasil Pemulihan (Checklist M02)
1. Cocokkan daftar tabel dan versi migrasi terakhir (`2026_12_16_000010_create_audit_logs_table`) terhadap sumber.
2. Cocokkan jumlah baris seluruh 10 tabel dengan Bagian 2.1.
3. Cocokkan relasi menu–resep (15 baris) dan saldo seluruh 6 bahan baku dengan Bagian 2.2.
4. Arahkan sementara `DB_DATABASE=kanovi_pos_restore_test` pada lingkungan uji terpisah, buka `/` dan `/health`, lalu pastikan aplikasi terbaca normal. Kembalikan `.env` setelah uji selesai.
5. **Keamanan:** Jangan pernah mengunggah berkas `.sql`, `.json` cadangan, atau `.env` ke repositori GitHub.
