# Dokumentasi Modul — Gudang Warung Jajan

> Manual penggunaan dan UML untuk **setiap modul**, termasuk modul yang sudah dibuat tetapi belum pernah didokumentasikan.
> Versi: 1.2 · Tanggal: 2026-11-25
> Riwayat: 2026-11-24 dibuat · 2026-11-25 nama aplikasi diubah dari GudangKu menjadi Stok Warkop Jokesbro, lalu menjadi Gudang Warung Jajan · email demo `@gudangku.test` → `@stokwarkop.test` → `@gudangwarungjajan.test`.
> Agent wajib membaca `agent/blueprint.md` terlebih dahulu, lalu memperbarui file ini setiap selesai bekerja.

---

## Daftar Modul

| Kode | Modul | Status |
|---|---|---|
| M-01 | Autentikasi & Manajemen Akun | Sudah dibuat |
| M-02 | Role & Otorisasi | Sudah dibuat |
| M-03 | Dashboard | Sudah dibuat |
| M-04 | Master Produk | Sudah dibuat |
| M-05 | Lookup Barcode | Sudah dibuat |
| M-06 | Transaksi Stok | Sudah dibuat |
| M-07 | Opname / Penyesuaian Stok | Sudah dibuat |
| M-08 | Master Gudang | Sebagian |
| M-09 | Transfer Gudang | Sudah dibuat |
| M-10 | Batch & Kadaluarsa | Sudah dibuat |
| M-11 | Notifikasi Stok Menipis | Sudah dibuat |
| M-12 | Audit Log | Sudah dibuat |
| M-13 | Laporan & Ekspor | Sudah dibuat |
| M-14 | Pengaturan Akun | Sudah dibuat |
| M-15 | Migrasi & Seeder | Sudah dibuat |
| M-16 | Pengujian & Kualitas | Sudah dibuat |
| R-01 | CRUD Gudang | Rencana (M1 blueprint) |
| R-02 | Stok per Gudang | Rencana (M2 blueprint) |
| R-03 | Approval Transfer | Rencana (M3 blueprint) |

---

## Model Data Keseluruhan

Diagram kelas/ER ringkas hubungan antar entitas utama.

```mermaid
classDiagram
    class User {
        +id
        +name
        +email
        +role : admin/staff/manajer
        +hasRole()
    }
    class Warehouse {
        +id
        +kode
        +nama
        +alamat
        +aktif
    }
    class Product {
        +id
        +warehouse_id
        +sku
        +barcode
        +nama
        +kategori
        +harga
        +satuan
        +batch_number
        +expired_at
        +stok
        +min_stock
    }
    class StockTransaction {
        +id
        +product_id
        +user_id
        +jenis : masuk/keluar
        +jumlah
        +keterangan
        +batch_number
        +expired_at
        +tanggal
    }
    class StockTransfer {
        +id
        +nomor
        +product_id
        +dari_warehouse_id
        +ke_warehouse_id
        +jumlah
        +tanggal
        +user_id
    }
    class AuditLog {
        +id
        +user_id
        +aksi
        +entitas
        +entitas_id
        +data_lama
        +data_baru
        +ip
        +user_agent
    }
    class Notification {
        +id : uuid
        +notifiable_type
        +notifiable_id
        +type
        +data
        +read_at
    }

    User "1" --> "0..*" Product : warehouse_id
    Warehouse "1" --> "0..*" Product : menyimpan
    Product "1" --> "0..*" StockTransaction : riwayat
    User "1" --> "0..*" StockTransaction : mencatat
    Product "1" --> "0..*" StockTransfer : dipindah
    Warehouse "1" --> "0..*" StockTransfer : asal
    Warehouse "1" --> "0..*" StockTransfer : tujuan
    User "1" --> "0..*" AuditLog : pelaku
    User "1" --> "0..*" Notification : penerima
```

---

## M-01 — Autentikasi & Manajemen Akun

**Status**: Sudah dibuat  
**Tujuan**: Mengamankan akses dan menyediakan siklus hidup akun pengguna.  
**Aktor**: Admin, Staff, Manajer, calon pengguna.

### Manual penggunaan

| Langkah | Aksi UI | Rute |
|---|---|---|
| 1 | Buka halaman masuk | `GET /login` |
| 2 | Masukkan email & password, klik **Masuk** | `POST /login` |
| 3 | (Opsional) Daftar akun baru | `GET /register` → `POST /register` |
| 4 | Lupa password → minta tautan reset | `GET /forgot-password` → `POST /forgot-password` |
| 5 | Ganti password lewat tautan email | `GET /reset-password/{token}` |
| 6 | Verifikasi email bila diminta | `GET /verify-email` |
| 7 | Keluar dari aplikasi | `POST /logout` |

**Pesan**: kredensial salah menampilkan error pada field email; logout mengarah ke halaman utama.

### Aturan

- Session driver pada pengujian: `array`.
- `BCRYPT_ROUNDS=4` saat test agar cepat.
- Tidak ada registrasi dengan email duplikat.

### UML — Alur autentikasi

```mermaid
flowchart TD
    A["Buka aplikasi"] --> B{"Sudah login?"}
    B -->|Ya| C["Dashboard"]
    B -->|Tidak| D["Halaman login"]
    D --> E["Input email + password"]
    E --> F{"Kredensial valid?"}
    F -->|Tidak| G["Tampilkan pesan error"]
    G --> D
    F -->|Ya| H{"Email perlu verifikasi?"}
    H -->|Ya| I["Halaman verifikasi"]
    I --> J["Klik tautan dari email"]
    J --> C
    H -->|Tidak| C
    C --> K["Keluar / logout"]
    K --> D
```

### File terkait

`app/Http/Controllers/Auth/*`, `resources/views/livewire/auth/*`, `resources/views/components/layouts/auth*`, `routes/auth.php`.

### Catatan perubahan

- 2026-11-24: dokumentasi awal dibuat (modul sudah ada sebelumnya).
- 2026-11-25: nama aplikasi pada layout dan halaman login diubah menjadi Gudang Warung Jajan (sebelumnya sempat bernama Stok Warkop Jokesbro).

---

## M-02 — Role & Otorisasi

**Status**: Sudah dibuat  
**Tujuan**: Membatasi aksi sensitif sesuai peran.  
**Aktor**: Admin, Staff, Manajer.

### Manual penggunaan

Peran ditentukan pada field `users.role` dan ditampilkan di sidebar bagian profil (`Admin`, `Staff`, `Manajer`). Tidak ada UI untuk mengubah peran; diatur lewat seeder/factory/database.

| Rute | Middleware | Diizinkan |
|---|---|---|
| `/products/create`, `/products`, `/products/{id}/edit`, DELETE `/products/{id}` | `role:admin` | Admin |
| `POST /stock-transactions`, `POST /stock-transactions/adjust` | `role:admin,staff` | Admin, Staff |
| `POST /stock-transfers` | `role:admin,staff` | Admin, Staff |
| `/audit-log` | `role:admin,manajer` | Admin, Manajer |
| `/dashboard`, `/products`, `/stock-transactions`, `/laporan-stok`, `/stock-transfers`, `/notifikasi` | `auth` | Semua peran login |

**Pesan gagal**: HTTP 403 "Anda tidak memiliki akses untuk melakukan ini."

### Aturan

- `User::hasRole(...$roles)` dipakai di middleware dan di Blade untuk menyembunyikan form/menu.
- Manajer bisa melihat transfer tapi tidak bisa membuatnya.

### UML — Matriks akses

```mermaid
flowchart LR
    R["Permintaan ke rute"] --> M{"Middleware auth"}
    M -->|Tidak login| L["Redirect /login"]
    M -->|Login| RM{"role: cocok?"}
    RM -->|Ya| C["Controller dijalankan"]
    RM -->|Tidak| F["HTTP 403"]
    C --> V["Blade sembunyikan form sesuai hasRole"]
```

### File terkait

`app/Http/Middleware/EnsureRole.php`, `app/Models/User.php`, `bootstrap/app.php`, `routes/web.php`.

### Catatan perubahan

- 2026-11-24: dokumentasi awal dibuat.
- 2026-11-25: label merek di sidebar diubah menjadi Gudang Warung Jajan (sebelumnya Stok Warkop Jokesbro; aturan akses tidak berubah).

---

## M-03 — Dashboard

**Status**: Sudah dibuat  
**Tujuan**: Ringkasan kondisi gudang dan peringatan dini.  
**Aktor**: Semua peran.

### Manual penggunaan

1. Setelah login, buka **Dashboard** di sidebar.
2. Lihat kartu: Total Pengguna, Total Produk, Total Transaksi, Nilai Stok.
3. Lihat **Aktivitas Terbaru** (5 transaksi terakhir).
4. Lihat **Stok Menipis** — klik chip produk untuk membuka daftar produk dengan pencarian SKU/nama.
5. Lihat **Peringatan Kadaluarsa** — dua panel: sudah kadaluarsa dan akan kadaluarsa dalam 30 hari.
6. Jika ada notifikasi belum dibaca, klik tautan menuju `/notifikasi`.

### Aturan perhitungan

- Nilai stok = `SUM(stok * harga)`.
- Stok menipis = `stok <= min_stock`.
- Kadaluarsa = `expired_at < today`.
- Akan kadaluarsa = `today <= expired_at <= today + 30 hari`.

### UML — Komponen dashboard

```mermaid
flowchart TD
    D["GET /dashboard"] --> Q1["Hitung User, Product, transaksi"]
    D --> Q2["Ambil 5 transaksi terbaru"]
    D --> Q3["Query stokMenipis"]
    D --> Q4["Query kadaluarsa + akanKadaluarsa"]
    D --> Q5["Hitung unreadNotifications"]
    Q1 --> V["View dashboard.blade.php"]
    Q2 --> V
    Q3 --> V
    Q4 --> V
    Q5 --> V
    V --> U["Kartu, aktivitas, peringatan, tautan notifikasi"]
```

### File terkait

`routes/web.php` (closure dashboard), `resources/views/dashboard.blade.php`, `app/Models/Product.php` (scope).

### Catatan perubahan

- 2026-11-24: ditambah panel peringatan kadaluarsa dan tautan notifikasi belum dibaca.
- 2026-11-25: teks merek pada dashboard diubah menjadi Gudang Warung Jajan (sebelumnya Stok Warkop Jokesbro).

---

## M-04 — Master Produk

**Status**: Sudah dibuat  
**Tujuan**: Mengelola data dasar barang tanpa mengubah stok secara langsung.  
**Aktor**: Admin (ubah data), semua peran (lihat).

### Manual penggunaan

| Aksi | Langkah UI | Rute |
|---|---|---|
| Lihat daftar | Buka **Kelola Produk**; cari nama/SKU/barcode/batch; urutkan terbaru/nama/stok/harga | `GET /products` |
| Tambah | Klik **Tambah Produk**; isi gudang, SKU, barcode, nama, kategori, harga, satuan, batch, expired, stok awal, minimum stok; simpan | `GET/POST /products` |
| Ubah | Klik **Edit** pada baris; ubah field master (tidak ada field stok); simpan | `GET/PUT /products/{id}` |
| Hapus | Klik **Hapus**; hanya berhasil jika produk belum punya transaksi | `DELETE /products/{id}` |

**Pesan sukses**: "Produk berhasil ditambahkan." / "Produk berhasil diperbarui. Perubahan stok gunakan menu Transaksi Stok."  
**Pesan gagal**: "Produk tidak dapat dihapus karena memiliki riwayat transaksi."

### Aturan & validasi

- `sku` wajib unik (maks. 64); `barcode` opsional unik (maks. 64); kosong → SKU.
- `harga >= 0`, `stok >= 0`, `min_stock >= 0`.
- `batch_number` maks. 100; `expired_at` tanggal valid.
- Stok awal > 0 → dibuat transaksi `masuk` "Stok awal produk" di dalam transaksi DB.
- Setiap create/update/delete menulis audit log.
- Barcode default ke SKU membuat lookup tetap bekerja meski barcode tidak diisi.

### UML — Sequence tambah produk

```mermaid
sequenceDiagram
    actor A as Admin
    participant P as ProductController
    participant DB as Database
    participant AU as AuditLogger
    participant N as NotifikasiStok

    A->>P: POST /products
    P->>P: validasi + isi barcode dari SKU
    P->>DB: transaction: create Product, stok=0
    alt stok awal > 0
        P->>DB: insert StockTransaction masuk + increment stok
    end
    P->>AU: catat produk dibuat
    P->>N: cek ambang stok menipis
    P-->>A: redirect /products + pesan sukses
```

### File terkait

`app/Http/Controllers/ProductController.php`, `app/Models/Product.php`, `resources/views/products/{index,create,edit}.blade.php`, `tests/Feature/ProductTest.php`.

### Catatan perubahan

- 2026-11-24: ditambah gudang, barcode, batch, expired, audit, dan notifikasi saat stok awal menipis.

---

## M-05 — Lookup Barcode

**Status**: Sudah dibuat  
**Tujuan**: Memilih produk dengan cepat di form transaksi melalui scan.  
**Aktor**: Admin, Staff.

### Manual penggunaan

1. Buka **Transaksi Stok** → form **Tambah Transaksi**.
2. Klik kolom **Scan Barcode / SKU**, lalu pindai atau ketik kode (minimal 3 karakter).
3. Setelah jeda 300 ms, sistem mencari produk.
4. Jika cocok: dropdown **Pilih Produk** otomatis terpilih; petunjuk hijau menampilkan nama dan stok.
5. Jika tidak cocok: petunjuk merah "Barcode belum dikenali. Pilih produk secara manual."

### Endpoint

`GET /products/lookup?q=BR-999888` → JSON:

```json
{
  "id": 1,
  "sku": "SKU-BARCODE",
  "barcode": "BR-999888",
  "nama": "Produk Barcode",
  "stok": 12,
  "satuan": "pcs",
  "kategori": "Makanan",
  "gudang": "Gudang Utama"
}
```

### Aturan

- Pencarian eksak pada `barcode` **atau** `sku`.
- `q` wajib, string, maksimal 255.
- Tidak ditemukan → HTTP 404 (form tetap bisa diisi manual).

### UML — Sequence lookup

```mermaid
sequenceDiagram
    actor U as Admin/Staff
    participant JS as Barcode scanner JS
    participant C as ProductController
    participant DB as Database

    U->>JS: Ketik/scan kode
    JS->>JS: debounce 300 ms
    JS->>C: GET /products/lookup?q=kode
    C->>DB: where barcode = kode OR sku = kode
    alt Ditemukan
        DB-->>C: Product
        C-->>JS: JSON produk
        JS->>U: pilih dropdown + petunjuk hijau
    else Tidak ditemukan
        C-->>JS: 404
        JS->>U: petunjuk merah
    end
```

### File terkait

`app/Http/Controllers/ProductController.php` (`lookup`), `routes/web.php`, `resources/views/stock-transactions/index.blade.php` (`@push('scripts')`), `resources/views/components/layouts/app/sidebar.blade.php` (`@stack('scripts')`).

### Catatan perubahan

- 2026-11-24: modul baru dibuat beserta scanner JS dan stack script pada layout.

---

## M-06 — Transaksi Stok

**Status**: Sudah dibuat  
**Tujuan**: Satu-satunya jalan perubahan stok: masuk dan keluar.  
**Aktor**: Admin, Staff (input); semua peran (lihat).

### Manual penggunaan

**Tambah transaksi**
1. Buka **Transaksi Stok**.
2. (Opsional) scan barcode pada form **Tambah Transaksi**.
3. Pilih produk, jenis (**Stok Masuk** / **Stok Keluar**), jumlah, batch & expired (khusus masuk), tanggal, keterangan.
4. Klik **Simpan Transaksi**.

**Melihat riwayat**
1. Gunakan filter: cari (produk/keterangan/batch), batch, produk, jenis, dari–sampai.
2. Klik **Terapkan Filter** atau **Reset**.
3. Ringkasan filter menampilkan total unit masuk & keluar.
4. Tabel menampilkan No, Tanggal, Produk, Batch/Exp., Jenis, Jumlah, Keterangan, Dicatat Oleh.

**Pesan sukses**: "Transaksi stok berhasil disimpan."  
**Pesan gagal**: "Stok produk tidak mencukupi." (field `jumlah`), tanggal masa depan ditolak.

### Aturan & validasi

- `jumlah >= 1`; `tanggal <= today`.
- Transaksi `keluar` rollback jika stok < jumlah.
- `batch_number`/`expired_at` hanya disimpan untuk `masuk`, dan ikut memperbarui data produk.
- `DB::transaction` + `lockForUpdate()` mencegah race condition.
- Audit log dicatat; pengecekan notifikasi stok menipis dijalankan setelah transaksi.

### UML — Activity transaksi stok

```mermaid
flowchart TD
    A["Input transaksi"] --> B["Validasi field"]
    B --> C{"Jenis"}
    C -->|Masuk| D["lock produk, tambah stok"]
    C -->|Keluar| E{"Stok cukup?"}
    E -->|Tidak| F["Error: stok tidak mencukupi"]
    E -->|Ya| G["lock produk, kurangi stok"]
    D --> H["Simpan StockTransaction + batch/expired"]
    G --> I["Simpan StockTransaction keluar"]
    H --> J["Audit log"]
    I --> J
    J --> K["Cek notifikasi stok menipis"]
    K --> L["Redirect + pesan sukses"]
```

### File terkait

`app/Http/Controllers/StockTransactionController.php`, `app/Models/StockTransaction.php`, `resources/views/stock-transactions/index.blade.php`, `tests/Feature/StockTransactionTest.php`.

### Catatan perubahan

- 2026-11-24: ditambah batch/expired, filter batch, kolom batch, audit, notifikasi, dan scanner barcode.

---

## M-07 — Opname / Penyesuaian Stok

**Status**: Sudah dibuat  
**Tujuan**: Menyelaraskan stok sistem dengan stok fisik.  
**Aktor**: Admin, Staff.

### Manual penggunaan

1. Buka **Transaksi Stok** → kartu **Penyesuaian Stok (Opname)**.
2. Pilih produk, isi **Stok Fisik Aktual**, tanggal opname, keterangan.
3. Klik **Simpan Penyesuaian**.
4. Sistem menghitung selisih otomatis dan membuat transaksi yang sesuai.

**Pesan sukses**: "Penyesuaian stok berhasil disimpan."  
**Pesan gagal**: "Stok fisik sama dengan stok sistem, tidak ada penyesuaian."

### Aturan

- Selisih positif → transaksi `masuk`; negatif → transaksi `keluar`.
- Keterangan otomatis diawali "Penyesuaian stok (opname)".
- Batch/expired transaksi mengikuti data produk.
- Audit + notifikasi stok menipis tetap dijalankan.

### UML — Activity opname

```mermaid
flowchart TD
    A["Input stok fisik"] --> B["Ambil stok sistem dengan lock"]
    B --> C["selisih = fisik - sistem"]
    C --> D{"Selisih = 0?"}
    D -->|Ya| E["Tolak: tidak ada penyesuaian"]
    D -->|Tidak| F{"Selisih > 0?"}
    F -->|Ya| G["Transaksi masuk sebesar selisih"]
    F -->|Tidak| H["Transaksi keluar sebesar abs selisih"]
    G --> I["Audit + cek notifikasi"]
    H --> I
    I --> J["Stok sistem = stok fisik"]
```

### File terkait

`StockTransactionController::adjust`, `resources/views/stock-transactions/index.blade.php`, `tests/Feature/StockTransactionTest.php`.

### Catatan perubahan

- 2026-11-24: dokumentasi awal dibuat.

---

## M-08 — Master Gudang

**Status**: Sebagian  
**Tujuan**: Menyediakan data lokasi untuk produk, transfer, dan laporan.  
**Aktor**: Sistem (seeder), Admin (rencana CRUD).

### Manual penggunaan (saat ini)

1. Jalankan `php artisan db:seed` → dibuat `Gudang Utama` (GDU) dan `Gudang Cabang` (GDC).
2. Gudang aktif tampil di dropdown:
   - Form tambah/ubah produk (**Gudang Penyimpanan**).
   - Form transfer (**Gudang Asal**, **Gudang Tujuan**).
   - Filter laporan (**Gudang**).
3. Belum ada halaman kelola gudang — lihat R-01 di roadmap.

### Aturan

- `kode` unik; `nama` wajib; `aktif` default `true`.
- Hanya gudang `aktif = true` yang ditampilkan di dropdown transfer & produk.
- Relasi: `Warehouse::products()`, `transferKeluar()`, `transferMasuk()`.

### UML — Kelas gudang

```mermaid
classDiagram
    class Warehouse {
        +id
        +kode
        +nama
        +alamat
        +aktif
    }
    Warehouse --> Product : products()
    Warehouse --> StockTransfer : transferKeluar()
    Warehouse --> StockTransfer : transferMasuk()
```

### File terkait

`app/Models/Warehouse.php`, `database/factories/WarehouseFactory.php`, `database/seeders/DatabaseSeeder.php`, `database/migrations/2026_11_24_000001_add_lanjutan_features.php`.

### Catatan perubahan

- 2026-11-24: modul dibuat sebagai bagian fitur transfer gudang; CRUD UI masuk milestone M1.

---

## M-09 — Transfer Gudang

**Status**: Sudah dibuat  
**Tujuan**: Memindahkan barang antar gudang tanpa mengubah total stok.  
**Aktor**: Admin, Staff (input); semua peran (lihat).

### Manual penggunaan

**Buat transfer**
1. Buka menu **Transfer Gudang**.
2. Isi form **Buat Transfer Baru**: produk, gudang asal, gudang tujuan, jumlah, tanggal, keterangan.
3. Klik **Simpan Transfer**.
4. Nomor transfer otomatis: `TRF-YYYYMMDD-XXXX`.

**Lihat riwayat**
- Filter: cari (nomor/produk/keterangan), produk, dari–sampai.
- Tabel: No, Nomor, Tanggal, Produk, Dari, Ke, Jumlah, Dicatat Oleh, Keterangan.

**Pesan sukses**: "Transfer gudang berhasil dicatat: TRF-..."  
**Pesan gagal**: gudang tujuan sama, stok tidak cukup, produk terdaftar di gudang lain.

### Aturan

- Gudang asal ≠ tujuan.
- Stok cukup; produk dengan `warehouse_id` non-null harus sesuai gudang asal.
- Selalu dua transaksi: `keluar` lalu `masuk` dengan jumlah sama, keterangan sama.
- `products.warehouse_id` diperbarui ke gudang tujuan setelah transaksi dibuat.
- Audit log entitas **Transfer Gudang**.
- Tidak ada perubahan `products.stok` secara langsung.

### UML — Sequence transfer

```mermaid
sequenceDiagram
    actor U as Admin/Staff
    participant T as StockTransferController
    participant DB as Database
    participant A as AuditLogger

    U->>T: POST /stock-transfers
    T->>T: validasi gudang beda
    T->>DB: lockForUpdate produk
    T->>DB: cek stok & gudang asal
    T->>DB: insert transaksi KELUAR
    T->>DB: insert transaksi MASUK
    T->>DB: insert StockTransfer nomor TRF
    T->>DB: update warehouse_id
    T->>A: catat Transfer Gudang
    T-->>U: redirect + nomor transfer
```

### File terkait

`app/Http/Controllers/StockTransferController.php`, `app/Models/StockTransfer.php`, `resources/views/stock-transfers/index.blade.php`, `tests/Feature/LanjutanFeatureTest.php`.

### Catatan perubahan

- 2026-11-24: modul baru dibuat lengkap dengan validasi, audit, dan pengujian.

---

## M-10 — Batch & Kadaluarsa

**Status**: Sudah dibuat  
**Tujuan**: Menelusuri asal barang dan memberi peringatan kadaluarsa.  
**Aktor**: Admin, Staff (input); Manajer (monitor).

### Manual penggunaan

1. Saat tambah produk atau transaksi **Stok Masuk**, isi **Batch** dan **Expired**.
2. Data tampil di:
   - Daftar produk (kolom **Batch / Exp.**, merah jika kadaluarsa, kuning jika < 30 hari).
   - Riwayat transaksi (kolom **Batch / Exp.**).
   - Laporan (ringkasan produk & rincian transaksi).
   - Dashboard (panel **Peringatan Kadaluarsa**).
3. Filter laporan: **Nomor Batch** dan **Kondisi Stok** (`menipis`, `akan_kadaluarsa`, `kadaluarsa`).

### Aturan

- Batch/expired pada transaksi hanya untuk `jenis = masuk`.
- Jika diisi, `products.batch_number` dan `products.expired_at` ikut diperbarui.
- Scope: `Product::kadaluarsa()`, `Product::akanKadaluarsa(30)`.
- `expired_at` bertipe `date` (cast Eloquent).

### UML — Activity penilaian kadaluarsa

```mermaid
flowchart TD
    A["Produk dengan expired_at"] --> B{"expired_at < hari ini?"}
    B -->|Ya| C["Status: Kadaluarsa - merah"]
    B -->|Tidak| D{"expired_at <= hari ini + 30?"}
    D -->|Ya| E["Status: Akan kadaluarsa - kuning"]
    D -->|Tidak| F["Status: Aman"]
    C --> G["Dashboard + filter laporan"]
    E --> G
    F --> G
```

### File terkait

`app/Models/Product.php`, `app/Models/StockTransaction.php`, `app/Http/Controllers/ReportController.php`, `resources/views/dashboard.blade.php`, `resources/views/products/index.blade.php`, `resources/views/reports/index.blade.php`.

### Catatan perubahan

- 2026-11-24: modul baru dibuat.

---

## M-11 — Notifikasi Stok Menipis

**Status**: Sudah dibuat  
**Tujuan**: Mengingatkan Admin & Manajer saat stok baru menyentuh ambang minimum.  
**Aktor**: Sistem (pengirim), Admin & Manajer (penerima).

### Manual penggunaan

**Penerima**
1. Buka menu **Notifikasi** (badge merah di sidebar menunjukkan jumlah belum dibaca).
2. Baca pesan, misalnya: "Stok Indomie Goreng menipis: 5 / min. 5 pcs."
3. Klik **Lihat Produk** untuk membuka daftar produk dengan filter SKU.
4. Klik **Tandai Dibaca** untuk satu notifikasi, atau **Tandai Semua Dibaca**.
5. Email juga dikirim (lokal: `storage/logs/laravel.log` karena `MAIL_MAILER=log`).

**Pemicu oleh Staff/Admin**
- Lakukan transaksi `keluar` atau opname yang menurunkan stok hingga `<= min_stock`.

### Aturan

- Kirim hanya jika `stok_sebelum > min_stock` **dan** `stok_sekarang <= min_stock`.
- Penerima: semua user dengan role `admin` atau `manajer`.
- Channel: `database` + `mail`.
- Data notifikasi: `produk_id`, `sku`, `nama`, `stok`, `min_stock`, `satuan`, `stok_sebelum`, `pesan`, `url`.
- Tidak ada penerima → tidak ada notifikasi.

### UML — Sequence notifikasi

```mermaid
sequenceDiagram
    participant SVC as NotifikasiStok
    participant DB as Database
    participant N as StokMenipisNotification
    participant MAIL as Mail Log
    participant UI as Inbox

    SVC->>SVC: cek stokSekarang <= min_stock
    SVC->>SVC: cek stokSebelum > min_stock
    SVC->>DB: ambil user admin + manajer
    SVC->>N: kirim ke tiap penerima
    N->>DB: simpan notifications (channel database)
    N->>MAIL: tulis email (channel mail)
    DB->>UI: badge + daftar notifikasi
```

### File terkait

`app/Services/NotifikasiStok.php`, `app/Notifications/StokMenipisNotification.php`, `app/Http/Controllers/NotificationController.php`, `resources/views/notifications/index.blade.php`, `routes/web.php`, `tests/Feature/LanjutanFeatureTest.php`.

### Catatan perubahan

- 2026-11-24: modul baru dibuat.

---

## M-12 — Audit Log

**Status**: Sudah dibuat  
**Tujuan**: Menyediakan jejak perubahan untuk akuntabilitas.  
**Aktor**: Sistem (penulis), Admin & Manajer (pembaca).

### Manual penggunaan

1. Buka menu **Audit Log** (hanya Admin/Manajer).
2. Gunakan filter: cari (deskripsi, ID entitas, nama user), entitas, aksi, pengguna, dari–sampai.
3. Klik **Terapkan Filter** / **Reset**.
4. Pada baris yang ingin dilihat, klik **Lihat detail** untuk membuka data sebelum/sesudah dalam format JSON.
5. Kolom IP dan user agent membantu identifikasi perangkat.

### Aksi yang tercatat

| Entitas | Aksi |
|---|---|
| Produk | dibuat, diperbarui, dihapus |
| Transaksi Stok | dibuat (termasuk opname) |
| Transfer Gudang | dibuat |

### Aturan

- Data disimpan dalam `json` (`data_lama`, `data_baru`).
- `entitas_id` disimpan sebagai string.
- `user_id` nullable dengan `nullOnDelete`.
- Akses ditolak (403) untuk Staff.

### UML — Activity audit

```mermaid
flowchart TD
    A["Operasi berhasil: produk/transaksi/transfer"] --> B["AuditLogger::catat"]
    B --> C["Kumpulkan user, IP, user agent"]
    C --> D["Simpan aksi + entitas + ID + deskripsi"]
    D --> E["Simpan data_lama / data_baru"]
    E --> F["Tampil di /audit-log dengan filter"]
```

### File terkait

`app/Services/AuditLogger.php`, `app/Models/AuditLog.php`, `app/Http/Controllers/AuditLogController.php`, `resources/views/audit-logs/index.blade.php`, `tests/Feature/LanjutanFeatureTest.php`.

### Catatan perubahan

- 2026-11-24: modul baru dibuat.

---

## M-13 — Laporan & Ekspor

**Status**: Sudah dibuat  
**Tujuan**: Menyajikan stok dan pergerakan barang dalam periode/filter tertentu.  
**Aktor**: Semua peran.

### Manual penggunaan

1. Buka menu **Laporan Stok** (`/laporan-stok`).
2. Isi filter yang dibutuhkan:

   | Filter | Keterangan |
   |---|---|
   | Dari–Sampai | Periode transaksi; terbalik akan ditukar otomatis |
   | Produk | Produk tertentu |
   | Kategori | Kategori produk |
   | Gudang | Lokasi penyimpanan |
   | Dicatat Oleh | Pengguna input transaksi |
   | Jenis Transaksi | Masuk / keluar |
   | Nomor Batch | Pencarian partial |
   | Kondisi Stok | Menipis / akan kadaluarsa / kadaluarsa |

3. Klik **Terapkan Filter**; ringkasan dan tabel mengikuti filter.
4. Klik **Unduh CSV** → file `laporan-stok-YYYYMMDD_HHMMSS.csv`, sudah termasuk BOM UTF-8.
5. Klik **Cetak / Simpan PDF** → gunakan dialog cetak browser.

### Isi laporan

- Kartu ringkasan: total produk, total stok, nilai stok, total transaksi, total masuk, total keluar.
- Grafik tren (maks. 12 periode) untuk masuk/keluar.
- Peringatan stok menipis.
- Ringkasan per produk: SKU, barcode, nama, kategori, gudang, batch/expired, stok awal, masuk, keluar, stok akhir, satuan, minimum, nilai stok.
- Rincian transaksi: tanggal, SKU, produk, gudang, batch, jenis, jumlah, satuan, keterangan, pengguna.

### Aturan

- Stok awal direkonstruksi: `stok + keluar - masuk`.
- Agregasi menggunakan satu query transaksi yang sama dengan tabel rincian.
- Filter yang aktif ikut ke CSV dan ditampilkan sebagai label.
- Paginasi rincian: 10 per halaman.

### UML — Alur pembangunan laporan

```mermaid
flowchart TD
    A["Request /laporan-stok"] --> B["Validasi 9 filter"]
    B --> C["Bangun query transaksi"]
    C --> D["Agregasi per produk"]
    C --> E["Ringkasan total"]
    C --> F["Tren harian/bulanan"]
    B --> G["Query produk dengan kondisi/gudang/kategori"]
    D --> H["Gabungkan ke baris laporan"]
    G --> H
    H --> I["View laporan"]
    C --> J["Paginator rincian"]
    J --> I
    I --> K["Export CSV / Cetak PDF"]
```

### File terkait

`app/Http/Controllers/ReportController.php`, `resources/views/reports/index.blade.php`, `tests/Feature/ReportTest.php`, `tests/Feature/LanjutanFeatureTest.php`.

### Catatan perubahan

- 2026-11-24: filter tambahan (produk, kategori, gudang, user, jenis, batch, kondisi), kolom barcode/gudang/batch/expired, dan filter ikut CSV.

---

## M-14 — Pengaturan Akun

**Status**: Sudah dibuat  
**Tujuan**: Mengelola profil, password, dan preferensi tampilan.  
**Aktor**: Semua peran.

### Manual penggunaan

| Halaman | Rute | Aksi |
|---|---|---|
| Profil | `/settings/profile` | Ubah nama & email; hapus akun (perlu konfirmasi password) |
| Password | `/settings/password` | Ubah password lama → baru; konfirmasi |
| Tampilan | `/settings/appearance` | Pilih tema (terang/gelap/sistem) |

**Pesan**: "Saved." / "Password updated." / "Account deleted." (diterjemahkan oleh UI Volt).

### Aturan

- Mengubah email → `email_verified_at` direset (status verifikasi dicetak ulang).
- Hapus akun meminta konfirmasi password yang benar.

### UML — Alur ubah profil

```mermaid
flowchart TD
    A["Buka /settings/profile"] --> B["Ubah nama/email"]
    B --> C["Simpan"]
    C --> D{"Email berubah?"}
    D -->|Ya| E["Reset email_verified_at + kirim notifikasi verifikasi"]
    D -->|Tidak| F["Simpan perubahan saja"]
    E --> G["Pesan tersimpan"]
    F --> G
```

### File terkait

`resources/views/livewire/settings/{profile,password,appearance,delete-user-form}.blade.php`, `routes/web.php`, `tests/Feature/Settings/*`.

### Catatan perubahan

- 2026-11-24: dokumentasi awal dibuat.

---

## M-15 — Migrasi & Seeder

**Status**: Sudah dibuat  
**Tujuan**: Menyiapkan skema database dan data demo yang konsisten.  
**Aktor**: Developer, Admin (data demo).

### Manual penggunaan

```bash
php artisan migrate --force
php artisan db:seed
```

Data demo yang dihasilkan:
- 3 pengguna: `admin@gudangwarungjajan.test`, `staff@gudangwarungjajan.test`, `manajer@gudangwarungjajan.test`.
- 2 gudang: `Gudang Utama` (GDU), `Gudang Cabang` (GDC).
- 8 produk dengan barcode, batch, expired, dan `warehouse_id`.
- Transaksi stok awal + 25 transaksi acak + 1 transaksi demo stok menipis.
- 1 transfer demo (`TRF-DEMO-0001`) dengan dua transaksi saling menutup.

### Migrasi yang tersedia

| Migrasi | Isi |
|---|---|
| `0001_01_01_000000` | users |
| `0001_01_01_000001` | cache |
| `0001_01_01_000002` | jobs |
| `2026_10_27_073021` | products |
| `2026_11_06_073838` | stock_transactions |
| `2026_11_17_000001` | role, min_stock, audit user |
| `2026_11_17_000002` | SKU, kategori, satuan |
| `2026_11_24_000001` | notifications, audit_logs, warehouses, stock_transfers, barcode, batch/expired |

### Aturan

- Setiap perubahan stok di seeder harus tetap memenuhi `stok = masuk - keluar` (diuji oleh `DatabaseSeederTest`).
- Migrasi baru wajib memiliki `down()` yang aman.

### UML — Urutan migrasi

```mermaid
flowchart LR
    U["users"] --> P["products"]
    P --> ST["stock_transactions"]
    R["role + min_stock"] --> P
    D["product details: SKU, kategori, satuan"] --> P
    P --> L["2026_11_24: barcode, batch, expired, warehouse_id"]
    ST --> L2["2026_11_24: batch, expired"]
    L --> N["notifications"]
    L --> AL["audit_logs"]
    L --> W["warehouses"]
    W --> TR["stock_transfers"]
```

### File terkait

`database/migrations/*`, `database/seeders/DatabaseSeeder.php`, `database/factories/*`, `tests/Feature/DatabaseSeederTest.php`.

### Catatan perubahan

- 2026-11-24: migrasi lanjutan + seeder gudang/barcode/batch/expired/transfer demo.
- 2026-11-25: email pengguna demo diubah dari `@gudangku.test` menjadi `@stokwarkop.test`, lalu menjadi `@gudangwarungjajan.test`.

---

## M-16 — Pengujian & Kualitas

**Status**: Sudah dibuat  
**Tujuan**: Menjaga invariant dan mencegah regresi.  
**Aktor**: Agent/developer.

### Manual penggunaan

```bash
php artisan test                       # seluruh tes
php artisan test --filter=ProductTest  # satu file
vendor/bin/pint                        # format kode
vendor/bin/pint --test                 # cek tanpa mengubah
```

### Cakupan tes

| File tes | Fokus |
|---|---|
| `tests/Unit/ExampleTest.php` | Sanity |
| `tests/Feature/Auth/*` | Login, register, reset password, verifikasi |
| `tests/Feature/DashboardTest.php` | Akses dashboard |
| `tests/Feature/ProductTest.php` | Stok awal, edit tidak ubah stok, SKU unik, hapus ditolak, pencarian, paginasi |
| `tests/Feature/StockTransactionTest.php` | User pencatat, stok kurang, tanggal depan, opname, tanpa selisih |
| `tests/Feature/ReportTest.php` | Ringkasan, filter periode, CSV, stok menipis, user di CSV |
| `tests/Feature/RoleTest.php` | Batasan peran |
| `tests/Feature/DatabaseSeederTest.php` | Konsistensi data demo |
| `tests/Feature/Settings/*` | Profil, password |
| `tests/Feature/LanjutanFeatureTest.php` | Notifikasi, audit, lookup, batch, filter laporan, transfer, render halaman |

**Baseline terakhir**: 60 tes lulus (254 assertions).

### UML — Piramida pengujian

```mermaid
flowchart TD
    A["Unit test"] --> B["Feature test"]
    B --> C["Invariant test: stok = masuk - keluar"]
    B --> D["Role test: 403 untuk peran salah"]
    B --> E["Render test: semua halaman baru"]
    C --> F["php artisan test"]
    D --> F
    E --> F
    F --> G["Pint pada file yang diubah"]
    G --> H["Update module.md + blueprint.md"]
```

### File terkait

`tests/**`, `phpunit.xml`, `pint.json` (jika ada).

### Catatan perubahan

- 2026-11-24: 12 tes baru untuk fitur lanjutan; total 60 tes.

---

## Modul Rencana (Belum Dibuat)

Bagian ini memberi gambaran manual target dan UML awal agar agent berikutnya memiliki konteks. Detail lengkap ada di `agent/blueprint.md` bagian milestone.

### R-01 — CRUD Master Gudang (Milestone M1)

**Manual target**: Admin membuka `/warehouses`, menambah kode unik, nama, alamat, status aktif; gudang nonaktif hilang dari dropdown transfer.  
**UML target**:

```mermaid
flowchart TD
    A["Admin buka /warehouses"] --> B["Tambah/ubah gudang"]
    B --> C{"Kode unik?"}
    C -->|Tidak| D["Validasi error"]
    C -->|Ya| E["Simpan warehouses"]
    E --> F["Audit log"]
    F --> G["Dropdown transfer & produk diperbarui"]
```

### R-02 — Stok per Gudang (Milestone M2)

**Manual target**: Setiap gudang memiliki saldo stok tersendiri; transfer memindahkan saldo dari baris asal ke baris tujuan.  
**UML target**:

```mermaid
classDiagram
    class WarehouseStock {
        +warehouse_id
        +product_id
        +stok
    }
    WarehouseStock --> Product
    WarehouseStock --> Warehouse
```

### R-03 — Approval Transfer (Milestone M3)

**Manual target**: Staff membuat transfer berstatus `draft`; Manajer menyetujui; stok hanya berpindah setelah disetujui.  
**UML target**:

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Menunggu : kirim untuk approval
    Menunggu --> Disetujui : manajer setujui
    Menunggu --> Ditolak : manajer tolak
    Disetujui --> Selesai : transaksi dibuat
    Ditolak --> Draft : revisi
    Selesai --> [*]
```

---

## Checklist Update Modul untuk Agent

Setiap kali selesai bekerja, agent wajib mengisi checklist ini untuk modul yang disentuh:

- [ ] Status modul masih akurat di tabel daftar modul.
- [ ] Manual penggunaan memuat langkah UI, rute, peran, pesan sukses/gagal.
- [ ] Aturan/validasi sesuai implementasi terbaru.
- [ ] Minimal satu diagram Mermaid tersedia dan masih sesuai alur.
- [ ] Daftar file terkait diperbarui (termasuk test).
- [ ] Catatan perubahan ditambahkan dengan tanggal dan ringkasan.
- [ ] Jika ada modul baru, ditambahkan ke tabel daftar modul.
- [ ] Jika proses bisnis berubah, `agent/blueprint.md` ikut diperbarui.
