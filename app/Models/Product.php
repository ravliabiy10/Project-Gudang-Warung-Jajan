<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'sku',
        'barcode',
        'nama',
        'kategori',
        'harga',
        'satuan',
        'batch_number',
        'expired_at',
        'stok',
        'min_stock',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'float',
            'stok' => 'integer',
            'min_stock' => 'integer',
            'expired_at' => 'date',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    // Menghubungkan produk dengan banyak transaksi
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class);
    }

    // Produk dengan stok di bawah atau sama dengan batas minimum
    public function scopeStokMenipis($query)
    {
        return $query->whereColumn('stok', '<=', 'min_stock');
    }

    public function scopeKadaluarsa($query)
    {
        return $query->whereNotNull('expired_at')->whereDate('expired_at', '<', now()->toDateString());
    }

    public function scopeAkanKadaluarsa($query, int $hari = 30)
    {
        return $query->whereNotNull('expired_at')
            ->whereDate('expired_at', '>=', now()->toDateString())
            ->whereDate('expired_at', '<=', now()->addDays($hari)->toDateString());
    }
}
