# Katalog Skenario Penerimaan & Data Uji Acuan KANOVI

**Aktivitas:** `[1.2.1]` Katalog skenario penerimaan ([Issue #3](https://github.com/bliDedok/kanovi-mp/issues/3))  
**Penanggung jawab:** Paul Yang  
**Tanggal penyusunan:** 14 Desember 2026  
**Status dokumen:** Baseline pra-implementasi (*hasil aktual, status, dan bukti dibiarkan kosong sampai pengujian dilakukan*)

Dokumen ini menjadi sumber data contoh dan hasil acuan tunggal yang dipakai bersama untuk pengujian unit (`#20`), rekonsiliasi pembayaran (`#35`), dasbor laporan (`#19`), pengujian integrasi (`#21`), pengujian kualitas sistem (`#22`), validasi data awal (`#24`), dan UAT (`#23`). Seluruh data di bawah ini adalah **data contoh publik** tanpa kredensial maupun data pelanggan asli.

Lampiran data terstruktur (CSV) yang identik dengan tabel di dokumen ini:
- [`docs/data-uji/transaksi-acuan.csv`](data-uji/transaksi-acuan.csv)
- [`docs/data-uji/mutasi-stok-acuan.csv`](data-uji/mutasi-stok-acuan.csv)

---

## 1. Profil Perangkat, Lingkungan Uji, dan Target Respons

### 1.1 Profil Perangkat & Jaringan Uji (Diisi / Dikonfirmasi Saat Pengujian)

| Komponen | Peran / Lokasi | Spesifikasi Perangkat & OS | Browser / Versi | Alamat / Koneksi Jaringan | Catatan |
|---|---|---|---|---|---|
| Laptop Server | Host aplikasi web & basis data lokal | *(Diisi saat uji, mis. Laptop Windows/Linux, RAM, CPU)* | — | Wi-Fi lokal (IP LAN tetap, mis. `192.168.x.x`) | Tetap menyala selama uji; aset UI lokal (tanpa CDN internet) |
| Tablet 1 | Kasir (`LOC-RESTART`) | *(Diisi: merek, ukuran layar, OS)* | *(Diisi: Chrome/Safari versi)* | Wi-Fi lokal yang sama | Dipasangkan dengan printer Bluetooth |
| Tablet 2 | Barista (`LOC-PUSAT`) | *(Diisi: merek, ukuran layar, OS)* | *(Diisi: Chrome/Safari versi)* | Wi-Fi lokal yang sama | Menampilkan antrean Pusat secara langsung |
| Perangkat 3 | Pemilik (`owner_kanovi`) | *(Diisi: laptop/tablet, OS)* | *(Diisi: browser versi)* | Wi-Fi lokal yang sama | Mengakses rekap penjualan & peringatan stok |
| Printer Thermal | Cetak struk kasir | *(Diisi: merek/model thermal 58mm/80mm)* | — | Bluetooth terhubung ke Tablet 1 | Digunakan untuk 5 percobaan cetak & simulasi putus koneksi |
| Versi Aplikasi | Snapshot kode uji | Commit ID (`git rev-parse HEAD`): *(diisi saat uji)* | — | Uji dilakukan dalam kondisi Wi-Fi aktif & internet terputus | Wajib sama untuk seluruh rangkaian uji integrasi & UAT |

### 1.2 Target Respons Input Maksimal 3 Detik

- **Target:** Waktu respons untuk setiap interaksi utama (memilih menu, mengubah jumlah, menyimpan/mengonfirmasi pembayaran, memperbarui status antrean, dan memuat rekap) **maksimal 3,0 detik** pada perangkat dan jaringan Wi-Fi lokal yang disepakati.
- **Titik awal pengukuran ($t_0$):** Saat pengguna menekan tombol aksi pada layar tablet/perangkat uji.
- **Titik akhir pengukuran ($t_1$):** Saat hasil perubahan (total baru, konfirmasi transaksi, pembaruan status antrean, atau rekap) terlihat lengkap di layar tanpa indikator pemuatan (*loading*).
- **Rumus:** $\Delta t = t_1 - t_0 \le 3{,}0\text{ detik}$.

---

## 2. Data Contoh Master (Acuan Bersama)

### 2.1 Lokasi & Akun Uji

| ID Lokasi | Nama Lokasi | Peran Utama | Akun Uji | Peran Sistem |
|---|---|---|---|---|
| `LOC-RESTART` | Cafe Kanovi Restart | Titik kasir / pemesanan | `kasir_restart` | `kasir` |
| `LOC-PUSAT` | Cafe Kanovi Pusat | Barista / antrean produksi | `barista_pusat` | `barista` |
| `ALL` | Pusat & Restart | Pengawasan penjualan & stok | `owner_kanovi` | `pemilik` |

### 2.2 Master Bahan Baku, Saldo Awal, dan Ambang Peringatan

> **Aturan ambang peringatan (acuan untuk Issue #17):** Peringatan stok aktif apabila `saldo_akhir <= ambang_minimum` (tepat pada batas maupun di bawah batas memicu peringatan, lalu hilang otomatis bila saldo kembali `> ambang_minimum`).

| ID Bahan | Nama Bahan | Satuan | Saldo Awal | Ambang Minimum |
|---|---|---|---:|---:|
| `BHN-01` | Biji Kopi Espresso | `g` | 1000 | 500 |
| `BHN-02` | Susu Fresh Milk | `ml` | 4000 | 1000 |
| `BHN-03` | Sirup Gula Aren | `ml` | 1000 | 500 |
| `BHN-04` | Bubuk Matcha | `g` | 300 | 210 |
| `BHN-05` | Cup Plastik 16oz | `pcs` | 50 | 25 |
| `BHN-06` | Butter Croissant (Siap Saji) | `pcs` | 20 | 10 |

### 2.3 Master Menu & Resep (Takaran per 1 Porsi)

| ID Menu | Nama Menu | Kategori | Harga Satuan | Resep Bahan per 1 Porsi |
|---|---|---|---:|---|
| `MNU-01` | Americano Iced | Kopi | Rp 20.000 | `BHN-01`: 18 g, `BHN-05`: 1 pcs |
| `MNU-02` | Kopi Susu Gula Aren | Kopi | Rp 25.000 | `BHN-01`: 18 g, `BHN-02`: 150 ml, `BHN-03`: 25 ml, `BHN-05`: 1 pcs |
| `MNU-03` | Caffe Latte Iced | Kopi | Rp 28.000 | `BHN-01`: 18 g, `BHN-02`: 180 ml, `BHN-05`: 1 pcs |
| `MNU-04` | Matcha Latte Iced | Non-Kopi | Rp 30.000 | `BHN-04`: 15 g, `BHN-02`: 180 ml, `BHN-05`: 1 pcs |
| `MNU-05` | Butter Croissant | Makanan | Rp 22.000 | `BHN-06`: 1 pcs |
| `MNU-06` | Espresso Single | Kopi | Rp 15.000 | `BHN-01`: 18 g, `BHN-05`: 1 pcs |

---

## 3. Data Uji Transaksi: 10 Tunai & 10 QRIS Manual

Aturan bisnis yang diuji dalam 20 transaksi acuan ini:
1. Transaksi berstatus **`Terkonfirmasi`** masuk ke total penjualan bersih, memicu antrean Pusat, dan mengurangi stok bahan **tepat satu kali** sesuai resep.
2. Transaksi QRIS berstatus **`Menunggu`** (`TRX-Q09`) **tidak** mengurangi stok, **tidak** masuk antrean Pusat, dan **tidak** dihitung sebagai penjualan berhasil.
3. Transaksi berstatus **`Dibatalkan`** setelah terkonfirmasi (`TRX-T10`, `TRX-Q10`) **tidak** menghapus riwayat awal, melainkan mencatat **mutasi koreksi** pengembalian bahan (dampak neto stok = 0) dan ditampilkan terpisah dari penjualan bersih.
4. Pengiriman ulang dengan ID sama (`TRX-T03` / `ORD-03`), konfirmasi berulang (`TRX-Q02` / `ORD-07`), dan cetak ulang (`TRX-T09`, `TRX-Q03`) bersifat **idempoten** (tidak menggandakan pembayaran, antrean, maupun mutasi stok).

### 3.1 Tabel 20 Transaksi Acuan & Mutasi Bahan

| ID Transaksi | ID Pesanan | Metode | Status Akhir | Rincian Item | Total | Mutasi Bahan Acuan | Catatan Pengujian |
|---|---|---|---|---|---:|---|---|
| `TRX-T01` | `ORD-01` | Tunai | Terkonfirmasi | 1x Americano Iced | Rp 20.000 | BHN-01: -18g, BHN-05: -1pcs | Normal 1 item; antrean ORD-01; cetak PRT-01 |
| `TRX-T02` | `ORD-02` | Tunai | Terkonfirmasi | 2x Kopi Susu Gula Aren | Rp 50.000 | BHN-01: -36g, BHN-02: -300ml, BHN-03: -50ml, BHN-05: -2pcs | Multi-qty (2x); antrean ORD-02 |
| `TRX-T03` | `ORD-03` | Tunai | Terkonfirmasi | 1x Caffe Latte Iced, 1x Butter Croissant | Rp 50.000 | BHN-01: -18g, BHN-02: -180ml, BHN-05: -1pcs, BHN-06: -1pcs | Multi-item; antrean ORD-03; uji kirim ulang ID sama |
| `TRX-T04` | `ORD-04` | Tunai | Terkonfirmasi | 1x Matcha Latte Iced | Rp 30.000 | BHN-02: -180ml, BHN-04: -15g, BHN-05: -1pcs | Non-kopi; antrean ORD-04; cetak PRT-02 |
| `TRX-T05` | `ORD-05` | Tunai | Terkonfirmasi | 1x Kopi Susu Gula Aren, 2x Butter Croissant | Rp 69.000 | BHN-01: -18g, BHN-02: -150ml, BHN-03: -25ml, BHN-05: -1pcs, BHN-06: -2pcs | Ubah qty sebelum bayar; antrean ORD-05 |
| `TRX-T06` | `ORD-T06` | Tunai | Terkonfirmasi | 2x Espresso Single | Rp 30.000 | BHN-01: -36g, BHN-05: -2pcs | Tunai normal 2x Espresso |
| `TRX-T07` | `ORD-T07` | Tunai | Terkonfirmasi | 2x Americano Iced, 1x Kopi Susu Gula Aren | Rp 65.000 | BHN-01: -54g, BHN-02: -150ml, BHN-03: -25ml, BHN-05: -3pcs | Tunai multi-item kopi |
| `TRX-T08` | `ORD-T08` | Tunai | Terkonfirmasi | 2x Matcha Latte Iced, 1x Butter Croissant | Rp 82.000 | BHN-02: -360ml, BHN-04: -30g, BHN-05: -2pcs, BHN-06: -1pcs | Tunai non-kopi + makanan |
| `TRX-T09` | `ORD-T09` | Tunai | Terkonfirmasi | 2x Caffe Latte Iced | Rp 56.000 | BHN-01: -36g, BHN-02: -360ml, BHN-05: -2pcs | Tunai normal; uji cetak ulang PRT-04 |
| `TRX-T10` | `ORD-09` | Tunai | Dibatalkan | 2x Kopi Susu Gula Aren, 1x Butter Croissant | Rp 72.000 | Keluar lalu koreksi (neto 0): BHN-01: -36/+36g, BHN-02: -300/+300ml, BHN-03: -50/+50ml, BHN-05: -2/+2pcs, BHN-06: -1/+1pcs | Dibatalkan setelah terkonfirmasi -> mutasi koreksi penuh; ORD-09 batal |
| `TRX-Q01` | `ORD-06` | QRIS Manual | Terkonfirmasi | 1x Kopi Susu Gula Aren | Rp 25.000 | BHN-01: -18g, BHN-02: -150ml, BHN-03: -25ml, BHN-05: -1pcs | QRIS menunggu -> konfirmasi manual; antrean ORD-06; cetak PRT-03 |
| `TRX-Q02` | `ORD-07` | QRIS Manual | Terkonfirmasi | 1x Caffe Latte Iced, 1x Matcha Latte Iced | Rp 58.000 | BHN-01: -18g, BHN-02: -360ml, BHN-04: -15g, BHN-05: -2pcs | Uji konfirmasi berulang (idempoten); antrean ORD-07 |
| `TRX-Q03` | `ORD-08` | QRIS Manual | Terkonfirmasi | 1x Americano Iced, 2x Butter Croissant | Rp 64.000 | BHN-01: -18g, BHN-05: -1pcs, BHN-06: -2pcs | Simulasi gangguan printer + cetak ulang PRT-05; antrean ORD-08 |
| `TRX-Q04` | `ORD-Q04` | QRIS Manual | Terkonfirmasi | 2x Kopi Susu Gula Aren | Rp 50.000 | BHN-01: -36g, BHN-02: -300ml, BHN-03: -50ml, BHN-05: -2pcs | QRIS normal 2x Kopi Susu Gula Aren |
| `TRX-Q05` | `ORD-Q05` | QRIS Manual | Terkonfirmasi | 1x Espresso Single, 1x Butter Croissant | Rp 37.000 | BHN-01: -18g, BHN-05: -1pcs, BHN-06: -1pcs | QRIS normal kopi + makanan |
| `TRX-Q06` | `ORD-Q06` | QRIS Manual | Terkonfirmasi | 2x Matcha Latte Iced | Rp 60.000 | BHN-02: -360ml, BHN-04: -30g, BHN-05: -2pcs | QRIS normal 2x Matcha Latte |
| `TRX-Q07` | `ORD-Q07` | QRIS Manual | Terkonfirmasi | 2x Kopi Susu Gula Aren, 1x Caffe Latte Iced | Rp 78.000 | BHN-01: -54g, BHN-02: -480ml, BHN-03: -50ml, BHN-05: -3pcs | Uji stok serentak pasangan 1 (bersama TRX-Q08) |
| `TRX-Q08` | `ORD-Q08` | QRIS Manual | Terkonfirmasi | 1x Kopi Susu Gula Aren, 1x Americano Iced | Rp 45.000 | BHN-01: -36g, BHN-02: -150ml, BHN-03: -25ml, BHN-05: -2pcs | Uji stok serentak pasangan 2 (bersama TRX-Q07) |
| `TRX-Q09` | `ORD-Q09` | QRIS Manual | Menunggu | 2x Caffe Latte Iced | Rp 56.000 | Tidak ada mutasi (0) | Belum dikonfirmasi -> tanpa mutasi stok, tanpa antrean, tidak masuk penjualan |
| `TRX-Q10` | `ORD-10` | QRIS Manual | Dibatalkan | 1x Matcha Latte Iced, 1x Butter Croissant | Rp 52.000 | Keluar lalu koreksi (neto 0): BHN-02: -180/+180ml, BHN-04: -15/+15g, BHN-05: -1/+1pcs, BHN-06: -1/+1pcs | Dibatalkan setelah terkonfirmasi -> mutasi koreksi penuh; ORD-10 batal |

### 3.2 Rekap Penjualan yang Diharapkan (Acuan Rekonsiliasi `#35` & Laporan `#19`)

| Metode Pembayaran | Jumlah Total Data | Terkonfirmasi (Jml) | Total Penjualan Bersih | Menunggu (Jml / Nilai) | Dibatalkan (Jml / Nilai) |
|---|---:|---:|---:|---:|---:|
| Tunai | 10 | 9 | **Rp 452.000** | 0 / Rp 0 | 1 / Rp 72.000 |
| QRIS Manual | 10 | 8 | **Rp 417.000** | 1 / Rp 56.000 | 1 / Rp 52.000 |
| **Total Keseluruhan** | **20** | **17** | **Rp 869.000** | **1 / Rp 56.000** | **2 / Rp 124.000** |

### 3.3 Rekap Mutasi & Saldo Akhir Bahan yang Diharapkan (Acuan `#15`, `#17`, `#19`, `#21`)

| ID Bahan | Nama Bahan | Satuan | Saldo Awal | Total Pemakaian (Bruto) | Total Koreksi Batal | Pemakaian Neto | Saldo Akhir Acuan | Ambang Minimum | Status Peringatan Acuan |
|---|---|---|---:|---:|---:|---:|---:|---:|---|
| `BHN-01` | Biji Kopi Espresso | g | 1000 | -450 | +36 | -414 | **586** | 500 | Aman (`saldo > ambang`) |
| `BHN-02` | Susu Fresh Milk | ml | 4000 | -3960 | +480 | -3480 | **520** | 1000 | Peringatan Aktif (`saldo < ambang`) |
| `BHN-03` | Sirup Gula Aren | ml | 1000 | -300 | +50 | -250 | **750** | 500 | Aman (`saldo > ambang`) |
| `BHN-04` | Bubuk Matcha | g | 300 | -105 | +15 | -90 | **210** | 210 | Peringatan Aktif (`saldo == ambang`) |
| `BHN-05` | Cup Plastik 16oz | pcs | 50 | -32 | +3 | -29 | **21** | 25 | Peringatan Aktif (`saldo < ambang`) |
| `BHN-06` | Butter Croissant (Siap Saji) | pcs | 20 | -9 | +2 | -7 | **13** | 10 | Aman (`saldo > ambang`) |

> **Catatan uji ambang batas (`#17`):** Katalog ini sengaja menghasilkan 3 kondisi berbeda pada saldo akhir agar seluruh cabang logika peringatan teruji:
> - **Di atas ambang (Aman):** `BHN-01` (586 > 500), `BHN-03` (750 > 500), `BHN-06` (13 > 10)
> - **Tepat pada ambang (Peringatan Aktif):** `BHN-04` (210 == 210)
> - **Di bawah ambang (Peringatan Aktif):** `BHN-02` (520 < 1000), `BHN-05` (21 < 25)

---

## 4. Rencana 10 Pesanan Alur Restart–Pusat & 5 Percobaan Cetak

### 4.1 Daftar 10 Pesanan Alur Restart–Pusat (`ORD-01` s.d. `ORD-10`)

| ID Pesanan | ID Transaksi | Metode | Alur Status yang Diuji | Skenario Khusus |
|---|---|---|---|---|
| `ORD-01` | `TRX-T01` | Tunai | `Diterima` → `Diproses` → `Siap Diambil` | Alur standar 1 item |
| `ORD-02` | `TRX-T02` | Tunai | `Diterima` → `Diproses` → `Siap Diambil` | Multi-qty (2x) tampil akurat di Pusat |
| `ORD-03` | `TRX-T03` | Tunai | `Diterima` → `Diproses` → `Siap Diambil` | **Pengiriman ulang** dengan ID `ORD-03` saat jaringan tersendat (tetap 1 entri di Pusat) |
| `ORD-04` | `TRX-T04` | Tunai | `Diterima` → `Diproses` → `Siap Diambil` | Urutan antrean terjaga setelah muat ulang halaman Pusat |
| `ORD-05` | `TRX-T05` | Tunai | `Diterima` → `Diproses` → `Siap Diambil` | Perubahan jumlah item sebelum konfirmasi tersinkron benar |
| `ORD-06` | `TRX-Q01` | QRIS Manual | *(Belum masuk saat Menunggu)* → `Diterima` → `Diproses` → `Siap Diambil` | Masuk antrean tepat setelah konfirmasi manual kasir |
| `ORD-07` | `TRX-Q02` | QRIS Manual | `Diterima` → `Diproses` → `Siap Diambil` | **Konfirmasi berulang** tidak membuat pesanan ganda di Pusat |
| `ORD-08` | `TRX-Q03` | QRIS Manual | `Diterima` → `Diproses` → `Siap Diambil` | Pembaruan status dari Pusat tampil kembali di layar kasir Restart |
| `ORD-09` | `TRX-T10` | Tunai | `Diterima` → **`Dibatalkan`** | **Pembatalan** dari kasir: pesanan bertanda batal dan tidak diproses barista |
| `ORD-10` | `TRX-Q10` | QRIS Manual | `Diterima` → **`Dibatalkan`** | **Pembatalan** QRIS terkonfirmasi: pesanan batal di Pusat & stok dikoreksi |

### 4.2 Daftar 5 Percobaan Cetak Struk (`PRT-01` s.d. `PRT-05`)

| ID Cetak | ID Transaksi | Jenis Percobaan | Kondisi Printer Bluetooth | Hasil Acuan |
|---|---|---|---|---|
| `PRT-01` | `TRX-T01` | Cetak normal (Tunai, 1 item) | Terhubung normal | Struk tercetak terbaca; memuat ID transaksi, waktu, item, qty, harga, total Rp 20.000, metode Tunai. |
| `PRT-02` | `TRX-T04` | Cetak normal (Tunai, Non-kopi) | Terhubung normal | Struk tercetak terbaca; rincian sesuai `TRX-T04` (Rp 30.000) dan cocok dengan struk digital. |
| `PRT-03` | `TRX-Q01` | Cetak normal (QRIS Manual) | Terhubung normal | Struk tercetak setelah konfirmasi manual; metode tertulis QRIS Manual, total Rp 25.000. |
| `PRT-04` | `TRX-T09` | **Cetak ulang** dari riwayat | Terhubung normal | Struk `TRX-T09` (Rp 56.000) tercetak ulang dengan ID sama; total penjualan & mutasi stok tidak bertambah. |
| `PRT-05` | `TRX-Q03` | **Gangguan printer + cetak ulang** | Diputus saat cetak → disambung ulang | Muncul notifikasi kegagalan cetak yang jelas; struk digital tetap dapat dibuka; setelah disambung ulang, cetak ulang berhasil tanpa transaksi/mutasi ganda. |

---

## 5. Matriks Skenario Penerimaan

> **Petunjuk pengisian saat pengujian:** Jangan ubah kolom `Hasil Acuan` kecuali melalui persetujuan perubahan baseline. Biarkan kolom `Hasil Aktual`, `Status` (`Lulus` / `Gagal`), dan `Bukti` (tautan tangkapan layar/log/ID commit) **kosong** hingga pengujian benar-benar dijalankan.

### 5.1 Skenario Pembayaran, Transaksi, dan Rekonsiliasi (Kasir & Pemilik)

| ID Kasus | Prasyarat | Langkah | Hasil Acuan | Hasil Aktual | Status | Bukti |
|---|---|---|---|---|---|---|
| `ACC-PAY-01` | Login `kasir_restart` di Tablet 1; data master & saldo awal aktif | Jalankan 9 transaksi tunai terkonfirmasi (`TRX-T01` s.d. `TRX-T09`) sesuai tabel Bagian 3.1, termasuk ubah jumlah item pada `TRX-T05`. | Seluruh 9 transaksi tersimpan dengan status `Terkonfirmasi`; total per transaksi cocok dengan tabel acuan; subtotal penerimaan tunai = **Rp 452.000**. | | | |
| `ACC-PAY-02` | Login `kasir_restart`; lanjut dari data uji yang sama | Buat `TRX-Q01` dan `TRX-Q04` s.d. `TRX-Q08` dengan metode QRIS Manual. Periksa status awal `Menunggu`, lalu tekan konfirmasi manual satu per satu. | Sebelum dikonfirmasi status tetap `Menunggu`; setelah dikonfirmasi status menjadi `Terkonfirmasi` dengan waktu & ID kasir tercatat. | | | |
| `ACC-PAY-03` | `TRX-Q02` (`ORD-07`) dibuat dengan metode QRIS Manual | Lakukan konfirmasi manual pada `TRX-Q02`, lalu picu permintaan konfirmasi kedua untuk ID yang sama (klik ganda / kirim ulang permintaan). | Sistem hanya mencatat **1 pembayaran** (Rp 58.000), **1 antrean** (`ORD-07`), dan **1 set mutasi bahan** (idempoten). | | | |
| `ACC-PAY-04` | Login `kasir_restart` | Buat `TRX-Q09` (2x Caffe Latte, Rp 56.000) dengan metode QRIS Manual dan **biarkan** pada status `Menunggu`. | `TRX-Q09` tercatat sebagai `Menunggu`, **tidak** masuk antrean Pusat, **tidak** mengurangi stok, dan **tidak** menambah total penjualan bersih. | | | |
| `ACC-PAY-05` | `TRX-T10` (Rp 72.000) dan `TRX-Q10` (Rp 52.000) sudah berstatus `Terkonfirmasi` | Lakukan pembatalan pada `TRX-T10` dan `TRX-Q10` melalui alur pembatalan resmi kasir dengan alasan tercatat. | Status berubah menjadi `Dibatalkan`; riwayat awal tetap tersimpan; tercatat mutasi koreksi penuh (dampak stok neto = 0); keduanya tidak dihitung pada penjualan bersih. | | | |
| `ACC-PAY-06` | Seluruh 20 transaksi (`TRX-T01`..`TRX-T10`, `TRX-Q01`..`TRX-Q10`) selesai dijalankan; login `owner_kanovi` | Buka dasbor laporan pemilik dan cocokkan rekap penjualan per metode serta pembatalan. | Tunai: 9 transaksi = **Rp 452.000** (1 batal Rp 72.000); QRIS Manual: 8 transaksi = **Rp 417.000** (1 menunggu Rp 56.000, 1 batal Rp 52.000); Total bersih: **17 transaksi = Rp 869.000**, selisih Rp 0. | | | |

### 5.2 Skenario Antrean & Sinkronisasi Restart–Pusat (10 Pesanan)

| ID Kasus | Prasyarat | Langkah | Hasil Acuan | Hasil Aktual | Status | Bukti |
|---|---|---|---|---|---|---|
| `ACC-QUE-01` | Tablet 1 (`kasir_restart`) & Tablet 2 (`barista_pusat`) aktif di Wi-Fi lokal | Kirim pesanan terkonfirmasi `ORD-01`, `ORD-02`, `ORD-04`, `ORD-05`, `ORD-06`, dan `ORD-08` dari Restart. Pantau antrean di Pusat. | Seluruh pesanan muncul di antrean Pusat sesuai urutan waktu masuk dengan ID, lokasi asal (`LOC-RESTART`), rincian item, dan jumlah identik dengan data kasir. | | | |
| `ACC-QUE-02` | `ORD-01` s.d. `ORD-08` tampil di antrean Pusat | Pada Tablet 2, ubah status tiap pesanan dari `Diterima` → `Diproses` → `Siap Diambil`. Muat ulang halaman Tablet 2 dan periksa layar Tablet 1. | Perubahan status tersimpan pada ID pesanan yang sama, tetap konsisten setelah muat ulang halaman Pusat, dan status `Siap Diambil` terlihat pada layar kasir Restart. | | | |
| `ACC-QUE-03` | `ORD-03` (`TRX-T03`) dibuat dari Restart | Simulasikan keterlambatan/gangguan jaringan saat mengirim `ORD-03`, lalu lakukan **pengiriman ulang** dengan ID `ORD-03` dan isi yang sama. | Antrean Pusat hanya memiliki **1 entri** untuk `ORD-03` (tidak duplikat), hanya 1 pembayaran (Rp 50.000), dan 1 set mutasi bahan. Pesanan baru dengan ID berbeda tetap masuk normal. | | | |
| `ACC-QUE-04` | `ORD-09` (`TRX-T10`) dan `ORD-10` (`TRX-Q10`) sudah masuk antrean Pusat | Batalkan `TRX-T10` dan `TRX-Q10` dari kasir. Periksa tampilan antrean di Tablet 2. | `ORD-09` dan `ORD-10` berubah status menjadi `Dibatalkan` di Pusat dan tidak dapat dilanjutkan ke status `Diproses` / `Siap Diambil`. | | | |

### 5.3 Skenario Persediaan, Mutasi Stok, dan Peringatan (Pemilik)

| ID Kasus | Prasyarat | Langkah | Hasil Acuan | Hasil Aktual | Status | Bukti |
|---|---|---|---|---|---|---|
| `ACC-STK-01` | Saldo awal Bagian 2.2 aktif; seluruh 20 transaksi acuan selesai dijalankan | Login `owner_kanovi`, buka laporan mutasi & saldo bahan, bandingkan dengan Bagian 3.3. | Saldo akhir cocok 100%: `BHN-01` = **586 g**, `BHN-02` = **520 ml**, `BHN-03` = **750 ml**, `BHN-04` = **210 g**, `BHN-05` = **21 pcs**, `BHN-06` = **13 pcs**. Setiap mutasi tertaut ke ID transaksi. | | | |
| `ACC-STK-02` | `TRX-T10` dan `TRX-Q10` dibatalkan | Periksa riwayat mutasi `TRX-T10` dan `TRX-Q10`, lalu coba picu pembatalan kedua pada ID yang sama. | Tercatat pasangan mutasi `PEMAKAIAN` dan `KOREKSI_BATAL` tanpa menghapus riwayat awal; pembatalan kedua ditolak sehingga koreksi tidak tercatat ganda. | | | |
| `ACC-STK-03` | Saldo akhir Bagian 3.3 aktif; login `owner_kanovi` | Periksa indikator peringatan stok pada dasbor pemilik untuk ketiga kondisi (di atas, tepat pada, dan di bawah ambang), lalu uji penambahan/koreksi stok hingga melewati ambang. | Peringatan **aktif** pada `BHN-02` (520 < 1000), `BHN-05` (21 < 25), dan `BHN-04` (210 == 210); status **aman** pada `BHN-01`, `BHN-03`, `BHN-06`. Saat saldo dinaikkan di atas ambang, peringatan hilang. | | | |
| `ACC-STK-04` | Saldo `BHN-01`, `BHN-02`, `BHN-03`, `BHN-05` mencukupi (terkait `#37`) | Konfirmasikan `TRX-Q07` (2x Kopi Susu Gula Aren + 1x Caffe Latte) dan `TRX-Q08` (1x Kopi Susu Gula Aren + 1x Americano) secara **serentak** pada dua sesi/permintaan paralel. | Kedua transaksi berhasil tanpa *race condition*; total pengurangan gabungan tepat: `BHN-01` -90 g, `BHN-02` -630 ml, `BHN-03` -75 ml, `BHN-05` -5 pcs (masing-masing tercatat 1 set mutasi per transaksi). | | | |

### 5.4 Skenario Cetak Struk Bluetooth & Cetak Ulang (5 Percobaan)

| ID Kasus | Prasyarat | Langkah | Hasil Acuan | Hasil Aktual | Status | Bukti |
|---|---|---|---|---|---|---|
| `ACC-PRT-01` | Tablet 1 terhubung ke printer Bluetooth | Lakukan 3 percobaan cetak normal: `PRT-01` (`TRX-T01`), `PRT-02` (`TRX-T04`), dan `PRT-03` (`TRX-Q01`). | Ketiga struk tercetak jelas dan terbaca; ID transaksi, waktu, item, jumlah, harga, total, dan metode pembayaran cocok 100% dengan transaksi tersimpan & struk digital. | | | |
| `ACC-PRT-02` | `TRX-T09` sudah tersimpan; printer Bluetooth terhubung | Lakukan percobaan cetak ke-4 (`PRT-04`): buka riwayat transaksi `TRX-T09` dan tekan **Cetak Ulang**. Periksa rekap penjualan dan mutasi stok sebelum & sesudah cetak ulang. | Struk `TRX-T09` tercetak ulang dengan ID dan total yang sama (Rp 56.000); jumlah transaksi, total penjualan, dan mutasi stok **tidak bertambah**. | | | |
| `ACC-PRT-03` | `TRX-Q03` sudah terkonfirmasi; printer Bluetooth disiapkan untuk diputus | Lakukan percobaan cetak ke-5 (`PRT-05`): matikan/putuskan Bluetooth printer saat mencetak `TRX-Q03`, buka struk digital, lalu sambungkan kembali printer dan lakukan cetak ulang. | Muncul pesan gangguan cetak yang jelas; struk digital tetap dapat diakses; setelah disambung ulang, cetak ulang berhasil tanpa menggandakan penjualan, antrean, atau mutasi stok. | | | |

### 5.5 Skenario Respons Input (<= 3 Detik) & Pembatasan Hak Akses

| ID Kasus | Prasyarat | Langkah | Hasil Acuan | Hasil Aktual | Status | Bukti |
|---|---|---|---|---|---|---|
| `ACC-PERF-01` | Perangkat uji sesuai Bagian 1.1; Wi-Fi lokal aktif & koneksi internet terputus | Ukur waktu respons ($t_1 - t_0$) untuk: (1) pilih & ubah qty menu, (2) simpan & konfirmasi pembayaran, (3) pembaruan status antrean Pusat, (4) muat dasbor laporan pemilik. | Seluruh tindakan selesai dengan waktu respons **<= 3,0 detik** (nilai maksimum <= 3,0 detik) tanpa bergantung pada koneksi internet. | | | |
| `ACC-SEC-01` | 3 akun uji aktif (`kasir_restart`, `barista_pusat`, `owner_kanovi`) | Uji tindakan di luar wewenang: barista mencoba mengonfirmasi pembayaran/membatalkan transaksi; kasir mencoba mengubah master ambang stok/melihat audit pemilik; pemilik mencoba mengubah status antrean jika dilarang matriks akses. | Layanan menolak seluruh tindakan di luar wewenang (HTTP 403 / pesan akses ditolak), data tidak berubah, dan aktivitas tercatat di log audit beserta pelaku & waktu. | | | |

---

## 6. Tabel Pengukuran Waktu Respons Input (Diisi Saat Pengujian `#22` & `#23`)

| ID Pengukuran | Tindakan yang Diukur | Perangkat | Titik Awal ($t_0$) | Titik Akhir ($t_1$) | Target | Hasil Aktual (detik) | Status | Bukti |
|---|---|---|---|---|---:|---|---|---|
| `PERF-01` | Tambah menu & ubah qty di keranjang | Tablet 1 (Kasir) | Tekan `+` / pilih menu | Subtotal & keranjang terbarui | <= 3,0 dtk | | | |
| `PERF-02` | Simpan & konfirmasi pembayaran tunai | Tablet 1 (Kasir) | Tekan `Bayar Tunai` | Struk digital / konfirmasi tampil | <= 3,0 dtk | | | |
| `PERF-03` | Konfirmasi manual QRIS | Tablet 1 (Kasir) | Tekan `Konfirmasi QRIS` | Status `Terkonfirmasi` & terkirim | <= 3,0 dtk | | | |
| `PERF-04` | Pembaruan status antrean barista | Tablet 2 (Barista) | Tekan `Diproses` / `Siap Diambil` | Status baru tampil di layar Pusat | <= 3,0 dtk | | | |
| `PERF-05` | Muat rekap penjualan & peringatan stok | Perangkat Pemilik | Buka halaman Dasbor Pemilik | Rekap & tabel stok selesai tampil | <= 3,0 dtk | | | |
