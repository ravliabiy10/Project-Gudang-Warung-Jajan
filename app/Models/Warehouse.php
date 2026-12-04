<?php

namespace App\Models;

use Database\Factories\WarehouseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    /** @use HasFactory<WarehouseFactory> */
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
        'alamat',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function transferKeluar(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'dari_warehouse_id');
    }

    public function transferMasuk(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'ke_warehouse_id');
    }
}
