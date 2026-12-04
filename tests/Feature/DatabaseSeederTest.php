<?php

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;

test('seeder menghasilkan pengguna dan data demo yang konsisten', function () {
    $this->seed();

    expect(User::count())->toBe(3)
        ->and(User::where('role', User::ROLE_ADMIN)->exists())->toBeTrue()
        ->and(Product::count())->toBe(8)
        ->and(StockTransaction::count())->toBeGreaterThan(8)
        ->and(Product::stokMenipis()->exists())->toBeTrue();

    foreach (Product::all() as $produk) {
        $masuk = (int) $produk->stockTransactions()->where('jenis', 'masuk')->sum('jumlah');
        $keluar = (int) $produk->stockTransactions()->where('jenis', 'keluar')->sum('jumlah');

        expect($produk->stok)->toBe($masuk - $keluar);
    }
});
