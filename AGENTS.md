# AGENTS.md — Instruksi Wajib Sebelum Bekerja

Repository ini adalah **Gudang Warung Jajan**, sistem manajemen stok gudang berbasis Laravel 12 + Livewire Volt + Flux.

## WAJIB dibaca sebelum melakukan pekerjaan

Setiap agent (manusia maupun AI) **harus** membaca dan memahami file berikut sebelum mengubah kode, menambah fitur, memperbaiki bug, atau menulis tes:

1. `agent/blueprint.md` — proses bisnis, workflow, invariant, dan milestone pengembangan.
2. `agent/module.md` — manual penggunaan dan UML untuk setiap modul.
3. `agent/AGENTS.md` — aturan kerja, definisi selesai, dan checklist agent.

Konfigurasi `opencode.jsonc` juga memuat ketiga file tersebut sebagai `instructions` agar OpenCode memuatnya otomatis ke dalam konteks.

## WAJIB dilakukan setelah melakukan pekerjaan

1. **Perbarui `agent/module.md`** untuk modul yang disentuh: manual penggunaan (langkah UI + rute + peran) dan diagram UML yang relevan. Modul yang sudah dibuat tetapi belum terdokumentasi tetap wajib ditambahkan.
2. **Perbarui `agent/blueprint.md`** jika pekerjaan mengubah proses bisnis, invariant, alur kerja, status modul, atau roadmap/milestone.
3. **Jaga invariant sistem**: stok hanya berubah melalui transaksi; edit produk tidak mengubah stok; transfer gudang bersifat netral terhadap total stok; notifikasi stok menipis hanya sekali saat ambang baru tersentuh; setiap perubahan penting dicatat di audit log.
4. **Verifikasi**: jalankan `php artisan test` dan `vendor/bin/pint` pada file yang diubah. Semua pesan dan dokumentasi menggunakan **bahasa Indonesia**.

Lihat `agent/AGENTS.md` untuk detail checklist dan definisi selesai.
