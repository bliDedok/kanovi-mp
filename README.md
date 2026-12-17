# KANOVI · Sistem POS dan Manajemen Stok Cafe Kanovi Berbasis Web

**Manajemen Proyek Teknologi Informasi**  
Program Studi Teknologi Informasi, Universitas Pendidikan Nasional  
UAS · 14–24 Desember 2026

Kasir di Restart mencatat pesanan dan menerima pembayaran tunai atau QRIS manual. Barista di Pusat memproses tiket yang sudah lunas. Pemilik memeriksa penjualan, pembatalan, mutasi dan batas minimum bahan.

**[Mulai demo lokal](docs/operasi-lokal.md)** · [Rekonsiliasi 20 transaksi](docs/uat/rekonsiliasi-m05.md) · [Uji izin peran](docs/uat/akses-m03.md)

Pada Mac yang sudah disiapkan, buka `scripts/Kanovi.command`. Skrip memeriksa data lalu membuka layanan di laptop. Untuk tablet, ikuti panduan LAN.

Repositori ini dibuat pada 14 Desember 2026 untuk UAS Manajemen Proyek TI. Lihat [akses anggota](docs/uat/akses-repositori.md) serta [status tugas di GitHub](https://github.com/bliDedok/kanovi-mp/issues) untuk mengikuti perkembangan tim.

## Pembagian kerja

| Anggota | Tanggung jawab | Jam rencana |
|---|---|---:|
| I Made Dedy Wanditya | Manajer proyek, repositori Git, koordinasi, rekonsiliasi dan laporan | 32 |
| Paul Yang | Basis data, persediaan, pengujian unit dan integrasi | 44 |
| I Nyoman Theo Ardiles Rada | Antarmuka tablet, antrean, struk dan pengujian perangkat | 44 |
| Gede Troy Wiswama Bhareswara | Layanan aplikasi, infrastruktur, sinkronisasi dan pengujian kualitas | 52 |
| **Total** | **9 hari kerja** | **172** |

## Lingkup versi UAS

- **Kasir** memilih menu, mengubah jumlah item, memeriksa total, mencatat pembayaran tunai atau mengonfirmasi QRIS secara manual, lalu menerbitkan struk.
- **Barista** menerima pesanan dari Restart di antrean Pusat dan memperbarui status sampai pesanan siap diambil. Pengiriman ulang dengan ID yang sama harus menghasilkan satu pesanan.
- **Pemilik** memeriksa penjualan, pemakaian bahan, dan peringatan stok. Setiap transaksi terkonfirmasi mengurangi bahan satu kali sesuai resep. Pembatalan menghasilkan mutasi koreksi.

Tim juga merencanakan pembatasan akses per peran, pencatatan aktivitas, pencadangan, dan pemulihan data. Integrasi QRIS otomatis serta layanan luring penuh berada di luar lingkup UAS.

## Jadwal proyek

| Desember 2026 | Target |
|---|---|
| 14 | Repositori Git, pembagian tugas, dan skenario penerimaan |
| 15–18 | Tinjauan kebutuhan, desain, basis data, dan pengembangan modul utama |
| 21 | Pengujian sinkronisasi, printer, dan stok serta rekonsiliasi laporan |
| 22 | Integrasi, kualitas sistem, validasi data, dan uji regresi |
| 23 | Uji penerimaan pengguna, panduan, dan rilis demonstrasi |
| 24 | Pelatihan, uji coba pukul 13.00–15.00, dan serah terima pukul 15.00–17.00 |

<details>
<summary><strong>Lihat 38 aktivitas, penanggung jawab, dan ketergantungan</strong></summary>

Nomor ID mengikuti Tabel 2.4 pada proposal dan urutan baris di ProjectLibre. ID 1–30 adalah paket kerja utama. ID 31–38 merupakan kegiatan mitigasi yang berlangsung di sela pekerjaan utama. Pendahulu adalah ID kegiatan yang harus selesai sebelum tugas tersebut dimulai.

Jam kerja berlangsung pukul 08.00–12.00 dan 13.00–17.00. Tanggal 19 dan 20 Desember merupakan akhir pekan. Durasi pada kolom jam memperhitungkan jeda siang dan akhir pekan.

| ID | Kode | Aktivitas | PIC | Mulai | Selesai | Jam | Pendahulu |
|---:|---|---|---|---|---|---:|---|
| 1 | 1.1.1 | Pembuatan repositori Git | Dedy | 14/12 08.00 | 14/12 13.00 | 4 | — |
| 2 | 1.1.2 | Baseline WBS dan kendali | Dedy | 14/12 13.00 | 14/12 17.00 | 4 | 1 |
| 3 | 1.2.1 | Katalog skenario penerimaan | Paul | 14/12 13.00 | 14/12 17.00 | 4 | 1 |
| 4 | 2.1.1 | Arsitektur dan kontrak modul | Troy | 15/12 13.00 | 15/12 17.00 | 4 | 31 |
| 5 | 2.2.1 | Prototipe tablet dan owner | Theo | 15/12 13.00 | 15/12 17.00 | 4 | 31 |
| 6 | 2.1.2 | Model data dan konsistensi | Paul | 15/12 13.00 | 15/12 17.00 | 4 | 31 |
| 7 | 3.1.1 | Lingkungan aplikasi lokal | Troy | 16/12 08.00 | 16/12 13.00 | 4 | 4 |
| 8 | 3.2.1 | Skema dan skrip migrasi | Paul | 16/12 08.00 | 16/12 13.00 | 4 | 4, 6 |
| 9 | 3.1.2 | Konfigurasi pemulihan | Troy | 16/12 13.00 | 16/12 17.00 | 4 | 7, 8 |
| 10 | 4.1.1 | Akses pengguna dan audit | Troy | 17/12 08.00 | 17/12 13.00 | 4 | 9 |
| 11 | 4.2.1 | Katalog menu operasional | Theo | 16/12 08.00 | 16/12 13.00 | 4 | 4, 5 |
| 12 | 4.2.2 | Pesanan dan total | Theo | 16/12 13.00 | 17/12 13.00 | 8 | 11 |
| 13 | 4.2.3 | Pembayaran dan riwayat | Troy | 18/12 08.00 | 18/12 13.00 | 4 | 12, 33 |
| 14 | 4.3.1 | Antrean dan status pesanan | Theo | 17/12 13.00 | 18/12 13.00 | 8 | 12 |
| 15 | 4.4.1 | Persediaan dan mutasi stok | Paul | 17/12 13.00 | 18/12 13.00 | 8 | 32 |
| 16 | 4.3.2 | Sinkronisasi dan notifikasi | Troy | 18/12 13.00 | 21/12 13.00 | 8 | 13, 14 |
| 17 | 4.4.2 | Peringatan persediaan | Paul | 18/12 13.00 | 18/12 17.00 | 4 | 15 |
| 18 | 4.3.3 | Struk dan printer Bluetooth | Theo | 18/12 13.00 | 21/12 13.00 | 8 | 13, 14 |
| 19 | 4.4.3 | Laporan dan rekonsiliasi | Dedy | 21/12 08.00 | 21/12 17.00 | 8 | 17, 35 |
| 20 | 5.1.1 | Bukti pengujian unit | Paul | 21/12 08.00 | 21/12 13.00 | 4 | 13, 14, 17 |
| 21 | 5.1.2 | Bukti pengujian integrasi | Paul | 22/12 08.00 | 22/12 13.00 | 4 | 19, 34, 36, 37 |
| 22 | 5.1.3 | Bukti kualitas sistem | Troy | 22/12 08.00 | 22/12 13.00 | 4 | 19, 34, 36, 37 |
| 23 | 5.2.1 | Berita acara UAT | Dedy | 23/12 08.00 | 23/12 13.00 | 4 | 24, 38 |
| 24 | 6.1.1 | Data awal tervalidasi | Paul | 22/12 13.00 | 22/12 17.00 | 4 | 21 |
| 25 | 7.1.2 | Panduan pengguna final | Theo | 23/12 13.00 | 23/12 17.00 | 4 | 23 |
| 26 | 6.1.2 | Rilis versi demonstrasi | Troy | 23/12 13.00 | 23/12 17.00 | 4 | 23 |
| 27 | 6.2.1 | Pelatihan pengguna | Theo | 24/12 08.00 | 24/12 13.00 | 4 | 25, 26 |
| 28 | 7.1.1 | Dokumentasi teknis final | Troy | 24/12 08.00 | 24/12 13.00 | 4 | 26 |
| 29 | 6.2.2 | Uji coba operasional terbatas | Dedy | 24/12 13.00 | 24/12 15.00 | 2 | 27 |
| 30 | 7.1.3 | Serah terima versi UAS | Dedy | 24/12 15.00 | 24/12 17.00 | 2 | 28, 29 |
| 31 | M01 | Tinjauan kebutuhan dan estimasi | Dedy | 15/12 08.00 | 15/12 13.00 | 4 | 2, 3 |
| 32 | M02 | Uji pemulihan cadangan | Paul | 17/12 08.00 | 17/12 13.00 | 4 | 9 |
| 33 | M03 | Uji keamanan dan hak akses | Troy | 17/12 13.00 | 17/12 17.00 | 4 | 10, 32 |
| 34 | M04 | Uji pengiriman ulang tanpa duplikasi | Troy | 21/12 13.00 | 21/12 17.00 | 4 | 16 |
| 35 | M05 | Rekonsiliasi tunai dan QRIS | Dedy | 18/12 13.00 | 18/12 17.00 | 4 | 13 |
| 36 | M06 | Uji gangguan printer | Theo | 21/12 13.00 | 21/12 17.00 | 4 | 18 |
| 37 | M07 | Uji stok serentak | Paul | 21/12 13.00 | 21/12 17.00 | 4 | 16, 20 |
| 38 | M08 | Uji regresi dan pemulihan versi | Troy | 22/12 13.00 | 22/12 17.00 | 4 | 21, 22 |

</details>

## Kriteria penerimaan

| Skenario | Hasil yang diharapkan |
|---|---|
| 10 transaksi tunai dan 10 QRIS | Total pembayaran, mutasi stok, dan rekap penjualan sesuai data acuan. |
| 10 pesanan | Barista dapat memperbarui status seluruh pesanan. Pengiriman ulang tidak menggandakan antrean. |
| 5 percobaan cetak | Struk terbaca, rincian sesuai transaksi, dan cetak ulang tidak menambah penjualan. |
| Respons input | Waktu respons maksimal tiga detik pada perangkat dan jaringan uji yang disepakati. |

Catat versi kode, data contoh, perangkat, hasil aktual, dan temuan untuk setiap pengujian. Uji otomatis membuktikan rekap dan mutasi pada data contoh. Pengukuran tablet, cetak fisik dan persetujuan pengguna masih terbuka.

## Memulai kerja tim

Siapkan Git dan akun GitHub. Setelah menerima undangan kolaborator, salin repositori dan buat branch untuk tugas yang diambil.

```sh
git clone https://github.com/bliDedok/kanovi-mp.git
cd kanovi-mp
git switch -c docs/skenario-penerimaan
```

Gunakan satu branch per tugas. Cantumkan ID aktivitas, ringkasan perubahan, dan cara mengujinya pada pull request ke `main`. Gunakan data contoh. Simpan kredensial, data pelanggan, dan dokumen bertanda tangan di ruang kerja internal tim.

### Menjalankan aplikasi di jaringan lokal

Untuk demo UAS, satu laptop menjalankan aplikasi Laravel dan basis data MySQL. Dua tablet mewakili kasir di Restart dan barista di Pusat. Keduanya mengakses aplikasi lewat alamat jaringan laptop pada Wi-Fi yang sama. Dasbor pemilik juga diakses dari jaringan ini.

**Versi perangkat lunak acuan:**
- PHP `8.2+` (teruji pada `8.2.12`), Composer `2.x`
- Laravel `12.x`, MySQL `8.x` / MariaDB `10.4+`
- Bootstrap `5.3.3` disimpan lokal di `public/vendor/bootstrap/` (tanpa CDN internet)

**Instalasi dari clone bersih:**
```sh
git clone https://github.com/bliDedok/kanovi-mp.git
cd kanovi-mp
composer install
test -e .env || cp .env.example .env
php artisan key:generate
# Khusus DB MySQL baru dan kosong, isi akses di .env dan set APP_DEBUG=false
php artisan migrate --seed
php artisan kanovi:cek
# Demo satu laptop. Lihat panduan untuk dua tablet pada Wi-Fi privat.
php artisan serve --host=127.0.0.1 --port=8000
```

Pastikan berkas `.env` (berisi kredensial lokal) tidak pernah di-commit ke Git dan tetap gunakan `KANOVI_DATA_MODE=testing` untuk memisahkan data uji dari data operasional. Panduan lengkap menghubungkan kedua tablet, aturan firewall port `8000`, serta daftar periksa uji tanpa internet tersedia di [`docs/panduan-lingkungan-lokal.md`](docs/panduan-lingkungan-lokal.md). Jika kedua lokasi perlu terhubung melalui internet setelah UAS, tim dapat mengevaluasi Hostinger berdasarkan versi PHP, dukungan basis data, dan biaya paket. Hosting tidak diperlukan untuk demo.

## Serah terima

[Formulir UAT](docs/uat/penerimaan.md) · [Uji operasional dua jam](docs/uat/operasional-terbatas.md) · [Daftar isi dan pemeriksaan paket](docs/uat/serah-terima.md)

Pada 24 Desember 2026, tim menargetkan penyerahan versi yang telah diuji beserta skema basis data, data contoh, bukti pengujian, panduan pengguna, dan berita acara. Catat ID commit versi yang diuji dengan `git rev-parse HEAD` agar aplikasi dapat dijalankan kembali dari versi yang sama.
