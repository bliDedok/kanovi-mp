# Rekonsiliasi tunai dan QRIS manual

M05 · [Issue 35](https://github.com/bliDedok/kanovi-mp/issues/35) · Pengujian otomatis 18 Desember 2026

## Hasil uji pada data contoh

[20 catatan acuan](../data-uji/transaksi-acuan.csv) memuat sepuluh transaksi per metode. Layanan pesanan tim menghitung nominal dari kuantitas dan harga menu pada seeder. Uji awal menyimulasikan status akhir pembayaran di SQLite terpisah. Uji integrasi berikutnya menggunakan endpoint Laravel dan layanan pembayaran dari #13. Perintah rekonsiliasi membaca ulang tabel pembayaran dan pesanan, lalu mencocokkan tiap ID, metode, status, nominal dan total pesanan.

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
2. Jalankan `vendor/bin/phpunit --filter=PosFlowTest`. Di dalam pengujian ini saja, saat insert, ID transaksi diberi label sesuai CSV. Data dan status ditentukan layanan aplikasi. Di luar tes, kasir memperoleh ID unik otomatis.
3. Tes tersebut menjalankan `php artisan kanovi:rekonsiliasi` sebelum data uji dilepas. Untuk eksekusi sendiri gunakan hanya basis data khusus 20 ID acuan, dengan `KANOVI_DATA_MODE=testing`. Perintah hanya membaca. Selisih, data tambahan atau ID hilang menghasilkan kode keluar 1. Data acuan yang belum dimasukkan akan dilaporkan hilang.
4. Periksa setiap ID yang berbeda terhadap riwayat kasir, total pesanan dan log audit. Telusuri penyebab ke modul pencatat, perbaiki di cabang terkait lalu ulangi dari data awal. Lampirkan hasil aktual pada #35 beserta ID commit. Jangan mengganti nilai acuan untuk menyembunyikan perbedaan.

## Integrasi dengan kasir, barista dan laporan

[PosFlowTest](../../tests/Feature/Reports/PosFlowTest.php) lulus 641 asersi pada SQLite dalam memori. Waktu transaksi disimulasikan pada 21 Desember WITA sesuai data uji. Sebanyak 20 pesanan dikirim lewat HTTP ke kernel Laravel dan 20 pembayaran tersimpan. Kirim ulang ORD-03 dan konfirmasi kedua TRX-Q02 tidak menggandakan catatan. Pembatalan TRX-T10 dan TRX-Q10 mengembalikan pemakaian bahan. Rekap per metode tercantum pada tabel di atas.

Antrean memuat 17 pesanan lunas dengan urutan, lokasi, menu dan jumlah yang cocok. Sepuluh pesanan diproses sampai siap diambil dan statusnya dibaca kembali di Riwayat. Lima permintaan cetak ulang memakai ID semula. Seluruh 78 baris [mutasi acuan](../data-uji/mutasi-stok-acuan.csv) cocok menurut transaksi, jenis, bahan, satuan, saldo awal, perubahan dan saldo akhir.

| Bahan | Awal | Terpakai | Koreksi | Akhir acuan | Akhir aplikasi | Selisih |
|---|---:|---:|---:|---:|---:|---:|
| Biji kopi (g) | 1.000 | 450 | 36 | 586 | 586 | 0 |
| Susu (ml) | 4.000 | 3.960 | 480 | 520 | 520 | 0 |
| Sirup (ml) | 1.000 | 300 | 50 | 750 | 750 | 0 |
| Matcha (g) | 300 | 105 | 15 | 210 | 210 | 0 |
| Cup (buah) | 50 | 32 | 3 | 21 | 21 | 0 |
| Croissant (buah) | 20 | 9 | 2 | 13 | 13 | 0 |

Pada halaman `/owner`, pilih tanggal transaksi dalam WITA. Klik nominal per metode untuk melihat transaksi sumber atau nama bahan untuk melihat mutasi. Peringatan muncul untuk susu, matcha dan cup. Saldo matcha tepat pada batas.

Pemeriksaan ini meliputi respons server dan HTML. UAT di tablet, pencetakan fisik, uji konkurensi MySQL, serta pengukuran waktu Wi-Fi masih memerlukan perangkat dan pengguna.
