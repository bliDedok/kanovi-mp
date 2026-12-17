# Arsitektur Sistem dan Kontrak Modul KANOVI POS

**Aktivitas:** `[2.1.1]` Arsitektur dan kontrak modul ([Issue #4](https://github.com/bliDedok/kanovi-mp/issues/4))  
**Status:** Baseline desain untuk implementasi modul (`#6`, `#7`, `#8`, `#10`–`#19`)  
**Acuan terkait:**
- [README Proyek KANOVI](../README.md)
- [Struktur Folder Tim KANOVI POS](struktur-folder-tim.md)
- [Katalog Skenario Penerimaan & Data Uji Acuan](katalog-skenario-penerimaan.md)

---

## 1. Pilihan Teknologi, Lingkungan Demonstrasi, dan Batasan

### 1.1 Pilihan Teknologi & Lingkungan Demo UAS

Untuk demonstrasi UAS, seluruh aplikasi dijalankan sebagai **satu aplikasi web monolit modular** di satu laptop server pada jaringan Wi-Fi lokal (LAN).

| Komponen | Pilihan Teknologi | Alasan Pemilihan | Batasan & Mitigasi |
|---|---|---|---|
| **Backend & Web App** | **Laravel 12 (PHP 8.2+)** | Sesuai struktur folder tim (`docs/struktur-folder-tim.md`), memiliki migrasi DB, Policy/Middleware bawaan, transaksi DB (`DB::transaction`), dan mudah dipindahkan ke shared hosting pasca-UAS. | Seluruh anggota wajib bekerja di satu proyek Laravel pada root repo (dilarang membuat scaffold terpisah). |
| **Basis Data** | **MySQL 8 / MariaDB** (terpusat di laptop server) | Mendukung transaksi ACID, kunci unik (`UNIQUE`), relasi *foreign key*, dan penguncian baris (`SELECT ... FOR UPDATE`) untuk mencegah *race condition* stok. | Satu sumber data tunggal; cadangan dan pemulihan diuji di `#9` dan `#32`. |
| **Antarmuka (UI)** | **Blade + Bootstrap 5** (aset lokal) | Responsif untuk tablet kasir, tablet barista, dan dasbor pemilik tanpa proses build kompleks. | Seluruh file CSS, JS, ikon, dan font wajib disimpan lokal (tanpa CDN) agar tetap jalan saat internet terputus. |
| **Sinkronisasi Restart–Pusat** | **HTTP JSON Polling terukur** (interval 2–3 detik) / *refresh* terkontrol | Stabil di Wi-Fi LAN tanpa memerlukan broker WebSocket terpisah, sekaligus memenuhi target respons input ≤ 3 detik. | Ketergantungan pada koneksi Wi-Fi lokal; kegagalan kirim ditangani dengan tombol **Kirim Ulang** menggunakan ID pesanan tetap. |
| **Cetak Struk** | **Printer Thermal Bluetooth (58mm/80mm)** + **Struk Digital Web** | Kompatibel dengan tablet kasir via layanan cetak perangkat / Web Bluetooth. | Jika Bluetooth terputus, aplikasi wajib menampilkan pesan jelas dan menyediakan **struk digital** serta tombol **Cetak Ulang** tanpa menggandakan transaksi (`#18`, `#36`). |
| **Konfigurasi Lingkungan** | Berkas `.env` terpisah dari kode (`.env.example` di repo) | Memudahkan perpindahan ke lingkungan lain atau evaluasi hosting (mis. Hostinger) setelah UAS. | File `.env`, kredensial, dan data pelanggan asli **dilarang** masuk ke repositori Git. |

### 1.2 Batasan Cakupan Versi UAS
1. **QRIS otomatis** (integrasi payment gateway / webhook otomatis) berada **di luar cakupan UAS** — pembayaran QRIS dikonfirmasi secara **manual** oleh kasir.
2. **Layanan luring penuh (*full offline sync*)** berada **di luar cakupan UAS** — demo berjalan pada Wi-Fi lokal yang aktif (tanpa butuh akses internet publik), dengan laptop server tetap menyala.
3. **Pemasangan di hosting publik (Hostinger)** berada **di luar target rilis demo UAS** dan hanya menjadi opsi evaluasi pasca-UAS.
4. **Target kinerja:** waktu respons setiap aksi utama pada perangkat dan Wi-Fi uji **maksimal 3,0 detik**.

---

## 2. Diagram Arsitektur & Topologi Jaringan Lokal

```mermaid
flowchart LR
    subgraph LAN["Jaringan Wi-Fi Lokal (Tanpa Ketergantungan Internet)"]
        T1["Tablet 1: Kasir (LOC-RESTART)\nBrowser Tablet"]
        PRN["Printer Thermal\nBluetooth"]
        T2["Tablet 2: Barista (LOC-PUSAT)\nBrowser Tablet"]
        OWN["Perangkat 3: Pemilik\nBrowser Laptop/Tablet"]

        subgraph SRV["Laptop Server (Host Lokal)"]
            APP["Aplikasi Web Laravel\n(Blade + Bootstrap 5 Lokal + API Modul)"]
            DB[("MySQL Terpusat\nTransaksi, Antrean, Stok, Audit")]
            ENV["Konfigurasi .env\n(Terpisah dari Kode)"]
        end
    end

    T1 <-->|"HTTP / JSON (LAN)"| APP
    T1 -.->|"Bluetooth"| PRN
    T2 <-->|"HTTP / JSON (LAN)"| APP
    OWN <-->|"HTTP / JSON (LAN)"| APP
    APP <-->|"ACID & Row Lock"| DB
    ENV -.-> APP
```

---

## 3. Alur End-to-End & Modul Penyimpan Perubahan

### 3.1 Diagram Alur Pesanan, Pembayaran, Antrean, Stok, dan Laporan

```mermaid
sequenceDiagram
    actor Kasir as Kasir (LOC-RESTART)
    participant Ord as OrdersController / OrderService
    participant Pay as PaymentsController / PaymentService
    participant Inv as InventoryService
    participant Sync as SyncService / QueueController
    actor Barista as Barista (LOC-PUSAT)
    participant Rec as ReceiptsController
    actor Pemilik as Pemilik (owner_kanovi)
    participant Rep as ReportsController / ReportService

    Kasir->>Ord: Pilih menu & jumlah, kirim pesanan (client_order_id tetap)
    Ord->>Pay: Simpan pesanan & catat pembayaran (cash / qris_manual)

    alt Pembayaran Tunai (cash)
        Pay->>Pay: Status pembayaran = paid (langsung terkonfirmasi)
    else Pembayaran QRIS Manual (qris_manual)
        Pay-->>Kasir: Status pembayaran = pending (belum masuk antrean & belum potong stok)
        Kasir->>Pay: Konfirmasi QRIS manual (idempoten)
        Pay->>Pay: Status pembayaran = paid
    end

    Pay->>Inv: Kurangi stok bahan 1x sesuai resep (lockForUpdate, tipe usage)
    Pay->>Sync: Teruskan pesanan ke antrean Pusat (status = received)
    Sync-->>Barista: Pesanan tampil di antrean Pusat (urut waktu masuk)
    Pay-->>Kasir: Kembalikan transaksi terkonfirmasi & data struk digital

    Kasir->>Rec: Cetak struk Bluetooth / cetak ulang (tanpa ubah penjualan/stok)

    Barista->>Sync: Ubah status received -> in_progress -> ready
    Sync-->>Kasir: Status ready tersinkron ke layar kasir

    opt Pembatalan Transaksi Terkonfirmasi
        Kasir->>Pay: Ajukan pembatalan + alasan
        Pay->>Inv: Catat mutasi koreksi (tipe cancel_correction, neto = 0)
        Pay->>Sync: Ubah status pesanan = cancelled (tidak diproses barista)
    end

    Pemilik->>Rep: Buka dasbor penjualan, mutasi bahan, & peringatan stok
    Rep->>Inv: Ambil saldo terkini & status peringatan (saldo <= ambang)
    Rep-->>Pemilik: Tampilkan rekap dari transaksi paid + mutasi resmi
```

### 3.2 Pemetaan Tahap Alur ke Modul & Penyimpanan Data

Mengacu pada struktur folder resmi di [`docs/struktur-folder-tim.md`](struktur-folder-tim.md):

| Tahap Alur | Controller & Route | Service Penyimpan Perubahan | Tabel / Entitas Utama yang Diubah | Penanggung Jawab |
|---|---|---|---|---|
| **1. Autentikasi, Peran & Audit** | `Auth\*Controller`, `Middleware`, `Policies`, `routes/modules/auth.php` | Middleware peran + Audit logger | `users`, `locations`, `audit_logs` | Troy (`#10`, `#33`) |
| **2. Katalog Menu** | `Catalog\*Controller`, `routes/modules/cashier.php` | Read-only dari Model `Menu` & `Recipe` | `menus`, `menu_recipes` (baca) | Theo (`#11`) |
| **3. Pesanan & Perhitungan Total** | `Orders\*Controller`, `routes/modules/cashier.php` | `Services\Orders\OrderService` | `orders`, `order_items` | Theo (`#12`) |
| **4. Pembayaran, Konfirmasi QRIS & Batal** | `Payments\*Controller`, `routes/modules/payments.php` | `Services\Payments\PaymentService` (orkestrator transaksi DB) | `payments`, `orders` (status), `audit_logs` | Troy (`#13`, `#35`) |
| **5. Mutasi Stok & Peringatan** | Dipanggil oleh `PaymentService` & `ReportsController` | `Services\Inventory\InventoryService` | `ingredients`, `stock_mutations` | Paul (`#15`, `#17`, `#37`) |
| **6. Antrean & Sinkronisasi Pusat–Restart** | `Queue\*Controller`, `routes/modules/barista.php` | `Services\Sync\SyncService` | `orders` (`order_status`, `queued_at`, `ready_at`), `audit_logs` | Theo (`#14`) & Troy (`#16`, `#34`) |
| **7. Struk Digital & Cetak Ulang** | `Receipts\*Controller`, `routes/modules/cashier.php` | Read-only transaksi + log cetak opsional | `orders`, `order_items`, `payments` (baca), `audit_logs` | Theo (`#18`, `#36`) |
| **8. Laporan & Rekonsiliasi** | `Reports\*Controller`, `routes/modules/owner.php` | `Services\Reports\ReportService` | Membaca `payments` (`paid`/`cancelled`/`pending`), `stock_mutations`, `ingredients` | Dedy (`#19`, `#35`) |

> **Prinsip kepemilikan tunggal (*single source of truth*):**
> - Perubahan saldo bahan **hanya** boleh dilakukan melalui `InventoryService` di dalam transaksi basis data yang sama dengan konfirmasi/pembatalan pada `PaymentService`.
> - `ReportService` **hanya** menghitung rekap dari tabel `payments` dan `stock_mutations` di basis data — tidak pernah menghitung dari *state* tampilan kasir.

---

## 4. Kesepakatan Kontrak Data & Aturan Konsistensi

### 4.1 ID Pesanan Tetap & Kunci Idempotensi

| Field | Format Contoh | Sifat di Basis Data | Fungsi |
|---|---|---|---|
| `client_order_id` | `ORD-01` atau `ORD-20261221-0001` (dibangkitkan klien/kasir sebelum kirim) | `UNIQUE NOT NULL` pada tabel `orders` | Menjamin **pengiriman ulang** dengan ID yang sama tidak pernah membuat pesanan kedua. |
| `transaction_code` | `TRX-T01`, `TRX-Q01` | `UNIQUE NOT NULL` pada tabel `payments` | Identitas unik pembayaran pada riwayat, struk, rekonsiliasi, dan mutasi stok. |
| `mutation_key` | `{transaction_code}:{ingredient_code}:{type}` (mis. `TRX-T01:BHN-01:usage`) | `UNIQUE NOT NULL` pada tabel `stock_mutations` | Menjamin setiap transaksi hanya memotong stok **1 kali** dan koreksi pembatalan hanya tercatat **1 kali**. |

### 4.2 Enum Status Resmi yang Disepakati

| Domain | Nilai Enum (Sistem) | Label Tampilan (ID) | Aturan Transisi |
|---|---|---|---|
| **Metode Pembayaran** (`payment_method`) | `cash`, `qris_manual` | `Tunai`, `QRIS Manual` | Ditetapkan saat transaksi dibuat; tidak dapat diubah setelah `paid`. |
| **Status Pembayaran** (`payment_status`) | `pending`, `paid`, `cancelled` | `Menunggu`, `Terkonfirmasi`, `Dibatalkan` | `cash`: langsung `paid`. `qris_manual`: `pending` → `paid`. Pembatalan hanya dari `paid` → `cancelled` (atau `pending` → `cancelled` tanpa mutasi stok). |
| **Status Pesanan** (`order_status`) | `pending_payment`, `received`, `in_progress`, `ready`, `cancelled` | `Menunggu Pembayaran`, `Diterima`, `Diproses`, `Siap Diambil`, `Dibatalkan` | `pending_payment` tidak tampil di antrean Pusat. Setelah `paid`, otomatis menjadi `received` → `in_progress` → `ready`. Jika dibatalkan, menjadi `cancelled` dan terkunci dari pemrosesan barista. |
| **Jenis Mutasi Stok** (`mutation_type`) | `usage`, `cancel_correction`, `adjustment` | `PEMAKAIAN`, `KOREKSI_BATAL`, `PENYESUAIAN` | `usage` bernilai negatif (`-qty`); `cancel_correction` bernilai positif (`+qty`) dan tertaut ke `transaction_code` yang sama. |

### 4.3 Aturan Konfirmasi QRIS Manual, Kirim Ulang, Pembatalan, dan Konkurensi

1. **QRIS Manual (`pending` → `paid`):**
   - Saat kasir memilih `qris_manual`, pesanan disimpan dengan `payment_status = pending` dan `order_status = pending_payment`.
   - Selama masih `pending`: **tidak** masuk antrean Pusat, **tidak** mengurangi stok, dan **tidak** masuk total penjualan bersih.
   - Setelah kasir mengecek bukti bayar dan menekan **Konfirmasi QRIS**, `PaymentService` menjalankan transaksi DB atomik: ubah `payment_status = paid`, ubah `order_status = received`, panggil `InventoryService::deductForTransaction()`, catat `audit_logs`.
2. **Aturan Kirim Ulang (*Idempotency*):**
   - Jika `POST /api/v1/orders` menerima `client_order_id` yang sudah ada di basis data dengan payload yang sama, server **tidak** membuat pesanan baru, melainkan mengembalikan **`200 OK`** dengan data pesanan/pembayaran yang sudah tersimpan beserta `"idempotent_replay": true`.
   - Jika `POST /api/v1/payments/{transaction_code}/confirm` dipanggil ulang untuk transaksi yang sudah `paid`, server mengembalikan **`200 OK`** dengan `"idempotent_replay": true` tanpa membuat pembayaran kedua maupun potongan stok kedua.
3. **Aturan Pembatalan:**
   - Pembatalan transaksi `paid` wajib menyertakan `reason` (alasan pembatalan) dan dijalankan dalam transaksi DB atomik: `payment_status = cancelled`, `order_status = cancelled`, `InventoryService::recordCancellationCorrection()` (membuat baris `cancel_correction` tanpa menghapus baris `usage` awal), dan `audit_logs`.
   - Jika pembatalan dipanggil ulang pada transaksi yang sudah `cancelled`, server menolak dengan **`409 Conflict`** agar koreksi tidak tercatat dua kali.
4. **Aturan Stok Serentak (`#37`):**
   - `InventoryService` mengunci baris `ingredients` yang terlibat dengan urutan `id` menaik menggunakan `SELECT ... FOR UPDATE` (`lockForUpdate()`) di dalam `DB::transaction()` sehingga dua transaksi paralel (`TRX-Q07` dan `TRX-Q08`) tidak saling menimpa saldo.
5. **Aturan Peringatan Stok (`#17`):**
   - Status peringatan aktif bila `current_stock <= min_threshold` (tepat pada ambang maupun di bawah ambang). Peringatan otomatis hilang bila `current_stock > min_threshold`.

### 4.4 Matriks Hak Akses per Peran (`Policies` & `Middleware`)

| Aksi / Endpoint | `kasir` (`LOC-RESTART`) | `barista` (`LOC-PUSAT`) | `pemilik` (`owner_kanovi`) |
|---|:---:|:---:|:---:|
| Lihat katalog menu & buat pesanan | Izinkan | Tolak (`403`) | Tolak (`403`) |
| Catat bayar tunai, konfirmasi QRIS manual, batalkan transaksi | Izinkan | Tolak (`403`) | Tolak (`403`) |
| Lihat struk digital & cetak ulang | Izinkan | Tolak (`403`) | Izinkan (baca) |
| Lihat status antrean (read-only) | Izinkan | Izinkan | Izinkan |
| Ubah status antrean (`received` → `in_progress` → `ready`) | Tolak (`403`) | Izinkan | Tolak (`403`) |
| Lihat laporan penjualan, rekonsiliasi, mutasi & peringatan stok | Tolak (`403`) | Tolak (`403`) | Izinkan |
| Ubah ambang batas stok / lihat log audit | Tolak (`403`) | Tolak (`403`) | Izinkan |

---

## 5. Kontrak Modul: Contoh Permintaan, Respons Sukses, dan Respons Gagal

### 5.1 Konvensi Standar Amplop JSON & Kode HTTP

- **Sukses:** `200 OK` (baca / aksi idempoten / pembaruan) atau `201 Created` (sumber daya baru) dengan format:
  `{ "success": true, "message": "...", "data": { ... }, "meta": { ... } }`
- **Gagal:**
  - `401 Unauthorized` — belum login / sesi habis.
  - `403 Forbidden` — peran tidak memiliki hak akses (dicatat di `audit_logs`, data tidak berubah).
  - `404 Not Found` — ID pesanan / transaksi tidak ditemukan.
  - `409 Conflict` — pelanggaran transisi status (mis. membatalkan transaksi yang sudah batal, atau memproses pesanan `cancelled`).
  - `422 Unprocessable Entity` — validasi input gagal (mis. jumlah item ≤ 0, menu tidak valid, nominal tunai kurang).
  - `500 Internal Server Error` — kegagalan sistem internal (transaksi DB di-*rollback* penuh).

---

### 5.2 Modul Pesanan & Pembayaran (`OrdersController` + `PaymentsController`)

#### A. Buat Pesanan & Bayar Tunai — `POST /api/v1/orders` (Contoh `ORD-01` / `TRX-T01`)

**Permintaan:**
```json
{
  "client_order_id": "ORD-01",
  "location_code": "LOC-RESTART",
  "payment_method": "cash",
  "cash_received": 50000,
  "items": [
    { "menu_code": "MNU-01", "qty": 1 }
  ]
}
```

**Respons Sukses (`201 Created`):**
```json
{
  "success": true,
  "message": "Pesanan tunai berhasil dikonfirmasi dan dikirim ke antrean Pusat.",
  "data": {
    "order_code": "ORD-01",
    "transaction_code": "TRX-T01",
    "location_code": "LOC-RESTART",
    "payment_method": "cash",
    "payment_status": "paid",
    "order_status": "received",
    "total_amount": 20000,
    "cash_received": 50000,
    "change_amount": 30000,
    "cashier_username": "kasir_restart",
    "confirmed_at": "2026-12-21T09:05:12+08:00",
    "items": [
      { "menu_code": "MNU-01", "name": "Americano Iced", "qty": 1, "unit_price": 20000, "subtotal": 20000 }
    ],
    "stock_mutations_recorded": 2
  },
  "meta": {
    "idempotent_replay": false
  }
}
```

#### B. Kirim Ulang Pesanan dengan ID Sama (Idempoten) — `POST /api/v1/orders` (Contoh `ORD-03` / `TRX-T03`)

Jika kasir mengirim ulang `ORD-03` karena jaringan Wi-Fi sempat tersendat, server mendeteksi `client_order_id = "ORD-03"` sudah tersimpan:

**Respons Sukses Idempoten (`200 OK`):**
```json
{
  "success": true,
  "message": "Pesanan sudah tercatat sebelumnya; tidak ada duplikasi yang dibuat.",
  "data": {
    "order_code": "ORD-03",
    "transaction_code": "TRX-T03",
    "payment_method": "cash",
    "payment_status": "paid",
    "order_status": "received",
    "total_amount": 50000
  },
  "meta": {
    "idempotent_replay": true
  }
}
```

#### C. Buat Pesanan QRIS Manual (Status Awal `pending`) — `POST /api/v1/orders` (Contoh `ORD-06` / `TRX-Q01`)

**Permintaan:**
```json
{
  "client_order_id": "ORD-06",
  "location_code": "LOC-RESTART",
  "payment_method": "qris_manual",
  "items": [
    { "menu_code": "MNU-02", "qty": 1 }
  ]
}
```

**Respons Sukses (`201 Created`):**
```json
{
  "success": true,
  "message": "Pesanan QRIS dibuat dengan status menunggu konfirmasi manual kasir.",
  "data": {
    "order_code": "ORD-06",
    "transaction_code": "TRX-Q01",
    "payment_method": "qris_manual",
    "payment_status": "pending",
    "order_status": "pending_payment",
    "total_amount": 25000,
    "queued_to_pusat": false,
    "stock_mutations_recorded": 0
  },
  "meta": {
    "idempotent_replay": false
  }
}
```

#### D. Respons Gagal Validasi (`422 Unprocessable Entity`)

```json
{
  "success": false,
  "message": "Data pesanan tidak valid.",
  "errors": {
    "items.0.qty": ["Jumlah item minimal 1."],
    "cash_received": ["Nominal tunai yang diterima kurang dari total pembayaran."]
  }
}
```

---

### 5.3 Modul Konfirmasi QRIS Manual & Pembatalan (`PaymentsController`)

#### A. Konfirmasi QRIS Manual — `POST /api/v1/payments/{transaction_code}/confirm` (Contoh `TRX-Q01`)

**Permintaan:**
```json
{
  "confirmation_note": "Bukti transfer QRIS Rp 25.000 telah diperiksa kasir"
}
```

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Pembayaran QRIS dikonfirmasi. Pesanan masuk antrean Pusat dan stok dikurangi.",
  "data": {
    "transaction_code": "TRX-Q01",
    "order_code": "ORD-06",
    "payment_status": "paid",
    "order_status": "received",
    "confirmed_by": "kasir_restart",
    "confirmed_at": "2026-12-21T09:12:04+08:00",
    "stock_mutations_recorded": 4
  },
  "meta": {
    "idempotent_replay": false
  }
}
```
*(Catatan: jika dipanggil ulang untuk `TRX-Q02` yang sudah `paid`, server mengembalikan `200 OK` dengan `"idempotent_replay": true` dan tidak menambah pembayaran maupun mutasi stok.)*

#### B. Respons Gagal Hak Akses (`403 Forbidden`) — Misal Barista Mencoba Mengonfirmasi Pembayaran

```json
{
  "success": false,
  "message": "Akses ditolak. Peran barista tidak memiliki wewenang mengonfirmasi pembayaran.",
  "errors": {
    "authorization": ["Hanya peran kasir yang diizinkan melakukan konfirmasi pembayaran."]
  }
}
```

#### C. Pembatalan Transaksi Terkonfirmasi — `POST /api/v1/payments/{transaction_code}/cancel` (Contoh `TRX-T10`)

**Permintaan:**
```json
{
  "reason": "Pelanggan membatalkan pesanan sebelum diracik"
}
```

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Transaksi dibatalkan. Mutasi koreksi stok tercatat dan antrean diperbarui.",
  "data": {
    "transaction_code": "TRX-T10",
    "order_code": "ORD-09",
    "payment_status": "cancelled",
    "order_status": "cancelled",
    "cancelled_by": "kasir_restart",
    "cancelled_at": "2026-12-21T09:20:45+08:00",
    "reason": "Pelanggan membatalkan pesanan sebelum diracik",
    "correction_mutations_recorded": 5
  }
}
```

#### D. Respons Gagal Pembatalan Berulang (`409 Conflict`)

```json
{
  "success": false,
  "message": "Transaksi TRX-T10 sudah berstatus dibatalkan; koreksi stok tidak dapat dicatat dua kali.",
  "errors": {
    "status": ["TRANSITION_NOT_ALLOWED"]
  }
}
```

---

### 5.4 Modul Antrean & Sinkronisasi Pusat–Restart (`QueueController` + `SyncService`)

#### A. Ambil Daftar Antrean Pusat — `GET /api/v1/queue?location=LOC-PUSAT`

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Daftar antrean berhasil dimuat.",
  "data": [
    {
      "order_code": "ORD-01",
      "origin_location": "LOC-RESTART",
      "order_status": "received",
      "queued_at": "2026-12-21T09:05:12+08:00",
      "items": [
        { "menu_code": "MNU-01", "name": "Americano Iced", "qty": 1 }
      ]
    }
  ],
  "meta": {
    "server_time": "2026-12-21T09:05:15+08:00",
    "count": 1
  }
}
```
*(Pesanan dengan `order_status = pending_payment` tidak pernah dikirim ke daftar antrean Pusat.)*

#### B. Perbarui Status Pesanan oleh Barista — `PATCH /api/v1/queue/{order_code}/status`

**Permintaan:**
```json
{
  "order_status": "in_progress"
}
```

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Status pesanan ORD-01 diperbarui menjadi Diproses.",
  "data": {
    "order_code": "ORD-01",
    "previous_status": "received",
    "order_status": "in_progress",
    "updated_by": "barista_pusat",
    "updated_at": "2026-12-21T09:06:30+08:00"
  }
}
```

#### C. Respons Gagal Transisi Status (`409 Conflict`) — Misal Memproses Pesanan Batal (`ORD-09`)

```json
{
  "success": false,
  "message": "Pesanan ORD-09 telah dibatalkan dan tidak dapat diproses.",
  "errors": {
    "order_status": ["ORDER_ALREADY_CANCELLED"]
  }
}
```

---

### 5.5 Modul Struk Digital & Cetak Ulang (`ReceiptsController`)

#### Ambil Struk Digital / Cetak Ulang — `GET /api/v1/receipts/{transaction_code}` & `POST /api/v1/receipts/{transaction_code}/reprint`

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Data struk siap dicetak ulang tanpa mengubah penjualan atau mutasi stok.",
  "data": {
    "transaction_code": "TRX-T09",
    "order_code": "ORD-T09",
    "printed_at": "2026-12-21T09:35:00+08:00",
    "is_reprint": true,
    "payment_method": "cash",
    "payment_status": "paid",
    "total_amount": 56000,
    "items": [
      { "name": "Caffe Latte Iced", "qty": 2, "unit_price": 28000, "subtotal": 56000 }
    ]
  }
}
```

---

### 5.6 Modul Laporan & Peringatan Stok Pemilik (`ReportsController` + `InventoryService`)

#### A. Ringkasan Penjualan & Rekonsiliasi — `GET /api/v1/owner/reports/summary?from=2026-12-21&to=2026-12-21`

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Rekap penjualan berhasil dimuat dari transaksi terkonfirmasi.",
  "data": {
    "period": { "from": "2026-12-21", "to": "2026-12-21" },
    "by_method": {
      "cash": { "paid_count": 9, "paid_total": 452000, "cancelled_count": 1, "cancelled_total": 72000 },
      "qris_manual": { "paid_count": 8, "paid_total": 417000, "pending_count": 1, "pending_total": 56000, "cancelled_count": 1, "cancelled_total": 52000 }
    },
    "grand_total_paid": { "count": 17, "amount": 869000 }
  }
}
```

#### B. Status Persediaan & Peringatan Stok — `GET /api/v1/owner/inventory/alerts`

**Respons Sukses (`200 OK`):**
```json
{
  "success": true,
  "message": "Status persediaan dan peringatan stok berhasil dimuat.",
  "data": [
    { "ingredient_code": "BHN-02", "name": "Susu Fresh Milk", "unit": "ml", "current_stock": 520, "min_threshold": 1000, "alert_active": true, "condition": "below_threshold" },
    { "ingredient_code": "BHN-04", "name": "Bubuk Matcha", "unit": "g", "current_stock": 210, "min_threshold": 210, "alert_active": true, "condition": "at_threshold" },
    { "ingredient_code": "BHN-05", "name": "Cup Plastik 16oz", "unit": "pcs", "current_stock": 21, "min_threshold": 25, "alert_active": true, "condition": "below_threshold" }
  ]
}
```

---

## 6. Daftar Periksa Peninjauan Antaranggota

Sesuai titik serah pada [`docs/struktur-folder-tim.md`](struktur-folder-tim.md), dokumen ini menjadi rujukan bersama dan ditinjau oleh:

- [ ] **Tim Basis Data & Persediaan (Paul — `#6`, `#8`, `#15`, `#17`):** verifikasi kunci unik (`client_order_id`, `transaction_code`, `mutation_key`), enum status, aturan `lockForUpdate()`, dan ambang peringatan `<=`.
- [ ] **Tim Antarmuka, Antrean & Struk (Theo — `#5`, `#11`, `#12`, `#14`, `#18`):** verifikasi payload pesanan/antrean/struk, penanganan status `pending_payment` vs `received`, dan alur cetak ulang saat printer Bluetooth terputus.
- [ ] **Tim Laporan & PM (Dedy — `#19`, `#31`, `#35`):** verifikasi sumber angka laporan (hanya `paid` pada penjualan bersih, `pending` dan `cancelled` terpisah) agar cocok dengan data acuan `#3`.
