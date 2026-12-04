# Blueprint Gudang Warung Jajan — Proses Bisnis, Workflow & Milestone

> **Dokumen induk sistem.** Agent wajib membaca file ini sebelum melakukan pekerjaan apa pun.
> Versi: 1.2 · Tanggal: 2026-11-25 · Status: Aktif
> Riwayat: 2026-11-24 dibuat · 2026-11-25 nama aplikasi diubah dari GudangKu menjadi Stok Warkop Jokesbro, lalu diubah lagi menjadi Gudang Warung Jajan (proses bisnis dan invariant tidak berubah).

---

## 1. Ringkasan Eksekutif

Gudang Warung Jajan adalah aplikasi web manajemen stok gudang untuk usaha dengan satu atau beberapa lokasi penyimpanan. Sistem ini menjawab kebutuhan berikut:

1. **Ketahuan stok** — setiap perubahan stok harus punya jejak transaksi, bukan sekadar angka yang diedit.
2. **Tahu kapan harus bertindak** — notifikasi otomatis ketika stok mencapai batas minimum atau barang mendekati kadaluarsa.
3. **Tahu siapa mengubah apa** — audit log untuk produk, transaksi, dan transfer.
4. **Tahu posisi barang** — gudang asal/tujuan tercatat saat transfer antar lokasi.
5. **Bisa dipertanggungjawabkan** — laporan stok harian/periode, ekspor CSV, dan cetak/PDF.

Prinsip desain utama: **stok adalah turunan dari transaksi**, bukan data bebas yang bisa ditulis langsung.

---

## 2. Aktor dan Tanggung Jawab

| Aktor | Peran sistem | Tanggung jawab utama |
|---|---|---|
| **Admin Gudang** | `admin` | Kelola master produk, input transaksi & opname, transfer gudang, lihat laporan, audit log, notifikasi, pengaturan. |
| **Staff Gudang** | `staff` | Input transaksi harian, opname, transfer gudang, lihat produk/laporan/notifikasi. Tidak boleh mengubah master produk. |
| **Manajer** | `manajer` | Monitoring: dashboard, produk, transaksi, transfer, laporan, notifikasi, audit log. Bukan input data. |
| **Sistem / Notifier** | internal | Mengirim notifikasi database + email, menulis audit log, menghitung ringkasan laporan. |
| **Pembaca laporan** | external | Menerima CSV hasil ekspor atau berkas cetak/PDF (tidak login). |

Matriks akses ringkas:

| Aksi | Admin | Staff | Manajer |
|---|---|---|---|
| Lihat produk / transaksi / laporan / transfer / notifikasi | ✅ | ✅ | ✅ |
| Tambah/ubah/hapus produk | ✅ | ❌ | ❌ |
| Input transaksi stok & opname | ✅ | ✅ | ❌ |
| Input transfer gudang | ✅ | ✅ | ❌ |
| Baca audit log | ✅ | ❌ | ✅ |
| Tandai notifikasi dibaca | ✅ | ✅ | ✅ |
| Ubah profil / password | ✅ | ✅ | ✅ |

---

## 3. Kamus Bisnis

| Istilah | Arti |
|---|---|
| **Produk** | Barang yang dikelola. Memiliki SKU unik, nama, kategori, harga, satuan, stok, `min_stock`, barcode, batch, expired, dan gudang. |
| **SKU** | Kode unik internal produk. Juga dipakai sebagai barcode default jika barcode kosong. |
| **Barcode** | Kode scan opsional; pencocokan eksak di endpoint lookup. |
| **Batch number** | Identitas kelompok produksi/pembelian. Dicatat pada produk dan transaksi `masuk`. |
| **Expired_at** | Tanggal kadaluarsa barang. Dipakai untuk peringatan dashboard dan filter laporan. |
| **Min_stock** | Ambang stok minimum per produk. Stok `<= min_stock` berarti menipis. |
| **Transaksi stok** | Catatan pergerakan: `masuk` menambah stok, `keluar` mengurangi stok. Satu-satunya cara stok berubah. |
| **Stok awal** | Transaksi `masuk` pertama saat produk dibuat dengan stok awal > 0. |
| **Opname** | Penyesuaian stok sistem terhadap stok fisik; selisihnya jadi transaksi `masuk`/`keluar`. |
| **Gudang (Warehouse)** | Lokasi penyimpanan. Saat ini tersedia sebagai master data dan dipakai transfer + filter laporan. |
| **Transfer gudang** | Pemindahan stok antar gudang; dua transaksi saling menutup dan `warehouse_id` produk berpindah. |
| **Notifikasi** | Pesan in-app + email ketika stok baru menyentuh ambang minimum. |
| **Audit log** | Catatan aksi, entitas, ID, pelaku, IP, user agent, data lama/baru. |

---

## 4. Invariant Sistem (Aturan Integritas — TIDAK BOLEH DILANGGAR)

1. **Stok hanya berubah lewat transaksi.** `products.stok` dapat berubah hanya oleh `StockTransaction` di dalam `DB::transaction` dengan `lockForUpdate()`.
2. **Edit produk tidak mengubah stok.** Form edit sengaja tidak memiliki field stok.
3. **Stok tidak pernah negatif.** Transaksi `keluar` dan opname yang menghasilkan `keluar` divalidasi terhadap stok tersedia.
4. **Tanggal transaksi tidak di masa depan.** Berlaku untuk transaksi, opname, dan transfer.
5. **Transfer bersifat netral.** Jumlah `keluar` = jumlah `masuk`; total stok global tidak berubah. Hanya `warehouse_id` produk yang berpindah.
6. **Gudang tujuan harus berbeda** dari gudang asal, dan produk yang sudah terdaftar di gudang tidak bisa dipindah dari gudang lain.
7. **Notifikasi stok menipis hanya sekali per kejadian.** Dikirim jika `stok_sebelum > min_stock` dan `stok_sekarang <= min_stock`. Penerima: `admin` + `manajer`.
8. **Barcode unik.** Jika kosong, diisi dengan SKU saat simpan. Lookup menerima barcode atau SKU.
9. **Produk dengan riwayat transaksi tidak bisa dihapus.**
10. **Setiap perubahan penting diaudit.** Produk (buat/ubah/hapus), transaksi stok, dan transfer gudang.
11. **Semua daftar dibatasi 10 per halaman** dengan query string tetap terjaga.
12. **Semua respons dan UI berbahasa Indonesia**, tema dark, konsisten dengan Flux.

---

## 5. Proses Bisnis Detail

### PB-01 — Autentikasi dan Otorisasi

- **Tujuan**: Memastikan hanya pengguna sah yang mengakses sistem dan setiap aksi sesuai peran.
- **Aktor**: Admin, Staff, Manajer, calon pengguna.
- **Trigger**: Membuka aplikasi / mengakses rute terlindungi.
- **Precondition**: Akun terdaftar (kecuali proses registrasi).
- **Langkah**:
  1. Pengguna membuka `/login` atau `/register`.
  2. Sistem memvalidasi kredensial (email + password) atau membuat akun baru.
  3. Jika email belum terverifikasi, sistem menampilkan halaman verifikasi (opsional sesuai konfigurasi).
  4. Session dibuat; middleware `auth` memeriksa login.
  5. Middleware `role:...` memeriksa peran untuk rute sensitif.
- **Postcondition**: `auth()->user()` tersedia dengan `role` (`admin`/`staff`/`manajer`).
- **Exception**: Kredensial salah → pesan error; peran tidak sesuai → HTTP 403.
- **Data berubah**: `users`, session.

### PB-02 — Pengelolaan Master Gudang

- **Tujuan**: Menyediakan lokasi penyimpanan untuk transfer dan pelaporan.
- **Aktor**: Admin (rencana CRUD UI), Sistem (seeder saat ini).
- **Trigger**: Kebutuhan penambahan lokasi baru.
- **Langkah (saat ini)**: Gudang dibuat lewat seeder (`Gudang Utama`, `Gudang Cabang`); tersedia di dropdown produk, transfer, dan filter laporan.
- **Langkah (rencana M1)**: Admin membuka halaman Gudang → tambah kode, nama, alamat, status aktif → simpan → gudang muncul di dropdown.
- **Postcondition**: `warehouses` berisi gudang aktif.
- **Exception**: Kode gudang duplikat → validasi gagal.
- **Data berubah**: `warehouses`.

### PB-03 — Pengelolaan Master Produk

- **Tujuan**: Mendaftarkan barang beserta identitas dan ambang stok.
- **Aktor**: Admin.
- **Trigger**: Barang baru datang / perlu diperbarui datanya.
- **Precondition**: Peran `admin`.
- **Langkah**:
  1. Admin buka `/products/create` atau `/products/{id}/edit`.
  2. Isi gudang (opsional), SKU, barcode (opsional), nama, kategori, harga, satuan, batch, expired, stok awal (saat buat), dan minimum stok.
  3. Sistem memvalidasi: SKU unik, barcode unik, harga >= 0, stok & minimum >= 0, tanggal valid.
  4. Jika barcode kosong, sistem mengisi dengan SKU.
  5. Saat **buat**: produk dibuat dengan `stok = 0`, lalu jika stok awal > 0 dibuat transaksi `masuk` "Stok awal produk" dan stok di-increment.
  6. Saat **ubah**: semua field master diperbarui, **stok sengaja tidak disentuh**.
  7. Audit log dicatat dengan data lama/baru.
  8. Saat buat, service notifikasi dicek (jika stok awal langsung menipis, notifikasi dikirim).
- **Postcondition**: Produk tersimpan; riwayat stok awal ada; audit log ada.
- **Exception**: SKU/barcode duplikat → validasi; hapus produk yang punya transaksi → ditolak dengan pesan.
- **Data berubah**: `products`, `stock_transactions`, `audit_logs`, `notifications`.

### PB-04 — Pencarian dan Lookup Barcode

- **Tujuan**: Mempercepat pencarian produk dan pemilihan produk saat transaksi.
- **Aktor**: Semua peran (pencarian), Admin/Staff (lookup di form transaksi).
- **Trigger**: Mengetik di kolom cari atau memindai barcode.
- **Langkah**:
  1. Daftar produk: pencarian nama, SKU, barcode, kategori, atau batch; pengurutan terbaru/nama/stok/harga.
  2. Form transaksi: scanner keyboard mengetik ke input `#barcode-scan`.
  3. JavaScript melakukan `GET /products/lookup?q=<kode>` setelah jeda 300 ms.
  4. Sistem mencocokkan `barcode` **atau** `sku` secara eksak.
  5. Dropdown produk otomatis terpilih; petunjuk menampilkan nama dan stok. Jika tidak cocok, petunjuk berubah merah.
- **Postcondition**: `product_id` pada form terisi.
- **Exception**: Kode tidak ditemukan → 404; form tetap bisa diisi manual.

### PB-05 — Transaksi Stok Masuk

- **Tujuan**: Mencatat penambahan barang (pembelian, retur, stok awal).
- **Aktor**: Admin, Staff.
- **Trigger**: Barang diterima di gudang.
- **Langkah**:
  1. Buka `/stock-transactions`, isi form "Tambah Transaksi".
  2. Pilih produk (atau scan barcode), jenis `Stok Masuk`, jumlah, batch, expired, tanggal, keterangan.
  3. Validasi: jumlah >= 1, tanggal <= hari ini, produk ada.
  4. Dalam transaksi DB: kunci baris produk, tambah stok, perbarui `batch_number`/`expired_at` produk jika diisi, buat `StockTransaction`.
  5. Audit log dicatat.
  6. Cek notifikasi stok menipis (biasanya tidak aktif untuk stok masuk, kecuali produk masih menipis dari kondisi sebelumnya — service tetap menjaga aturan "hanya saat ambang baru tersentuh").
- **Postcondition**: Stok bertambah, riwayat transaksi bertambah.
- **Data berubah**: `products.stok`, `products.batch_number`, `products.expired_at`, `stock_transactions`, `audit_logs`.

### PB-06 — Transaksi Stok Keluar & Notifikasi Menipis

- **Tujuan**: Mencatat pengeluaran barang dan memberi peringatan otomatis.
- **Aktor**: Admin, Staff; penerima notifikasi: Admin, Manajer.
- **Trigger**: Penjualan, pemakaian, atau pengiriman barang.
- **Langkah**:
  1. Isi form transaksi dengan jenis `Stok Keluar`, jumlah, tanggal, keterangan.
  2. Sistem membandingkan jumlah dengan stok sistem (menggunakan `lockForUpdate()`).
  3. Jika cukup: kurangi stok, buat transaksi `keluar` (batch/expired transaksi kosong untuk keluar).
  4. Audit log dicatat.
  5. `NotifikasiStok::kirimJikaMenipis($produk->fresh(), $stokSebelum)` dijalankan.
  6. Jika `stok_sebelum > min_stock` dan `stok_sekarang <= min_stock`: kirim `StokMenipisNotification` ke semua `admin` dan `manajer` via database + mail.
- **Postcondition**: Stok berkurang; notifikasi muncul di inbox dan email log.
- **Exception**: Stok tidak cukup → validasi `jumlah`, transaksi dibatalkan (rollback).
- **Data berubah**: `products.stok`, `stock_transactions`, `audit_logs`, `notifications`.

### PB-07 — Opname / Penyesuaian Stok

- **Tujuan**: Menyelaraskan stok sistem dengan hasil hitung fisik.
- **Aktor**: Admin, Staff.
- **Trigger**: Stock opname berkala atau selisih ditemukan.
- **Langkah**:
  1. Buka form "Penyesuaian Stok (Opname)", pilih produk, masukkan stok fisik, tanggal, keterangan.
  2. Sistem menghitung `selisih = stok_fisik - stok_sistem`.
  3. Jika selisih 0 → ditolak ("tidak ada penyesuaian").
  4. Jika positif → transaksi `masuk` sebesar selisih; jika negatif → transaksi `keluar` sebesar `abs(selisih)`.
  5. Keterangan otomatis diawali "Penyesuaian stok (opname)".
  6. Audit log + pengecekan notifikasi stok menipis.
- **Postcondition**: `stok_sistem = stok_fisik`, selisih tercatat sebagai transaksi.
- **Exception**: Stok fisik negatif atau tanpa selisih → validasi.

### PB-08 — Transfer Gudang

- **Tujuan**: Memindahkan barang antar lokasi tanpa mengubah total stok perusahaan.
- **Aktor**: Admin, Staff.
- **Trigger**: Kebutuhan distribusi ke cabang / perpindahan lokasi.
- **Precondition**: Produk punya stok cukup; gudang asal sesuai dengan `warehouse_id` produk (jika sudah ditentukan).
- **Langkah**:
  1. Buka `/stock-transfers`, pilih produk, gudang asal, gudang tujuan, jumlah, tanggal, keterangan.
  2. Validasi: gudang berbeda, jumlah >= 1, tanggal <= hari ini, stok cukup.
  3. Dalam `DB::transaction` + `lockForUpdate()`:
     - Buat transaksi `keluar` dengan keterangan "Transfer gudang A → B".
     - Buat transaksi `masuk` dengan jumlah sama.
     - Buat `StockTransfer` dengan nomor `TRF-YYYYMMDD-XXXX`.
     - Perbarui `products.warehouse_id` ke gudang tujuan.
  4. Audit log entitas "Transfer Gudang".
- **Postcondition**: Stok total tetap, posisi barang berpindah, dua transaksi + satu record transfer ada.
- **Exception**: Gudang sama → error `ke_warehouse_id`; stok kurang → error `jumlah`; produk di gudang lain → error `dari_warehouse_id`.

### PB-09 — Notifikasi Stok Menipis

- **Tujuan**: Memberi tahu pengelola secara cepat ketika stok mencapai batas minimum.
- **Aktor**: Sistem; penerima Admin & Manajer.
- **Trigger**: Transaksi `keluar` atau opname yang menurunkan stok.
- **Langkah**:
  1. Service menerima produk setelah perubahan dan stok sebelum perubahan.
  2. Jika stok sekarang > minimum → berhenti.
  3. Jika stok sebelum <= minimum → berhenti (sudah pernah menipis).
  4. Ambil semua user dengan role `admin` atau `manajer`.
  5. Kirim `StokMenipisNotification` (channel `database` + `mail`).
  6. Data notifikasi berisi produk, stok, minimum, satuan, stok sebelumnya, pesan, dan URL Produk.
- **Postcondition**: Inbox `/notifikasi` bertambah; email masuk ke log (lokal).
- **Exception**: Tidak ada penerima → tidak ada notifikasi (gagal senyap).
- **Manual penerima**: Buka `/notifikasi` → klik "Tandai Dibaca" atau "Tandai Semua Dibaca" → klik "Lihat Produk" untuk filter ke SKU terkait.

### PB-10 — Batch dan Kadaluarsa

- **Tujuan**: Menjaga ketertelusuran barang dan mengingatkan barang mendekati kadaluarsa.
- **Aktor**: Admin, Staff, Manajer.
- **Langkah**:
  1. Saat buat produk atau transaksi `masuk`, isi nomor batch dan tanggal expired (opsional).
  2. Sistem menyimpan di produk dan di transaksi `masuk`.
  3. Dashboard menghitung:
     - `kadaluarsa`: `expired_at < hari ini`.
     - `akan_kadaluarsa`: `expired_at` antara hari ini dan hari ke-30.
  4. Laporan bisa difilter berdasarkan kondisi tersebut dan batch.
- **Postcondition**: Peringatan tampil di dashboard; filter laporan mengikuti batch/expired.
- **Exception**: Tanggal expired invalid → validasi.

### PB-11 — Audit Log

- **Tujuan**: Menyediakan jejak perubahan yang bisa diaudit.
- **Aktor**: Admin, Manajer (pembaca); Sistem (penulis).
- **Trigger**: Setiap create/update/delete produk, transaksi stok, dan transfer gudang.
- **Langkah**:
  1. `AuditLogger::catat()` dipanggil setelah operasi berhasil.
  2. Tersimpan: user, aksi (`dibuat`/`diperbarui`/`dihapus`), entitas, ID, deskripsi, data lama, data baru, IP, user agent, waktu.
  3. Halaman `/audit-log` menampilkan tabel dengan filter cari, entitas, aksi, pengguna, dan rentang tanggal.
  4. Detail data lama/baru dibuka lewat `<details>` "Lihat detail".
- **Postcondition**: Perubahan dapat dilacak sampai ke pelaku dan perangkatnya.
- **Exception**: Staff mengakses `/audit-log` → 403.

### PB-12 — Laporan, Ekspor CSV, dan Cetak

- **Tujuan**: Menyajikan ringkasan stok dan pergerakan barang dalam periode tertentu.
- **Aktor**: Semua peran.
- **Trigger**: Kebutuhan pelaporan harian/bulanan atau audit.
- **Langkah**:
  1. Buka `/laporan-stok`.
  2. Isi filter: dari–sampai, produk, kategori, gudang, pengguna, jenis, batch, kondisi stok.
  3. Sistem membangun satu query transaksi yang dipakai untuk:
     - Agregasi per produk (stok awal direkonstruksi: `stok + keluar - masuk`).
     - Ringkasan (total produk, stok, nilai stok, transaksi, masuk, keluar).
     - Grafik tren harian/bulanan (maksimal 12 periode).
     - Tabel rincian transaksi (paginasi 10).
  4. Klik "Unduh CSV" → filter yang sama ikut ter-export, dengan BOM UTF-8 agar Excel terbaca benar.
  5. Klik "Cetak / Simpan PDF" → CSS print menyembunyikan sidebar/tombol.
- **Postcondition**: Laporan dapat dibagikan atau diarsipkan.
- **Exception**: Rentang tanggal terbalik → sistem menukar otomatis.

### PB-13 — Dashboard Monitoring

- **Tujuan**: Memberi gambaran cepat kondisi gudang.
- **Aktor**: Semua peran.
- **Info ditampilkan**: total pengguna, produk, transaksi, nilai stok, 5 aktivitas terbaru, produk stok menipis, produk kadaluarsa/akan kadaluarsa, jumlah notifikasi belum dibaca.
- **Trigger**: Membuka `/dashboard` setelah login.

### PB-14 — Pengaturan Akun

- **Tujuan**: Pengguna mengelola profil, password, dan tampilan.
- **Aktor**: Semua peran.
- **Rute**: `/settings/profile`, `/settings/password`, `/settings/appearance` (Livewire Volt).
- **Catatan**: Mengubah email akan mencetak ulang status verifikasi.

---

## 6. Workflow Lintas Modul

### 6.1 Alur utama stok (dari barang datang sampai laporan)

```mermaid
flowchart TD
    A["Barang datang / kebutuhan pindah"] --> B["Pilih proses"]
    B -->|Produk baru| C["PB-03 Buat produk + stok awal"]
    B -->|Barang masuk| D["PB-05 Transaksi masuk"]
    B -->|Barang keluar| E["PB-06 Transaksi keluar"]
    B -->|Hitung fisik| F["PB-07 Opname"]
    B -->|Pindah lokasi| G["PB-08 Transfer gudang"]

    C --> H["StockTransaction"]
    D --> H
    E --> H
    F --> H
    G --> H

    H --> I["products.stok diperbarui"]
    I --> J{"Stok baru menyentuh min_stock?"}
    J -->|Ya, pertama kali| K["PB-09 Notifikasi DB + email"]
    J -->|Tidak| L["Lewati notifikasi"]

    H --> M["PB-11 Audit log"]
    G --> N["products.warehouse_id berpindah"]

    I --> O["PB-13 Dashboard"]
    H --> P["PB-12 Laporan + CSV + Cetak"]
    K --> Q["PB-09 Inbox notifikasi"]
```

### 6.2 Sequence: transaksi keluar memicu notifikasi

```mermaid
sequenceDiagram
    actor U as Admin/Staff
    participant C as StockTransactionController
    participant DB as Database
    participant S as NotifikasiStok
    participant N as Notifier
    participant A as AuditLogger

    U->>C: POST /stock-transactions (keluar, jumlah)
    C->>DB: lockForUpdate produk, cek stok
    DB-->>C: stokSebelum
    C->>DB: decrement stok + insert transaksi
    C->>A: catat transaksi
    C->>S: kirimJikaMenipis(produk fresh, stokSebelum)
    alt stokSebelum > min AND stokSekarang <= min
        S->>DB: ambil user admin + manajer
        S->>N: notify StokMenipisNotification
        N->>DB: simpan notifikasi (database)
        N->>U: kirim email (channel mail)
    else ambang belum tersentuh
        S-->>C: tanpa aksi
    end
    C-->>U: redirect + pesan sukses
```

### 6.3 Sequence: transfer gudang

```mermaid
sequenceDiagram
    actor U as Admin/Staff
    participant T as StockTransferController
    participant DB as Database
    participant A as AuditLogger

    U->>T: POST /stock-transfers
    T->>DB: validasi gudang beda + lock produk
    T->>DB: insert transaksi KELUAR
    T->>DB: insert transaksi MASUK (jumlah sama)
    T->>DB: insert stock_transfers (nomor TRF-...)
    T->>DB: update products.warehouse_id
    T->>A: catat Transfer Gudang
    T-->>U: redirect + nomor transfer
    Note over DB: Total stok global tidak berubah
```

---

## 7. Status Implementasi Saat Ini

| Modul | Status | Keterangan |
|---|---|---|
| Autentikasi & verifikasi | Sudah dibuat | Login, register, lupa password, verifikasi email |
| Role & otorisasi | Sudah dibuat | Middleware `role` untuk admin/staff/manajer |
| Dashboard | Sudah dibuat | Termasuk peringatan kadaluarsa & notifikasi |
| Master produk | Sudah dibuat | Termasuk barcode, batch, expired, gudang |
| Lookup barcode | Sudah dibuat | Endpoint JSON + scanner di form transaksi |
| Transaksi stok | Sudah dibuat | Masuk/keluar, filter, riwayat, audit, notifikasi |
| Opname | Sudah dibuat | Selisih jadi transaksi |
| Master gudang | Sebagian | Model, factory, seeder, dropdown; belum ada CRUD UI |
| Transfer gudang | Sudah dibuat | Dua transaksi + perpindahan `warehouse_id` |
| Notifikasi stok menipis | Sudah dibuat | Database + mail, inbox, tandai dibaca |
| Batch & expired | Sudah dibuat | Produk, transaksi masuk, dashboard, filter laporan |
| Audit log | Sudah dibuat | Halaman + filter + detail perubahan |
| Laporan & ekspor | Sudah dibuat | Filter tambahan, CSV, cetak/PDF |
| Pengaturan akun | Sudah dibuat | Profil, password, appearance (Volt) |
| Dokumentasi agent | Sudah dibuat | `AGENTS.md`, `agent/AGENTS.md`, `blueprint.md`, `module.md` |
| Dokumentasi modul | Sudah dibuat | Manual + UML untuk seluruh modul di atas |

> Catatan: fitur-fitur yang "sudah dibuat namun belum terdokumentasi" kini tercatat lengkap di `agent/module.md`.

---

## 8. Roadmap dan Milestone

### M0 — Fondasi Dokumentasi Agent ✅ Selesai (2026-11-24)
- **Deliverable**: folder `agent/`, `blueprint.md`, `module.md`, `AGENTS.md`, `opencode.jsonc`.
- **Acceptance**: agent lain otomatis membaca blueprint; setiap modul punya manual + UML.

### M1 — CRUD Master Gudang (Rencana)
- **Deliverable**: halaman `/warehouses` (index/create/edit), validasi kode unik, status aktif, audit log.
- **Acceptance**: Admin bisa menambah/ubah/nonaktifkan gudang; gudang nonaktif tidak muncul di dropdown transfer.
- **Dependensi**: Migration sudah ada (`warehouses`), tinggal controller + view + route + test.

### M2 — Stok per Gudang (Rencana besar)
- **Deliverable**: tabel `warehouse_stocks` atau `stock_balances`; stok tidak lagi global; transfer memindahkan saldo antar baris.
- **Acceptance**: Stok per gudang selalu sama dengan agregasi transaksi gudang tersebut; laporan bisa menampilkan stok per lokasi.
- **Dampak**: Mengubah banyak query laporan & dashboard; perlu migrasi data existing.
- **Catatan**: Ini penyempurnaan konsep transfer saat ini yang masih mencatat transaksi netral tanpa saldo per gudang.

### M3 — Transfer dengan Approval & Nomor Urut (Rencana)
- **Deliverable**: status `draft`, `menunggu`, `disetujui`, `ditolak`; nomor dari sequence DB; approval oleh Manajer.
- **Acceptance**: Transfer hanya memindahkan stok setelah disetujui; penolakan tidak meninggalkan transaksi.

### M4 — Kanal Notifikasi Lanjutan (Rencana)
- **Deliverable**: WhatsApp/Slack, preferensi penerima, ambang per produk, jendela deduplikasi yang halus.
- **Acceptance**: Notifikasi tidak spam; pengguna bisa memilih kanal.

### M5 — Manajemen Batch & Expired Lanjutan (Rencana)
- **Deliverable**: aturan FEFO saat keluar, alert bertingkat (30/14/7 hari), laporan kadaluarsa terpisah.
- **Acceptance**: Transaksi keluar memilih batch tertua yang belum kadaluarsa.

### M6 — Laporan Lanjutan (Rencana)
- **Deliverable**: ekspor XLSX, PDF native, grafik interaktif, laporan terjadwal via email.
- **Acceptance**: Laporan bulanan terkirim otomatis ke Manajer.

### M7 — Audit Log Lanjutan (Rencana)
- **Deliverable**: diff field-level dengan highlight, filter IP/user agent, retensi & ekspor audit.
- **Acceptance**: Auditor bisa mengekspor log untuk periode tertentu.

### M8 — Barcode & Mobile (Rencana)
- **Deliverable**: cetak label barcode, PWA scanner kamera, mode offline dengan antrean sinkronisasi.
- **Acceptance**: Staff bisa memindai dengan ponsel dan sinkron saat online.

### M9 — RBAC Granular (Rencana)
- **Deliverable**: izin per aksi (bukan hanya role), approval bertingkat, dan pembatasan penggunaan per gudang.
- **Acceptance**: Staff hanya bisa input di gudang yang ditugaskan.

### M10 — Performa & Observability (Rencana)
- **Deliverable**: queue notifikasi, indexing tambahan, logging terstruktur, health check.
- **Acceptance**: Halaman laporan dengan 100k transaksi tetap responsif.

### Urutan prioritas yang disarankan
`M1 → M2 → M3 → M5 → M4 → M6 → M7 → M8 → M9 → M10`

---

## 9. Hubungan dengan Dokumentasi Lain

| File | Fungsi |
|---|---|
| `AGENTS.md` | Instruksi utama yang dimuat otomatis (wajib baca blueprint + module). |
| `agent/AGENTS.md` | Aturan kerja, DoD, checklist, dan format UML. |
| `agent/blueprint.md` | Dokumen ini: proses bisnis, invariant, status, milestone. |
| `agent/module.md` | Manual penggunaan + UML per modul (teknis implementasi). |
| `README.md` | Ringkasan instalasi dan fitur untuk pengguna umum. |
| `opencode.jsonc` | Mendaftarkan keempat file di atas sebagai `instructions` OpenCode. |

Setiap kali agent menyelesaikan pekerjaan, siklus dokumentasinya: **kode → tes → `module.md` → `blueprint.md` (jika perlu) → `README.md` (jika user-visible)**.

---

## 10. Lampiran — Ringkasan Aturan Validasi

| Field / Aksi | Aturan |
|---|---|
| `sku` | Wajib, unik, maksimal 64 karakter |
| `barcode` | Opsional, unik, maksimal 64; kosong → SKU |
| `nama` | Wajib, maksimal 255 |
| `harga` | Wajib, numerik, minimal 0 |
| `satuan` | Wajib, maksimal 20 |
| `stok` (stok awal) | Wajib, integer, minimal 0 |
| `min_stock` | Wajib, integer, minimal 0 |
| `batch_number` | Opsional, maksimal 100 |
| `expired_at` | Opsional, tanggal valid |
| `jumlah` transaksi | Wajib, integer, minimal 1, tidak boleh melebihi stok untuk `keluar` |
| `tanggal` | Wajib, tanggal valid, tidak boleh di masa depan |
| `stok_fisik` (opname) | Wajib, integer, minimal 0, harus berbeda dari stok sistem |
| Transfer | Gudang asal ≠ tujuan; stok cukup; produk sesuai gudang asal |
| Hapus produk | Ditolak jika punya riwayat transaksi |
| Audit log | Hanya `admin` & `manajer` |
| Pagination | 10 item per halaman, query string dipertahankan |
