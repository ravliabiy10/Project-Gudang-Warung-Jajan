<?php

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->actingAs($this->user);

    $this->produk = Product::create([
        'nama' => 'Produk Uji',
        'harga' => 10000,
        'stok' => 20,
        'min_stock' => 5,
    ]);
});

test('transaksi stok mencatat pengguna yang input', function () {
    $this->post('/stock-transactions', [
        'product_id' => $this->produk->id,
        'jenis' => 'masuk',
        'jumlah' => 10,
        'keterangan' => 'Pembelian supplier',
        'tanggal' => now()->subDay()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    $transaksi = StockTransaction::firstOrFail();

    expect($this->produk->fresh()->stok)->toBe(30)
        ->and($transaksi->user_id)->toBe($this->user->id)
        ->and($transaksi->keterangan)->toBe('Pembelian supplier');
});

test('stok keluar ditolak ketika stok tidak mencukupi', function () {
    $this->post('/stock-transactions', [
        'product_id' => $this->produk->id,
        'jenis' => 'keluar',
        'jumlah' => 50,
        'tanggal' => now()->toDateString(),
    ])->assertSessionHasErrors('jumlah');

    expect($this->produk->fresh()->stok)->toBe(20)
        ->and(StockTransaction::count())->toBe(0);
});

test('tanggal transaksi di masa depan ditolak', function () {
    $this->post('/stock-transactions', [
        'product_id' => $this->produk->id,
        'jenis' => 'masuk',
        'jumlah' => 5,
        'tanggal' => now()->addDay()->toDateString(),
    ])->assertSessionHasErrors('tanggal');
});

test('penyesuaian stok mencatat selisih sebagai transaksi keluar', function () {
    $this->post('/stock-transactions/adjust', [
        'product_id' => $this->produk->id,
        'stok_fisik' => 15,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Hitung fisik gudang',
    ])->assertRedirect('/stock-transactions');

    $transaksi = StockTransaction::firstOrFail();

    expect($this->produk->fresh()->stok)->toBe(15)
        ->and($transaksi->jenis)->toBe('keluar')
        ->and($transaksi->jumlah)->toBe(5)
        ->and($transaksi->keterangan)->toContain('Penyesuaian stok (opname)')
        ->and($transaksi->user_id)->toBe($this->user->id);
});

test('penyesuaian tanpa selisih ditolak', function () {
    $this->post('/stock-transactions/adjust', [
        'product_id' => $this->produk->id,
        'stok_fisik' => 20,
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions')
        ->assertSessionHasErrors('stok_fisik');

    expect(StockTransaction::count())->toBe(0);
});
