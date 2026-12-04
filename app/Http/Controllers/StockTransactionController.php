<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\AuditLogger;
use App\Services\NotifikasiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransactionController extends Controller
{
    private const PER_HALAMAN = 10;

    // Menampilkan daftar transaksi dengan pencarian dan filter
    public function index(Request $request)
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:255'],
            'jenis' => ['nullable', 'in:masuk,keluar'],
            'product_id' => ['nullable', 'exists:products,id'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $dari = $filter['dari'] ?? null;
        $sampai = $filter['sampai'] ?? null;

        if ($dari && $sampai && $sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $cari = trim((string) ($filter['cari'] ?? ''));

        $query = StockTransaction::query()
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($q) use ($cari) {
                    $q->where('keterangan', 'like', "%{$cari}%")
                        ->orWhere('batch_number', 'like', "%{$cari}%")
                        ->orWhereHas('product', fn ($p) => $p->where('nama', 'like', "%{$cari}%"));
                });
            })
            ->when($filter['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filter['product_id'] ?? null, fn ($q, $id) => $q->where('product_id', $id))
            ->when($filter['batch_number'] ?? null, fn ($q, $batch) => $q->where('batch_number', $batch))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai));

        $ringkasan = [
            'masuk' => (int) (clone $query)->where('jenis', 'masuk')->sum('jumlah'),
            'keluar' => (int) (clone $query)->where('jenis', 'keluar')->sum('jumlah'),
        ];

        $transactions = (clone $query)
            ->with(['product', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('stock-transactions.index', [
            'transactions' => $transactions,
            'products' => Product::orderBy('nama')->get(),
            'ringkasan' => $ringkasan,
            'cari' => $cari,
            'jenis' => $filter['jenis'] ?? null,
            'productId' => $filter['product_id'] ?? null,
            'batchNumber' => $filter['batch_number'] ?? null,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    // Menyimpan transaksi stok
    public function store(Request $request, AuditLogger $audit, NotifikasiStok $notifikasi)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'expired_at' => ['nullable', 'date'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $produk = null;
        $stokSebelum = null;
        $transaksi = null;

        DB::transaction(function () use ($validated, &$produk, &$stokSebelum, &$transaksi) {
            $produk = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $stokSebelum = (int) $produk->stok;

            if (
                $validated['jenis'] === 'keluar' &&
                $stokSebelum < $validated['jumlah']
            ) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok produk tidak mencukupi.',
                ]);
            }

            $batch = $validated['jenis'] === 'masuk' ? ($validated['batch_number'] ?? null) : null;
            $expired = $validated['jenis'] === 'masuk' ? ($validated['expired_at'] ?? null) : null;

            if ($validated['jenis'] === 'masuk') {
                $produk->increment('stok', $validated['jumlah']);
            } else {
                $produk->decrement('stok', $validated['jumlah']);
            }

            if ($batch || $expired) {
                $produk->update([
                    'batch_number' => $batch ?? $produk->batch_number,
                    'expired_at' => $expired ?? $produk->expired_at,
                ]);
            }

            $transaksi = StockTransaction::create([
                'product_id' => $produk->id,
                'user_id' => auth()->id(),
                'jenis' => $validated['jenis'],
                'jumlah' => $validated['jumlah'],
                'keterangan' => $validated['keterangan'] ?? null,
                'batch_number' => $batch,
                'expired_at' => $expired,
                'tanggal' => $validated['tanggal'],
            ]);
        });

        $audit->catat(
            'dibuat',
            'Transaksi Stok',
            $transaksi->id,
            'Transaksi '.$transaksi->jenis.' '.$transaksi->jumlah.' '.$produk->satuan.' untuk '.$produk->nama,
            null,
            $transaksi->only(['product_id', 'jenis', 'jumlah', 'keterangan', 'batch_number', 'expired_at', 'tanggal']),
        );

        $notifikasi->kirimJikaMenipis($produk->fresh(), $stokSebelum);

        return redirect()
            ->route('stock-transactions.index')
            ->with('success', 'Transaksi stok berhasil disimpan.');
    }

    // Penyesuaian/opname: stok sistem disesuaikan dengan stok fisik
    public function adjust(Request $request, AuditLogger $audit, NotifikasiStok $notifikasi)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $produk = null;
        $stokSebelum = null;
        $transaksi = null;

        try {
            DB::transaction(function () use ($validated, &$produk, &$stokSebelum, &$transaksi) {
                $produk = Product::whereKey($validated['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $stokSebelum = (int) $produk->stok;
                $selisih = $validated['stok_fisik'] - $stokSebelum;

                if ($selisih === 0) {
                    throw ValidationException::withMessages([
                        'stok_fisik' => 'Stok fisik sama dengan stok sistem, tidak ada penyesuaian.',
                    ]);
                }

                $jenis = $selisih > 0 ? 'masuk' : 'keluar';
                $jumlah = abs($selisih);

                if ($jenis === 'masuk') {
                    $produk->increment('stok', $jumlah);
                } else {
                    $produk->decrement('stok', $jumlah);
                }

                $transaksi = StockTransaction::create([
                    'product_id' => $produk->id,
                    'user_id' => auth()->id(),
                    'jenis' => $jenis,
                    'jumlah' => $jumlah,
                    'keterangan' => trim('Penyesuaian stok (opname). '.($validated['keterangan'] ?? '')),
                    'batch_number' => $produk->batch_number,
                    'expired_at' => $produk->expired_at,
                    'tanggal' => $validated['tanggal'],
                ]);
            });
        } catch (ValidationException $exception) {
            return redirect()
                ->route('stock-transactions.index')
                ->withErrors($exception->errors())
                ->withInput();
        }

        $audit->catat(
            'dibuat',
            'Transaksi Stok',
            $transaksi->id,
            'Opname '.$produk->nama.': '.$stokSebelum.' → '.$produk->stok,
            null,
            $transaksi->only(['product_id', 'jenis', 'jumlah', 'keterangan', 'tanggal']),
        );

        $notifikasi->kirimJikaMenipis($produk->fresh(), $stokSebelum);

        return redirect()
            ->route('stock-transactions.index')
            ->with('success', 'Penyesuaian stok berhasil disimpan.');
    }
}
