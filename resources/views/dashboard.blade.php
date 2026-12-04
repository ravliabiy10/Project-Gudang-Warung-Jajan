<x-layouts.app>
    <div class="flex h-full w-full flex-1 flex-col gap-6 p-4 md:p-6">

        {{-- Header Sambutan --}}
        <div class="relative overflow-hidden rounded-2xl border border-blue-500/20 bg-gradient-to-r from-blue-950 via-slate-900 to-neutral-900 p-6 md:p-8">
            <div class="relative z-10">
                <p class="text-sm font-medium text-blue-300">
                    SISTEM MANAJEMEN STOK GUDANG
                </p>

                <h1 class="mt-3 text-2xl font-bold text-white md:text-3xl">
                    Selamat Datang, {{ auth()->user()->name }}!
                </h1>

                <p class="mt-2 max-w-xl text-sm text-neutral-300">
                    Pantau dan kelola data produk gudang kamu dengan mudah melalui dashboard Gudang Warung Jajan.
                </p>

                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('products.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                        <span>📦</span>
                        Kelola Produk
                        <span>→</span>
                    </a>

                    <a href="{{ route('reports.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                        <span>📊</span>
                        Lihat Laporan Stok
                        <span>→</span>
                    </a>
                </div>
            </div>

            <div class="pointer-events-none absolute -right-10 -top-16 text-[180px] opacity-10">
                📦
            </div>
        </div>

        {{-- Judul Statistik --}}
        <div>
            <h2 class="text-lg font-bold text-white">
                Ringkasan Data
            </h2>
            <p class="mt-1 text-sm text-neutral-400">
                Informasi singkat mengenai data Gudang Warung Jajan.
            </p>
        </div>

        {{-- Kartu Statistik --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Total Pengguna --}}
            <div class="group rounded-xl border border-blue-500/20 bg-neutral-900 p-5 transition duration-300 hover:-translate-y-1 hover:border-blue-500/50">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">
                        Total Pengguna
                    </p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-500/10 text-2xl">
                        👥
                    </div>
                </div>

                <h3 class="mt-4 text-3xl font-bold text-blue-400">
                    {{ $totalPengguna }}
                </h3>

                <p class="mt-2 text-xs text-neutral-500">
                    Jumlah akun terdaftar
                </p>
            </div>

            {{-- Total Produk --}}
            <div class="group rounded-xl border border-green-500/20 bg-neutral-900 p-5 transition duration-300 hover:-translate-y-1 hover:border-green-500/50">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">
                        Total Produk
                    </p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-green-500/10 text-2xl">
                        📦
                    </div>
                </div>

                <h3 class="mt-4 text-3xl font-bold text-green-400">
                    {{ $totalProduk }}
                </h3>

                <p class="mt-2 text-xs text-neutral-500">
                    Jumlah produk terdaftar
                </p>
            </div>

            {{-- Total Transaksi --}}
            <div class="group rounded-xl border border-purple-500/20 bg-neutral-900 p-5 transition duration-300 hover:-translate-y-1 hover:border-purple-500/50">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">
                        Total Transaksi
                    </p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-purple-500/10 text-2xl">
                        📊
                    </div>
                </div>

                <h3 class="mt-4 text-3xl font-bold text-purple-400">
                    {{ $totalTransaksi }}
                </h3>

                <p class="mt-2 text-xs text-neutral-500">
                    Jumlah transaksi tercatat
                </p>
            </div>

            {{-- Nilai Stok --}}
            <div class="group rounded-xl border border-emerald-500/20 bg-neutral-900 p-5 transition duration-300 hover:-translate-y-1 hover:border-emerald-500/50">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">
                        Nilai Stok
                    </p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-500/10 text-2xl">
                        💰
                    </div>
                </div>

                <h3 class="mt-4 text-2xl font-bold text-emerald-400">
                    Rp {{ number_format($nilaiStok, 0, ',', '.') }}
                </h3>

                <p class="mt-2 text-xs text-neutral-500">
                    Estimasi nilai persediaan gudang
                </p>
            </div>

        </div>

        {{-- Aktivitas Terbaru --}}
        <div class="rounded-xl border border-neutral-700 bg-neutral-900 p-5 md:p-6">

            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-500/10 text-xl">
                    🕒
                </div>

                <div>
                    <h2 class="font-semibold text-white">
                        Aktivitas Terbaru
                    </h2>
                    <p class="text-xs text-neutral-500">
                        Lima transaksi terakhir Gudang Warung Jajan
                    </p>
                </div>
            </div>

            <div class="mt-5 space-y-3">

                @forelse ($aktivitasTerbaru as $aktivitas)

                    <div class="flex flex-col gap-3 rounded-lg border border-neutral-700 bg-neutral-950/50 p-4 sm:flex-row sm:items-center sm:justify-between">

                        <div class="flex items-center gap-3">

                            <div class="flex h-10 w-10 items-center justify-center rounded-lg {{ $aktivitas->jenis == 'masuk' ? 'bg-green-500/10' : 'bg-red-500/10' }}">
                                <span class="text-xl">
                                    {{ $aktivitas->jenis == 'masuk' ? '📥' : '📤' }}
                                </span>
                            </div>

                            <div>
                                <p class="font-semibold text-white">
                                    {{ $aktivitas->product->nama ?? 'Produk dihapus' }}
                                </p>

                                <p class="text-xs text-neutral-400">
                                    {{ $aktivitas->tanggal->format('d-m-Y') }}
                                </p>

                                @if ($aktivitas->keterangan)
                                    <p class="mt-1 text-xs text-neutral-500">
                                        {{ $aktivitas->keterangan }}
                                    </p>
                                @endif
                            </div>

                        </div>

                        <div class="flex items-center gap-3">
                            <span class="font-semibold text-white">
                                {{ $aktivitas->jumlah }} barang
                            </span>

                            @if ($aktivitas->jenis == 'masuk')
                                <span class="rounded-full bg-green-500/10 px-3 py-1 text-xs font-semibold text-green-400">
                                    Stok Masuk
                                </span>
                            @else
                                <span class="rounded-full bg-red-500/10 px-3 py-1 text-xs font-semibold text-red-400">
                                    Stok Keluar
                                </span>
                            @endif
                        </div>

                    </div>

                @empty

                    <div class="rounded-lg border border-dashed border-neutral-700 bg-neutral-950/50 p-6 text-center">
                        <div class="text-3xl">📋</div>

                        <p class="mt-3 text-sm font-medium text-neutral-300">
                            Belum ada aktivitas
                        </p>

                        <p class="mt-1 text-xs text-neutral-500">
                            Aktivitas transaksi akan ditampilkan di sini.
                        </p>
                    </div>

                @endforelse

            </div>
        </div>

        {{-- Stok Menipis --}}
        <div class="rounded-xl border border-amber-500/20 bg-neutral-900 p-5 md:p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-500/10 text-xl">
                    ⚠️
                </div>

                <div>
                    <h2 class="font-semibold text-white">
                        Stok Menipis
                    </h2>
                    <p class="text-xs text-neutral-500">
                        Produk yang mencapai batas minimum stok
                    </p>
                </div>
            </div>

            @if ($stokMenipis->isNotEmpty())
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach ($stokMenipis as $produk)
                        <a href="{{ route('products.index', ['cari' => $produk->nama]) }}"
                           wire:navigate
                           class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-medium text-amber-300 transition hover:bg-amber-500/20">
                            {{ $produk->nama }} — {{ $produk->stok }} / min. {{ $produk->min_stock }} unit
                        </a>
                    @endforeach
                </div>
            @else
                <div class="mt-5 rounded-lg border border-dashed border-neutral-700 p-6 text-center">
                    <p class="text-sm font-medium text-neutral-300">
                        Semua stok dalam kondisi aman
                    </p>
                    <p class="mt-1 text-xs text-neutral-500">
                        Tidak ada produk yang mencapai batas minimum stok.
                    </p>
                </div>
            @endif
        </div>

        {{-- Peringatan Kadaluarsa --}}
        <div class="rounded-xl border border-red-500/20 bg-neutral-900 p-5 md:p-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-500/10 text-xl">
                    📅
                </div>

                <div>
                    <h2 class="font-semibold text-white">
                        Peringatan Kadaluarsa
                    </h2>
                    <p class="text-xs text-neutral-500">
                        Produk sudah kadaluarsa atau akan kadaluarsa dalam 30 hari.
                    </p>
                </div>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div class="rounded-lg border border-red-500/20 bg-red-500/5 p-4">
                    <p class="text-sm font-semibold text-red-400">
                        Sudah Kadaluarsa ({{ $kadaluarsa->count() }})
                    </p>

                    @if ($kadaluarsa->isNotEmpty())
                        <div class="mt-3 space-y-2">
                            @foreach ($kadaluarsa as $produk)
                                <a href="{{ route('products.index', ['cari' => $produk->sku]) }}"
                                   wire:navigate
                                   class="block text-xs text-neutral-300 transition hover:text-white">
                                    • {{ $produk->nama }} — {{ $produk->expired_at->format('d-m-Y') }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 text-xs text-neutral-500">Tidak ada produk kadaluarsa.</p>
                    @endif
                </div>

                <div class="rounded-lg border border-amber-500/20 bg-amber-500/5 p-4">
                    <p class="text-sm font-semibold text-amber-400">
                        Akan Kadaluarsa ({{ $akanKadaluarsa->count() }})
                    </p>

                    @if ($akanKadaluarsa->isNotEmpty())
                        <div class="mt-3 space-y-2">
                            @foreach ($akanKadaluarsa as $produk)
                                <a href="{{ route('products.index', ['cari' => $produk->sku]) }}"
                                   wire:navigate
                                   class="block text-xs text-neutral-300 transition hover:text-white">
                                    • {{ $produk->nama }} — {{ $produk->expired_at->format('d-m-Y') }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 text-xs text-neutral-500">Tidak ada produk yang segera kadaluarsa.</p>
                    @endif
                </div>
            </div>

            @if ($notifikasiBelumDibaca > 0)
                <a href="{{ route('notifications.index') }}"
                   wire:navigate
                   class="mt-4 inline-flex items-center gap-2 text-xs font-semibold text-blue-400 transition hover:text-blue-300">
                    🔔 {{ $notifikasiBelumDibaca }} notifikasi belum dibaca — lihat sekarang →
                </a>
            @endif
        </div>

    </div>
</x-layouts.app>
