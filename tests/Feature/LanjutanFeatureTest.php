<?php

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\StokMenipisNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'email' => 'admin-uji-'.fake()->unique()->safeEmail(),
    ]);

    $this->actingAs($this->admin);
});

test('notifikasi stok menipis dikirim ke admin dan manajer saat stok baru menyentuh batas minimum', function () {
    Notification::fake();

    $manajer = User::factory()->create(['role' => User::ROLE_MANAJER]);
    $staff = User::factory()->create(['role' => User::ROLE_STAFF]);

    $produk = Product::create([
        'nama' => 'Produk Menipis',
        'sku' => 'SKU-MENIPIS',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 10,
        'min_stock' => 5,
    ]);

    $this->post('/stock-transactions', [
        'product_id' => $produk->id,
        'jenis' => 'keluar',
        'jumlah' => 5,
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    expect($produk->fresh()->stok)->toBe(5);

    Notification::assertSentToTimes($this->admin, StokMenipisNotification::class, 1);
    Notification::assertSentToTimes($manajer, StokMenipisNotification::class, 1);
    Notification::assertNotSentTo($staff, StokMenipisNotification::class);

    // Stok masih di bawah minimum, notifikasi tidak boleh dikirim ulang
    $this->post('/stock-transactions', [
        'product_id' => $produk->id,
        'jenis' => 'keluar',
        'jumlah' => 1,
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    expect($produk->fresh()->stok)->toBe(4);

    Notification::assertSentToTimes($this->admin, StokMenipisNotification::class, 1);
});

test('notifikasi tidak dikirim ketika stok masih aman', function () {
    Notification::fake();

    $produk = Product::create([
        'nama' => 'Produk Aman',
        'sku' => 'SKU-AMAN',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 20,
        'min_stock' => 5,
    ]);

    $this->post('/stock-transactions', [
        'product_id' => $produk->id,
        'jenis' => 'keluar',
        'jumlah' => 5,
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    Notification::assertNothingSent();
});

test('audit log mencatat perubahan produk dan transaksi stok beserta pelakunya', function () {
    $gudang = Warehouse::create(['kode' => 'GDU', 'nama' => 'Gudang Utama']);

    $this->post('/products', [
        'warehouse_id' => $gudang->id,
        'sku' => 'SKU-AUDIT',
        'nama' => 'Produk Audit',
        'harga' => 25000,
        'satuan' => 'box',
        'stok' => 8,
        'min_stock' => 2,
    ])->assertRedirect('/products');

    $produk = Product::where('sku', 'SKU-AUDIT')->firstOrFail();

    $logProduk = AuditLog::where('entitas', 'Produk')
        ->where('entitas_id', (string) $produk->id)
        ->firstOrFail();

    expect($logProduk->aksi)->toBe('dibuat')
        ->and($logProduk->user_id)->toBe($this->admin->id)
        ->and($logProduk->data_baru['sku'])->toBe('SKU-AUDIT')
        ->and($logProduk->ip)->not->toBeNull();

    $this->post('/stock-transactions', [
        'product_id' => $produk->id,
        'jenis' => 'masuk',
        'jumlah' => 4,
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    $logTransaksi = AuditLog::where('entitas', 'Transaksi Stok')->firstOrFail();

    expect($logTransaksi->data_baru['jumlah'])->toBe(4)
        ->and($logTransaksi->user_agent)->not->toBeNull();
});

test('lookup barcode menemukan produk berdasarkan barcode maupun sku', function () {
    $produk = Product::create([
        'nama' => 'Produk Barcode',
        'sku' => 'SKU-BARCODE',
        'barcode' => 'BR-999888',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 12,
        'min_stock' => 3,
    ]);

    $this->getJson('/products/lookup?q=BR-999888')
        ->assertOk()
        ->assertJson([
            'id' => $produk->id,
            'sku' => 'SKU-BARCODE',
            'barcode' => 'BR-999888',
            'nama' => 'Produk Barcode',
        ]);

    $this->getJson('/products/lookup?q=SKU-BARCODE')
        ->assertOk()
        ->assertJsonPath('id', $produk->id);
});

test('transaksi masuk menyimpan batch dan tanggal kadaluarsa', function () {
    $produk = Product::create([
        'nama' => 'Produk Batch',
        'sku' => 'SKU-BATCH',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 0,
        'min_stock' => 5,
    ]);

    $this->post('/stock-transactions', [
        'product_id' => $produk->id,
        'jenis' => 'masuk',
        'jumlah' => 10,
        'batch_number' => 'BATCH-2026-11',
        'expired_at' => now()->addDays(60)->toDateString(),
        'tanggal' => now()->toDateString(),
    ])->assertRedirect('/stock-transactions');

    $transaksi = StockTransaction::firstOrFail();

    expect($transaksi->batch_number)->toBe('BATCH-2026-11')
        ->and($transaksi->expired_at->toDateString())->toBe(now()->addDays(60)->toDateString())
        ->and($produk->fresh()->batch_number)->toBe('BATCH-2026-11');
});

test('filter laporan tambahan menyaring produk berdasarkan gudang, kategori, batch, dan pengguna', function () {
    $gudangUtama = Warehouse::create(['kode' => 'GDU', 'nama' => 'Gudang Utama']);
    $gudangCabang = Warehouse::create(['kode' => 'GDC', 'nama' => 'Gudang Cabang']);

    $produkA = Product::create([
        'nama' => 'Produk Filter Utama',
        'sku' => 'SKU-FILTER-A',
        'barcode' => 'BR-FILTER-A',
        'kategori' => 'Makanan',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 10,
        'min_stock' => 0,
        'warehouse_id' => $gudangUtama->id,
        'batch_number' => 'BATCH-A',
    ]);

    $produkB = Product::create([
        'nama' => 'Produk Filter Cabang',
        'sku' => 'SKU-FILTER-B',
        'kategori' => 'Minuman',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 10,
        'min_stock' => 0,
        'warehouse_id' => $gudangCabang->id,
        'batch_number' => 'BATCH-B',
    ]);

    foreach ([$produkA, $produkB] as $produk) {
        StockTransaction::create([
            'product_id' => $produk->id,
            'user_id' => $this->admin->id,
            'jenis' => 'masuk',
            'jumlah' => 10,
            'batch_number' => $produk->batch_number,
            'tanggal' => now()->subDay()->toDateString(),
        ]);
    }

    $response = $this->get('/laporan-stok?'.http_build_query([
        'warehouse_id' => $gudangUtama->id,
        'kategori' => 'Makanan',
        'jenis' => 'masuk',
        'batch_number' => 'BATCH-A',
        'user_id' => $this->admin->id,
    ]))->assertOk();

    $response->assertViewHas('products', function ($products) use ($produkA, $produkB) {
        return $products->contains('product.id', $produkA->id)
            && ! $products->contains('product.id', $produkB->id);
    });

    $response->assertSee('Gudang: Gudang Utama')
        ->assertSee('Batch: BATCH-A')
        ->assertSee('Kategori: Makanan');
});

test('filter kondisi menipis pada laporan hanya menyertakan produk yang mencapai batas minimum', function () {
    $aman = Product::create([
        'nama' => 'Produk Aman Laporan',
        'sku' => 'SKU-AMAN-LAPORAN',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 20,
        'min_stock' => 5,
    ]);

    $menipis = Product::create([
        'nama' => 'Produk Menipis Laporan',
        'sku' => 'SKU-MENIPIS-LAPORAN',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 3,
        'min_stock' => 5,
    ]);

    $this->get('/laporan-stok?kondisi=menipis')
        ->assertOk()
        ->assertViewHas('products', function ($products) use ($aman, $menipis) {
            return ! $products->contains('product.id', $aman->id)
                && $products->contains('product.id', $menipis->id);
        });
});

test('transfer gudang mencatat dua transaksi dan memindahkan lokasi produk tanpa mengubah total stok', function () {
    $dari = Warehouse::create(['kode' => 'GDU', 'nama' => 'Gudang Utama']);
    $ke = Warehouse::create(['kode' => 'GDC', 'nama' => 'Gudang Cabang']);

    $produk = Product::create([
        'nama' => 'Produk Transfer',
        'sku' => 'SKU-TRANSFER',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 20,
        'min_stock' => 5,
        'warehouse_id' => $dari->id,
    ]);

    $this->post('/stock-transfers', [
        'product_id' => $produk->id,
        'dari_warehouse_id' => $dari->id,
        'ke_warehouse_id' => $ke->id,
        'jumlah' => 8,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Pindah cabang',
    ])->assertRedirect('/stock-transfers');

    $transfer = StockTransfer::firstOrFail();

    expect($transfer->product_id)->toBe($produk->id)
        ->and($transfer->nomor)->toStartWith('TRF-')
        ->and($produk->fresh()->stok)->toBe(20)
        ->and((int) $produk->fresh()->warehouse_id)->toBe($ke->id)
        ->and(StockTransaction::where('product_id', $produk->id)->count())->toBe(2)
        ->and(StockTransaction::where('jenis', 'keluar')->sum('jumlah'))->toBe(8)
        ->and(StockTransaction::where('jenis', 'masuk')->sum('jumlah'))->toBe(8);

    expect(AuditLog::where('entitas', 'Transfer Gudang')->exists())->toBeTrue();
});

test('transfer gudang menolak gudang tujuan yang sama dan stok yang tidak mencukupi', function () {
    $gudang = Warehouse::create(['kode' => 'GDU', 'nama' => 'Gudang Utama']);

    $produk = Product::create([
        'nama' => 'Produk Transfer Gagal',
        'sku' => 'SKU-TRANSFER-GAGAL',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 4,
        'min_stock' => 1,
        'warehouse_id' => $gudang->id,
    ]);

    $this->post('/stock-transfers', [
        'product_id' => $produk->id,
        'dari_warehouse_id' => $gudang->id,
        'ke_warehouse_id' => $gudang->id,
        'jumlah' => 2,
        'tanggal' => now()->toDateString(),
    ])->assertSessionHasErrors('ke_warehouse_id');

    $ke = Warehouse::create(['kode' => 'GDC', 'nama' => 'Gudang Cabang']);

    $this->post('/stock-transfers', [
        'product_id' => $produk->id,
        'dari_warehouse_id' => $gudang->id,
        'ke_warehouse_id' => $ke->id,
        'jumlah' => 10,
        'tanggal' => now()->toDateString(),
    ])->assertSessionHasErrors('jumlah');

    expect(StockTransfer::count())->toBe(0);
});

test('notifikasi dapat ditandai dibaca satu per satu dan sekaligus', function () {
    $produk = Product::create([
        'nama' => 'Produk Notifikasi',
        'sku' => 'SKU-NOTIFIKASI',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 2,
        'min_stock' => 5,
    ]);

    $this->admin->notify(new StokMenipisNotification($produk));
    $this->admin->notify(new StokMenipisNotification($produk));

    $this->get('/notifikasi')
        ->assertOk()
        ->assertSee('Produk Notifikasi');

    $pertama = $this->admin->notifications()->firstOrFail();

    $this->post('/notifikasi/'.$pertama->id.'/read')->assertRedirect();

    expect($pertama->fresh()->read_at)->not->toBeNull();

    $this->post('/notifikasi/read-all')->assertRedirect();

    expect($this->admin->unreadNotifications()->count())->toBe(0);
});

test('seluruh halaman fitur baru dapat dirender', function () {
    $gudang = Warehouse::create(['kode' => 'GDU', 'nama' => 'Gudang Utama']);

    $produk = Product::create([
        'nama' => 'Produk Render',
        'sku' => 'SKU-RENDER',
        'harga' => 10000,
        'satuan' => 'pcs',
        'stok' => 5,
        'min_stock' => 5,
        'warehouse_id' => $gudang->id,
    ]);

    $this->get('/')->assertOk();
    $this->get('/dashboard')->assertOk()->assertSee('Peringatan Kadaluarsa');
    $this->get('/products/create')->assertOk()->assertSee('Gudang Utama');
    $this->get('/products/'.$produk->id.'/edit')->assertOk()->assertSee('Gudang Utama');
    $this->get('/stock-transactions')->assertOk()->assertSee('Scan Barcode / SKU');
    $this->get('/stock-transfers')->assertOk()->assertSee('Riwayat Transfer');
    $this->get('/notifikasi')->assertOk();
    $this->get('/laporan-stok')->assertOk();
    $this->get('/audit-log')->assertOk();
});

test('audit log hanya dapat diakses oleh admin dan manajer', function () {
    $this->get('/audit-log')->assertOk();

    $staff = User::factory()->create(['role' => User::ROLE_STAFF]);

    $this->actingAs($staff)->get('/audit-log')->assertForbidden();
});
