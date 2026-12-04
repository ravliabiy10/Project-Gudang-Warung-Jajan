<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockTransactionFactory extends Factory
{
    protected $model = StockTransaction::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'jenis' => fake()->randomElement(['masuk', 'keluar']),
            'jumlah' => fake()->numberBetween(1, 25),
            'keterangan' => fake()->randomElement([
                'Pembelian dari supplier',
                'Penjualan toko',
                'Pengiriman ke cabang',
                'Retur barang',
                'Penyesuaian stok (opname)',
            ]),
            'tanggal' => fake()->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
        ];
    }
}
