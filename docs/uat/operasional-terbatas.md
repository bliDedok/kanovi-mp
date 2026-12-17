# Uji operasional terbatas · 24 Desember 2026

**Rencana 13.00–15.00 WITA. Belum dilaksanakan.** Dedy mendampingi kasir, barista dan pemilik setelah pelatihan #27. Gunakan versi yang dinyatakan layak pada [UAT](penerimaan.md). Gunakan data contoh. Salin formulir ke penyimpanan internal sebelum diisi.

| Kontrol awal | Isian |
|---|---|
| Tag dan SHA, keputusan UAT, bukti pelatihan | |
| Waktu aktual mulai dan selesai, pengamat | |
| Laptop server, basis data dan cadangan | |
| Tablet Restart dan Pusat, OS, peramban | |
| Jaringan Wi-Fi, printer, hasil cek awal | |
| Saldo awal dan jumlah transaksi sebelum uji | |

## Urutan pengamatan

| Rencana WITA | Tindakan dan pemeriksaan | Hasil aktual dan bukti |
|---|---|---|
| 13.00–13.15 | Catat kondisi awal. Masuk pada sesi terpisah. Periksa menu, persediaan dan antrean. | |
| 13.15–13.45 | Kasir menerima tunai dan QRIS. Amati status menunggu, konfirmasi, kembalian dan ID yang tiba di Pusat. | |
| 13.45–14.15 | Barista menandai diproses dan siap. Kasir memeriksa ID dan menyerahkan struk. Catat waktu respons. | |
| 14.15–14.35 | Dengan data uji, periksa kirim ulang, pembatalan dan cetak ulang. Tinjau koreksi serta jumlah entri. | |
| 14.35–14.50 | Pemilik mencocokkan metode, saldo, peringatan dan sumber mutasi. | |
| 14.50–15.00 | Tinjau hasil bersama pengguna. Catat rekomendasi, batasan dan kebutuhan pengujian kembali. | |

[Catat satu baris per kejadian](log-operasional.csv) dengan ID uji, waktu dan hasil. Jangan menyalin identitas pelanggan atau bukti pembayaran pribadi.

## Rekonsiliasi periode

Gunakan perubahan dari posisi awal sampai akhir sesi apabila hari itu sudah ada transaksi. Gunakan daftar ID uji untuk memisahkan aktivitas di luar sesi. Jika pembayaran dikonfirmasi kemudian dibatalkan, hitung mutasi awal serta koreksinya dan keluarkan pembayarannya dari penerimaan.

| Kontrol | Catatan kasir atau hitung manual | Aplikasi | Selisih dan tindakan |
|---|---|---|---|
| Jumlah ID pesanan unik dan tiket di Pusat | | | |
| Tunai lunas, jumlah dan rupiah | | | |
| QRIS lunas, jumlah dan rupiah | | | |
| Menunggu dan batal, masing-masing | | | |
| Saldo tiap bahan, awal − pemakaian + koreksi ± penyesuaian | | | |
| Jumlah struk, termasuk cetak ulang | | | |

Bila transaksi tercatat ganda, akses keliru, atau saldo berbeda, hentikan alur terkait. Catat waktu, ID, gejala, dampak, langkah pemulihan, PIC, versi perbaikan dan hasil pengujian kembali sebelum melanjutkan.

**Rekomendasi kepada pemilik** · Belum ditentukan. Cantumkan bagian yang layak didemokan, kendala yang tersisa, dan keputusan tindak lanjut. Pisahkan kelayakan penggunaan harian dari penerimaan paket UAS.
