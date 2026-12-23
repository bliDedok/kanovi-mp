# Bukti Pengujian Unit (5.1.1) — Aturan Transaksi, Antrean, dan Persediaan

**Aktivitas:** `[5.1.1]` Bukti pengujian unit ([Issue #20](https://github.com/bliDedok/kanovi-mp/issues/20))  
**Penanggung jawab:** Paul Yang  
**Tanggal pengujian:** 23 Desember 2026 (WITA)  
**Base commit `main`:** `2738d21`  
**Kode pengujian:** [`tests/Unit/PosBusinessRulesTest.php`](../tests/Unit/PosBusinessRulesTest.php)  
**Perintah eksekusi:**
```powershell
php artisan test --testsuite=Unit
```

---

## Hasil Pengujian per Kasus

| ID Kasus | Kasus Uji Unit | Hasil Acuan | Hasil Aktual | Status |
|---|---|---|---|---|
| `UNIT-01` | Perhitungan harga, penggabungan item, ubah jumlah, & hapus item (`ORD-05`) | Gabung `1+2` Americano = `Rp 60.000`; `ORD-05` `Rp 69.000` → ubah qty `Rp 47.000` → hapus item `Rp 25.000` | Sesuai acuan (`60000`, `69000`, `47000`, `25000`) | **Lulus** |
| `UNIT-02` | Penolakan input tidak valid (`[]`, `qty=0`, `qty=-2`, kode fiktif, menu habis, stok kurang) | Seluruh 6 kondisi melempar `ValidationException` | Seluruh 6 kondisi ditolak dengan `ValidationException` | **Lulus** |
| `UNIT-03` | Transisi QRIS `pending` → `paid` dan konfirmasi berulang | Saat `pending`: 0 mutasi & `pending_payment`; konfirmasi ke-1: `paid`, `received`, 4 mutasi (`BHN-01 = 982 g`); konfirmasi ke-2: `idempotent_replay = true`, tetap 4 mutasi | Sesuai acuan | **Lulus** |
| `UNIT-04` | Mutasi resep & koreksi pembatalan (`TRX-T10`: `2× MNU-02 + 1× MNU-05`, `Rp 72.000`) | Pasca-bayar: `BHN-01 964`, `BHN-02 3700`, `BHN-03 950`, `BHN-05 48`, `BHN-06 19`; pasca-batal: kembali ke saldo awal + 10 baris mutasi; batal ke-2 ditolak `409` | Sesuai acuan, batal ganda ditolak `HttpException 409` | **Lulus** |
| `UNIT-05` | Peringatan stok 3 kondisi ambang batas (`BHN-05`, ambang `25 pcs`) | `26` → aman (`false`), `25` → peringatan (`true`), `21` → peringatan (`true`), `30` → pulih aman (`false`) | Sesuai acuan pada seluruh 4 titik uji | **Lulus** |

---

## Ringkasan Eksekusi

- **Suite Unit (`php artisan test --testsuite=Unit`):** **6 passed** (`ExampleTest` + 5 kasus `PosBusinessRulesTest`), **0 failed**.
- **Seluruh Suite (`php artisan test`):** **45 passed**, **0 failed** — tidak ada regresi maupun temuan perbaikan terbuka.
