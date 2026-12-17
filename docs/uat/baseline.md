# Baseline dan kendali jadwal UAS

WBS 1.1.2 · [Issue 2](https://github.com/bliDedok/kanovi-mp/issues/2) · Diperiksa 18 Desember 2026

## Dasar perbandingan

[Daftar 38 aktivitas](baseline-uas.csv) berasal dari Tabel 2.4 dan Lampiran A proposal KANOVI UAS. Kolom mulai dan selesai mengikuti kalender ProjectLibre, Desember 2026, WITA. ID pada CSV sama dengan nomor [issue](https://github.com/bliDedok/kanovi-mp/issues) dan nomor pada [jadwal tim](../../README.md#jadwal-proyek). Nama aktivitas mengikuti proposal.

| Ukuran | Hasil pemeriksaan |
| --- | --- |
| Paket dan mitigasi | 30 paket kerja dan M01–M08. Setiap ID dan kode muncul satu kali. |
| Waktu | 14–24 Desember, 9 hari kerja. Pukul 08.00–12.00 dan 13.00–17.00. Batas pukul 13.00 pada akhir sesi pagi sudah memperhitungkan istirahat. |
| Durasi dan pendahulu | Seluruh kode, PIC rencana, jam, waktu mulai, selesai dan pendahulu di README cocok dengan acuan. Tidak ada jadwal bentrok per anggota. |
| Istilah | M02 memakai istilah cadangan, M04 pengiriman ulang tanpa duplikasi dan M08 pemulihan versi di GitHub. Makna kerja dan durasinya tetap. |
| Perubahan | Belum ada perubahan estimasi yang diterapkan. Tanggal penutupan issue dan nama pembuat PR dicatat terpisah dari jadwal rencana. |

## Kapasitas dan konfirmasi

| PIC | 14 | 15 | 16 | 17 | 18 | 21 | 22 | 23 | 24 | Jam | Konfirmasi pribadi |
| --- | --: | --: | --: | --: | --: | --: | --: | --: | --: | --: | --- |
| Dedy | 8 | 4 | 0 | 0 | 4 | 8 | 0 | 4 | 4 | 32 | Menunggu |
| Paul | 4 | 4 | 4 | 8 | 8 | 8 | 8 | 0 | 0 | 44 | Menunggu |
| Theo | 0 | 4 | 8 | 8 | 8 | 8 | 0 | 4 | 4 | 44 | Menunggu |
| Troy | 0 | 4 | 8 | 8 | 8 | 8 | 8 | 4 | 4 | 52 | Menunggu |
| Tim | 12 | 16 | 20 | 24 | 28 | 32 | 16 | 12 | 12 | **172** | Rencana |

Setiap anggota dapat mengonfirmasi beban dan ketersediaan melalui #2 dengan mencantumkan PIC, tanggal, jam yang disetujui, benturan, dan usulan penyesuaian. Dedy mencatat keputusan dalam tabel berikut setelah tim menjawab.

## Kendali perubahan

Jalankan `python3 scripts/cek-baseline.py` dari akar repositori. Untuk setiap penyimpangan, simpan acuan semula, buat satu cabang untuk issue terkait, dan ajukan PR ke `main`. Cantumkan perubahan beserta cara mengujinya.

| Tanggal | Aktivitas | Alasan dan tindakan | Dampak terhadap 24 Desember | Persetujuan |
| --- | --- | --- | --- | --- |
| 18 Des | M01, M05, 4.4.3 | Tinjauan M01 masih memerlukan konfirmasi. Siapkan pengujian data contoh sambil menunggu #13 dan #17. | Target tetap. Periksa lagi hasil integrasi sebelum #21 dan #22. | Belum ada revisi baseline |

Lampiran A memberi kelonggaran dua jam hanya untuk #28. Jika pembayaran tertunda, periksa kembali #35 → #19 → #21/#22 → #24/#38 → #23. Pertahankan UAT, pelatihan, uji dua jam, dan serah terima pukul 15.00–17.00. Bila target tidak tercapai, laporkan selisih tanggal dan keputusan tim.
