# Model Data dan Konsistensi Basis Data KANOVI POS

**Aktivitas:** `[2.1.2]` Model data dan konsistensi ([Issue #6](https://github.com/bliDedok/kanovi-mp/issues/6))  
**Penanggung jawab:** Paul Yang  
**Status:** Baseline desain basis data untuk implementasi migrasi & model Laravel (`#8`, `#15`, `#17`, `#24`, `#32`, `#37`)  
**Acuan terkait:**
- [Arsitektur Sistem dan Kontrak Modul](arsitektur-dan-kontrak-modul.md)
- [Katalog Skenario Penerimaan & Data Uji Acuan](katalog-skenario-penerimaan.md)
- [Struktur Folder Tim KANOVI POS](struktur-folder-tim.md)

---

## 1. Diagram Relasi Entitas (ERD)

Seluruh data operasional KANOVI POS disimpan pada satu basis data **MySQL 8 / MariaDB** terpusat dengan mesin penyimpanan **InnoDB** untuk menjamin transaksi ACID, integritas *foreign key*, kunci unik (`UNIQUE`), dan penguncian baris (`SELECT ... FOR UPDATE`).

```mermaid
erDiagram
    locations ||--o{ users : "memiliki"
    locations ||--o{ orders : "lokasi_asal"
    users ||--o{ orders : "kasir_pembuat"
    users ||--o{ payments : "kasir_konfirmasi"
    users ||--o{ stock_mutations : "pelaku"
    users ||--o{ audit_logs : "aktor"

    menus ||--o{ menu_recipes : "memiliki_resep"
    ingredients ||--o{ menu_recipes : "dipakai_dalam"

    orders ||--|{ order_items : "berisi"
    menus ||--o{ order_items : "dipesan_pada"
    orders ||--|| payments : "memiliki_pembayaran"

    payments ||--o{ stock_mutations : "memicu_mutasi"
    ingredients ||--o{ stock_mutations : "riwayat_stok"

    locations {
        bigint id PK
        varchar code UK "LOC-RESTART, LOC-PUSAT"
        varchar name
        enum type "cashier_point, production_hub"
        boolean is_active
    }

    users {
        bigint id PK
        bigint location_id FK
        varchar username UK
        varchar name
        varchar email UK
        varchar password
        enum role "kasir, barista, pemilik"
        boolean is_active
    }

    menus {
        bigint id PK
        varchar code UK "MNU-01..MNU-06"
        varchar name
        varchar category "Kopi, Non-Kopi, Makanan"
        bigint price "Rupiah bulat >= 0"
        boolean is_available
    }

    ingredients {
        bigint id PK
        varchar code UK "BHN-01..BHN-06"
        varchar name
        enum unit "g, ml, pcs"
        decimal current_stock "Saldo terkini >= 0"
        decimal min_threshold "Ambang peringatan >= 0"
    }

    menu_recipes {
        bigint id PK
        bigint menu_id FK "UK(menu_id, ingredient_id)"
        bigint ingredient_id FK "UK(menu_id, ingredient_id)"
        decimal quantity_required "Takaran per 1 porsi > 0"
    }

    orders {
        bigint id PK
        varchar client_order_id UK "ID tetap cegah duplikasi"
        bigint location_id FK
        bigint cashier_id FK
        enum order_status "pending_payment, received, in_progress, ready, cancelled"
        bigint total_amount "Total Rupiah >= 0"
        timestamp queued_at
        timestamp ready_at
        timestamp cancelled_at
    }

    order_items {
        bigint id PK
        bigint order_id FK
        bigint menu_id FK
        varchar menu_name_snapshot
        int qty "Minimal 1"
        bigint unit_price_snapshot "Harga saat transaksi"
        bigint subtotal "qty * unit_price_snapshot"
    }

    payments {
        bigint id PK
        bigint order_id FK,UK "1 pesanan = 1 pembayaran"
        varchar transaction_code UK "TRX-T01, TRX-Q01"
        enum payment_method "cash, qris_manual"
        enum payment_status "pending, paid, cancelled"
        bigint amount "Total tagihan"
        bigint cash_received "Null jika QRIS"
        bigint change_amount "Null jika QRIS"
        bigint confirmed_by FK
        timestamp confirmed_at
        bigint cancelled_by FK
        timestamp cancelled_at
        varchar cancel_reason
    }

    stock_mutations {
        bigint id PK
        varchar mutation_key UK "trx:bhn:type cegah ganda"
        bigint ingredient_id FK
        bigint payment_id FK "Null jika adjustment"
        enum mutation_type "usage, cancel_correction, adjustment"
        decimal delta "Negatif keluar, positif koreksi"
        decimal balance_before
        decimal balance_after
        bigint actor_id FK
        varchar note
        timestamp created_at
    }

    audit_logs {
        bigint id PK
        bigint actor_id FK
        varchar action "payment.confirm, order.cancel, dll"
        varchar entity_type
        varchar entity_id
        json payload_summary
        timestamp created_at
    }
```

---

## 2. Kunci Unik, Satuan Bahan, Nominal, dan Status yang Sah

### 2.1 Daftar Kunci Unik (`UNIQUE`) Penjaga Konsistensi

| Tabel | Kolom / Kombinasi Kunci Unik | Tujuan Konsistensi |
|---|---|---|
| `locations` | `code` | Mencegah duplikasi kode lokasi (`LOC-RESTART`, `LOC-PUSAT`). |
| `users` | `username`, `email` | Menjamin identitas pelaku audit tidak ambigu. |
| `menus` | `code` | Mencegah kode menu ganda (`MNU-01` s.d. `MNU-06`). |
| `ingredients` | `code` | Mencegah kode bahan ganda (`BHN-01` s.d. `BHN-06`). |
| `menu_recipes` | `(menu_id, ingredient_id)` | Satu bahan hanya tercatat satu kali per resep menu sehingga perhitungan kebutuhan bahan tidak terhitung ganda. |
| `orders` | `client_order_id` | **Anti-duplikasi kirim ulang (`#34`):** pengiriman ulang dari Restart dengan ID sama tidak dapat membuat baris pesanan kedua. |
| `payments` | `transaction_code` dan `order_id` | **Anti-pembayaran ganda (`#13`):** satu pesanan hanya memiliki tepat satu catatan pembayaran; konfirmasi berulang tidak dapat menambah pembayaran kedua. |
| `stock_mutations` | `mutation_key` | **Anti-mutasi ganda (`#15`):** format `{transaction_code}:{ingredient_code}:{mutation_type}` (mis. `TRX-T10:BHN-01:usage` dan `TRX-T10:BHN-01:cancel_correction`) menjamin pengurangan stok hanya 1x dan koreksi batal hanya 1x per transaksi-bahan. |

### 2.2 Aturan Satuan Bahan, Nominal Uang, dan Nilai Enum yang Sah

| Aspek | Tipe Data MySQL | Nilai / Batasan yang Sah | Alasan |
|---|---|---|---|
| **Satuan Bahan** (`ingredients.unit`) | `ENUM('g', 'ml', 'pcs')` | `g` (gram), `ml` (mililiter), `pcs` (buah/cup) | Menjamin takaran resep dan saldo bahan selalu memakai satuan yang sama tanpa konversi ambigu (`#15`). |
| **Takaran & Saldo Bahan** (`current_stock`, `min_threshold`, `quantity_required`, `delta`) | `DECIMAL(12,2)` | `quantity_required > 0`; `min_threshold >= 0`; `current_stock >= 0`; `delta != 0` | Bebas galat *floating-point* (`FLOAT`/`DOUBLE`) dan tetap presisi untuk angka bulat maupun pecahan. |
| **Nominal Uang** (`price`, `total_amount`, `unit_price_snapshot`, `subtotal`, `amount`, `cash_received`, `change_amount`) | `BIGINT UNSIGNED` | Rupiah bulat `>= 0` (mis. `25000` untuk Rp 25.000) | Menghindari pembulatan desimal pada penjumlahan rekonsiliasi (`#19`, `#35`). |
| **Peran Pengguna** (`users.role`) | `ENUM('kasir', 'barista', 'pemilik')` | `kasir`, `barista`, `pemilik` | Selaras dengan matriks hak akses `#4` dan `#10`. |
| **Metode Pembayaran** (`payments.payment_method`) | `ENUM('cash', 'qris_manual')` | `cash` (Tunai), `qris_manual` (QRIS Manual) | Sesuai lingkup UAS (tanpa QRIS otomatis). |
| **Status Pembayaran** (`payments.payment_status`) | `ENUM('pending', 'paid', 'cancelled')` | `pending`, `paid`, `cancelled` | Memisahkan pembayaran menunggu, berhasil, dan batal pada laporan. |
| **Status Pesanan** (`orders.order_status`) | `ENUM('pending_payment', 'received', 'in_progress', 'ready', 'cancelled')` | `pending_payment`, `received`, `in_progress`, `ready`, `cancelled` | Pesanan `pending_payment` tidak tampil di antrean Pusat; pesanan `cancelled` terkunci dari pemrosesan barista. |
| **Jenis Mutasi Stok** (`stock_mutations.mutation_type`) | `ENUM('usage', 'cancel_correction', 'adjustment')` | `usage` (`delta < 0`), `cancel_correction` (`delta > 0`), `adjustment` | Mempertahankan riwayat *append-only* tanpa menghapus mutasi lama. |

---

## 3. Kamus Data Lengkap (Siap Migrasi Laravel `#8`)

### 3.1 `locations`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID internal lokasi |
| `code` | `VARCHAR(32)` | `UNIQUE, NOT NULL` | Kode lokasi (`LOC-RESTART`, `LOC-PUSAT`) |
| `name` | `VARCHAR(100)` | `NOT NULL` | Nama lokasi tampilan |
| `type` | `ENUM('cashier_point','production_hub')` | `NOT NULL` | Jenis titik operasional |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT 1` | Status aktif lokasi |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar Laravel |

### 3.2 `users`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID internal pengguna |
| `location_id` | `BIGINT UNSIGNED` | `FK -> locations.id, NULL` | Lokasi tugas (`NULL` untuk `pemilik` lintas lokasi) |
| `username` | `VARCHAR(50)` | `UNIQUE, NOT NULL` | Nama login (`kasir_restart`, `barista_pusat`, `owner_kanovi`) |
| `name` | `VARCHAR(100)` | `NOT NULL` | Nama tampilan |
| `email` | `VARCHAR(120)` | `UNIQUE, NOT NULL` | Email contoh (non-pribadi) |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash bcrypt/argon2 Laravel |
| `role` | `ENUM('kasir','barista','pemilik')` | `NOT NULL` | Peran otorisasi |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT 1` | Status aktif akun |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar Laravel |

### 3.3 `menus`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID internal menu |
| `code` | `VARCHAR(32)` | `UNIQUE, NOT NULL` | Kode menu (`MNU-01`..`MNU-06`) |
| `name` | `VARCHAR(120)` | `NOT NULL` | Nama menu |
| `category` | `VARCHAR(50)` | `NOT NULL` | Kategori (`Kopi`, `Non-Kopi`, `Makanan`) |
| `price` | `BIGINT UNSIGNED` | `NOT NULL` | Harga satuan dalam Rupiah bulat |
| `is_available` | `BOOLEAN` | `NOT NULL, DEFAULT 1` | Ketersediaan di katalog kasir |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar Laravel |

### 3.4 `ingredients`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID internal bahan baku |
| `code` | `VARCHAR(32)` | `UNIQUE, NOT NULL` | Kode bahan (`BHN-01`..`BHN-06`) |
| `name` | `VARCHAR(120)` | `NOT NULL` | Nama bahan |
| `unit` | `ENUM('g','ml','pcs')` | `NOT NULL` | Satuan tetap bahan |
| `current_stock` | `DECIMAL(12,2)` | `NOT NULL, DEFAULT 0` | Saldo terkini (dikunci dengan `FOR UPDATE` saat mutasi) |
| `min_threshold` | `DECIMAL(12,2)` | `NOT NULL, DEFAULT 0` | Ambang peringatan (`alert_active` bila `current_stock <= min_threshold`) |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar Laravel |

### 3.5 `menu_recipes`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID baris resep |
| `menu_id` | `BIGINT UNSIGNED` | `FK -> menus.id, NOT NULL` | Menu terkait (`ON DELETE CASCADE`) |
| `ingredient_id` | `BIGINT UNSIGNED` | `FK -> ingredients.id, NOT NULL` | Bahan terkait (`ON DELETE RESTRICT`) |
| `quantity_required` | `DECIMAL(12,2)` | `NOT NULL, CHECK > 0` | Takaran bahan per 1 porsi menu (dalam satuan `ingredients.unit`) |
| *(index)* | `UNIQUE(menu_id, ingredient_id)` | `UNIQUE` | Mencegah bahan tercatat ganda pada satu menu |

### 3.6 `orders`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID internal pesanan |
| `client_order_id` | `VARCHAR(64)` | `UNIQUE, NOT NULL` | ID pesanan tetap dari kasir (`ORD-01`..`ORD-10`) untuk idempotensi |
| `location_id` | `BIGINT UNSIGNED` | `FK -> locations.id, NOT NULL` | Lokasi asal pesanan (`LOC-RESTART`) |
| `cashier_id` | `BIGINT UNSIGNED` | `FK -> users.id, NOT NULL` | Kasir pembuat pesanan |
| `order_status` | `ENUM('pending_payment','received','in_progress','ready','cancelled')` | `NOT NULL` | Status pesanan pada alur antrean |
| `total_amount` | `BIGINT UNSIGNED` | `NOT NULL` | Total harga seluruh item (Rupiah) |
| `queued_at` | `TIMESTAMP` | `NULL, INDEX` | Waktu masuk antrean Pusat (dasar pengurutan FIFO barista) |
| `ready_at` | `TIMESTAMP` | `NULL` | Waktu pesanan ditandai `ready` |
| `cancelled_at` | `TIMESTAMP` | `NULL` | Waktu pesanan dibatalkan |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar Laravel |

### 3.7 `order_items`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID baris detail item |
| `order_id` | `BIGINT UNSIGNED` | `FK -> orders.id, NOT NULL` | Pesanan induk (`ON DELETE RESTRICT`) |
| `menu_id` | `BIGINT UNSIGNED` | `FK -> menus.id, NOT NULL` | Referensi menu (`ON DELETE RESTRICT`) |
| `menu_name_snapshot` | `VARCHAR(120)` | `NOT NULL` | Salinan nama menu saat transaksi (menjaga riwayat jika menu diubah) |
| `qty` | `INT UNSIGNED` | `NOT NULL, CHECK >= 1` | Jumlah porsi dipesan |
| `unit_price_snapshot` | `BIGINT UNSIGNED` | `NOT NULL` | Salinan harga satuan saat transaksi |
| `subtotal` | `BIGINT UNSIGNED` | `NOT NULL` | Hasil `qty * unit_price_snapshot` |

### 3.8 `payments`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID internal pembayaran |
| `order_id` | `BIGINT UNSIGNED` | `FK -> orders.id, UNIQUE, NOT NULL` | 1 pesanan = 1 catatan pembayaran |
| `transaction_code` | `VARCHAR(64)` | `UNIQUE, NOT NULL` | Kode transaksi resmi (`TRX-T01`, `TRX-Q01`) |
| `payment_method` | `ENUM('cash','qris_manual')` | `NOT NULL` | Metode pembayaran |
| `payment_status` | `ENUM('pending','paid','cancelled')` | `NOT NULL, INDEX` | Status pembayaran |
| `amount` | `BIGINT UNSIGNED` | `NOT NULL` | Nominal yang harus dibayar (`= orders.total_amount`) |
| `cash_received` | `BIGINT UNSIGNED` | `NULL` | Nominal tunai diterima (`>= amount` bila `cash`, `NULL` bila `qris_manual`) |
| `change_amount` | `BIGINT UNSIGNED` | `NULL` | Kembalian (`cash_received - amount` bila `cash`, `NULL` bila `qris_manual`) |
| `confirmed_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Kasir yang mengonfirmasi |
| `confirmed_at` | `TIMESTAMP` | `NULL, INDEX` | Waktu konfirmasi pembayaran |
| `cancelled_by` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Kasir yang membatalkan |
| `cancelled_at` | `TIMESTAMP` | `NULL` | Waktu pembatalan |
| `cancel_reason` | `VARCHAR(255)` | `NULL` | Alasan pembatalan wajib saat `cancelled` |
| `created_at` / `updated_at` | `TIMESTAMP` | `NULL` | Timestamp standar Laravel |

### 3.9 `stock_mutations` *(Append-Only / Tidak Pernah Dihapus)*
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID baris mutasi |
| `mutation_key` | `VARCHAR(120)` | `UNIQUE, NOT NULL` | Kunci idempotensi `{transaction_code}:{ingredient_code}:{mutation_type}` |
| `ingredient_id` | `BIGINT UNSIGNED` | `FK -> ingredients.id, NOT NULL, INDEX` | Bahan yang berubah saldonya |
| `payment_id` | `BIGINT UNSIGNED` | `FK -> payments.id, NULL, INDEX` | Tautan ke transaksi sumber (`NULL` hanya untuk `adjustment`) |
| `mutation_type` | `ENUM('usage','cancel_correction','adjustment')` | `NOT NULL` | Jenis mutasi |
| `delta` | `DECIMAL(12,2)` | `NOT NULL` | Perubahan saldo (`< 0` untuk `usage`, `> 0` untuk `cancel_correction`) |
| `balance_before` | `DECIMAL(12,2)` | `NOT NULL` | Saldo bahan tepat sebelum mutasi |
| `balance_after` | `DECIMAL(12,2)` | `NOT NULL` | Saldo bahan tepat sesudah mutasi (`balance_before + delta`) |
| `actor_id` | `BIGINT UNSIGNED` | `FK -> users.id, NOT NULL` | Pengguna yang memicu mutasi |
| `note` | `VARCHAR(255)` | `NULL` | Keterangan mutasi (mis. `Pemakaian TRX-T10` / `Koreksi batal TRX-T10`) |
| `created_at` | `TIMESTAMP` | `NOT NULL, INDEX` | Waktu pencatatan mutasi |

### 3.10 `audit_logs` *(Append-Only)*
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` | ID log audit |
| `actor_id` | `BIGINT UNSIGNED` | `FK -> users.id, NULL` | Pelaku aksi (`NULL` bila gagal login) |
| `action` | `VARCHAR(80)` | `NOT NULL, INDEX` | Nama aksi (`order.create`, `payment.confirm`, `payment.cancel`, `queue.update`, `auth.denied`) |
| `entity_type` | `VARCHAR(50)` | `NOT NULL` | Nama tabel/entitas terdampak |
| `entity_id` | `VARCHAR(64)` | `NOT NULL` | Kode/ID entitas terdampak |
| `payload_summary` | `JSON` | `NULL` | Ringkasan perubahan non-rahasia |
| `created_at` | `TIMESTAMP` | `NOT NULL, INDEX` | Waktu kejadian |

---

## 4. Perubahan Data per Skenario Siklus Hidup Transaksi

Seluruh operasi penulisan di bawah ini wajib dijalankan dalam **satu transaksi basis data atomik (`DB::transaction`)**. Bila salah satu langkah gagal, seluruh perubahan di-*rollback*.

### 4.1 Saat Pesanan QRIS Dibuat (Status `pending`)
1. `orders`: `INSERT` 1 baris dengan `client_order_id` unik, `order_status = 'pending_payment'`, `queued_at = NULL`.
2. `order_items`: `INSERT` seluruh item beserta *snapshot* nama dan harga.
3. `payments`: `INSERT` 1 baris dengan `payment_method = 'qris_manual'`, `payment_status = 'pending'`, `confirmed_at = NULL`.
4. `ingredients` & `stock_mutations`: **TIDAK ADA PERUBAHAN** (stok belum dipotong).
5. `audit_logs`: `INSERT` aksi `order.create_pending`.

### 4.2 Saat Pembayaran Dikonfirmasi (`paid` — Tunai Langsung atau Konfirmasi Manual QRIS)
1. Validasi: pastikan `payments.payment_status != 'cancelled'`. Jika sudah `'paid'`, langsung masuk jalur **idempoten** (Bagian 4.3).
2. `payments`: `UPDATE payment_status = 'paid'`, `confirmed_by = actor_id`, `confirmed_at = NOW()`.
3. `orders`: `UPDATE order_status = 'received'`, `queued_at = NOW()`.
4. `ingredients`: agregasi total kebutuhan per `ingredient_id` dari `order_items × menu_recipes`, lalu kunci baris secara terurut:
   `SELECT * FROM ingredients WHERE id IN (...) ORDER BY id ASC FOR UPDATE` (mencegah *deadlock* dan *race condition* pada uji stok serentak `#37`).
5. Validasi kecukupan saldo, lalu untuk setiap bahan:
   - Hitung `balance_after = current_stock - needed_qty`.
   - `INSERT INTO stock_mutations` dengan `mutation_key = "{transaction_code}:{ingredient_code}:usage"`, `mutation_type = 'usage'`, `delta = -needed_qty`, `balance_before`, `balance_after`.
   - `UPDATE ingredients SET current_stock = balance_after`.
6. `audit_logs`: `INSERT` aksi `payment.confirm`.

### 4.3 Saat Dikirim Ulang atau Dikonfirmasi Ulang (*Idempotent Replay*)
- **Kirim ulang pesanan (`POST /api/v1/orders` dengan `client_order_id` yang sama):**
  - Query menemukan baris `orders` dengan `client_order_id` tersebut sudah ada.
  - Sistem **tidak** menjalankan `INSERT` ke `orders`, `order_items`, `payments`, maupun `stock_mutations`.
  - Mengembalikan data transaksi yang sudah tersimpan (`200 OK`, `"idempotent_replay": true`).
- **Konfirmasi ulang QRIS (`POST /api/v1/payments/{code}/confirm` saat `payment_status = 'paid'`):**
  - Sistem mendeteksi `payment_status` sudah `'paid'` (dan `UNIQUE stock_mutations.mutation_key` menjadi pengaman lapis kedua di level DB).
  - **0 baris** berubah di `payments`, `orders`, `ingredients`, dan `stock_mutations`.
  - Mengembalikan respons `200 OK` dengan `"idempotent_replay": true`.

### 4.4 Saat Pembayaran Dibatalkan (`cancelled`)
1. Validasi: bila `payments.payment_status = 'cancelled'`, tolak dengan **`409 Conflict`** (koreksi tidak boleh tercatat dua kali).
2. `payments`: `UPDATE payment_status = 'cancelled'`, `cancelled_by = actor_id`, `cancelled_at = NOW()`, `cancel_reason = reason`.
3. `orders`: `UPDATE order_status = 'cancelled'`, `cancelled_at = NOW()` (barista tidak dapat lagi memproses pesanan ini).
4. Bila status sebelumnya adalah **`paid`**:
   - Ambil seluruh baris `stock_mutations` milik `payment_id` dengan `mutation_type = 'usage'`.
   - Kunci baris `ingredients` terkait (`ORDER BY id ASC FOR UPDATE`).
   - Untuk setiap baris `usage` (dengan `restore_qty = ABS(delta)`):
     - Hitung `balance_after = current_stock + restore_qty`.
     - `INSERT INTO stock_mutations` dengan `mutation_key = "{transaction_code}:{ingredient_code}:cancel_correction"`, `mutation_type = 'cancel_correction'`, `delta = +restore_qty`, `balance_before`, `balance_after`.
     - `UPDATE ingredients SET current_stock = balance_after`.
   - **Baris `usage` awal tidak dihapus atau ditimpa**, sehingga seluruh riwayat tetap dapat diaudit.
5. Bila status sebelumnya adalah **`pending`**: tidak ada mutasi koreksi karena stok belum pernah dipotong.
6. `audit_logs`: `INSERT` aksi `payment.cancel`.

---

## 5. Contoh Nyata Saldo Bahan Sebelum, Sesudah Transaksi, dan Koreksi Pembatalan

Menggunakan data uji acuan **`TRX-T10` (`ORD-09`)** dari [`docs/katalog-skenario-penerimaan.md`](katalog-skenario-penerimaan.md):
- **Rincian item:** `2x Kopi Susu Gula Aren` (`MNU-02`, @ Rp 25.000) + `1x Butter Croissant` (`MNU-05`, @ Rp 22.000)
- **Total transaksi:** **Rp 72.000** (Metode: `cash`)
- **Kebutuhan bahan berdasarkan resep:**
  - `BHN-01` (Biji Kopi Espresso): $2 \times 18\text{ g} = 36\text{ g}$
  - `BHN-02` (Susu Fresh Milk): $2 \times 150\text{ ml} = 300\text{ ml}$
  - `BHN-03` (Sirup Gula Aren): $2 \times 25\text{ ml} = 50\text{ ml}$
  - `BHN-05` (Cup Plastik 16oz): $2 \times 1\text{ pcs} = 2\text{ pcs}$
  - `BHN-06` (Butter Croissant): $1 \times 1\text{ pcs} = 1\text{ pcs}$

### 5.1 Tabel Perbandingan Saldo Bahan per Tahap (Dari Kondisi Saldo Awal Acuan)

| ID Bahan | Nama Bahan | Satuan | (1) Saldo Sebelum `TRX-T10` | (2) Mutasi `usage` (Terkonfirmasi) | (3) Saldo Sesudah Konfirmasi *(dan Kirim Ulang)* | (4) Mutasi `cancel_correction` (Dibatalkan) | (5) Saldo Akhir Sesudah Koreksi | Dampak Neto |
|---|---|---|---:|---:|---:|---:|---:|---:|
| `BHN-01` | Biji Kopi Espresso | `g` | 1000,00 | -36,00 | **964,00** | +36,00 | **1000,00** | 0,00 |
| `BHN-02` | Susu Fresh Milk | `ml` | 4000,00 | -300,00 | **3700,00** | +300,00 | **4000,00** | 0,00 |
| `BHN-03` | Sirup Gula Aren | `ml` | 1000,00 | -50,00 | **950,00** | +50,00 | **1000,00** | 0,00 |
| `BHN-05` | Cup Plastik 16oz | `pcs` | 50,00 | -2,00 | **48,00** | +2,00 | **50,00** | 0,00 |
| `BHN-06` | Butter Croissant | `pcs` | 20,00 | -1,00 | **19,00** | +1,00 | **20,00** | 0,00 |

### 5.2 Contoh Baris Tersimpan pada Tabel `stock_mutations` untuk `TRX-T10`

| `mutation_key` (`UNIQUE`) | `ingredient_id` | `mutation_type` | `delta` | `balance_before` | `balance_after` | `note` |
|---|---|---|---:|---:|---:|---|
| `TRX-T10:BHN-01:usage` | `BHN-01` | `usage` | -36,00 | 1000,00 | 964,00 | Pemakaian resep TRX-T10 (ORD-09) |
| `TRX-T10:BHN-02:usage` | `BHN-02` | `usage` | -300,00 | 4000,00 | 3700,00 | Pemakaian resep TRX-T10 (ORD-09) |
| `TRX-T10:BHN-03:usage` | `BHN-03` | `usage` | -50,00 | 1000,00 | 950,00 | Pemakaian resep TRX-T10 (ORD-09) |
| `TRX-T10:BHN-05:usage` | `BHN-05` | `usage` | -2,00 | 50,00 | 48,00 | Pemakaian resep TRX-T10 (ORD-09) |
| `TRX-T10:BHN-06:usage` | `BHN-06` | `usage` | -1,00 | 20,00 | 19,00 | Pemakaian resep TRX-T10 (ORD-09) |
| `TRX-T10:BHN-01:cancel_correction` | `BHN-01` | `cancel_correction` | +36,00 | 964,00 | 1000,00 | Koreksi pembatalan TRX-T10 (ORD-09) |
| `TRX-T10:BHN-02:cancel_correction` | `BHN-02` | `cancel_correction` | +300,00 | 3700,00 | 4000,00 | Koreksi pembatalan TRX-T10 (ORD-09) |
| `TRX-T10:BHN-03:cancel_correction` | `BHN-03` | `cancel_correction` | +50,00 | 950,00 | 1000,00 | Koreksi pembatalan TRX-T10 (ORD-09) |
| `TRX-T10:BHN-05:cancel_correction` | `BHN-05` | `cancel_correction` | +2,00 | 48,00 | 50,00 | Koreksi pembatalan TRX-T10 (ORD-09) |
| `TRX-T10:BHN-06:cancel_correction` | `BHN-06` | `cancel_correction` | +1,00 | 19,00 | 20,00 | Koreksi pembatalan TRX-T10 (ORD-09) |

> **Verifikasi jejak audit:** Seluruh 10 baris tetap tercatat permanen, tertaut ke `payment_id` milik `TRX-T10`, saldo akhir kembali tepat ke saldo awal, dan upaya mengirim ulang maupun membatalkan `TRX-T10` untuk kedua kalinya tertolak otomatis oleh logika layanan serta constraint `UNIQUE(mutation_key)`.
