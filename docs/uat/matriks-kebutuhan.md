# Tinjauan kebutuhan dan estimasi

M01 · 18 Desember 2026 · [Issue 31](https://github.com/bliDedok/kanovi-mp/issues/31)

## Keputusan teknis dan batas demo

Satu aplikasi Laravel 12 memakai MySQL, Blade dan Bootstrap 5 lokal. Kasir Restart dan barista Pusat memakai dua tablet melalui Wi-Fi yang sama. Laptop menyajikan aplikasi dan dasbor pemilik. Kasir mengonfirmasi QRIS secara manual. Internet boleh terputus selama jaringan lokal dan server tetap aktif.

Cakupan mengikuti [jadwal proyek](../../README.md#jadwal-proyek), [kontrak modul](../arsitektur-dan-kontrak-modul.md) dan [katalog pengujian](../katalog-skenario-penerimaan.md). Nomor ACC di bawah adalah ID kasus dalam katalog. Pemetaan ini menunjukkan apa yang harus diuji. Hasil pelaksanaan dicatat terpisah.

| Peran dan kebutuhan | WBS dan issue | Kasus penerimaan | Hasil yang harus terlihat |
| --- | --- | --- | --- |
| Kasir memilih menu dan mengubah jumlah | 4.2.1 #11, 4.2.2 #12 | ACC-PAY-01, ACC-PERF-01 | Subtotal dihitung ulang dari harga menu. Item habis dan jumlah nol ditolak. |
| Kasir menerima tunai dan memeriksa QRIS | 4.2.3 #13, M05 #35 | ACC-PAY-01 s.d. 05 | 20 catatan, termasuk satu QRIS menunggu dan dua pembatalan. Konfirmasi ulang aman. |
| Barista menerima pesanan dari Restart dan memperbarui status | 4.3.1 #14, 4.3.2 #16, M04 #34 | ACC-QUE-01 s.d. 04 | 10 ID pesanan, delapan siap, dua batal. Pengiriman ulang ORD-03 tidak menggandakan antrean. |
| Kasir menerbitkan dan mencetak ulang struk | 4.3.3 #18, M06 #36 | ACC-PRT-01 s.d. 03 | Lima percobaan termasuk koneksi putus dan cetak ulang. Tidak ada tambahan transaksi. |
| Pemilik memeriksa saldo dan koreksi | 4.4.1 #15, 4.4.2 #17, M07 #37 | ACC-STK-01 s.d. 04 | Enam saldo akhir sesuai acuan. Peringatan aktif pada atau di bawah batas. |
| Pemilik menelusuri penjualan | 4.4.3 #19, M05 #35 | ACC-PAY-06, ACC-STK-01 | Hanya 17 pembayaran lunas senilai Rp869.000. Riwayat memuat ID dan mutasi terkait. |
| Semua peran mengakses fitur sesuai wewenang | 4.1.1 #10, M03 #33 | ACC-SEC-01 | Akses lintas peran ditolak dan dicatat. |
| Tim menjaga ketersediaan saat demo | 3.1.1 #7, 3.1.2 #9, M02 #32, M08 #38 | ACC-PERF-01, laporan pemulihan | Ulangi lima pengukuran, maksimum 3 detik per interaksi. Pulihkan ke basis data uji terpisah. |

## Kapasitas dan prioritas

Jumlah 32 jam Dedy, 44 Paul, 44 Theo dan 52 Troy tetap 172 jam selama sembilan hari. Pada 21 Desember seluruh kapasitas 32 jam sudah teralokasi. Periksa #13 → #35 dan #15 → #17 sebelum #19. Laporan dan uji sinkronisasi, printer serta stok harus siap untuk #21 dan #22. Validasi #24 dan regresi #38 mendahului UAT #23.

1. Jika waktu menyempit, dahulukan login, alur menu hingga pembayaran, antrean, struk, mutasi, rekonsiliasi dan pemulihan. Tunda perubahan kosmetik dan ekspor tambahan. Persyaratan penerimaan tetap berlaku.
2. QRIS otomatis, operasi luring penuh, hosting Hostinger dan pemakaian produksi lintas lokasi berada di luar rilis ini. Usulan baru memerlukan estimasi dan persetujuan terpisah.
3. Belum ada revisi durasi. Jika prasyarat gagal, catat selisih jam, alasan, penanggung jawab dan dampak pada serah terima 24 Desember di #2. Pertahankan waktu uji ulang sebelum rilis.

## Hal yang masih perlu dikonfirmasi

| Pemeriksaan | Penanggung jawab | Bukti sebelum pelaksanaan |
| --- | --- | --- |
| Akses dua tablet melalui Wi-Fi saat internet dimatikan | Troy dan Theo | Model, peramban, hasil akses dan waktu respons pada jaringan demo |
| Printer Bluetooth, kertas dan pencetakan ulang | Theo | Model dan hasil uji fisik, termasuk sesudah koneksi dipulihkan |
| Ketersediaan kasir, barista dan pemilik pada 23 Desember pukul 08.00–13.00 WITA | Dedy | Konfirmasi partisipasi setiap peran secara internal |
| Ketersediaan anggota dan prioritas saat jadwal berubah | Dedy dan tim | Tanggapan pada #2 dan #31 |
| Bukti pemulihan, panduan dan paket serah terima | Troy, Theo dan Dedy | Lengkapi #28, #25 dan #30. Katalog ACC belum menguji instalasi bersih atau penerimaan paket. |

Belum ada keputusan pengguna atau persetujuan perubahan estimasi yang dicatat dalam tinjauan ini.
