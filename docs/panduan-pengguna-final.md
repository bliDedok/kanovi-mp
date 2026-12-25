# Panduan Pengguna Final KANOVI POS (Versi Demo UAS)

**Aktivitas:** `[7.1.2]` Panduan pengguna final ([Issue #25](https://github.com/bliDedok/kanovi-mp/issues/25))  
**Versi aplikasi acuan:** Commit `2738d21` (dan pratinjau desain iPad pada `docs/prototipe/index.html`)  
**Akses aplikasi (Wi-Fi LAN lokal):** `http://<IP-LAPTOP-SERVER>:8000/login`

---

## 1. Panduan Peran Kasir (`LOC-RESTART`)

**Akun uji:** `kasir_restart` (kata sandi disimpan terpisah di ruang kerja internal tim).

### A. Membuat Pesanan & Pembayaran Tunai
1. Masuk di `/login` — aplikasi otomatis mengarahkan ke halaman **Kasir (`/cashier`)**.
2. Gunakan filter kategori (`Semua`, `Kopi`, `Non-Kopi`, `Makanan`) atau kolom pencarian untuk menemukan menu. Menu bertanda **Habis** tidak dapat ditambahkan.
3. Ketuk kartu menu untuk menambah item; gunakan tombol **`−` / `+`** di panel pesanan untuk mengubah jumlah.
4. Periksa **Total**, pilih metode **Tunai**, masukkan nominal uang diterima (atau ketuk tombol cepat `Uang pas`, `50.000`, `100.000`), lalu tekan **Bayar**.
5. Pesanan otomatis tercatat lunas, memotong stok 1×, dan masuk ke antrean Pusat.

### B. Pembayaran QRIS Manual & Konfirmasi
1. Pilih metode **QRIS manual** lalu tekan **Simpan QRIS**. Transaksi tersimpan dengan status **Menunggu** (belum masuk antrean Pusat & belum memotong stok).
2. Setelah pelanggan menunjukkan bukti transfer QRIS yang cocok dengan total, buka tab **Riwayat (`/cashier/history`)**.
3. Centang **`Dana sudah masuk`** lalu tekan **Konfirmasi QRIS**. Pesanan langsung diteruskan ke antrean Pusat.

### C. Mencetak Struk & Menangani Printer Bluetooth Terputus
1. Pada transaksi berstatus **Lunas**, tekan **Lihat struk**.
2. Tekan **Cetak struk** lalu pilih printer Bluetooth yang terpasang.
3. Bila koneksi Bluetooth terputus, **struk digital tetap tampil di layar**. Sambungkan kembali printer, lalu tekan **Cetak ulang** — cetak ulang memakai transaksi yang sama dan **tidak menambah penjualan maupun mutasi stok**.

### D. Membatalkan Transaksi
1. Di halaman **Riwayat**, buka menu **Batalkan**, isi **Alasan**, lalu tekan **Ya, batalkan**.
2. Sistem mengubah status menjadi **Batal**, mengunci pesanan di Pusat, dan mencatat mutasi koreksi pengembalian stok otomatis.

---

## 2. Panduan Peran Barista (`LOC-PUSAT`)

**Akun uji:** `barista_pusat` → otomatis diarahkan ke **Antrean Pusat (`/barista`)**.

1. Pantau daftar kartu pesanan yang diurutkan dari waktu masuk paling awal (FIFO). Gunakan filter `Perlu dibuat`, `Diterima`, `Diproses`, `Siap diambil`, atau `Dibatalkan`.
2. Tekan **Mulai proses** pada kartu berstatus `Diterima` saat mulai meracik.
3. Tekan **Tandai siap diambil** saat pesanan selesai — status otomatis tersinkron ke layar Riwayat Kasir.
4. Kartu bertanda merah **`Dibatalkan · Jangan dibuat`** sudah terkunci dan tidak boleh diproses.

---

## 3. Panduan Peran Pemilik (`Owner`)

**Akun uji:** `owner_kanovi` → otomatis diarahkan ke **Laporan Harian (`/owner`)**.

1. **Memeriksa Penjualan & Rekonsiliasi:** Pilih rentang tanggal (`Mulai` – `Sampai`) lalu tekan **Terapkan**. Periksa kartu **Penjualan bersih** serta rincian `Lunas`, `Menunggu`, dan `Batal` untuk metode **Tunai** dan **QRIS manual**.
2. **Memeriksa Peringatan Stok:** Pantau bar **`Stok saat ini`** dan tabel **Persediaan akhir periode**. Bahan dengan saldo `≤ ambang minimum` ditandai **`Di bawah batas`** atau **`Tepat di batas`**.
3. **Menelusuri Mutasi & Mengubah Batas Minimum:** Klik nama bahan pada tabel persediaan untuk melihat buku besar mutasi (`Pemakaian`, `Koreksi batal`) serta mengubah nilai batas minimum bila diperlukan.
