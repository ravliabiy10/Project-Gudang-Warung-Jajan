<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request)
    {
        return view('reports.index', $this->buildReport($request));
    }

    // Mengunduh laporan yang sama dalam format CSV
    public function export(Request $request): StreamedResponse
    {
        $laporan = $this->buildReport($request);

        return response()->streamDownload(function () use ($laporan) {
            $handle = fopen('php://output', 'w');

            // BOM agar Excel membaca karakter UTF-8 dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN STOK GUDANG']);
            fputcsv($handle, ['Periode', $laporan['periodeLabel']]);
            fputcsv($handle, ['Filter', $laporan['filterLabel']]);
            fputcsv($handle, []);

            fputcsv($handle, ['RINGKASAN']);
            fputcsv($handle, ['Total Produk', $laporan['ringkasan']['total_produk']]);
            fputcsv($handle, ['Total Stok Saat Ini', $laporan['ringkasan']['total_stok'].' unit']);
            fputcsv($handle, ['Nilai Stok', 'Rp '.$laporan['ringkasan']['nilai_stok']]);
            fputcsv($handle, ['Total Transaksi', $laporan['ringkasan']['total_transaksi']]);
            fputcsv($handle, ['Total Barang Masuk', $laporan['ringkasan']['total_masuk'].' unit']);
            fputcsv($handle, ['Total Barang Keluar', $laporan['ringkasan']['total_keluar'].' unit']);
            fputcsv($handle, []);

            fputcsv($handle, ['RINGKASAN STOK PER PRODUK']);
            fputcsv($handle, [
                'No',
                'SKU',
                'Barcode',
                'Nama Produk',
                'Kategori',
                'Gudang',
                'Batch',
                'Expired',
                'Harga',
                'Satuan',
                'Stok Awal',
                'Stok Akhir',
                'Stok Minimum',
                'Masuk (Periode)',
                'Keluar (Periode)',
                'Jumlah Transaksi',
                'Nilai Stok',
            ]);

            foreach ($laporan['products'] as $index => $baris) {
                fputcsv($handle, [
                    $index + 1,
                    $baris['product']->sku ?? '-',
                    $baris['product']->barcode ?? '-',
                    $baris['product']->nama,
                    $baris['product']->kategori ?? '-',
                    $baris['product']->warehouse->nama ?? '-',
                    $baris['product']->batch_number ?? '-',
                    $baris['expired'],
                    $baris['product']->harga,
                    $baris['product']->satuan ?? '-',
                    $baris['stok_awal'].' '.$baris['product']->satuan,
                    $baris['stok'].' '.$baris['product']->satuan,
                    $baris['min_stock'].' '.$baris['product']->satuan,
                    $baris['masuk'].' '.$baris['product']->satuan,
                    $baris['keluar'].' '.$baris['product']->satuan,
                    $baris['transaksi'],
                    $baris['nilai'],
                ]);
            }

            fputcsv($handle, []);

            fputcsv($handle, ['RINCIAN TRANSAKSI']);
            fputcsv($handle, [
                'No',
                'Tanggal',
                'Nomor/Barcode',
                'Nama Produk',
                'Kategori',
                'Gudang',
                'Batch',
                'Jenis',
                'Jumlah',
                'Satuan',
                'Keterangan',
                'Dicatat Oleh',
            ]);

            foreach ($laporan['transactions'] as $index => $transaksi) {
                fputcsv($handle, [
                    $index + 1,
                    $transaksi->tanggal->format('d-m-Y'),
                    $transaksi->product->sku ?? '-',
                    $transaksi->product->nama ?? 'Produk dihapus',
                    $transaksi->product->kategori ?? '-',
                    $transaksi->product->warehouse->nama ?? '-',
                    $transaksi->batch_number ?: ($transaksi->product->batch_number ?? '-'),
                    $transaksi->jenis === 'masuk' ? 'Stok Masuk' : 'Stok Keluar',
                    $transaksi->jumlah,
                    $transaksi->product->satuan ?? '-',
                    $transaksi->keterangan ?? '-',
                    $transaksi->user->name ?? '-',
                ]);
            }

            fclose($handle);
        }, 'laporan-stok-'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // Mengumpulkan seluruh data yang dibutuhkan halaman laporan
    private function buildReport(Request $request): array
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'product_id' => ['nullable', 'exists:products,id'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'jenis' => ['nullable', 'in:masuk,keluar'],
            'batch_number' => ['nullable', 'string', 'max:100'],
            'kondisi' => ['nullable', 'in:menipis,akan_kadaluarsa,kadaluarsa'],
        ]);

        $dari = $filter['dari'] ?? null;
        $sampai = $filter['sampai'] ?? null;
        $productId = $filter['product_id'] ?? null;
        $kategori = $filter['kategori'] ?? null;
        $warehouseId = $filter['warehouse_id'] ?? null;
        $userId = $filter['user_id'] ?? null;
        $jenis = $filter['jenis'] ?? null;
        $batch = $filter['batch_number'] ?? null;
        $kondisi = $filter['kondisi'] ?? null;

        // Tukar jika pengguna memasukkan rentang tanggal terbalik
        if ($dari && $sampai && $sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $query = StockTransaction::query()
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($productId, fn ($q, $value) => $q->where('product_id', $value))
            ->when($userId, fn ($q, $value) => $q->where('user_id', $value))
            ->when($jenis, fn ($q, $value) => $q->where('jenis', $value))
            ->when($batch, fn ($q, $value) => $q->where('batch_number', 'like', "%{$value}%"))
            ->when($kategori, fn ($q, $value) => $q->whereHas('product', fn ($p) => $p->where('kategori', $value)))
            ->when($warehouseId, fn ($q, $value) => $q->whereHas('product', fn ($p) => $p->where('warehouse_id', $value)))
            ->when($kondisi === 'menipis', fn ($q) => $q->whereHas('product', fn ($p) => $p->stokMenipis()))
            ->when($kondisi === 'kadaluarsa', fn ($q) => $q->whereHas('product', fn ($p) => $p->kadaluarsa()))
            ->when($kondisi === 'akan_kadaluarsa', fn ($q) => $q->whereHas('product', fn ($p) => $p->akanKadaluarsa(30)));

        $transactions = (clone $query)
            ->with(['product', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        // Agregasi per produk hanya untuk transaksi dalam filter terpilih
        $perProduk = (clone $query)
            ->selectRaw(
                'product_id,
                 SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END) AS total_masuk,
                 SUM(CASE WHEN jenis = ? THEN jumlah ELSE 0 END) AS total_keluar,
                 COUNT(*) AS jumlah_transaksi',
                ['masuk', 'keluar']
            )
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $produkQuery = Product::query()
            ->with('warehouse')
            ->when($productId, fn ($q, $value) => $q->whereKey($value))
            ->when($kategori, fn ($q, $value) => $q->where('kategori', $value))
            ->when($warehouseId, fn ($q, $value) => $q->where('warehouse_id', $value))
            ->when($batch, fn ($q, $value) => $q->where('batch_number', 'like', "%{$value}%"))
            ->when($kondisi === 'menipis', fn ($q) => $q->stokMenipis())
            ->when($kondisi === 'kadaluarsa', fn ($q) => $q->kadaluarsa())
            ->when($kondisi === 'akan_kadaluarsa', fn ($q) => $q->akanKadaluarsa(30));

        $products = (clone $produkQuery)
            ->orderBy('nama')
            ->get()
            ->map(function (Product $product) use ($perProduk) {
                $ringkasan = $perProduk->get($product->id);
                $masuk = (int) ($ringkasan->total_masuk ?? 0);
                $keluar = (int) ($ringkasan->total_keluar ?? 0);
                $stok = (int) $product->stok;

                return [
                    'product' => $product,
                    'masuk' => $masuk,
                    'keluar' => $keluar,
                    'transaksi' => (int) ($ringkasan->jumlah_transaksi ?? 0),
                    'stok' => $stok,
                    // Karena setiap perubahan stok tercatat, saldo awal dapat direkonstruksi
                    'stok_awal' => max(0, $stok + $keluar - $masuk),
                    'min_stock' => (int) $product->min_stock,
                    'menipis' => $stok <= $product->min_stock,
                    'expired' => $product->expired_at?->format('d-m-Y') ?? '-',
                    'nilai' => $stok * (float) $product->harga,
                ];
            });

        $ringkasan = [
            'total_produk' => $products->count(),
            'total_stok' => (int) $products->sum('stok'),
            'nilai_stok' => (float) $products->sum('nilai'),
            'total_transaksi' => $transactions->count(),
            'total_masuk' => (int) $transactions->where('jenis', 'masuk')->sum('jumlah'),
            'total_keluar' => (int) $transactions->where('jenis', 'keluar')->sum('jumlah'),
        ];

        $transaksiPaginator = (clone $query)
            ->with(['product', 'user'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        $filterQuery = collect($filter)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'pilihanProduk' => Product::orderBy('nama')->get(['id', 'nama', 'sku']),
            'pilihanGudang' => Warehouse::orderBy('nama')->get(['id', 'nama']),
            'pilihanUser' => User::orderBy('name')->get(['id', 'name']),
            'pilihanKategori' => Product::query()
                ->whereNotNull('kategori')
                ->distinct()
                ->orderBy('kategori')
                ->pluck('kategori'),
            'productId' => $productId,
            'kategori' => $kategori,
            'warehouseId' => $warehouseId,
            'userId' => $userId,
            'jenis' => $jenis,
            'batchNumber' => $batch,
            'kondisi' => $kondisi,
            'products' => $products,
            'filterQuery' => $filterQuery,
            'filterLabel' => $this->filterLabel($filter),
            'periodeLabel' => $this->periodeLabel($dari, $sampai),
            'ringkasan' => $ringkasan,
            'stokMenipis' => $products->where('menipis', true)->values(),
            'transactions' => $transactions,
            'transaksiPaginator' => $transaksiPaginator,
            'tren' => $this->buildTren($transactions, $dari, $sampai),
        ];
    }

    // Agregasi tren harian atau bulanan untuk grafik sederhana
    private function buildTren($transactions, ?string $dari, ?string $sampai): array
    {
        $rentangHari = $dari && $sampai
            ? Carbon::parse($dari)->diffInDays(Carbon::parse($sampai)) + 1
            : 365;

        $format = $rentangHari > 31 ? 'Y-m' : 'Y-m-d';

        $tren = $transactions
            ->groupBy(fn ($transaksi) => $transaksi->tanggal->format($format))
            ->map(function ($grup, $kunci) use ($format) {
                return [
                    'kunci' => $kunci,
                    'label' => Carbon::createFromFormat($format, $kunci)->format($format === 'Y-m' ? 'M Y' : 'd M'),
                    'masuk' => (int) $grup->where('jenis', 'masuk')->sum('jumlah'),
                    'keluar' => (int) $grup->where('jenis', 'keluar')->sum('jumlah'),
                ];
            })
            ->sortBy('kunci')
            ->values();

        return $tren->take(-12)->all();
    }

    private function filterLabel(array $filter): string
    {
        $label = [];

        if (! empty($filter['product_id'])) {
            $label[] = 'Produk: '.optional(Product::find($filter['product_id']))->nama;
        }

        if (! empty($filter['kategori'])) {
            $label[] = 'Kategori: '.$filter['kategori'];
        }

        if (! empty($filter['warehouse_id'])) {
            $label[] = 'Gudang: '.optional(Warehouse::find($filter['warehouse_id']))->nama;
        }

        if (! empty($filter['user_id'])) {
            $label[] = 'User: '.optional(User::find($filter['user_id']))->name;
        }

        if (! empty($filter['jenis'])) {
            $label[] = 'Jenis: '.($filter['jenis'] === 'masuk' ? 'Stok Masuk' : 'Stok Keluar');
        }

        if (! empty($filter['batch_number'])) {
            $label[] = 'Batch: '.$filter['batch_number'];
        }

        if (! empty($filter['kondisi'])) {
            $label[] = 'Kondisi: '.str_replace('_', ' ', $filter['kondisi']);
        }

        return $label ? implode(' | ', $label) : 'Semua data';
    }

    private function periodeLabel(?string $dari, ?string $sampai): string
    {
        if ($dari && $sampai) {
            return $this->formatTanggal($dari).' s/d '.$this->formatTanggal($sampai);
        }

        if ($dari) {
            return 'Mulai '.$this->formatTanggal($dari);
        }

        if ($sampai) {
            return 'Hingga '.$this->formatTanggal($sampai);
        }

        return 'Seluruh data';
    }

    private function formatTanggal(string $tanggal): string
    {
        return Carbon::parse($tanggal)->format('d-m-Y');
    }
}
