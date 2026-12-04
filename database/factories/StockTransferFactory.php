<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockTransferFactory extends Factory
{
    protected $model = StockTransfer::class;

    public function definition(): array
    {
        return [
            'nomor' => 'TRF-'.fake()->unique()->numerify('######'),
            'product_id' => Product::factory(),
            'dari_warehouse_id' => Warehouse::factory(),
            'ke_warehouse_id' => Warehouse::factory(),
            'jumlah' => fake()->numberBetween(1, 20),
            'tanggal' => now()->toDateString(),
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
