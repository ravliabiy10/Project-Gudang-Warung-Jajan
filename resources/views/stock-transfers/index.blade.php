<x-layouts.app>
    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-bold text-white">Transfer Gudang</h1>
            <p class="mt-1 text-sm text-neutral-400">
                Pindahkan stok antar gudang. Total stok global tidak berubah; perpindahan dicatat sebagai transaksi keluar dan masuk.
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-400">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-400">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if (auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_STAFF))
            {{-- Form transfer --}}
            <div class="rounded-xl border border-neutral-700 bg-neutral-900 p-6">
                <h2 class="text-lg font-semibold text-white">Buat Transfer Baru</h2>
                <p class="mt-1 text-xs text-neutral-400">Pilih produk beserta gudang asal dan tujuan.</p>

                <form method="POST"
                      action="{{ route('stock-transfers.store') }}"
                      class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="mb-2 block text-sm text-neutral-300">Produk</label>
                        <select name="product_id" required
                                class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                            <option value="">-- Pilih Produk --</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                                    {{ $product->nama }} — stok {{ $product->stok }} {{ $product->satuan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-neutral-300">Gudang Asal</label>
                        <select name="dari_warehouse_id" required
                                class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected(old('dari_warehouse_id') == $warehouse->id)>
                                    {{ $warehouse->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-neutral-300">Gudang Tujuan</label>
                        <select name="ke_warehouse_id" required
                                class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" @selected(old('ke_warehouse_id') == $warehouse->id)>
                                    {{ $warehouse->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-neutral-300">Jumlah</label>
                        <input type="number"
                               name="jumlah"
                               min="1"
                               value="{{ old('jumlah') }}"
                               required
                               class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-neutral-300">Tanggal Transfer</label>
                        <input type="date"
                               name="tanggal"
                               max="{{ now()->toDateString() }}"
                               value="{{ old('tanggal', now()->toDateString()) }}"
                               required
                               class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm text-neutral-300">Keterangan</label>
                        <input type="text"
                               name="keterangan"
                               maxlength="1000"
                               value="{{ old('keterangan') }}"
                               placeholder="Opsional"
                               class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white placeholder-neutral-500">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <button type="submit"
                                class="rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                            Simpan Transfer
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Filter --}}
        <form method="GET"
              action="{{ route('stock-transfers.index') }}"
              class="grid gap-3 rounded-xl border border-neutral-700 bg-neutral-900 p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <label class="mb-2 block text-sm text-neutral-300">Cari</label>
                <input type="text"
                       name="cari"
                       value="{{ $cari }}"
                       placeholder="Nomor, produk, atau keterangan..."
                       class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white placeholder-neutral-500">
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Produk</label>
                <select name="product_id" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <option value="">Semua produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($productId == $product->id)>{{ $product->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="mb-2 block text-sm text-neutral-300">Dari – Sampai</label>
                <div class="flex gap-2">
                    <input type="date" name="dari" value="{{ $dari }}" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <input type="date" name="sampai" value="{{ $sampai }}" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                </div>
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Terapkan Filter
                </button>

                @if ($cari !== '' || $productId || $dari || $sampai)
                    <a href="{{ route('stock-transfers.index') }}"
                       class="rounded-lg border border-neutral-600 px-5 py-3 text-sm font-semibold text-neutral-300 transition hover:bg-neutral-800">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Riwayat transfer --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="border-b border-neutral-700 p-5">
                <h2 class="text-lg font-semibold text-white">Riwayat Transfer</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-neutral-300">
                    <thead class="bg-neutral-800 text-xs uppercase text-neutral-400">
                        <tr>
                            <th class="p-3">No.</th>
                            <th class="p-3">Nomor</th>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Produk</th>
                            <th class="p-3">Dari</th>
                            <th class="p-3">Ke</th>
                            <th class="p-3">Jumlah</th>
                            <th class="p-3">Dicatat Oleh</th>
                            <th class="p-3">Keterangan</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800">
                        @forelse ($transfers as $transfer)
                            <tr class="transition hover:bg-neutral-800/50">
                                <td class="p-3">{{ $transfers->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap p-3 font-medium text-white">{{ $transfer->nomor }}</td>
                                <td class="whitespace-nowrap p-3">{{ $transfer->tanggal->format('d-m-Y') }}</td>
                                <td class="p-3">{{ $transfer->product->nama ?? 'Produk dihapus' }}</td>
                                <td class="p-3">{{ $transfer->dariWarehouse->nama ?? '-' }}</td>
                                <td class="p-3">{{ $transfer->keWarehouse->nama ?? '-' }}</td>
                                <td class="whitespace-nowrap p-3 font-medium text-white">
                                    {{ $transfer->jumlah }} {{ $transfer->product->satuan ?? '' }}
                                </td>
                                <td class="p-3 text-xs">{{ $transfer->user->name ?? '-' }}</td>
                                <td class="p-3">{{ $transfer->keterangan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-12 text-center text-neutral-500">
                                    Belum ada transfer yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-paginator :paginator="$transfers" />
        </div>

    </div>
</x-layouts.app>
