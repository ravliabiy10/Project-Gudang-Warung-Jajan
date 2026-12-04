<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request)
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $dari = $filter['dari'] ?? null;
        $sampai = $filter['sampai'] ?? null;

        if ($dari && $sampai && $sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $cari = trim((string) ($filter['cari'] ?? ''));

        $query = StockTransfer::query()
            ->with(['product', 'dariWarehouse', 'keWarehouse', 'user'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where('nomor', 'like', "%{$cari}%")
                    ->orWhere('keterangan', 'like', "%{$cari}%")
                    ->orWhereHas('product', fn ($p) => $p->where('nama', 'like', "%{$cari}%"));
            })
            ->when($filter['product_id'] ?? null, fn ($q, $id) => $q->where('product_id', $id))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai));

        $transfers = (clone $query)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('stock-transfers.index', [
            'transfers' => $transfers,
            'products' => Product::orderBy('nama')->get(),
            'warehouses' => Warehouse::where('aktif', true)->orderBy('nama')->get(),
            'cari' => $cari,
            'productId' => $filter['product_id'] ?? null,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'dari_warehouse_id' => ['required', 'exists:warehouses,id'],
            'ke_warehouse_id' => ['required', 'exists:warehouses,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $dari = (int) $validated['dari_warehouse_id'];
        $ke = (int) $validated['ke_warehouse_id'];

        if ($dari === $ke) {
            throw ValidationException::withMessages([
                'ke_warehouse_id' => 'Gudang tujuan harus berbeda dengan gudang asal.',
            ]);
        }

        $transfer = null;
        $produk = null;

        DB::transaction(function () use ($validated, $dari, $ke, &$transfer, &$produk) {
            $produk = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $produk->stok < $validated['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok produk tidak mencukupi untuk dipindah.',
                ]);
            }

            if ($produk->warehouse_id !== null && (int) $produk->warehouse_id !== $dari) {
                throw ValidationException::withMessages([
                    'dari_warehouse_id' => 'Produk ini saat ini terdaftar di gudang lain.',
                ]);
            }

            $dariGudang = Warehouse::findOrFail($dari);
            $keGudang = Warehouse::findOrFail($ke);

            $nomor = 'TRF-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

            while (StockTransfer::where('nomor', $nomor)->exists()) {
                $nomor = 'TRF-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            }

            $keterangan = trim('Transfer gudang '.$dariGudang->nama.' → '.$keGudang->nama.'. '.($validated['keterangan'] ?? ''));

            // Transfer tidak mengubah total stok global; dua transaksi saling menutup.
            StockTransaction::create([
                'product_id' => $produk->id,
                'user_id' => auth()->id(),
                'jenis' => 'keluar',
                'jumlah' => $validated['jumlah'],
                'keterangan' => $keterangan,
                'batch_number' => $produk->batch_number,
                'expired_at' => $produk->expired_at,
                'tanggal' => $validated['tanggal'],
            ]);

            StockTransaction::create([
                'product_id' => $produk->id,
                'user_id' => auth()->id(),
                'jenis' => 'masuk',
                'jumlah' => $validated['jumlah'],
                'keterangan' => $keterangan,
                'batch_number' => $produk->batch_number,
                'expired_at' => $produk->expired_at,
                'tanggal' => $validated['tanggal'],
            ]);

            $transfer = StockTransfer::create([
                'nomor' => $nomor,
                'product_id' => $produk->id,
                'dari_warehouse_id' => $dari,
                'ke_warehouse_id' => $ke,
                'jumlah' => $validated['jumlah'],
                'tanggal' => $validated['tanggal'],
                'keterangan' => $validated['keterangan'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $produk->update(['warehouse_id' => $ke]);
        });

        $audit->catat(
            'dibuat',
            'Transfer Gudang',
            $transfer->id,
            'Transfer '.$transfer->nomor.' — '.$produk->nama.' ('.$transfer->jumlah.' '.$produk->satuan.')',
            null,
            $transfer->only(['nomor', 'product_id', 'dari_warehouse_id', 'ke_warehouse_id', 'jumlah', 'tanggal', 'keterangan']),
        );

        return redirect()
            ->route('stock-transfers.index')
            ->with('success', 'Transfer gudang berhasil dicatat: '.$transfer->nomor);
    }
}
