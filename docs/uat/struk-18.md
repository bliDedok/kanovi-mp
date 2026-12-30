# Struk kasir dan cetak Bluetooth

Aktivitas 4.3.3 · Theo · [Issue #18](https://github.com/bliDedok/kanovi-mp/issues/18) · [PR implementasi #60](https://github.com/bliDedok/kanovi-mp/pull/60)

## Hasil verifikasi aplikasi

Pada 30 Desember 2026, halaman struk diuji dari rute kasir Laravel menggunakan PHP 8.4.1 dan SQLite dalam memori. Data berasal dari [20 transaksi acuan](../data-uji/transaksi-acuan.csv). Untuk setiap kasus di bawah, pengujian memeriksa kode pesanan dan transaksi, waktu konfirmasi WITA, nama item, jumlah, harga satuan, subtotal, total, dan metode pembayaran pada halaman yang akan dicetak.

| Skenario | ID transaksi | Rincian dan total | Halaman struk | Hasil cetak fisik |
|---|---|---|---|---|
| PRT-01 · cetak tunai | TRX-T01 | 1 Americano Iced × Rp20.000 = Rp20.000 | Lulus | Belum diuji |
| PRT-02 · cetak tunai | TRX-T04 | 1 Matcha Latte Iced × Rp30.000 = Rp30.000 | Lulus | Belum diuji |
| PRT-03 · cetak QRIS manual | TRX-Q01 | 1 Kopi Susu Gula Aren × Rp25.000 = Rp25.000 | Lulus | Belum diuji |
| PRT-04 · cetak ulang tunai | TRX-T09 | 2 Caffe Latte Iced × Rp28.000 = Rp56.000 | Lulus | Belum diuji |
| PRT-05 · putus dan sambung ulang, QRIS manual | TRX-Q03 | 1 Americano Iced × Rp20.000 + 2 Butter Croissant × Rp22.000 = Rp64.000 | Lulus | Belum diuji |

Untuk kelima transaksi, API cetak ulang mengembalikan ID dan rincian yang sama. Pada dataset acuan, jumlah pembayaran tetap 20 dan total penjualan lunas tetap Rp869.000. Uji tambahan menjalankan checkout dengan mutasi stok nyata di basis data uji, membuka struk, lalu memanggil cetak ulang. Jumlah pesanan, pembayaran, mutasi stok, dan nilai penjualan tetap sama. Aplikasi mencatat permintaan cetak ulang di log audit.

Jalankan pengujian dari akar repo dengan `php artisan test --filter='ReceiptTest|PrinterDisruptionM06Test'`.

### Contoh struk digital PRT-05

Disalin dari nilai yang diverifikasi pada halaman struk. Waktu konfirmasi ditetapkan dalam pengujian agar hasil dapat diulang.

```text
kanovi.
Restart · 18/12/2026 13:05 WITA
Kasir kasir_restart
ORD-08
TRX-Q03

Americano Iced
1 × Rp 20.000             Rp 20.000
Butter Croissant
2 × Rp 22.000             Rp 44.000

Total                     Rp 64.000
Lunas · QRIS manual
```

## Pengujian pada perangkat kasir

Tablet (merek/model, versi OS, peramban), printer (merek/model dan lebar kertas), serta layanan cetak belum dicatat. Lima percobaan fisik dan pemeriksaan keterbacaan kertas masih terbuka.

1. Catat profil kedua perangkat. Pasangkan printer melalui pengaturan Bluetooth tablet dan pastikan printer muncul dalam dialog cetak lewat layanan yang mendukung model tersebut.
2. Masuk sebagai kasir, buka **Riwayat → Lihat struk** untuk transaksi uji yang sudah lunas. Untuk PRT-01 sampai PRT-03 pilih **Cetak struk**, pilih printer, lalu cocokkan setiap baris di kertas dengan struk digital. Periksa angka dan tepi kertas agar teks terpotong dapat terdeteksi.
3. Untuk PRT-04 pilih **Cetak ulang** dari transaksi yang sama. Untuk PRT-05 putuskan Bluetooth saat mencetak, periksa bahwa struk digital masih terbuka, sambungkan kembali, lalu cetak ulang. Catat ID, jumlah pembayaran, penjualan lunas dan mutasi stok sebelum dan sesudah.
4. Isi kelima baris PRT pada [lembar pengamatan UAT](pengamatan-uat.csv) dengan ID aplikasi aktual, hasil pengamatan, keputusan, dan referensi foto struk data uji. Dialog cetak yang terbuka belum membuktikan kertas keluar.
