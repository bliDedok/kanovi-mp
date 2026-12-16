# Struktur folder tim KANOVI POS

Panduan untuk satu aplikasi Laravel + MySQL + Bootstrap 5. Semua anggota bekerja dari repo yang sama; jangan buat proyek Laravel terpisah per anggota. Server aplikasi dan MySQL berjalan di laptop untuk demo. Tablet Restart dan Pusat membuka aplikasi lewat Wi-Fi lokal; Bootstrap, ikon, dan font untuk demo ikut disajikan secara lokal.

## Mulai kerja

1. Folder awal sudah ada langsung di root repo. File `.gitkeep` hanya penanda folder kosong; boleh dihapus ketika sudah ada file fitur. Tidak perlu menyalin template lagi.
2. Troy tetap menyiapkan **satu** aplikasi Laravel di root `kanovi-mp/` pada [#7](https://github.com/bliDedok/kanovi-mp/issues/7), mengikuti kontrak [#4](https://github.com/bliDedok/kanovi-mp/issues/4). Struktur ini belum berisi aplikasi yang bisa dijalankan. Siapkan scaffold di direktori sementara jika installer membutuhkan direktori kosong, lalu masukkan file yang dibutuhkan tanpa menimpa dokumentasi repo. Sertakan `.env.example` tanpa rahasia. Jangan commit `.env`, `vendor/`, atau `node_modules/`.
3. Mulai dari `main` terbaru. Gunakan satu branch dan satu PR per issue. Contoh: `feat/8-migrations` dan `feat/11-menu-catalog`. Pembagian folder di bawah ini adalah panduan awal dan bisa disesuaikan tim.

## Pembagian folder

| Anggota | Area utama | Pekerjaan |
| --- | --- | --- |
| **Troy** | `app/Http/Controllers/{Auth,Payments}/`, `app/Http/Middleware/`, `app/Policies/`, `app/Services/{Payments,Sync}/`, `routes/modules/{auth,payments}.php`, `tests/Feature/{Auth,Payments,Sync}/` | Arsitektur/kontrak dan kerangka (#4, #7), akses per peran dan audit (#10), konfirmasi tunai/QRIS manual dan riwayat pembayaran (#13), sinkronisasi (#16). |
| **Theo** | `app/Http/Controllers/{Catalog,Orders,Queue,Receipts}/`, `app/Services/Orders/`, `resources/views/{layouts,components,cashier,barista}/`, `resources/{css,js}/`, `routes/modules/{cashier,barista}.php`, `tests/Feature/{Cashier,Barista,Receipts}/` | Prototipe tablet/owner (#5), katalog (#11), pesanan dan total (#12), antrean (#14), struk/printer (#18). Prototipe owner dikoordinasikan dengan Dedy; implementasi dasbor milik Dedy. |
| **Paul** | `database/{migrations,seeders,factories}/`, `app/Models/` (koordinasi perubahan relasi), `app/Services/Inventory/`, `tests/{Unit,Feature/Inventory,Feature/Integration}/` | Model data dan migrasi (#6, #8), mutasi dan peringatan stok (#15, #17), bukti uji unit/integrasi (#20, #21), data awal tervalidasi (#24). Dasbor Dedy menampilkan hasil peringatan stok dari modul Paul. |
| **Dedy** | `app/Http/Controllers/Reports/`, `app/Services/Reports/`, `resources/views/owner/`, `routes/modules/owner.php`, `tests/Feature/Reports/`, `docs/uat/` | Tinjauan kebutuhan (#31), laporan/rekonsiliasi (#19, #35), berita acara UAT (#23), uji operasional dan serah terima (#29, #30). |

Tambahkan `app/Http/Requests/<Modul>/` jika modul perlu validasi sendiri. Nama file rute di atas adalah usulan: registrasikan dari `routes/web.php` dalam grup middleware yang tepat, jangan membuat rute duplikat.

## Titik serah antaranggota

- **Troy + Paul:** sepakati ID pesanan, enum status, relasi pembayaran, dan kapan transaksi dianggap lunas sebelum migrasi dan layanan mengunci alurnya. Paul menggunakan data contoh, bukan data operasional.
- **Theo + Troy:** Theo menangani pesanan dan antrean; Troy menangani pencatatan pembayaran. Sepakati kapan pesanan diteruskan ke antrean dan respons ketika konfirmasi yang sama dikirim ulang.
- **Paul + Dedy:** sepakati sumber angka untuk rekap dan peringatan stok. Dedy menggunakan transaksi yang terkonfirmasi dan data dari modul stok, bukan menghitung dari data tampilan kasir.
- **Saat menunggu scaffold:** Theo bisa bekerja pada prototipe, Paul pada rancangan skema serta data contoh, dan Dedy pada matriks kebutuhan. Jangan membuat scaffold kedua atau saling mengubah file dasar.

Acuan: [jadwal dan pembagian resmi repo](https://github.com/bliDedok/kanovi-mp#readme), [katalog skenario penerimaan](https://github.com/bliDedok/kanovi-mp/blob/main/docs/katalog-skenario-penerimaan.md), dan [struktur direktori Laravel](https://laravel.com/docs/12.x/structure).
