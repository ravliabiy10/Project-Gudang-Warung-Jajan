<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->randomElement([
                'Indomie Goreng',
                'Aqua 600ml',
                'Teh Botol Sosro',
                'Rokok Surya 12',
                'Sabun Lifebuoy',
                'Pasta Gigi Pepsodent',
                'Beras 5kg',
                'Minyak Goreng 1L',
                'Kopi Kapal Api',
                'Biskuit Roma Kelapa',
            ]).' #'.fake()->unique()->numberBetween(1, 9999),
            'sku' => 'SKU-'.fake()->unique()->numerify('######'),
            'barcode' => 'BR-'.fake()->unique()->numerify('######'),
            'kategori' => fake()->randomElement([
                'Makanan',
                'Minuman',
                'Kebutuhan Rumah',
                'Elektronik',
                'Alat Tulis',
            ]),
            'harga' => fake()->numberBetween(3000, 150000),
            'satuan' => fake()->randomElement(['pcs', 'box', 'kg', 'liter', 'set']),
            'batch_number' => 'BATCH-'.fake()->numerify('######'),
            'expired_at' => fake()->optional(0.75)->dateTimeBetween('-15 days', '+150 days'),
            'stok' => fake()->numberBetween(0, 120),
            'min_stock' => fake()->numberBetween(5, 20),
        ];
    }
}
