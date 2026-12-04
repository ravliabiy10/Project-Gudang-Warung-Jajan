# Aturan Kerja Agent — Gudang Warung Jajan

File ini adalah sumber kebenaran untuk tata cara bekerja di repository ini. Blueprint menjelaskan **apa** sistem ini, file ini menjelaskan **bagaimana** agent harus bekerja.

## 1. Sebelum memulai (wajib)

Baca **seluruh** file berikut, jangan hanya ringkasan:

| File | Isi |
|---|---|
| `AGENTS.md` | Instruksi utama yang dimuat otomatis oleh agent |
| `agent/AGENTS.md` | Aturan kerja ini |
| `agent/blueprint.md` | Proses bisnis, aktor, invariant, alur kerja, status, dan milestone |
| `agent/module.md` | Manual penggunaan + UML setiap modul |

Jika ada konflik antara dokumentasi dan kode, **perbarui dokumentasi** agar sesuai dengan kode setelah perubahan disetujui, dan catat perbedaan tersebut di `agent/module.md`.

## 2. Urutan kerja yang disarankan

1. Pahami permintaan dan petakan ke modul yang ada di `agent/module.md`.
2. Cek `agent/blueprint.md` bagian invariant agar perubahan tidak melanggar aturan stok/audit/notifikasi.
3. Cek milestone di blueprint: jika permintaan termasuk roadmap, tandai statusnya berubah.
4. Implementasi dengan gaya kode yang sudah ada (controller tipis, logika di service, `DB::transaction` + `lockForUpdate()` untuk perubahan stok).
5. Tambah/perbarui tes feature untuk setiap perilaku baru.
6. Jalankan verifikasi (lihat bagian 4).
7. Perbarui dokumentasi (lihat bagian 3).

## 3. Kewajiban dokumentasi setelah pekerjaan

### 3.1 `agent/module.md`
Untuk **setiap modul yang disentuh**, pastikan bagian modul tersebut berisi:

- **Status**: `Sudah dibuat`, `Sebagian`, atau `Rencana`.
- **Tujuan & aktor**: siapa yang menggunakan dan untuk apa.
- **Manual penggunaan**: langkah-langkah di UI, rute/URL, peran yang diizinkan, validasi yang berlaku, dan pesan sukses/gagal.
- **UML**: minimal satu diagram Mermaid yang relevan (use case, activity, sequence, atau class/ER).
- **File terkait**: controller, model, service, view, route, migration, dan test.
- **Catatan perubahan**: tanggal + ringkasan perubahan terakhir.

Modul yang sudah ada di kode tetapi belum punya bagian di `module.md` **wajib ditambahkan**, walau pekerjaan hanya menyentuh modul lain.

### 3.2 `agent/blueprint.md`
Perbarui jika ada perubahan pada:

- Proses bisnis (PB-xx): langkah, aktor, precondition/postcondition, atau exception.
- Invariant/aturan integritas data.
- Tabel status implementasi.
- Roadmap/milestone (tambah milestone baru, ubah status, ubah acceptance criteria).

### 3.3 README.md
Perbarui ringkasan fitur hanya jika fitur yang ditambahkan bersifat user-visible dan belum tercantum.

## 4. Definisi selesai (DoD)

Sebelum menyatakan pekerjaan selesai, agent harus:

- [ ] Semua invariant di `blueprint.md` bagian 3 masih terpenuhi.
- [ ] `php artisan test` lulus (semua test, termasuk test lama).
- [ ] `vendor/bin/pint` bersih pada file PHP yang diubah.
- [ ] `agent/module.md` diperbarui dengan manual + UML modul terkait.
- [ ] `agent/blueprint.md` diperbarui jika proses/status/roadmap berubah.
- [ ] Migrasi baru (jika ada) memiliki `down()` yang aman dan sudah dijalankan di lokal.
- [ ] Pesan flash, label UI, dan dokumentasi menggunakan bahasa Indonesia.
- [ ] Tidak ada perubahan pada file di luar cakupan permintaan tanpa alasan yang jelas.

## 5. Aturan teknis khusus sistem ini

1. **Stok**: hanya diubah lewat `StockTransaction` di dalam transaksi database dengan `lockForUpdate()`. Jangan pernah `Product::update(['stok' => ...])` dari form edit.
2. **Transfer gudang**: selalu dua transaksi (`keluar` + `masuk`) dengan jumlah sama, lalu `warehouse_id` diperbarui. Total stok global tidak berubah.
3. **Notifikasi stok menipis**: kirim hanya jika stok sebelumnya **di atas** `min_stock` dan stok sekarang **<=** `min_stock`. Gunakan `App\Services\NotifikasiStok`.
4. **Audit**: gunakan `App\Services\AuditLogger` untuk produk, transaksi stok, dan transfer gudang. Sertakan data lama/baru.
5. **Barcode**: kosongkan field untuk memakai SKU sebagai barcode. Lookup menerima barcode **atau** SKU.
6. **Tanggal transaksi**: tidak boleh di masa depan (`before_or_equal:today`).
7. **Hapus produk**: tolak jika produk memiliki riwayat transaksi.
8. **Role**: perubahan master produk hanya `admin`; transaksi & transfer `admin`/`staff`; audit log `admin`/`manajer`.
9. **UI**: tema dark, Flux + Tailwind, konsisten dengan halaman yang sudah ada.
10. **Respons**: selalu bahasa Indonesia.

## 6. Format UML

Gunakan diagram **Mermaid** di dalam blok kode ```mermaid agar langsung render di GitHub/editor. Jenis yang dipakai:

- `flowchart` — use case dan activity diagram.
- `sequenceDiagram` — interaksi antar aktor, controller, service, dan database.
- `classDiagram` — model data/ER (dapat berisi relasi dan atribut penting).

Setiap diagram diberi judul singkat dalam bahasa Indonesia di atas blok kode.
