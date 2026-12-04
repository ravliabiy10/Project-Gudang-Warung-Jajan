<?php

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;

function buatProdukUntukLaporan(array $atribut = []): Product
{
    return Product::create(array_merge([
        'sku' => 'SKU-LAP-'.fake()->unique()->numerify('######'),
        'nama' => 'Produk Uji',
        'kategori' => 'Makanan',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 20,
    ], $atribut));
}

function buatTransaksiUntukLaporan(Product $produk, array $atribut = []): StockTransaction
{
    return StockTransaction::create(array_merge([
        'product_id' => $produk->id,
        'jenis' => 'masuk',
        'jumlah' => 10,
        'keterangan' => 'Transaksi uji',
        'tanggal' => '2026-11-01',
    ], $atribut));
}

test('tamu dialihkan ke halaman login', function () {
    $this->get('/laporan-stok')->assertRedirect('/login');
    $this->get('/laporan-stok/export')->assertRedirect('/login');
});

test('laporan menampilkan ringkasan produk dan transaksi', function () {
    $this->actingAs(User::factory()->create());

    $produk = buatProdukUntukLaporan([
        'nama' => 'Indomie Goreng',
        'harga' => 3500,
        'stok' => 40,
    ]);

    buatProdukUntukLaporan([
        'nama' => 'Aqua 600ml',
        'harga' => 4000,
        'stok' => 5,
    ]);

    buatTransaksiUntukLaporan($produk, [
        'jumlah' => 50,
        'keterangan' => 'Pembelian supplier',
        'tanggal' => '2026-11-01',
    ]);

    buatTransaksiUntukLaporan($produk, [
        'jenis' => 'keluar',
        'jumlah' => 10,
        'keterangan' => 'Penjualan toko',
        'tanggal' => '2026-11-05',
    ]);

    $this->get('/laporan-stok')
        ->assertOk()
        ->assertSee('Laporan Stok Gudang')
        ->assertSee('Indomie Goreng')
        ->assertSee('Aqua 600ml')
        ->assertSee('Pembelian supplier')
        ->assertSee('Penjualan toko')
        ->assertSee('Stok Menipis')
        ->assertViewHas('ringkasan.total_produk', 2)
        ->assertViewHas('ringkasan.total_stok', 45)
        ->assertViewHas('ringkasan.total_transaksi', 2)
        ->assertViewHas('ringkasan.total_masuk', 50)
        ->assertViewHas('ringkasan.total_keluar', 10);
});

test('filter periode hanya memasukkan transaksi pada rentang tanggal', function () {
    $this->actingAs(User::factory()->create());

    $produk = buatProdukUntukLaporan();

    buatTransaksiUntukLaporan($produk, [
        'keterangan' => 'Transaksi Awal',
        'tanggal' => '2026-11-01',
    ]);

    buatTransaksiUntukLaporan($produk, [
        'keterangan' => 'Transaksi Akhir',
        'tanggal' => '2026-11-10',
    ]);

    $this->get('/laporan-stok?dari=2026-11-01&sampai=2026-11-05')
        ->assertOk()
        ->assertSee('Transaksi Awal')
        ->assertDontSee('Transaksi Akhir')
        ->assertViewHas('ringkasan.total_transaksi', 1)
        ->assertViewHas('dari', '2026-11-01')
        ->assertViewHas('sampai', '2026-11-05');
});

test('ekspor csv menghasilkan file berisi data laporan', function () {
    $this->actingAs(User::factory()->create());

    $produk = buatProdukUntukLaporan([
        'sku' => 'SKU-LAPORAN-CSV',
        'nama' => 'Indomie Goreng',
        'kategori' => 'Minuman',
        'harga' => 3500,
        'satuan' => 'box',
        'stok' => 40,
    ]);

    buatTransaksiUntukLaporan($produk, [
        'keterangan' => 'Pembelian supplier',
        'tanggal' => '2026-11-01',
    ]);

    $response = $this->get('/laporan-stok/export');

    $response->assertOk();

    expect($response->headers->get('Content-Disposition'))
        ->toContain('laporan-stok-')
        ->and($response->streamedContent())
        ->toContain('LAPORAN STOK GUDANG')
        ->toContain('Indomie Goreng')
        ->toContain('SKU-LAPORAN-CSV')
        ->toContain('Minuman')
        ->toContain('box')
        ->toContain('Pembelian supplier');
});

test('batas stok menipis mengikuti minimum stok masing-masing produk', function () {
    $user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $this->actingAs($user);

    buatProdukUntukLaporan(['nama' => 'Stok Aman', 'stok' => 8, 'min_stock' => 3]);
    buatProdukUntukLaporan(['nama' => 'Stok Kritis', 'stok' => 8, 'min_stock' => 10]);

    $response = $this->get('/laporan-stok');
    $stokMenipis = $response->viewData('stokMenipis');

    expect($stokMenipis)->toHaveCount(1)
        ->and($stokMenipis->first()['product']->nama)->toBe('Stok Kritis');
});

test('ekspor csv menyertakan pengguna yang mencatat transaksi', function () {
    $user = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Utama']);
    $this->actingAs($user);

    $produk = buatProdukUntukLaporan();
    buatTransaksiUntukLaporan($produk, ['user_id' => $user->id]);

    $response = $this->get('/laporan-stok/export');

    $response->assertOk();

    expect($response->streamedContent())->toContain('Admin Utama');
});
