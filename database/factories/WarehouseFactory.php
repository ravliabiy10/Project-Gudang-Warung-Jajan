<?php

namespace Database\Factories;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    public function definition(): array
    {
        return [
            'kode' => 'GUD-'.fake()->unique()->numerify('####'),
            'nama' => fake()->randomElement(['Gudang Utama', 'Gudang Cabang', 'Gudang Penyimpanan']).' '.fake()->numerify('##'),
            'alamat' => fake()->optional()->address(),
            'aktif' => true,
        ];
    }
}
