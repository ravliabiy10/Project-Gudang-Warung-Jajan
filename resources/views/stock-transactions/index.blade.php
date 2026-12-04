<x-layouts.app>
    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Judul halaman --}}
        <div>
            <h1 class="text-2xl font-bold text-white">
                Transaksi Stok
            </h1>
            <p class="mt-1 text-sm text-neutral-400">
                Catat barang masuk, barang keluar, dan penyesuaian stok gudang.
            </p>
        </div>

        {{-- Notifikasi --}}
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
            {{-- Form transaksi & penyesuaian --}}
            <div class="grid gap-6 lg:grid-cols-2">

                <div class="rounded-xl border border-neutral-700 bg-neutral-900 p-6">
                    <h2 class="text-lg font-semibold text-white mb-1">Tambah Transaksi</h2>
                    <p class="text-xs text-neutral-400 mb-5">Catat barang masuk atau keluar.</p>

                    <form action="{{ route('stock-transactions.store') }}"
                          method="POST"
                          class="space-y-5">
                        @csrf

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Scan Barcode / SKU</label>
                            <input type="text"
                                   id="barcode-scan"
                                   autocomplete="off"
                                   placeholder="Scan atau ketik barcode..."
                                   class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                            <p id="barcode-hint" class="mt-2 text-xs text-neutral-500">
                                Produk akan terpilih otomatis saat barcode cocok.
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Pilih Produk</label>
                            <select name="product_id"
                                    required
                                    class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                                <option value="">-- Pilih Produk --</option>

                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}"
                                            @selected(old('product_id') == $product->id)>
                                        {{ $product->nama }} (Stok: {{ $product->stok }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Jenis Transaksi</label>
                            <select name="jenis"
                                    required
                                    class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                                <option value="">-- Pilih Jenis --</option>
                                <option value="masuk" @selected(old('jenis') == 'masuk')>Stok Masuk</option>
                                <option value="keluar" @selected(old('jenis') == 'keluar')>Stok Keluar</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Jumlah Barang</label>
                            <input type="number"
                                   name="jumlah"
                                   min="1"
                                   value="{{ old('jumlah') }}"
                                   required
                                   class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm text-neutral-300 mb-2">Batch (stok masuk)</label>
                                <input type="text"
                                       name="batch_number"
                                       maxlength="100"
                                       value="{{ old('batch_number') }}"
                                       placeholder="Contoh: BATCH-2026-11"
                                       class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                            </div>

                            <div>
                                <label class="block text-sm text-neutral-300 mb-2">Expired (stok masuk)</label>
                                <input type="date"
                                       name="expired_at"
                                       value="{{ old('expired_at') }}"
                                       class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Tanggal Transaksi</label>
                            <input type="date"
                                   name="tanggal"
                                   max="{{ now()->toDateString() }}"
                                   value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                                   required
                                   class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Keterangan</label>
                            <textarea name="keterangan"
                                      rows="3"
                                      class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3"
                                      placeholder="Contoh: Pembelian barang dari supplier">{{ old('keterangan') }}</textarea>
                        </div>

                        <button type="submit"
                                class="px-6 py-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                            Simpan Transaksi
                        </button>
                    </form>
                </div>

                <div class="rounded-xl border border-amber-500/20 bg-neutral-900 p-6">
                    <h2 class="text-lg font-semibold text-white mb-1">Penyesuaian Stok (Opname)</h2>
                    <p class="text-xs text-neutral-400 mb-5">Selisih antara stok sistem dan stok fisik dicatat otomatis.</p>

                    <form action="{{ route('stock-transactions.adjust') }}"
                          method="POST"
                          class="space-y-5">
                        @csrf

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Pilih Produk</label>
                            <select name="product_id"
                                    required
                                    class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                                <option value="">-- Pilih Produk --</option>

                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}"
                                            @selected(old('product_id') == $product->id)>
                                        {{ $product->nama }} (Stok sistem: {{ $product->stok }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Stok Fisik Aktual</label>
                            <input type="number"
                                   name="stok_fisik"
                                   min="0"
                                   value="{{ old('stok_fisik') }}"
                                   required
                                   class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Tanggal Opname</label>
                            <input type="date"
                                   name="tanggal"
                                   max="{{ now()->toDateString() }}"
                                   value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                                   required
                                   class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3">
                        </div>

                        <div>
                            <label class="block text-sm text-neutral-300 mb-2">Keterangan</label>
                            <textarea name="keterangan"
                                      rows="3"
                                      class="w-full rounded-lg bg-neutral-800 border border-neutral-700 text-white p-3"
                                      placeholder="Contoh: Hasil hitung fisik gudang">{{ old('keterangan') }}</textarea>
                        </div>

                        <button type="submit"
                                class="px-6 py-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold">
                            Simpan Penyesuaian
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Filter riwayat --}}
        <form method="GET"
              action="{{ route('stock-transactions.index') }}"
              class="grid gap-3 rounded-xl border border-neutral-700 bg-neutral-900 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <div class="lg:col-span-2">
                <label class="mb-2 block text-sm text-neutral-300">Cari</label>
                <input type="text"
                       name="cari"
                       value="{{ $cari }}"
                       placeholder="Produk atau keterangan..."
                       class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white placeholder-neutral-500">
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Batch</label>
                <input type="text"
                       name="batch_number"
                       value="{{ $batchNumber }}"
                       placeholder="Nomor batch..."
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

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Jenis</label>
                <select name="jenis" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <option value="">Semua jenis</option>
                    <option value="masuk" @selected($jenis === 'masuk')>Stok Masuk</option>
                    <option value="keluar" @selected($jenis === 'keluar')>Stok Keluar</option>
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Dari – Sampai</label>
                <div class="flex gap-2">
                    <input type="date" name="dari" value="{{ $dari }}" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <input type="date" name="sampai" value="{{ $sampai }}" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                </div>
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Terapkan Filter
                </button>

                @if ($cari !== '' || $jenis || $productId || $batchNumber || $dari || $sampai)
                    <a href="{{ route('stock-transactions.index') }}"
                       class="rounded-lg border border-neutral-600 px-5 py-3 text-sm font-semibold text-neutral-300 transition hover:bg-neutral-800">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Riwayat transaksi --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="flex flex-col justify-between gap-3 border-b border-neutral-700 p-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-semibold text-white">Riwayat Transaksi</h2>
                    <p class="mt-1 text-xs text-neutral-400">Filter aktif: {{ $ringkasan['masuk'] }} unit masuk, {{ $ringkasan['keluar'] }} unit keluar.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-neutral-300">
                    <thead class="bg-neutral-800 text-xs uppercase text-neutral-400">
                        <tr>
                            <th class="p-3">No.</th>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Produk</th>
                            <th class="p-3">Batch / Exp.</th>
                            <th class="p-3">Jenis</th>
                            <th class="p-3">Jumlah</th>
                            <th class="p-3">Keterangan</th>
                            <th class="p-3">Dicatat Oleh</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800">
                        @forelse ($transactions as $transaction)
                            <tr class="transition hover:bg-neutral-800/50">
                                <td class="p-3">{{ $transactions->firstItem() + $loop->index }}</td>
                                <td class="p-3">{{ $transaction->tanggal->format('d-m-Y') }}</td>
                                <td class="p-3 font-medium text-white">
                                    {{ $transaction->product->nama ?? 'Produk dihapus' }}
                                </td>
                                <td class="p-3 text-xs">
                                    <p>{{ $transaction->batch_number ?: ($transaction->product->batch_number ?? '-') }}</p>
                                    @if ($transaction->expired_at)
                                        <p class="mt-0.5 text-red-400">Exp. {{ $transaction->expired_at->format('d-m-Y') }}</p>
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if ($transaction->jenis == 'masuk')
                                        <span class="rounded-full bg-green-500/10 px-3 py-1 text-xs font-semibold text-green-400">Stok Masuk</span>
                                    @else
                                        <span class="rounded-full bg-red-500/10 px-3 py-1 text-xs font-semibold text-red-400">Stok Keluar</span>
                                    @endif
                                </td>
                                <td class="p-3 font-medium text-white">{{ $transaction->jumlah }} unit</td>
                                <td class="p-3">{{ $transaction->keterangan ?? '-' }}</td>
                                <td class="p-3 text-xs">{{ $transaction->user->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-6 text-center text-neutral-500">
                                    Belum ada transaksi yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-paginator :paginator="$transactions" />
        </div>

    </div>

    @push('scripts')
        <script>
            (function () {
                const endpoint = @json(route('products.lookup'));

                function pasangPemindai() {
                    const input = document.getElementById('barcode-scan');
                    if (!input || input.dataset.siap === '1') {
                        return;
                    }

                    input.dataset.siap = '1';

                    const petunjuk = document.getElementById('barcode-hint');
                    const pilihan = document.querySelector('form[action="{{ route('stock-transactions.store') }}"] select[name="product_id"]');
                    let penghitung = null;

                    input.addEventListener('input', function () {
                        const kode = this.value.trim();

                        if (kode.length < 3) {
                            return;
                        }

                        clearTimeout(penghitung);
                        penghitung = setTimeout(function () {
                            fetch(endpoint + '?q=' + encodeURIComponent(kode), {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            })
                                .then(function (response) {
                                    if (!response.ok) {
                                        throw new Error('Produk tidak ditemukan');
                                    }
                                    return response.json();
                                })
                                .then(function (produk) {
                                    if (!pilihan) {
                                        return;
                                    }

                                    pilihan.value = String(produk.id);
                                    petunjuk.textContent = '✓ ' + produk.nama + ' — stok ' + produk.stok + ' ' + produk.satuan;
                                    petunjuk.classList.remove('text-neutral-500', 'text-red-400');
                                    petunjuk.classList.add('text-green-400');
                                })
                                .catch(function () {
                                    petunjuk.textContent = 'Barcode belum dikenali. Pilih produk secara manual.';
                                    petunjuk.classList.remove('text-neutral-500', 'text-green-400');
                                    petunjuk.classList.add('text-red-400');
                                });
                        }, 300);
                    });
                }

                document.addEventListener('DOMContentLoaded', pasangPemindai);
                document.addEventListener('livewire:navigated', pasangPemindai);
            })();
        </script>
    @endpush
</x-layouts.app>
