<x-layouts.app>
    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold text-white">
                    Kelola Produk
                </h1>

                <p class="mt-1 text-sm text-neutral-400">
                    Kelola daftar produk, kategori, harga, dan batas minimum stok gudang.
                </p>
            </div>

            @if (auth()->user()->isAdmin())
                <a href="{{ route('products.create') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    <span>＋</span>
                    Tambah Produk
                </a>
            @endif
        </div>

        {{-- Notifikasi --}}
        @if (session('success'))
            <div class="rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-400">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-400">
                ⚠ {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-400">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Ringkasan --}}
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-neutral-700 bg-neutral-900 p-5">
                <p class="text-sm text-neutral-400">Total Produk Terdaftar</p>
                <h2 class="mt-2 text-3xl font-bold text-blue-400">{{ $totalProduk }}</h2>
            </div>

            <div class="rounded-xl border border-amber-500/20 bg-neutral-900 p-5">
                <p class="text-sm text-neutral-400">Produk Stok Menipis</p>
                <h2 class="mt-2 text-3xl font-bold text-amber-400">{{ $totalStokMenipis }}</h2>
            </div>
        </div>

        {{-- Pencarian & pengurutan --}}
        <form method="GET"
              action="{{ route('products.index') }}"
              class="flex flex-col gap-3 rounded-xl border border-neutral-700 bg-neutral-900 p-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="cari" class="mb-2 block text-sm text-neutral-300">Cari Produk</label>
                <input type="text"
                       id="cari"
                       name="cari"
                       value="{{ $cari }}"
                       placeholder="Cari nama, SKU, barcode, atau batch..."
                       class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white placeholder-neutral-500">
            </div>

            <div>
                <label for="urutan" class="mb-2 block text-sm text-neutral-300">Urutkan</label>
                <select id="urutan"
                        name="urutan"
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white sm:w-44">
                    <option value="terbaru" @selected($urutan === 'terbaru')>Terbaru</option>
                    <option value="nama" @selected($urutan === 'nama')>Nama A–Z</option>
                    <option value="stok" @selected($urutan === 'stok')>Stok Terendah</option>
                    <option value="harga" @selected($urutan === 'harga')>Harga Terendah</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Cari
                </button>

                @if ($cari !== '' || $urutan !== 'terbaru')
                    <a href="{{ route('products.index') }}"
                       class="rounded-lg border border-neutral-600 px-4 py-3 text-sm font-semibold text-neutral-300 transition hover:bg-neutral-800">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Tabel Produk --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="border-b border-neutral-700 p-5">
                <h2 class="font-semibold text-white">Daftar Produk</h2>
                <p class="mt-1 text-xs text-neutral-400">Stok hanya diubah melalui transaksi atau penyesuaian stok.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-800 text-xs uppercase text-neutral-400">
                        <tr>
                            <th class="px-5 py-4">No.</th>
                            <th class="px-5 py-4">Nama Produk</th>
                            <th class="px-5 py-4">Gudang</th>
                            <th class="px-5 py-4">Kategori</th>
                            <th class="px-5 py-4">Batch / Exp.</th>
                            <th class="px-5 py-4">Harga</th>
                            <th class="px-5 py-4">Stok</th>
                            <th class="px-5 py-4">Min. Stok</th>
                            <th class="px-5 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800 text-neutral-300">
                        @forelse ($products as $product)
                            <tr class="transition hover:bg-neutral-800/50">
                                <td class="px-5 py-4">{{ $products->firstItem() + $loop->index }}</td>

                                <td class="px-5 py-4">
                                    <p class="font-medium text-white">{{ $product->nama }}</p>
                                    <p class="mt-1 text-xs text-neutral-500">SKU: {{ $product->sku ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-600">Barcode: {{ $product->barcode ?? '-' }}</p>
                                </td>

                                <td class="px-5 py-4">{{ $product->warehouse->nama ?? '-' }}</td>

                                <td class="px-5 py-4">{{ $product->kategori ?? '-' }}</td>

                                <td class="px-5 py-4 text-xs">
                                    <p>{{ $product->batch_number ?? '-' }}</p>
                                    @if ($product->expired_at)
                                        <p @class([
                                            'mt-1 font-medium',
                                            'text-red-400' => $product->expired_at->isPast(),
                                            'text-amber-400' => ! $product->expired_at->isPast() && $product->expired_at->lessThanOrEqualTo(now()->addDays(30)),
                                            'text-neutral-400' => $product->expired_at->greaterThan(now()->addDays(30)),
                                        ])>
                                            Exp. {{ $product->expired_at->format('d-m-Y') }}
                                        </p>
                                    @else
                                        <p class="mt-1 text-neutral-600">Tanpa exp.</p>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    Rp {{ number_format($product->harga, 0, ',', '.') }}
                                </td>

                                <td class="px-5 py-4">
                                    <span @class([
                                        'rounded-full px-3 py-1 text-xs font-semibold',
                                        'bg-red-500/10 text-red-400' => $product->stok <= $product->min_stock,
                                        'bg-blue-500/10 text-blue-400' => $product->stok > $product->min_stock,
                                    ])>
                                        {{ $product->stok }} {{ $product->satuan }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">{{ $product->min_stock }} {{ $product->satuan }}</td>

                                <td class="px-5 py-4">
                                    @if (auth()->user()->isAdmin())
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="{{ route('products.edit', $product) }}"
                                               class="rounded-lg border border-blue-500/30 bg-blue-500/10 px-3 py-2 text-xs font-medium text-blue-400 transition hover:bg-blue-500/20">
                                                Edit
                                            </a>

                                            <form action="{{ route('products.destroy', $product) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-medium text-red-400 transition hover:bg-red-500/20">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-neutral-500">Lihat saja</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-12 text-center">
                                    <div class="text-4xl">📦</div>
                                    <p class="mt-3 font-medium text-neutral-300">
                                        {{ $cari !== '' ? 'Produk tidak ditemukan' : 'Belum ada produk' }}
                                    </p>
                                    <p class="mt-1 text-xs text-neutral-500">
                                        Coba kata kunci lain atau tambahkan produk baru.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-paginator :paginator="$products" />
        </div>

    </div>
</x-layouts.app>
