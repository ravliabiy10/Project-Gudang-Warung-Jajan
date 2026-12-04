# Gudang Warung Jajan — Sistem Manajemen Stok Gudang

Aplikasi Laravel 12 + Livewire Volt + Flux untuk mengelola produk, transaksi stok, dan laporan gudang.

## Fitur Utama

- Autentikasi: registrasi, login, lupa password, pengaturan profil.
- Dashboard: ringkasan data, nilai stok, aktivitas terbaru, dan peringatan stok menipis.
- Produk: SKU unik, kategori, satuan, pencarian, pengurutan, pagination, batas stok minimum per produk.
- Transaksi stok: barang masuk/keluar dengan validasi stok, filter, dan pagination.
- Penyesuaian stok (opname): selisih stok fisik otomatis dicatat sebagai transaksi.
- Laporan stok: filter periode, produk, kategori, gudang, pengguna, jenis, batch, dan kondisi stok; saldo awal/akhir; grafik tren; ekspor CSV; cetak/PDF.
- Notifikasi stok menipis: dikirim ke `admin` dan `manajer` melalui database dan email saat stok baru menyentuh batas minimum.
- Audit log: jejak perubahan produk, transaksi stok, dan transfer gudang (user, IP, user agent, data lama/baru).
- Barcode: kode opsional pada produk (default ke SKU), dapat dipindai di form transaksi stok.
- Batch & kadaluarsa: nomor batch dan tanggal expired pada produk serta transaksi stok masuk; peringatan di dashboard.
- Transfer gudang: perpindahan stok antar gudang dicatat sebagai dua transaksi saling menutup.
- Peran pengguna: `admin`, `staff`, `manajer`.

## Peran

| Peran | Akses |
|---|---|
| Admin | Penuh (produk, transaksi, transfer, laporan, audit log, pengaturan) |
| Staff | Lihat produk, input transaksi/penyesuaian/transfer, lihat laporan & notifikasi |
| Manajer | Lihat produk, transaksi, transfer, laporan, notifikasi, dan audit log (tanpa perubahan) |

## Instalasi

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed   # opsional: data demo
npm run dev
php artisan serve
```

Buka `http://127.0.0.1:8000`. Akun demo setelah seeding:

| Email | Peran |
|---|---|
| admin@gudangwarungjajan.test | admin |
| staff@gudangwarungjajan.test | staff |
| manajer@gudangwarungjajan.test | manajer |

## Integritas Stok

- Stok hanya berubah melalui transaksi (`masuk`/`keluar`), termasuk stok awal saat produk dibuat.
- Edit produk tidak mengubah stok; gunakan menu **Transaksi Stok** atau **Penyesuaian Stok**.
- Produk yang memiliki riwayat transaksi tidak dapat dihapus.
- Setiap transaksi menyimpan `user_id` sebagai jejak audit.
- Transfer gudang tidak mengubah total stok global; dua transaksi (`keluar` + `masuk`) saling menutup.
- Notifikasi stok menipis hanya dikirim sekali ketika stok baru menyentuh batas minimum.
- Semua perubahan penting tercatat di `audit_logs` beserta data sebelum dan sesudah.

## Fitur Lanjutan

| Fitur | Rute | Keterangan |
|---|---|---|
| Notifikasi | `/notifikasi` | Tandai dibaca satu per satu atau semua |
| Transfer Gudang | `/stock-transfers` | Pilih produk, gudang asal, gudang tujuan, dan jumlah |
| Audit Log | `/audit-log` | Hanya `admin` dan `manajer` |
| Lookup Barcode | `/products/lookup?q=...` | JSON produk berdasarkan barcode atau SKU |

Email notifikasi memakai driver `log` pada lingkungan lokal (`MAIL_MAILER=log`), sehingga dapat dibaca di `storage/logs/laravel.log`.

## Pengujian

```bash
php artisan test
vendor/bin/pint
```

## Dokumentasi Agent

Sebelum mengubah kode, agent wajib membaca dokumentasi berikut:

- [`AGENTS.md`](AGENTS.md) — instruksi utama yang dimuat otomatis oleh agent.
- [`agent/AGENTS.md`](agent/AGENTS.md) — aturan kerja, definisi selesai, dan checklist.
- [`agent/blueprint.md`](agent/blueprint.md) — proses bisnis detail (PB-01–PB-14), invariant, workflow, status implementasi, dan milestone (M0–M10).
- [`agent/module.md`](agent/module.md) — manual penggunaan dan diagram UML untuk setiap modul, termasuk modul yang sudah dibuat sebelumnya.

Setiap selesai bekerja, agent wajib memperbarui `agent/module.md` (manual + UML modul yang disentuh) dan `agent/blueprint.md` jika proses bisnis, invariant, status, atau roadmap berubah.

## Struktur Penting

- `app/Http/Controllers/ReportController.php` — laporan & ekspor CSV
- `app/Http/Controllers/StockTransactionController.php` — transaksi & opname
- `app/Http/Controllers/StockTransferController.php` — transfer antar gudang
- `app/Http/Controllers/NotificationController.php` — inbox notifikasi
- `app/Http/Controllers/AuditLogController.php` — jejak perubahan
- `app/Services/NotifikasiStok.php` — ambang notifikasi stok menipis
- `app/Services/AuditLogger.php` — pencatatan audit
- `app/Http/Middleware/EnsureRole.php` — pembatasan peran
- `resources/views/reports/index.blade.php` — halaman laporan
- `database/migrations/2026_11_17_000001_add_roles_and_stock_details.php` — role, min stock, audit user
- `database/migrations/2026_11_17_000002_add_product_details.php` — SKU, kategori, satuan
- `database/migrations/2026_11_24_000001_add_lanjutan_features.php` — notifikasi, audit, gudang, transfer, barcode, batch/expired
