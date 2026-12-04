<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\StockTransferController;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('dashboard', function () {
    // Menghitung total data
    $totalPengguna = User::count();
    $totalProduk = Product::count();
    $totalTransaksi = StockTransaction::count();

    // Mengambil 5 aktivitas transaksi terbaru
    $aktivitasTerbaru = StockTransaction::with('product')
        ->latest()
        ->take(5)
        ->get();

    $stokMenipis = Product::stokMenipis()->orderBy('stok')->get();
    $nilaiStok = (float) (Product::selectRaw('SUM(stok * harga) AS total')->value('total') ?? 0);
    $kadaluarsa = Product::kadaluarsa()->orderBy('expired_at')->get();
    $akanKadaluarsa = Product::akanKadaluarsa(30)->orderBy('expired_at')->get();
    $notifikasiBelumDibaca = auth()->user()->unreadNotifications()->count();

    return view('dashboard', [
        'totalPengguna' => $totalPengguna,
        'totalProduk' => $totalProduk,
        'totalTransaksi' => $totalTransaksi,
        'aktivitasTerbaru' => $aktivitasTerbaru,
        'stokMenipis' => $stokMenipis,
        'nilaiStok' => $nilaiStok,
        'kadaluarsa' => $kadaluarsa,
        'akanKadaluarsa' => $akanKadaluarsa,
        'notifikasiBelumDibaca' => $notifikasiBelumDibaca,
    ]);
})
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    // Produk: semua peran bisa melihat, perubahan hanya admin
    Route::get('products', [ProductController::class, 'index'])
        ->name('products.index');

    Route::get('products/lookup', [ProductController::class, 'lookup'])
        ->name('products.lookup');

    Route::middleware('role:admin')->group(function () {
        Route::get('products/create', [ProductController::class, 'create'])
            ->name('products.create');

        Route::post('products', [ProductController::class, 'store'])
            ->name('products.store');

        Route::get('products/{product}/edit', [ProductController::class, 'edit'])
            ->name('products.edit');

        Route::put('products/{product}', [ProductController::class, 'update'])
            ->name('products.update');

        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->name('products.destroy');
    });

    // Transaksi stok
    Route::get('stock-transactions', [StockTransactionController::class, 'index'])
        ->name('stock-transactions.index');

    Route::middleware('role:admin,staff')->group(function () {
        Route::post('stock-transactions', [StockTransactionController::class, 'store'])
            ->name('stock-transactions.store');

        Route::post('stock-transactions/adjust', [StockTransactionController::class, 'adjust'])
            ->name('stock-transactions.adjust');
    });

    // Laporan stok gudang
    Route::get('laporan-stok', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('laporan-stok/export', [ReportController::class, 'export'])
        ->name('reports.export');

    // Transfer antar gudang
    Route::get('stock-transfers', [StockTransferController::class, 'index'])
        ->name('stock-transfers.index');

    Route::middleware('role:admin,staff')->group(function () {
        Route::post('stock-transfers', [StockTransferController::class, 'store'])
            ->name('stock-transfers.store');
    });

    // Notifikasi in-app
    Route::get('notifikasi', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('notifikasi/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');

    Route::post('notifikasi/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    // Audit log hanya untuk admin dan manajer
    Route::middleware('role:admin,manajer')->group(function () {
        Route::get('audit-log', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');
    });

    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
