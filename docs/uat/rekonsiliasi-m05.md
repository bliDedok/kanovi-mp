# Rekonsiliasi tunai dan QRIS manual

M05 · [Issue 35](https://github.com/bliDedok/kanovi-mp/issues/35) · Pengujian otomatis 18 Desember 2026

## Hasil uji pada data contoh

[20 catatan acuan](../data-uji/transaksi-acuan.csv) memuat sepuluh transaksi per metode. Layanan pesanan tim menghitung nominal dari kuantitas dan harga menu pada seeder. Pengujian menyimulasikan status akhir pembayaran di SQLite terpisah. Perintah rekonsiliasi membaca ulang tabel pembayaran dan pesanan, lalu mencocokkan tiap ID, metode, status, nominal dan total pesanan. Kode kasir untuk konfirmasi pembayaran #13 masih perlu diuji secara terpisah.

| Metode | Status | Jumlah acuan / hasil | Acuan (Rp) | Hasil (Rp) | Selisih (Rp) |
| --- | --- | ---: | ---: | ---: | ---: |
| Tunai | Terkonfirmasi | 9 / 9 | 452.000 | 452.000 | 0 |
| Tunai | Menunggu | 0 / 0 | 0 | 0 | 0 |
| Tunai | Batal | 1 / 1 | 72.000 | 72.000 | 0 |
| QRIS manual | Terkonfirmasi | 8 / 8 | 417.000 | 417.000 | 0 |
| QRIS manual | Menunggu | 1 / 1 | 56.000 | 56.000 | 0 |
| QRIS manual | Batal | 1 / 1 | 52.000 | 52.000 | 0 |
| **Penjualan bersih** | **Terkonfirmasi** | **17 / 17** | **869.000** | **869.000** | **0** |

TRX-Q09 menunggu. TRX-T10 dan TRX-Q10 batal. Ketiganya tetap tercatat di luar penerimaan bersih. Uji negatif mendeteksi dua perubahan nominal berlawanan sebesar Rp500 walaupun total tetap sama, perubahan status dan metode, ID hilang serta ID tambahan. Basis data menolak pembayaran kedua untuk pesanan TRX-Q02.

## Cara mengulang dan menindaklanjuti

1. Jalankan `php artisan test --filter=PaymentReconciliationTest` pada lingkungan uji kosong. Empat pengujian lulus dengan 93 asersi pada PHP 8.4.24, Laravel 12.52 dan PHPUnit 11.5.55. Gunakan dependensi terkunci tim saat mengulang di lingkungan integrasi.
2. Sesudah #13 tersedia, jalankan ACC-PAY-01 sampai ACC-PAY-06 pada satu basis data uji terpisah berisi hanya skenario ini. Pertahankan ID pesanan dan transaksi sesuai acuan. Ulangi konfirmasi TRX-Q02 dan periksa satu pembayaran serta satu pemakaian per bahan.
3. Jalankan `php artisan kanovi:rekonsiliasi` pada aplikasi lokal dengan `KANOVI_DATA_MODE=testing`. Perintah hanya membaca. Selisih, data tambahan atau ID hilang menghasilkan kode keluar 1. Data acuan yang belum dimasukkan akan dilaporkan hilang.
4. Periksa setiap ID yang berbeda terhadap riwayat kasir, total pesanan dan log audit. Telusuri penyebab ke modul pencatat, perbaiki di cabang terkait lalu ulangi dari data awal. Lampirkan hasil aktual pada #35 beserta ID commit. Jangan mengganti nilai acuan untuk menyembunyikan perbedaan.

**Masih menunggu integrasi** dengan alur pembayaran kasir dan konfirmasi berulang melalui API. Bukti ini belum mencakup UAT.
