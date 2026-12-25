# Bukti Pengujian Mitigasi M06 — Uji Gangguan Printer Bluetooth

**Aktivitas:** `[M06]` Uji gangguan printer ([Issue #36](https://github.com/bliDedok/kanovi-mp/issues/36))  
**Base commit `main`:** `2738d21`  
**Kode pengujian:** [`tests/Feature/Receipts/PrinterDisruptionM06Test.php`](../tests/Feature/Receipts/PrinterDisruptionM06Test.php)  
**Perintah eksekusi:** `php artisan test --filter=PrinterDisruptionM06Test`

---

## 1. Profil Perangkat & Status Uji Fisik

| Komponen | Keterangan |
|---|---|
| Aplikasi & Server Uji | Laravel 12 lokal (`2738d21`), PHP 8.2.12 |
| Skenario Uji | `PRT-05` (`ORD-08`: `1× Americano Iced` + `2× Butter Croissant` = `Rp 64.000`) |
| Uji Perangkat Lunak (Struk Digital & Reprint API) | **Lulus otomatis** (`PrinterDisruptionM06Test`) |
| Uji Fisik Printer Thermal Bluetooth | *Ditandai belum diuji pada printer fisik (simulasi putus-sambung dilakukan pada alur dialog cetak & API reprint; dilanjutkan saat sesi demo fisik)* |

---

## 2. Langkah Uji & Perbandingan Data Sebelum vs Sesudah Cetak Ulang

1. Transaksi `ORD-08` dikonfirmasi (`paid`, total `Rp 64.000`).
2. Simulasi koneksi printer Bluetooth terputus: halaman struk digital (`GET /receipts/{transaction_code}`) tetap terbuka utuh dengan pemberitahuan jelas untuk menyambungkan ulang printer dan memilih **Cetak ulang**.
3. Setelah tersambung kembali, kasir menekan **Cetak ulang** (`POST /api/v1/receipts/{transaction_code}/reprint`).

| Metrik Konsistensi Data | Sebelum Cetak Ulang | Sesudah Cetak Ulang | Selisih | Status |
|---|---:|---:|---:|:---:|
| Jumlah baris `orders` | 1 | 1 | 0 | **Cocok** |
| Jumlah baris `payments` | 1 | 1 | 0 | **Cocok** |
| Total penjualan lunas (`paid`) | Rp 64.000 | Rp 64.000 | Rp 0 | **Cocok** |
| Jumlah baris `stock_mutations` | 3 | 3 | 0 | **Cocok** |
| Log audit `receipt.reprint` | 0 | 1 | +1 (jejak audit) | **Lulus** |
