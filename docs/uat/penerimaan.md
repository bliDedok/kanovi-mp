# Berita acara uji penerimaan KANOVI

**Status awal · Belum dilaksanakan.** Rencana 23 Desember 2026, 08.00–13.00 WITA. Penanggung jawab Dedy. Salin ke penyimpanan internal sebelum mengisi. Di GitHub cukup catat ringkasan tanpa identitas pengguna, tanda tangan atau data pelanggan.

## Sebelum pengujian

- [ ] Catat SHA dari `git rev-parse HEAD`, versi PHP, Laravel, MySQL, data awal #24 dan bukti pemulihan #38.
- [ ] Catat tablet Restart dan Pusat, OS, peramban, laptop server, sambungan Wi-Fi serta model printer dan layanan cetak.
- [ ] Pastikan akun kasir, barista dan pemilik memakai sesi berbeda. Mulai dari salinan data uji bersih. Simpan cadangan.
- [ ] Cocokkan enam menu, resep, satuan dan saldo awal dengan [acuan](rekonsiliasi-m05.md). Periksa kesepakatan pemilik untuk peringatan saat saldo sama dengan batas minimum.

## Lembar pengamatan

Gunakan [lembar CSV](pengamatan-uat.csv) dan [katalog skenario](../katalog-skenario-penerimaan.md). Kode acuan berfungsi sebagai label. Isikan ID aplikasi sebenarnya pada kolom tersendiri. Kolom hasil, waktu dan keputusan masih kosong. Uji antrean dan cetak memakai transaksi yang sudah dibuat.

1. Kasir menjalankan sepuluh tunai dan sepuluh QRIS. Untuk Q09 biarkan menunggu, untuk Q02 ulangi konfirmasi. Batalkan T10 dan Q10 setelah lunas. Catat bukti yang terlihat pada layar.
2. Barista memeriksa ORD-01 sampai ORD-08 dari diterima hingga siap. ORD-09 dan ORD-10 yang batal tidak boleh dapat diproses. Ulangi pengiriman ORD-03 setelah gangguan dan periksa satu tiket. Jika perlu sepuluh alur sampai siap, gunakan juga ORD-T06 dan ORD-Q04.
3. Kasir menjalankan lima cetak fisik. Cocokkan ID, waktu, rincian, jumlah, harga, total, metode dan keterbacaan. Putuskan sambungan pada PRT-05, periksa struk digital dan cetak ulang ID yang sama setelah tersambung.
4. Pemilik menelusuri transaksi lunas, tertunda, batal dan seluruh saldo melalui laporan WITA. Bandingkan dengan [hasil pengujian otomatis](rekonsiliasi-m05.md) dan [contoh tampilan laporan](contoh-dasbor.html). Buka HTML dari clone untuk memuat CSS setempat.
5. Catat selang waktu dari sentuhan hingga hasil terlihat untuk setiap tindakan, termasuk pengiriman pesanan dan perubahan status pada perangkat tujuan. Simpan waktu terlama per baris dan maksimum keseluruhan. Tandai gagal jika ada hasil melebihi 3 detik. Catat aksi yang ditolak menurut [matriks akses](akses-m03.md).

| Kontrol | Acuan | Aktual | Selisih | Bukti |
|---|---|---|---|---|
| Tunai lunas | 9 · Rp452.000 | | | |
| QRIS lunas | 8 · Rp417.000 | | | |
| Menunggu dan batal | 1 · Rp56.000 dan 2 · Rp124.000 | | | |
| Penerimaan bersih | 17 · Rp869.000 | | | |
| Mutasi dan saldo | 78 baris, enam saldo cocok | | | |
| Respons maksimum | ≤ 3 detik | | | |

## Keputusan pengguna

| Peran | Temuan dan dampak | Keputusan | PIC dan tenggat | Versi serta hasil uji ulang |
|---|---|---|---|---|
| Kasir | | | | |
| Barista | | | | |
| Pemilik | | | | |

Pilihan keputusan pengguna meliputi diterima, diterima dengan catatan, atau ditunda. Bila transaksi, keamanan atau konsistensi data terhambat, tunda rilis, perbaiki dan uji ulang. Simpan waktu, ringkasan, bukti, dan pengesahan pengguna di ruang internal. Tidak ada keputusan yang ditetapkan oleh tes otomatis.
