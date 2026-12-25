# Ringkasan Pelatihan Pengguna KANOVI POS (6.2.1)

**Aktivitas:** `[6.2.1]` Pelatihan pengguna ([Issue #27](https://github.com/bliDedok/kanovi-mp/issues/27))  
**Jadwal:** 24 Desember 2026, 08.00–13.00 WITA  
**Panduan acuan:** [`docs/panduan-pengguna-final.md`](panduan-pengguna-final.md)  
**Versi rilis:** `v1.0.0-uas-demo` (`2738d21`) dengan data contoh publik `v1.0-uat-baseline`

---

## 1. Skenario Praktik & Hasil Pelatihan per Peran

| Peran Peserta | Skenario Praktik | Target Kemandirian | Status & Catatan Pendampingan |
|---|---|---|---|
| **Kasir (`LOC-RESTART`)** | Login, pilih menu, ubah jumlah item, bayar Tunai, buat & konfirmasi QRIS manual, lihat & cetak ulang struk, serta batalkan transaksi | Mampu menjalankan alur order hingga struk secara mandiri | Siap praktik; perlu pendampingan singkat pada langkah **Cetak ulang saat Bluetooth terputus** dan pencatatan alasan pembatalan selama uji coba 2 jam (`#29`). |
| **Barista (`LOC-PUSAT`)** | Login, pantau antrean FIFO dari Restart, ubah status `Diterima` → `Diproses` → `Siap diambil`, dan kenali tiket `Dibatalkan` | Mampu memperbarui seluruh status antrean secara mandiri | Siap praktik; ingatkan agar selalu memeriksa filter `Perlu dibuat` dan tidak memproses kartu merah bertanda `Dibatalkan`. |
| **Pemilik (`Owner`)** | Login, filter periode tanggal, baca `Penjualan bersih` & rincian Tunai/QRIS, periksa peringatan stok, dan telusuri mutasi bahan | Mampu memeriksa rekap penjualan dan saldo bahan secara mandiri | Siap praktik; perlu pendampingan singkat saat membuka drill-down detail mutasi dan mengubah ambang minimum bahan. |

---

## 2. Daftar Hal yang Didampingi pada Uji Coba Terbatas (`#29`, 13.00–15.00 WITA)

1. Pengujian ulang koneksi Bluetooth printer bila tablet kasir sempat tidur (*sleep mode*).
2. Pengecekan konfirmasi QRIS manual agar kasir selalu mencentang bukti dana masuk sebelum mengonfirmasi.
3. Pencocokan cepat angka rekap pemilik terhadap riwayat kasir di akhir sesi dua jam.
