<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Warehouse;
use App\Services\AuditLogger;
use App\Services\NotifikasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $urutan = (string) $request->query('urutan', 'terbaru');

        $products = Product::query()
            ->with('warehouse')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', "%{$cari}%")
                        ->orWhere('sku', 'like', "%{$cari}%")
                        ->orWhere('barcode', 'like', "%{$cari}%")
                        ->orWhere('kategori', 'like', "%{$cari}%")
                        ->orWhere('batch_number', 'like', "%{$cari}%");
                });
            })
            ->when($urutan === 'nama', fn ($q) => $q->orderBy('nama'))
            ->when($urutan === 'stok', fn ($q) => $q->orderBy('stok'))
            ->when($urutan === 'harga', fn ($q) => $q->orderBy('harga'))
            ->when(! in_array($urutan, ['nama', 'stok', 'harga'], true), fn ($q) => $q->latest())
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'cari' => $cari,
            'urutan' => $urutan,
            'totalProduk' => Product::count(),
            'totalStokMenipis' => Product::stokMenipis()->count(),
        ]);
    }

    public function create()
    {
        return view('products.create', [
            'warehouses' => Warehouse::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    // Lookup untuk input barcode pada transaksi (bisa dipakai scanner keyboard)
    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:255'],
        ]);

        $kode = trim($validated['q']);

        $product = Product::query()
            ->where('barcode', $kode)
            ->orWhere('sku', $kode)
            ->firstOrFail();

        return response()->json([
            'id' => $product->id,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'nama' => $product->nama,
            'stok' => $product->stok,
            'satuan' => $product->satuan,
            'kategori' => $product->kategori,
            'gudang' => $product->warehouse->nama ?? '-',
        ]);
    }

    public function store(Request $request, AuditLogger $audit, NotifikasiStok $notifikasi)
    {
        $validated = $request->validate([
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:64', 'unique:products,barcode'],
            'nama' => 'required|string|max:255',
            'kategori' => ['nullable', 'string', 'max:100'],
            'harga' => 'required|numeric|min:0',
            'satuan' => ['required', 'string', 'max:20'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'expired_at' => ['nullable', 'date'],
            'stok' => 'required|integer|min:0',
            'min_stock' => 'required|integer|min:0',
        ]);

        if (empty($validated['barcode'])) {
            $validated['barcode'] = $validated['sku'];
        }

        $product = null;

        DB::transaction(function () use ($validated, &$product) {
            // Stok awal dicatat sebagai transaksi masuk agar riwayat tetap lengkap
            $product = Product::create([
                'warehouse_id' => $validated['warehouse_id'] ?? null,
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'],
                'nama' => $validated['nama'],
                'kategori' => $validated['kategori'] ?? null,
                'harga' => $validated['harga'],
                'satuan' => $validated['satuan'],
                'batch_number' => $validated['batch_number'] ?? null,
                'expired_at' => $validated['expired_at'] ?? null,
                'min_stock' => $validated['min_stock'],
                'stok' => 0,
            ]);

            if ($validated['stok'] > 0) {
                StockTransaction::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'jenis' => 'masuk',
                    'jumlah' => $validated['stok'],
                    'keterangan' => 'Stok awal produk',
                    'batch_number' => $product->batch_number,
                    'expired_at' => $product->expired_at,
                    'tanggal' => now()->toDateString(),
                ]);

                $product->increment('stok', $validated['stok']);
            }
        });

        $audit->catat(
            'dibuat',
            'Produk',
            $product->id,
            'Menambahkan produk '.$product->nama,
            null,
            $product->fresh()->only($this->fieldAudit()),
        );

        $notifikasi->kirimJikaMenipis($product->fresh());

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('products.edit', [
            'product' => $product,
            'warehouses' => Warehouse::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Product $product, AuditLogger $audit)
    {
        $validated = $request->validate([
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product->id)],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('products', 'barcode')->ignore($product->id)],
            'nama' => 'required|string|max:255',
            'kategori' => ['nullable', 'string', 'max:100'],
            'harga' => 'required|numeric|min:0',
            'satuan' => ['required', 'string', 'max:20'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'expired_at' => ['nullable', 'date'],
            'min_stock' => 'required|integer|min:0',
        ]);

        if (empty($validated['barcode'])) {
            $validated['barcode'] = $validated['sku'];
        }

        $dataLama = $product->only($this->fieldAudit());

        // Stok sengaja tidak diubah di sini; gunakan transaksi/penyesuaian stok
        $product->update([
            'warehouse_id' => $validated['warehouse_id'] ?? null,
            'sku' => $validated['sku'],
            'barcode' => $validated['barcode'],
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'] ?? null,
            'harga' => $validated['harga'],
            'satuan' => $validated['satuan'],
            'batch_number' => $validated['batch_number'] ?? null,
            'expired_at' => $validated['expired_at'] ?? null,
            'min_stock' => $validated['min_stock'],
        ]);

        $audit->catat(
            'diperbarui',
            'Produk',
            $product->id,
            'Memperbarui produk '.$product->nama,
            $dataLama,
            $product->fresh()->only($this->fieldAudit()),
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui. Perubahan stok gunakan menu Transaksi Stok.');
    }

    public function destroy(Product $product, AuditLogger $audit)
    {
        if ($product->stockTransactions()->exists()) {
            return redirect()
                ->route('products.index')
                ->with('error', 'Produk tidak dapat dihapus karena memiliki riwayat transaksi.');
        }

        $dataLama = $product->only($this->fieldAudit());
        $nama = $product->nama;
        $id = $product->id;

        $product->delete();

        $audit->catat('dihapus', 'Produk', $id, 'Menghapus produk '.$nama, $dataLama, null);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    private function fieldAudit(): array
    {
        return [
            'warehouse_id',
            'sku',
            'barcode',
            'nama',
            'kategori',
            'harga',
            'satuan',
            'batch_number',
            'expired_at',
            'stok',
            'min_stock',
        ];
    }
}
