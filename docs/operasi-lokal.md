# Menjalankan KANOVI secara lokal

Laravel 12, PHP 8.2 atau lebih baru yang memenuhi composer.lock, Composer 2, MySQL 8 dan ekstensi pdo_mysql. Bootstrap dan JavaScript sudah ada di public. Tidak ada tahap npm, CDN atau hosting untuk demo ini.

## Mac yang sudah disiapkan

Buka `scripts/Kanovi.command` dari folder proyek. Skrip memeriksa aplikasi dan menjalankan Laravel di laptop pada http://127.0.0.1:8000. Biarkan terminal terbuka. Tekan Control+C untuk berhenti. Jika port sibuk, gunakan `php artisan serve --host=127.0.0.1 --port=8001` lalu buka port tersebut. Tidak ada migrasi atau seeding otomatis saat dibuka kembali.

Untuk memeriksa tanpa membuka port gunakan `bash scripts/Kanovi.command --check` atau `php artisan kanovi:cek`. Pemeriksaan ini membaca tabel, akun aktif, menu, bahan dan berkas lokal. Ia tidak memeriksa kualitas Wi-Fi atau printer.

## Instalasi bersih dari GitHub

Pakai direktori baru. Untuk mengulang versi yang diuji, setelah clone jalankan `git switch --detach TAG_ATAU_SHA` dengan identitas yang dicatat pada berita acara. Branch main bisa berubah.

```sh
git clone https://github.com/bliDedok/kanovi-mp.git
cd kanovi-mp
git rev-parse HEAD
composer install --no-interaction
composer check-platform-reqs
test -e .env || cp .env.example .env
```

Buat database MySQL kosong khusus demo, misalnya `kanovi_pos_test`, dan akun lokal khusus database itu. Isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME dan DB_PASSWORD di .env. Pilih DB_CONNECTION=mysql, APP_ENV=local, APP_DEBUG=false serta KANOVI_DATA_MODE=testing. Jangan gunakan database pelanggan. Waktu laporan dihitung dalam WITA dan timestamp internal Laravel disimpan dalam UTC.

Untuk demo satu laptop tanpa MySQL, tersedia pilihan SQLite dengan pdo_sqlite. Buat berkas baru menggunakan `touch database/kanovi-local.sqlite` dan gunakan DB_CONNECTION=sqlite serta DB_DATABASE=database/kanovi-local.sqlite. Pengujian kunci baris serentak tetap perlu MySQL.

Jalankan langkah berikut **hanya pada instalasi baru dengan basis data kosong**. Seeder data contoh mengembalikan akun dan saldo awal bila diulang.

```sh
php artisan key:generate
php artisan migrate --seed
php artisan kanovi:cek
php artisan serve --host=127.0.0.1 --port=8000
```

Untuk instalasi yang telah terisi, cadangkan sebelum pembaruan dan periksa `php artisan migrate:status`. Hanya jalankan migrasi yang diperlukan. Pertahankan kunci lama. Hindari migrate:fresh, reset, dan seeding ulang.

## Akun dan alur demo

Akun seeder publik khusus data contoh memakai sandi `kanovi123`. Gunakan jaringan uji terisolasi dan ganti kredensial sebelum penggunaan selain demo. Buka sesi terpisah untuk tiap peran. Tab pada profil peramban yang sama berbagi sesi.

| Peran | Akun | Langkah |
|---|---|---|
| Kasir | kasir_restart | Ketuk menu dan pilih tunai atau QRIS. Untuk tunai, masukkan uang diterima. Untuk QRIS, periksa dana sebelum konfirmasi di Riwayat. |
| Barista | barista_pusat | Cari ID yang sama. Pilih Mulai proses, kemudian Tandai siap diambil. |
| Pemilik | owner_kanovi | Pilih tanggal WITA. Buka nominal untuk rincian atau nama bahan untuk melihat mutasi dan mengubah ambang. |

Jika koneksi kasir terputus, kirim ulang ID yang sama. Riwayat menyajikan tombol Lihat struk untuk transaksi lunas. Pilih printer pada dialog sistem. Jika gagal, buka kembali struk yang sama dan gunakan Cetak ulang. Pembatalan meminta alasan dan mengembalikan stok untuk pembayaran yang sempat lunas.

## Dua tablet dan pengecekan

Hentikan server satu laptop terlebih dahulu. Ikuti [panduan LAN](panduan-lingkungan-lokal.md) dan jalankan server pada alamat IP Wi-Fi privat laptop, misalnya `php artisan serve --host=192.168.1.20 --port=8000`. Ganti IP contoh sesuai laptop. Gunakan alamat yang sama pada APP_URL dan browser tablet. Jangan buka port ke internet. Pastikan alamat /health memberikan db_connected bernilai true. Periksa IP, jaringan tamu yang membatasi sambungan antarperangkat, dan konfigurasi firewall bila gagal.

Jalankan `vendor/bin/phpunit` dengan pengaturan bawaan phpunit.xml pada lingkungan uji terpisah. Pastikan tidak ada DB_URL atau variabel DB eksternal yang menimpa SQLite dalam memori. [Bukti integrasi](uat/rekonsiliasi-m05.md) dan [izin peran](uat/akses-m03.md) memuat hasil uji awal.

## Pemulihan

Hentikan entri, catat SHA dan waktu, lalu ikuti [panduan cadangan MySQL](panduan-pencadangan-dan-pemulihan.md). Pada Mac gunakan mysqldump dan mysql dari klien yang sesuai. Simpan cadangan di luar repo. Pulihkan ke basis data baru. Untuk SQLite, hentikan seluruh penulis dan gunakan perintah .backup pada sqlite3. Jangan menimpa sumber. Siapkan salinan kode pada SHA yang diketahui baik, instal dependensi dari lock versi itu, gunakan konfigurasi privat dan basis data yang skemanya sesuai. Periksa tiga akun, saldo, ID transaksi dan rekap sebelum memindahkan layanan.

Catat SHA, versi runtime, operator, waktu, serta hasil uji ulang di ruang internal tim. Uji instalasi bersih oleh anggota kedua, perangkat LAN, printer dan persetujuan pengguna masih diperlukan.
