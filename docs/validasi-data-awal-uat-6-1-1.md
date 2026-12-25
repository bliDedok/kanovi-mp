# Validasi Data Awal UAT (6.1.1) — Baseline Terbekukan

**Aktivitas:** `[6.1.1]` Data awal tervalidasi ([Issue #24](https://github.com/bliDedok/kanovi-mp/issues/24))  
**Penanggung jawab:** Paul Yang  
**Versi data contoh:** `v1.0-uat-baseline` (`KanoviMasterSeeder.php`, commit `2738d21`)  
**Pengujian otomatis:** [`tests/Feature/Inventory/InitialDataValidationTest.php`](../tests/Feature/Inventory/InitialDataValidationTest.php)

---

## 1. Prosedur Pemisahan Data Uji Integrasi vs Data UAT

Sebelum UAT dilaksanakan, seluruh sisa transaksi pengujian integrasi dibersihkan dari basis data UAT dengan perintah:
```powershell
php artisan migrate:fresh --seed
php artisan test --filter=InitialDataValidationTest
```

---

## 2. Tabel Validasi per Kelompok Data (Data Contoh Publik)

| Kelompok Data | Jumlah Acuan | Jumlah Aktual | Keterangan Validasi | Status |
|---|---:|---:|---|:---:|
| Lokasi (`locations`) | 2 | 2 | `LOC-RESTART` (`cashier_point`), `LOC-PUSAT` (`production_hub`) | **Valid** |
| Akun Uji (`users`) | 3 | 3 | `kasir_restart`, `barista_pusat`, `owner_kanovi` (tanpa data pribadi) | **Valid** |
| Menu (`menus`) | 6 | 6 | `MNU-01` s.d. `MNU-06`, kategori, harga Rupiah bulat, semua `is_available = true` | **Valid** |
| Bahan Baku (`ingredients`) | 6 | 6 | `BHN-01` s.d. `BHN-06`, satuan `g`/`ml`/`pcs`, saldo awal & ambang batas cocok `#3` | **Valid** |
| Takaran Resep (`menu_recipes`) | 15 | 15 | Seluruh 6 menu terhubung resep valid dengan `UNIQUE(menu_id, ingredient_id)` | **Valid** |
| Sisa Transaksi (`orders`, `payments`, `stock_mutations`) | 0 | 0 | Bersih dari data sisa uji integrasi; siap untuk eksekusi UAT | **Valid** |

Data acuan dibekukan sebagai **`v1.0-uat-baseline`** untuk digunakan pada UAT (`#23`) dan uji operasional terbatas (`#29`).
