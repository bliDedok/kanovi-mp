# Serah terima KANOVI UAS

**Belum diserahkan.** Jadwal 24 Desember 2026, 15.00–17.00 WITA. Dedy mencocokkan hasil dokumentasi teknis #28 dan uji dua jam #29. Penerimaan paket serta keputusan kelayakan pemakaian harian dicatat terpisah.

## Daftar isi

| Bagian | Lokasi atau bukti | Pemeriksaan penerima |
|---|---|---|
| Kode dan identitas | [Repositori](https://github.com/bliDedok/kanovi-mp), tag hasil #26, SHA lengkap, arsip dan SHA-256 | [ ] Akses, versi, ekstraksi dan checksum |
| Skema dan data contoh | database/migrations, database/seeders, docs/data-uji | [ ] Basis data uji kosong, akun dan saldo awal |
| Instalasi, pengguna, cadangan dan pemulihan | [Panduan lokal](../operasi-lokal.md) dan [pemulihan](../panduan-pencadangan-dan-pemulihan.md) | [ ] Instalasi bersih oleh anggota kedua, masuk tiga peran |
| Hasil otomatis | [Rekonsiliasi](rekonsiliasi-m05.md), [izin peran](akses-m03.md), tests | [ ] Cocokkan versi, jalankan ulang, periksa selisih |
| Penerimaan pengguna | [Lembar UAT](penerimaan.md) dan keputusan aktual internal | [ ] Pengguna mengesahkan keputusan dan hasil perbaikan |
| Pelatihan dan penggunaan terbatas | Bukti pelatihan #27 dan [log operasional](operasional-terbatas.md) | [ ] Dua jam, perangkat, printer, waktu respons dan temuan |
| Kendala terbuka | Nomor issue, dampak, penanggung jawab, jadwal perbaikan | [ ] Disampaikan kepada penerima |

## Menyiapkan dan membuka paket

1. Isi SHA dan tag dari versi yang diuji. Cocokkan `git rev-parse HEAD` dengan `git rev-parse TAG^{commit}`. Gunakan SHA untuk memeriksa kandidat sebelum rilis. Jangan memberi label rilis akhir tanpa keputusan UAT.
2. Dari clone bersih jalankan `python3 scripts/paket-uas.py SHA_ATAU_TAG ../paket-uas`. Skrip mengarsipkan berkas terlacak pada versi tersebut, memeriksa integritas ZIP serta beberapa jenis berkas terlarang, dan menulis checksum. Tinjau daftar isi sebelum distribusi. Dependensi vendor dan .env disiapkan secara lokal.
3. Di direktori paket jalankan `shasum -a 256 -c kanovi-mp-*.sha256`. Ekstrak ke folder baru dan ikuti panduan instalasi. Cocokkan jumlah menu dan bahan, uji pembayaran, antrean, struk dan laporan. Simpan hasil dan bukti versi.
4. Simpan berita acara, tanda tangan, daftar hadir, cadangan serta informasi perangkat pribadi di ruang internal. Berikan akses terbatas kepada penerima yang berwenang. Ringkas status dan nomor kendala di GitHub.

## Berita acara internal

| Isian | Catatan |
|---|---|
| Waktu aktual, penyerah, penerima | |
| Tag, SHA, nama arsip dan SHA-256 | |
| Bukti verifikasi instalasi dan skenario | |
| Keputusan UAT, pelatihan dan uji operasional | |
| Kekurangan, PIC, tenggat dan pengujian ulang | |
| Keputusan penerimaan paket dan tanda tangan | |
| Keputusan terpisah pemilik tentang penggunaan harian | |
