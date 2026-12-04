<?php

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->actingAs($this->admin);
});

test('stok awal produk dicatat sebagai transaksi masuk', function () {
    $this->post('/products', [
        'sku' => 'SKU-PRODUK-A',
        'nama' => 'Produk A',
        'kategori' => 'Makanan',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 25,
        'min_stock' => 5,
    ])->assertRedirect('/products');

    $produk = Product::where('nama', 'Produk A')->firstOrFail();
    $transaksi = $produk->stockTransactions()->firstOrFail();

    expect($produk->stok)->toBe(25)
        ->and($produk->sku)->toBe('SKU-PRODUK-A')
        ->and($produk->kategori)->toBe('Makanan')
        ->and($produk->satuan)->toBe('pcs')
        ->and($produk->min_stock)->toBe(5)
        ->and($transaksi->jenis)->toBe('masuk')
        ->and($transaksi->jumlah)->toBe(25)
        ->and($transaksi->user_id)->toBe($this->admin->id);
});

test('edit produk tidak dapat mengubah stok secara langsung', function () {
    $produk = Product::create([
        'sku' => 'SKU-PRODUK-B',
        'nama' => 'Produk B',
        'kategori' => 'Minuman',
        'harga' => 10000,
        'satuan' => 'box',
        'stok' => 20,
        'min_stock' => 5,
    ]);

    $this->put("/products/{$produk->id}", [
        'sku' => 'SKU-PRODUK-B',
        'nama' => 'Produk B diubah',
        'kategori' => 'Makanan',
        'harga' => 12000,
        'satuan' => 'pcs',
        'min_stock' => 8,
        'stok' => 999,
    ])->assertRedirect('/products');

    expect($produk->fresh()->stok)->toBe(20)
        ->and($produk->fresh()->nama)->toBe('Produk B diubah')
        ->and($produk->fresh()->kategori)->toBe('Makanan')
        ->and($produk->fresh()->satuan)->toBe('pcs')
        ->and($produk->fresh()->min_stock)->toBe(8);
});

test('sku produk harus unik', function () {
    $data = [
        'sku' => 'SKU-DUPLIKAT',
        'nama' => 'Produk Pertama',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 1,
        'min_stock' => 1,
    ];

    $this->post('/products', $data)->assertRedirect('/products');

    $this->post('/products', [
        ...$data,
        'nama' => 'Produk Kedua',
    ])->assertSessionHasErrors('sku');

    expect(Product::where('sku', 'SKU-DUPLIKAT')->count())->toBe(1);
});

test('produk yang memiliki riwayat transaksi tidak dapat dihapus', function () {
    $produk = Product::create([
        'nama' => 'Produk C',
        'harga' => 10000,
        'stok' => 10,
        'min_stock' => 5,
    ]);

    StockTransaction::create([
        'product_id' => $produk->id,
        'user_id' => $this->admin->id,
        'jenis' => 'masuk',
        'jumlah' => 10,
        'tanggal' => now()->subDay()->toDateString(),
    ]);

    $this->delete("/products/{$produk->id}")
        ->assertRedirect('/products')
        ->assertSessionHas('error');

    expect(Product::find($produk->id))->not->toBeNull();
});

test('pencarian produk memfilter daftar yang ditampilkan', function () {
    Product::create([
        'sku' => 'SKU-INDO-001',
        'nama' => 'Indomie Goreng',
        'kategori' => 'Makanan',
        'harga' => 3500,
        'satuan' => 'pcs',
        'stok' => 30,
        'min_stock' => 10,
    ]);
    Product::create([
        'sku' => 'SKU-AQUA-001',
        'nama' => 'Aqua 600ml',
        'kategori' => 'Minuman',
        'harga' => 4000,
        'satuan' => 'pcs',
        'stok' => 40,
        'min_stock' => 10,
    ]);

    $this->get('/products?cari=Indomie')
        ->assertOk()
        ->assertSee('Indomie Goreng')
        ->assertDontSee('Aqua 600ml');

    $this->get('/products?cari=SKU-AQUA')
        ->assertOk()
        ->assertSee('Aqua 600ml')
        ->assertDontSee('Indomie Goreng');

    $this->get('/products?cari=Minuman')
        ->assertOk()
        ->assertSee('Aqua 600ml')
        ->assertDontSee('Indomie Goreng');
});

test('daftar produk dibagi menjadi beberapa halaman', function () {
    Product::factory(12)->create();

    $this->get('/products')
        ->assertOk()
        ->assertSee('Menampilkan 1–10 dari 12 data');

    $this->get('/products?page=2')
        ->assertOk()
        ->assertSee('Menampilkan 11–12 dari 12 data');
});
