# M03 · Pemeriksaan akses KANOVI

Uji HTTP pada data contoh dengan SQLite. Ulangi dengan `vendor/bin/phpunit --filter=PosPermissionsTest`. Matriks mengikuti [kontrak tim](../arsitektur-dan-kontrak-modul.md). Kode 403 berarti ditolak.

| Pelaku | Tindakan | Diharapkan | Hasil |
|---|---|---:|---:|
| Tamu | Membaca antrean melalui API | 401 | 401 |
| Kasir | Mencatat QRIS lalu mengonfirmasi | 201 dan 200 | 201 dan 200 |
| Kasir | Mengubah status antrean, ambang, membaca laporan atau audit | 403 | 403 |
| Barista | Memproses pesanan terbayar | 200 | 200 |
| Barista | Memesan, mengonfirmasi, membatalkan, mengubah ambang, melihat audit atau laporan | 403 | 403 |
| Pemilik | Menentukan ambang dan membaca audit | 200 | 200 |
| Pemilik | Memesan, mengonfirmasi, membatalkan atau memproses tiket | 403 | 403 |
| Ketiga peran | Membaca status pesanan pada API antrean | 200 | 200 |

Sesudah penolakan konfirmasi, QRIS masih menunggu tanpa mutasi. Setelah kasir mengonfirmasi dan peran lain mencoba membatalkan, masih ada satu transaksi lunas dan dua mutasi. Saldo cup 49 dengan minimum 25. Hanya pemilik dapat mengubah minimum menjadi 49. Aksi yang ditolak dan perubahan yang sah terekam dengan pelaku dan waktu. Pemeriksaan ini menggunakan akun uji.
