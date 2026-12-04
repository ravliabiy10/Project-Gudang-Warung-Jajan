<x-layouts.app>
    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Header --}}
        <div>
            <a href="{{ route('products.index') }}"
               class="text-sm text-blue-400 transition hover:text-blue-300">
                ← Kembali ke Daftar Produk
            </a>

            <h1 class="mt-3 text-2xl font-bold text-white">
                Edit Produk
            </h1>

            <p class="mt-1 text-sm text-neutral-400">
                Perbarui informasi produk yang tersimpan di gudang.
            </p>
        </div>

        {{-- Form --}}
        <div class="w-full max-w-2xl rounded-xl border border-neutral-700 bg-neutral-900 p-5 md:p-7">

            <div class="mb-6 flex items-center gap-3 border-b border-neutral-700 pb-5">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-500/10 text-2xl">
                    ✏️
                </div>

                <div>
                    <h2 class="font-semibold text-white">
                        Informasi Produk
                    </h2>

                    <p class="text-xs text-neutral-400">
                        Ubah data produk sesuai kebutuhan.
                    </p>
                </div>
            </div>

            {{-- Error Validasi --}}
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-400">
                    <p class="font-semibold">
                        Periksa kembali data yang kamu masukkan.
                    </p>

                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('products.update', $product) }}"
                  method="POST"
                  class="space-y-5">

                @csrf
                @method('PUT')

                {{-- Gudang --}}
                <div>
                    <label for="warehouse_id" class="mb-2 block text-sm font-medium text-neutral-300">
                        Gudang Penyimpanan
                    </label>

                    <select
                        id="warehouse_id"
                        name="warehouse_id"
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                        <option value="">-- Belum ditentukan --</option>

                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected(old('warehouse_id', $product->warehouse_id) == $warehouse->id)>
                                {{ $warehouse->kode }} — {{ $warehouse->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- SKU --}}
                <div>
                    <label for="sku" class="mb-2 block text-sm font-medium text-neutral-300">
                        SKU / Kode Produk
                    </label>

                    <input
                        type="text"
                        id="sku"
                        name="sku"
                        maxlength="64"
                        value="{{ old('sku', $product->sku) }}"
                        required
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Barcode --}}
                <div>
                    <label for="barcode" class="mb-2 block text-sm font-medium text-neutral-300">
                        Barcode
                    </label>

                    <input
                        type="text"
                        id="barcode"
                        name="barcode"
                        maxlength="64"
                        value="{{ old('barcode', $product->barcode) }}"
                        placeholder="Kosongkan untuk memakai SKU"
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Nama Produk --}}
                <div>
                    <label for="nama" class="mb-2 block text-sm font-medium text-neutral-300">
                        Nama Produk
                    </label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama', $product->nama) }}"
                        placeholder="Masukkan nama produk"
                        required
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Kategori --}}
                <div>
                    <label for="kategori" class="mb-2 block text-sm font-medium text-neutral-300">
                        Kategori
                    </label>

                    <input
                        type="text"
                        id="kategori"
                        name="kategori"
                        maxlength="100"
                        value="{{ old('kategori', $product->kategori) }}"
                        placeholder="Contoh: Makanan"
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Harga --}}
                <div>
                    <label for="harga" class="mb-2 block text-sm font-medium text-neutral-300">
                        Harga Produk (Rp)
                    </label>

                    <input
                        type="number"
                        id="harga"
                        name="harga"
                        min="0"
                        step="0.01"
                        value="{{ old('harga', $product->harga) }}"
                        placeholder="Masukkan harga produk"
                        required
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Satuan --}}
                <div>
                    <label for="satuan" class="mb-2 block text-sm font-medium text-neutral-300">
                        Satuan
                    </label>

                    <input
                        type="text"
                        id="satuan"
                        name="satuan"
                        maxlength="20"
                        value="{{ old('satuan', $product->satuan ?? 'pcs') }}"
                        required
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Batch --}}
                <div>
                    <label for="batch_number" class="mb-2 block text-sm font-medium text-neutral-300">
                        Nomor Batch
                    </label>

                    <input
                        type="text"
                        id="batch_number"
                        name="batch_number"
                        maxlength="100"
                        value="{{ old('batch_number', $product->batch_number) }}"
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Expired --}}
                <div>
                    <label for="expired_at" class="mb-2 block text-sm font-medium text-neutral-300">
                        Tanggal Kadaluarsa
                    </label>

                    <input
                        type="date"
                        id="expired_at"
                        name="expired_at"
                        value="{{ old('expired_at', $product->expired_at?->format('Y-m-d')) }}"
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Stok saat ini (hanya informasi) --}}
                <div>
                    <p class="mb-2 block text-sm font-medium text-neutral-300">
                        Stok Saat Ini
                    </p>

                    <div class="rounded-lg border border-neutral-700 bg-neutral-800/50 px-4 py-3 text-white">
                        {{ $product->stok }} unit
                    </div>

                    <p class="mt-2 text-xs text-neutral-500">
                        Stok tidak bisa diubah di sini. Gunakan menu Transaksi Stok atau Penyesuaian Stok.
                    </p>
                </div>

                {{-- Stok minimum --}}
                <div>
                    <label for="min_stock" class="mb-2 block text-sm font-medium text-neutral-300">
                        Batas Stok Minimum
                    </label>

                    <input
                        type="number"
                        id="min_stock"
                        name="min_stock"
                        min="0"
                        step="1"
                        value="{{ old('min_stock', $product->min_stock) }}"
                        required
                        class="w-full rounded-lg border border-neutral-700 bg-neutral-800 px-4 py-3 text-sm text-white placeholder-neutral-500 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>

                {{-- Tombol --}}
                <div class="flex flex-wrap gap-3 border-t border-neutral-700 pt-5">

                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                        Simpan Perubahan
                    </button>

                    <a
                        href="{{ route('products.index') }}"
                        class="rounded-lg border border-neutral-600 px-5 py-3 text-sm font-semibold text-neutral-300 transition hover:bg-neutral-800">
                        Batal
                    </a>

                </div>

            </form>
        </div>

    </div>
</x-layouts.app>
