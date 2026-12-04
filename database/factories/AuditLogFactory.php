<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'aksi' => fake()->randomElement(['dibuat', 'diperbarui', 'dihapus']),
            'entitas' => 'Produk',
            'entitas_id' => (string) fake()->numberBetween(1, 1000),
            'deskripsi' => fake()->sentence(),
            'data_lama' => null,
            'data_baru' => null,
        ];
    }
}
