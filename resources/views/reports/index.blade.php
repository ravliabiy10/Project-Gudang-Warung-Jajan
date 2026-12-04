<x-layouts.app>
    <style>
        @media print {
            [data-flux-sidebar],
            [data-flux-header],
            header,
            button {
                display: none !important;
            }

            body,
            div,
            table,
            th,
            td,
            span,
            h1,
            h2,
            h3,
            p {
                background: transparent !important;
                color: #000 !important;
                box-shadow: none !important;
            }
        }
    </style>

    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold text-white">
                    Laporan Stok Gudang
                </h1>

                <p class="mt-1 text-sm text-neutral-400">
                    Lihat ringkasan stok produk dan transaksi gudang dalam satu halaman.
                </p>
            </div>

            <div class="flex flex-wrap gap-2 print:hidden">
                <a href="{{ route('reports.export', $filterQuery) }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-2.5 text-sm font-semibold text-green-400 transition hover:bg-green-500/20">
                    <span>⬇</span>
                    Unduh CSV
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-2 rounded-lg border border-neutral-600 bg-neutral-800 px-4 py-2.5 text-sm font-semibold text-neutral-200 transition hover:bg-neutral-700">
                    <span>🖨</span>
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        {{-- Filter laporan --}}
        <form method="GET"
              action="{{ route('reports.index') }}"
              class="rounded-xl border border-neutral-700 bg-neutral-900 p-5 print:hidden">

            <h2 class="font-semibold text-white">Filter Laporan</h2>
            <p class="mt-1 text-xs text-neutral-400">Gabungkan beberapa filter untuk menyempitkan data laporan.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div>
                    <label for="dari" class="mb-2 block text-sm text-neutral-300">Dari Tanggal</label>
                    <input type="date" id="dari" name="dari" value="{{ $dari }}"
                           class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                </div>

                <div>
                    <label for="sampai" class="mb-2 block text-sm text-neutral-300">Sampai Tanggal</label>
                    <input type="date" id="sampai" name="sampai" value="{{ $sampai }}"
                           class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                </div>

                <div>
                    <label for="product_id" class="mb-2 block text-sm text-neutral-300">Produk</label>
                    <select id="product_id" name="product_id"
                            class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                        <option value="">Semua produk</option>
                        @foreach ($pilihanProduk as $opsi)
                            <option value="{{ $opsi->id }}" @selected($productId == $opsi->id)>
                                {{ $opsi->nama }} ({{ $opsi->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kategori" class="mb-2 block text-sm text-neutral-300">Kategori</label>
                    <select id="kategori" name="kategori"
                            class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                        <option value="">Semua kategori</option>
                        @foreach ($pilihanKategori as $opsi)
                            <option value="{{ $opsi }}" @selected($kategori === $opsi)>{{ $opsi }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="warehouse_id" class="mb-2 block text-sm text-neutral-300">Gudang</label>
                    <select id="warehouse_id" name="warehouse_id"
                            class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                        <option value="">Semua gudang</option>
                        @foreach ($pilihanGudang as $opsi)
                            <option value="{{ $opsi->id }}" @selected($warehouseId == $opsi->id)>{{ $opsi->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="user_id" class="mb-2 block text-sm text-neutral-300">Dicatat Oleh</label>
                    <select id="user_id" name="user_id"
                            class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                        <option value="">Semua pengguna</option>
                        @foreach ($pilihanUser as $opsi)
                            <option value="{{ $opsi->id }}" @selected($userId == $opsi->id)>{{ $opsi->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="jenis" class="mb-2 block text-sm text-neutral-300">Jenis Transaksi</label>
                    <select id="jenis" name="jenis"
                            class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                        <option value="">Semua jenis</option>
                        <option value="masuk" @selected($jenis === 'masuk')>Stok Masuk</option>
                        <option value="keluar" @selected($jenis === 'keluar')>Stok Keluar</option>
                    </select>
                </div>

                <div>
                    <label for="batch_number" class="mb-2 block text-sm text-neutral-300">Nomor Batch</label>
                    <input type="text" id="batch_number" name="batch_number" value="{{ $batchNumber }}"
                           placeholder="Cari batch..."
                           class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white placeholder-neutral-500">
                </div>

                <div>
                    <label for="kondisi" class="mb-2 block text-sm text-neutral-300">Kondisi Stok</label>
                    <select id="kondisi" name="kondisi"
                            class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                        <option value="">Semua kondisi</option>
                        <option value="menipis" @selected($kondisi === 'menipis')>Stok Menipis</option>
                        <option value="akan_kadaluarsa" @selected($kondisi === 'akan_kadaluarsa')>Akan Kadaluarsa (30 hari)</option>
                        <option value="kadaluarsa" @selected($kondisi === 'kadaluarsa')>Sudah Kadaluarsa</option>
                    </select>
                </div>

                <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                    <button type="submit"
                            class="flex-1 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                        Terapkan Filter
                    </button>

                    @if ($filterQuery)
                        <a href="{{ route('reports.index') }}"
                           class="rounded-lg border border-neutral-600 px-5 py-3 text-sm font-semibold text-neutral-300 transition hover:bg-neutral-800">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="flex flex-wrap gap-x-6 gap-y-1 text-xs text-neutral-500">
            <p>
                Periode laporan:
                <span class="font-semibold text-neutral-300">{{ $periodeLabel }}</span>
            </p>
            <p>
                Filter:
                <span class="font-semibold text-neutral-300">{{ $filterLabel }}</span>
            </p>
        </div>

        {{-- Kartu ringkasan --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div class="rounded-xl border border-blue-500/20 bg-neutral-900 p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">Total Produk</p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-500/10 text-2xl">📦</div>
                </div>
                <h3 class="mt-4 text-3xl font-bold text-blue-400">{{ $ringkasan['total_produk'] }}</h3>
                <p class="mt-2 text-xs text-neutral-500">Jenis produk terdaftar</p>
            </div>

            <div class="rounded-xl border border-cyan-500/20 bg-neutral-900 p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">Total Stok Saat Ini</p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-cyan-500/10 text-2xl">🏷️</div>
                </div>
                <h3 class="mt-4 text-3xl font-bold text-cyan-400">{{ $ringkasan['total_stok'] }}</h3>
                <p class="mt-2 text-xs text-neutral-500">Total unit di seluruh produk</p>
            </div>

            <div class="rounded-xl border border-emerald-500/20 bg-neutral-900 p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">Nilai Stok</p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-emerald-500/10 text-2xl">💰</div>
                </div>
                <h3 class="mt-4 text-2xl font-bold text-emerald-400">Rp {{ number_format($ringkasan['nilai_stok'], 0, ',', '.') }}</h3>
                <p class="mt-2 text-xs text-neutral-500">Estimasi nilai persediaan</p>
            </div>

            <div class="rounded-xl border border-purple-500/20 bg-neutral-900 p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">Total Transaksi</p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-purple-500/10 text-2xl">🔄</div>
                </div>
                <h3 class="mt-4 text-3xl font-bold text-purple-400">{{ $ringkasan['total_transaksi'] }}</h3>
                <p class="mt-2 text-xs text-neutral-500">Transaksi pada periode ini</p>
            </div>

            <div class="rounded-xl border border-green-500/20 bg-neutral-900 p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">Barang Masuk</p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-green-500/10 text-2xl">📥</div>
                </div>
                <h3 class="mt-4 text-3xl font-bold text-green-400">{{ $ringkasan['total_masuk'] }}</h3>
                <p class="mt-2 text-xs text-neutral-500">Total unit masuk pada periode ini</p>
            </div>

            <div class="rounded-xl border border-red-500/20 bg-neutral-900 p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-neutral-400">Barang Keluar</p>
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-500/10 text-2xl">📤</div>
                </div>
                <h3 class="mt-4 text-3xl font-bold text-red-400">{{ $ringkasan['total_keluar'] }}</h3>
                <p class="mt-2 text-xs text-neutral-500">Total unit keluar pada periode ini</p>
            </div>
        </div>

        {{-- Grafik tren --}}
        <div class="rounded-xl border border-neutral-700 bg-neutral-900 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-white">Tren Pergerakan Stok</h2>
                    <p class="mt-1 text-xs text-neutral-400">Maksimal 12 periode terakhir.</p>
                </div>

                <div class="flex gap-4 text-xs text-neutral-400">
                    <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-green-500"></span> Masuk</span>
                    <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-sm bg-red-500"></span> Keluar</span>
                </div>
            </div>

            @php
                $maksTren = 1;
                foreach ($tren as $titik) {
                    $maksTren = max($maksTren, $titik['masuk'], $titik['keluar']);
                }
            @endphp

            @if ($tren)
                <div class="mt-5 flex h-44 items-end gap-2 overflow-x-auto pb-2">
                    @foreach ($tren as $titik)
                        <div class="flex min-w-12 flex-1 flex-col items-center gap-1">
                            <div class="flex h-28 w-full items-end justify-center gap-0.5">
                                <div class="w-1/3 rounded-t bg-green-500/70"
                                     style="height: {{ ($titik['masuk'] / $maksTren) * 100 }}%"
                                     title="Masuk: {{ $titik['masuk'] }}"></div>
                                <div class="w-1/3 rounded-t bg-red-500/70"
                                     style="height: {{ ($titik['keluar'] / $maksTren) * 100 }}%"
                                     title="Keluar: {{ $titik['keluar'] }}"></div>
                            </div>
                            <span class="text-[10px] text-neutral-500">{{ $titik['label'] }}</span>
                            <span class="text-[10px] text-neutral-400">+{{ $titik['masuk'] }} / -{{ $titik['keluar'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-5 rounded-lg border border-dashed border-neutral-700 p-6 text-center text-sm text-neutral-500">
                    Belum ada transaksi untuk ditampilkan pada grafik.
                </div>
            @endif
        </div>

        {{-- Peringatan stok menipis --}}
        @if ($stokMenipis->isNotEmpty())
            <div class="rounded-xl border border-amber-500/30 bg-amber-500/5 p-5">
                <div class="flex items-start gap-3">
                    <span class="text-2xl">⚠️</span>

                    <div class="flex-1">
                        <h2 class="font-semibold text-amber-300">Stok Menipis</h2>

                        <p class="mt-1 text-xs text-amber-200/60">
                            {{ $stokMenipis->count() }} produk berada di bawah atau pada batas minimum stok masing-masing.
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($stokMenipis as $item)
                                <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-medium text-amber-300">
                                    {{ $item['product']->nama }} — {{ $item['stok'] }} / min. {{ $item['min_stock'] }} unit
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Ringkasan stok per produk --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="border-b border-neutral-700 p-5">
                <h2 class="font-semibold text-white">Ringkasan Stok per Produk</h2>
                <p class="mt-1 text-xs text-neutral-400">Saldo awal direkonstruksi dari transaksi pada periode terpilih.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-800 text-xs uppercase text-neutral-400">
                        <tr>
                            <th class="px-5 py-4">No.</th>
                            <th class="px-5 py-4">SKU</th>
                            <th class="px-5 py-4">Barcode</th>
                            <th class="px-5 py-4">Nama Produk</th>
                            <th class="px-5 py-4">Kategori</th>
                            <th class="px-5 py-4">Gudang</th>
                            <th class="px-5 py-4">Batch / Exp.</th>
                            <th class="px-5 py-4">Stok Awal</th>
                            <th class="px-5 py-4">Masuk</th>
                            <th class="px-5 py-4">Keluar</th>
                            <th class="px-5 py-4">Stok Akhir</th>
                            <th class="px-5 py-4">Satuan</th>
                            <th class="px-5 py-4">Min.</th>
                            <th class="px-5 py-4">Nilai Stok</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800 text-neutral-300">
                        @forelse ($products as $baris)
                            <tr class="transition hover:bg-neutral-800/50">
                                <td class="px-5 py-4">{{ $loop->iteration }}</td>
                                <td class="px-5 py-4 text-xs text-neutral-400">{{ $baris['product']->sku ?? '-' }}</td>
                                <td class="px-5 py-4 text-xs text-neutral-400">{{ $baris['product']->barcode ?? '-' }}</td>
                                <td class="px-5 py-4 font-medium text-white">{{ $baris['product']->nama }}</td>
                                <td class="px-5 py-4">{{ $baris['product']->kategori ?? '-' }}</td>
                                <td class="px-5 py-4">{{ $baris['product']->warehouse->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-xs">
                                    <p>{{ $baris['product']->batch_number ?? '-' }}</p>
                                    <p class="mt-0.5 {{ $baris['product']->expired_at?->isPast() ? 'text-red-400' : 'text-neutral-500' }}">
                                        {{ $baris['expired'] }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">{{ $baris['stok_awal'] }}</td>
                                <td class="px-5 py-4 font-medium text-green-400">+{{ $baris['masuk'] }}</td>
                                <td class="px-5 py-4 font-medium text-red-400">-{{ $baris['keluar'] }}</td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'rounded-full px-3 py-1 text-xs font-semibold',
                                        'bg-red-500/10 text-red-400' => $baris['menipis'],
                                        'bg-blue-500/10 text-blue-400' => ! $baris['menipis'],
                                    ])>
                                        {{ $baris['stok'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">{{ $baris['product']->satuan ?? '-' }}</td>
                                <td class="px-5 py-4">{{ $baris['min_stock'] }}</td>
                                <td class="px-5 py-4">Rp {{ number_format($baris['nilai'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="px-5 py-12 text-center">
                                    <div class="text-4xl">📦</div>
                                    <p class="mt-3 font-medium text-neutral-300">Belum ada produk</p>
                                    <p class="mt-1 text-xs text-neutral-500">Tambahkan produk terlebih dahulu untuk melihat laporan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Rincian transaksi --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="border-b border-neutral-700 p-5">
                <h2 class="font-semibold text-white">Rincian Transaksi</h2>
                <p class="mt-1 text-xs text-neutral-400">
                    {{ $ringkasan['total_transaksi'] }} transaksi pada periode {{ strtolower($periodeLabel) }}.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-neutral-800 text-xs uppercase text-neutral-400">
                        <tr>
                            <th class="px-5 py-4">No.</th>
                            <th class="px-5 py-4">Tanggal</th>
                            <th class="px-5 py-4">SKU</th>
                            <th class="px-5 py-4">Produk</th>
                            <th class="px-5 py-4">Gudang</th>
                            <th class="px-5 py-4">Batch</th>
                            <th class="px-5 py-4">Jenis</th>
                            <th class="px-5 py-4">Jumlah</th>
                            <th class="px-5 py-4">Satuan</th>
                            <th class="px-5 py-4">Keterangan</th>
                            <th class="px-5 py-4">Dicatat Oleh</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800 text-neutral-300">
                        @forelse ($transaksiPaginator as $transaksi)
                            <tr class="transition hover:bg-neutral-800/50">
                                <td class="px-5 py-4">{{ $transaksiPaginator->firstItem() + $loop->index }}</td>
                                <td class="px-5 py-4">{{ $transaksi->tanggal->format('d-m-Y') }}</td>
                                <td class="px-5 py-4 text-xs text-neutral-400">{{ $transaksi->product->sku ?? '-' }}</td>
                                <td class="px-5 py-4 font-medium text-white">
                                    {{ $transaksi->product->nama ?? 'Produk dihapus' }}
                                </td>
                                <td class="px-5 py-4">{{ $transaksi->product->warehouse->nama ?? '-' }}</td>
                                <td class="px-5 py-4">{{ $transaksi->batch_number ?: ($transaksi->product->batch_number ?? '-') }}</td>
                                <td class="px-5 py-4">
                                    @if ($transaksi->jenis === 'masuk')
                                        <span class="rounded-full bg-green-500/10 px-3 py-1 text-xs font-semibold text-green-400">Stok Masuk</span>
                                    @else
                                        <span class="rounded-full bg-red-500/10 px-3 py-1 text-xs font-semibold text-red-400">Stok Keluar</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 font-medium text-white">{{ $transaksi->jumlah }}</td>
                                <td class="px-5 py-4">{{ $transaksi->product->satuan ?? '-' }}</td>
                                <td class="px-5 py-4">{{ $transaksi->keterangan ?? '-' }}</td>
                                <td class="px-5 py-4 text-xs">{{ $transaksi->user->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-5 py-12 text-center">
                                    <div class="text-4xl">📋</div>
                                    <p class="mt-3 font-medium text-neutral-300">Belum ada transaksi</p>
                                    <p class="mt-1 text-xs text-neutral-500">Transaksi stok akan ditampilkan di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($ringkasan['total_transaksi'] > 0)
                        <tfoot class="border-t border-neutral-700 bg-neutral-800/50 text-xs font-semibold text-white">
                            <tr>
                                <td class="px-5 py-4" colspan="7">Total per periode</td>
                                <td class="px-5 py-4">
                                    <span class="text-green-400">+{{ $ringkasan['total_masuk'] }}</span>
                                    /
                                    <span class="text-red-400">-{{ $ringkasan['total_keluar'] }}</span>
                                </td>
                                <td class="px-5 py-4" colspan="3">{{ $ringkasan['total_transaksi'] }} transaksi</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <x-paginator :paginator="$transaksiPaginator" />
        </div>

    </div>
</x-layouts.app>
