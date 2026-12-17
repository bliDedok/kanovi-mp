# Prototipe Antarmuka Tablet & Pemilik KANOVI POS

**Aktivitas:** `[2.2.1]` Prototipe tablet dan owner ([Issue #5](https://github.com/bliDedok/kanovi-mp/issues/5))  
**Status:** Baseline prototipe interaktif untuk implementasi Blade + Bootstrap 5 (`#11`, `#12`, `#14`, `#18`, `#19`)  
**Acuan terkait:**
- [Arsitektur Sistem dan Kontrak Modul](arsitektur-dan-kontrak-modul.md)
- [Model Data dan Konsistensi Basis Data](model-data-dan-konsistensi.md)
- [Katalog Skenario Penerimaan & Data Uji Acuan](katalog-skenario-penerimaan.md)
- [Struktur Folder Tim KANOVI POS](struktur-folder-tim.md)

---

## 1. Tautan Prototipe Interaktif (Offline / Tanpa CDN)

Prototipe klik-pakai untuk ketiga peran tersedia langsung di repositori tanpa ketergantungan internet:

- **Berkas Prototipe:** [`docs/prototipe/index.html`](prototipe/index.html)
- **Cara membuka & mencoba:**
  1. Buka berkas `docs/prototipe/index.html` langsung di browser laptop atau tablet (Chrome/Safari/Edge).
  2. Gunakan bilah peran di bagian atas untuk berpindah antar tampilan:
     - **Kasir · `LOC-RESTART`**
     - **Barista · `LOC-PUSAT`**
     - **Pemilik · `Owner`**
  3. Seluruh interaksi antar-peran saling terhubung di memori browser (menambah pesanan, mengonfirmasi QRIS manual, membatalkan transaksi, mengubah status antrean, hingga melihat perubahan angka penjualan & saldo stok di dasbor pemilik).

---

## 2. Rancangan Alur Tiga Peran

### 2.1 Peran Kasir (`LOC-RESTART` — Tablet Landscape 1024×768 / 1280×800)

Tata letak **dua kolom** (`1.35fr : 1fr`) agar kasir dapat memilih menu dan memeriksa keranjang dalam satu layar tanpa berpindah halaman:
1. **Katalog Menu Operasional (Kiri):**
   - Filter kategori besar (`Semua`, `Kopi`, `Non-Kopi`, `Makanan`).
   - Kartu menu menampilkan kategori, kode (`MNU-01`..`MNU-06`), nama menu, harga tebal, dan tombol **`+ Tambah`** penuh selebar kartu.
2. **Keranjang & Pembayaran (Kanan):**
   - Menampilkan `client_order_id` tetap (mis. `ORD-11`) untuk menjaga idempotensi.
   - Kontrol ubah jumlah (`−` / `+`) berukuran `≥ 44×44 px` dan perhitungan total otomatis berukuran `24 px`.
   - Pilihan metode **Tunai** (dengan input nominal, tombol cepat `Uang Pas`, `Rp 50.000`, `Rp 100.000`, dan hitung kembalian otomatis) atau **QRIS Manual** (menampilkan keterangan status `Menunggu` sebelum konfirmasi manual kasir).
3. **Riwayat Transaksi & Modal Struk Digital:**
   - Tabel riwayat memperlihatkan ID transaksi, ID pesanan, status bayar, **status antrean Pusat** secara sinkron, serta tombol aksi: **`Konfirmasi QRIS`**, **`Struk`**, **`Kirim Ulang`** (idempoten ID tetap), dan **`Batalkan`**.
   - Modal struk digital menampilkan rincian transaksi lengkap, tombol **Cetak Bluetooth**, tombol **Cetak Ulang (Tanpa Duplikasi)**, serta simulasi kondisi **printer Bluetooth terputus** (menampilkan pesan jelas dan mempertahankan akses struk digital sesuai `#18` & `#36`).

### 2.2 Peran Barista (`LOC-PUSAT` — Tablet Landscape / Portrait)

Tata letak **grid kartu antrean** agar terbaca dari jarak lengan di meja bar:
1. **Penyaringan & Urutan:**
   - Pesanan diurutkan berdasarkan waktu konfirmasi (FIFO).
   - Pesanan QRIS berstatus `pending_payment` (`TRX-Q09`) **tidak ditampilkan** di antrean Pusat.
   - Filter status cepat: `Semua`, `Diterima`, `Diproses`, `Siap Diambil`, `Dibatalkan`.
2. **Kartu Pesanan Antrean:**
   - Menampilkan **ID Pesanan (`ORD-XX`)** berukuran `20 px` tebal, **badge status** berkode warna, **lokasi asal (`LOC-RESTART`)**, waktu masuk, dan daftar item (`17 px` tebal pada jumlah porsi).
   - Satu tombol aksi utama selebar kartu (`min-height: 48 px`) per tahap:
     - `Diterima` → tombol **`Mulai Proses`** (`in_progress`)
     - `Diproses` → tombol **`Tandai Siap Diambil`** (`ready`, tersinkron ke layar kasir)
     - `Dibatalkan` (`ORD-09`, `ORD-10`) → kartu ditandai merah pudar dan tombol terkunci agar tidak ikut diproses.

### 2.3 Peran Pemilik (`owner_kanovi` — Laptop / Tablet)

Koordinasi desain untuk implementasi dasbor pemilik (`#19`, `#17`, `#35`):
1. **4 Kartu Ringkasan KPI:**
   - Total Penjualan Bersih (`Rp 869.000` / 17 transaksi terkonfirmasi pada data acuan `#3`)
   - Penerimaan Tunai (`Rp 452.000` / 9 terkonfirmasi, 1 batal terpisah)
   - Penerimaan QRIS Manual (`Rp 417.000` / 8 terkonfirmasi, 1 menunggu & 1 batal terpisah)
   - Jumlah Peringatan Stok Aktif (`3 Bahan` pada saldo acuan akhir)
2. **Tabel Peringatan & Saldo Persediaan:**
   - Menampilkan kode, nama bahan, satuan (`g`/`ml`/`pcs`), saldo awal, saldo terkini, ambang minimum, dan lencana status 3 kondisi:
     - **Hijau (`Aman`):** `saldo > ambang` (`BHN-01`, `BHN-03`, `BHN-06`)
     - **Kuning (`Peringatan · Tepat Ambang`):** `saldo == ambang` (`BHN-04`)
     - **Merah (`Peringatan · Di Bawah Ambang`):** `saldo < ambang` (`BHN-02`, `BHN-05`)
3. **Tabel Rekap Penjualan per Metode:**
   - Memisahkan kolom `Terkonfirmasi`, `Menunggu`, dan `Dibatalkan` sehingga rekonsiliasi `#35` dan laporan `#19` dapat diverifikasi langsung terhadap data acuan `#3`.

---

## 3. Catatan Evaluasi Keterbacaan & Ukuran Tombol Tablet

Evaluasi dilakukan terhadap target perangkat tablet operasional (**layar 9,7–11 inci**, resolusi viewport `1024×768` hingga `1280×800` landscape, serta fallback responsif `< 900 px` portrait).

| Kriteria Evaluasi | Standar Target Tablet | Penerapan di Prototipe | Hasil Pemeriksaan |
|---|---|---|---|
| **Ukuran target sentuh utama** (menu, bayar, konfirmasi, ubah status antrean, tab peran) | Minimal `48 × 48 px` (pedoman ergonomis sentuh) | `.btn`, `.role-tab`, `.input` ditetapkan `min-height: 48px; min-width: 48px;` | **Memenuhi** — nyaman ditekan satu jari saat jam ramai tanpa salah tekan. |
| **Ukuran tombol aksi sekunder** (filter, `−`/`+` qty, aksi baris riwayat) | Minimal `44 × 44 px` dengan jarak antar tombol `≥ 6–8 px` | `.btn-sm` ditetapkan `min-height: 44px; min-width: 48px;` dengan `gap: 6px–8px` | **Memenuhi** — tombol `−` dan `+` dipisahkan angka qty (`min-width: 28px`) sehingga aman dari salah ketuk. |
| **Keterbacaan teks utama & daftar item** | Teks isi `≥ 15–16 px`; item antrean barista `≥ 16–18 px` | Body `16px`, nama menu `17px`, daftar item antrean barista `17px` dengan jumlah tebal | **Memenuhi** — mudah terbaca dari jarak ±50–70 cm di meja bar. |
| **Penonjolan angka kritis** (Total bayar, ID Pesanan, KPI penjualan) | Ukuran `≥ 20–26 px` tebal + `tabular-nums` | Total kasir `24px`, ID antrean `20px`, KPI pemilik `26px`, kolom angka memakai `tabular-nums` | **Memenuhi** — meminimalkan salah baca nominal dan nomor pesanan. |
| **Kontras warna & status** | Rasio kontras tinggi (≥ 4.5:1) + label teks (tidak hanya mengandalkan warna) | Latar putih/krem lembut dengan teks gelap `#1f1a17`; seluruh status memakai teks eksplisit (`Diterima`, `Diproses`, `Siap Diambil`, `Dibatalkan`) | **Memenuhi** — tetap jelas di pencahayaan kafe yang terang maupun redup. |
| **Ketergantungan aset eksternal (Demo LAN)** | 0 permintaan CDN eksternal | Font sistem (`system-ui`) dan CSS/JS lokal penuh | **Memenuhi** — siap dijalankan saat koneksi internet diputus. |

### Rekomendasi Lanjutan Saat Implementasi Blade + Bootstrap 5 (`#11`, `#12`, `#14`, `#18`, `#19`)
1. Pertahankan kelas utilitas Bootstrap 5 lokal (`resources/css/` & `resources/js/`) dengan aturan tinggi tombol minimum `48px` untuk tombol utama tablet.
2. Pada halaman Barista (`#14`), tambahkan notifikasi visual/suara opsional saat pesanan baru (`received`) masuk dari Restart (`#16`).
3. Uji keterbacaan ulang di perangkat tablet fisik sebenarnya saat kegiatan `#22` (Bukti kualitas sistem) dan catat hasilnya pada tabel profil perangkat di [`docs/katalog-skenario-penerimaan.md`](katalog-skenario-penerimaan.md).
