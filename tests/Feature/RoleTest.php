<?php

use App\Models\Product;
use App\Models\User;

test('staff tidak dapat menambah atau mengubah produk', function () {
    $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
    $this->actingAs($staff);

    $this->get('/products/create')->assertForbidden();

    $this->post('/products', [
        'sku' => 'SKU-STAFF-001',
        'nama' => 'Produk Staff',
        'kategori' => 'Makanan',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 5,
        'min_stock' => 2,
    ])->assertForbidden();
});

test('staff dapat mencatat transaksi stok', function () {
    $staff = User::factory()->create(['role' => User::ROLE_STAFF]);
    $this->actingAs($staff);

    $produk = Product::create([
        'nama' => 'Produk Uji',
        'harga' => 10000,
        'stok' => 10,
        'min_stock' => 2,
    ]);

    $this->post('/stock-transactions', [
        'product_id' => $produk->id,
        'jenis' => 'masuk',
        'jumlah' => 5,
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    expect($produk->fresh()->stok)->toBe(15);
});

test('manajer tidak dapat mencatat transaksi tetapi dapat melihat laporan', function () {
    $manajer = User::factory()->create(['role' => User::ROLE_MANAJER]);
    $this->actingAs($manajer);

    $this->get('/stock-transactions')->assertOk();
    $this->get('/laporan-stok')->assertOk();

    $this->post('/stock-transactions', [
        'product_id' => Product::create([
            'nama' => 'Produk Uji',
            'harga' => 10000,
            'stok' => 10,
            'min_stock' => 2,
        ])->id,
        'jenis' => 'masuk',
        'jumlah' => 5,
        'tanggal' => now()->toDateString(),
    ])->assertForbidden();
});
