# Bukti Pengujian Mitigasi M07 — Uji Stok Serentak

**Aktivitas:** `[M07]` Uji stok serentak ([Issue #37](https://github.com/bliDedok/kanovi-mp/issues/37))  
**Penanggung jawab:** Paul Yang  
**Base commit `main`:** `2738d21`  
**Kode pengujian:** [`tests/Feature/Inventory/ConcurrentStockM07Test.php`](../tests/Feature/Inventory/ConcurrentStockM07Test.php)  
**Perintah eksekusi:** `php artisan test --filter=ConcurrentStockM07Test`

---

## 1. Pasangan Pesanan Uji (Bahan Bersama)

| ID Pesanan | Metode | Rincian Item | Kebutuhan Bahan (`BHN-01`, `BHN-02`, `BHN-03`, `BHN-05`) |
|---|---|---|---|
| `ORD-Q07` | QRIS Manual | `2× Kopi Susu Gula Aren`, `1× Caffe Latte Iced` | `BHN-01: -54 g`, `BHN-02: -480 ml`, `BHN-03: -50 ml`, `BHN-05: -3 pcs` |
| `ORD-Q08` | QRIS Manual | `1× Kopi Susu Gula Aren`, `1× Americano Iced` | `BHN-01: -36 g`, `BHN-02: -150 ml`, `BHN-03: -25 ml`, `BHN-05: -2 pcs` |

---

## 2. Tabel Saldo Acuan vs Aktual

Mekanisme penguncian baris (`Ingredient::lockForUpdate()` dengan `ksort($deltas)` pada `InventoryService::move()`) mencegah *lost update* maupun *deadlock*.

| Kode Bahan | Nama Bahan | Satuan | Saldo Awal | Pakai `ORD-Q07` | Pakai `ORD-Q08` | Saldo Akhir Acuan | Saldo Akhir Aktual | Selisih | Status |
|---|---|---|---:|---:|---:|---:|---:|---:|:---:|
| `BHN-01` | Biji Kopi Espresso | `g` | 1000,00 | -54,00 | -36,00 | **910,00** | **910,00** | 0,00 | **Lulus** |
| `BHN-02` | Susu Fresh Milk | `ml` | 4000,00 | -480,00 | -150,00 | **3370,00** | **3370,00** | 0,00 | **Lulus** |
| `BHN-03` | Sirup Gula Aren | `ml` | 1000,00 | -50,00 | -25,00 | **925,00** | **925,00** | 0,00 | **Lulus** |
| `BHN-05` | Cup Plastik 16oz | `pcs` | 50,00 | -3,00 | -2,00 | **45,00** | **45,00** | 0,00 | **Lulus** |

- **Riwayat mutasi:** Tercatat tepat **4 baris `usage`** untuk `ORD-Q07` dan **4 baris `usage`** untuk `ORD-Q08` (total 8 baris, tanpa duplikasi).
- **Hasil uji:** Lulus pada percobaan pertama tanpa perlu perbaikan ulang.
