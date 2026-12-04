<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with demo data.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Gudang',
            'email' => 'admin@gudangwarungjajan.test',
            'role' => User::ROLE_ADMIN,
        ]);

        $staff = User::factory()->create([
            'name' => 'Staff Gudang',
            'email' => 'staff@gudangwarungjajan.test',
            'role' => User::ROLE_STAFF,
        ]);

        $manajer = User::factory()->create([
            'name' => 'Manajer',
            'email' => 'manajer@gudangwarungjajan.test',
            'role' => User::ROLE_MANAJER,
        ]);

        $gudangUtama = Warehouse::create([
            'kode' => 'GDU',
            'nama' => 'Gudang Utama',
            'alamat' => 'Jl. Pergudangan No. 1',
        ]);

        $gudangCabang = Warehouse::create([
            'kode' => 'GDC',
            'nama' => 'Gudang Cabang',
            'alamat' => 'Jl. Pergudangan No. 2',
        ]);

        $products = collect();

        foreach (range(1, 8) as $index) {
            $products->push(Product::factory()->create([
                'warehouse_id' => $index <= 6 ? $gudangUtama->id : $gudangCabang->id,
            ]));
        }

        // Setiap produk mendapat transaksi "stok awal" agar saldo dapat direkonstruksi
        foreach ($products as $product) {
            StockTransaction::create([
                'product_id' => $product->id,
                'user_id' => $admin->id,
                'jenis' => 'masuk',
                'jumlah' => $product->stok,
                'keterangan' => 'Stok awal produk',
                'batch_number' => $product->batch_number,
                'expired_at' => $product->expired_at,
                'tanggal' => now()->subDays(45)->toDateString(),
            ]);
        }

        $petugas = [$admin, $staff];

        for ($i = 0; $i < 25; $i++) {
            $product = $products->random();
            $jenis = fake()->randomElement(['masuk', 'keluar']);
            $jumlah = fake()->numberBetween(1, 10);

            // Jika stok tidak cukup, ubah menjadi barang masuk
            if ($jenis === 'keluar' && $product->stok < $jumlah) {
                $jenis = 'masuk';
            }

            if ($jenis === 'masuk') {
                $product->increment('stok', $jumlah);
            } else {
                $product->decrement('stok', $jumlah);
            }

            StockTransaction::create([
                'product_id' => $product->id,
                'user_id' => $petugas[array_rand($petugas)]->id,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'keterangan' => fake()->randomElement([
                    'Pembelian dari supplier',
                    'Penjualan toko',
                    'Pengiriman ke cabang',
                    'Retur barang',
                ]),
                'batch_number' => $jenis === 'masuk' ? $product->batch_number : null,
                'expired_at' => $jenis === 'masuk' ? $product->expired_at : null,
                'tanggal' => now()->subDays(fake()->numberBetween(0, 30))->toDateString(),
            ]);
        }

        // Satu produk sengaja dibuat menipis untuk keperluan demo
        $produkMenipis = $products->first();
        if ($produkMenipis->stok > 2) {
            $jumlahKeluar = $produkMenipis->stok - 2;
            $produkMenipis->decrement('stok', $jumlahKeluar);

            StockTransaction::create([
                'product_id' => $produkMenipis->id,
                'user_id' => $staff->id,
                'jenis' => 'keluar',
                'jumlah' => $jumlahKeluar,
                'keterangan' => 'Penjualan besar (demo stok menipis)',
                'tanggal' => now()->subDay()->toDateString(),
            ]);
        }

        // Satu transfer demo: dua transaksi saling menutup, stok global tidak berubah
        $produkTransfer = $products->first(
            fn (Product $produk) => $produk->warehouse_id === $gudangUtama->id && $produk->stok >= 5
        );

        if ($produkTransfer) {
            $keterangan = 'Transfer demo ke gudang cabang';

            foreach (['keluar', 'masuk'] as $jenisTransfer) {
                StockTransaction::create([
                    'product_id' => $produkTransfer->id,
                    'user_id' => $admin->id,
                    'jenis' => $jenisTransfer,
                    'jumlah' => 5,
                    'keterangan' => $keterangan,
                    'batch_number' => $produkTransfer->batch_number,
                    'expired_at' => $produkTransfer->expired_at,
                    'tanggal' => now()->subDays(2)->toDateString(),
                ]);
            }

            StockTransfer::create([
                'nomor' => 'TRF-DEMO-0001',
                'product_id' => $produkTransfer->id,
                'dari_warehouse_id' => $gudangUtama->id,
                'ke_warehouse_id' => $gudangCabang->id,
                'jumlah' => 5,
                'tanggal' => now()->subDays(2)->toDateString(),
                'keterangan' => $keterangan,
                'user_id' => $admin->id,
            ]);

            $produkTransfer->update(['warehouse_id' => $gudangCabang->id]);
        }
    }
}
