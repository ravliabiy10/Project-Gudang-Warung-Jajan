<?php

namespace App\Models;

use Database\Factories\StockTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    /** @use HasFactory<StockTransferFactory> */
    use HasFactory;

    protected $fillable = [
        'nomor',
        'product_id',
        'dari_warehouse_id',
        'ke_warehouse_id',
        'jumlah',
        'tanggal',
        'keterangan',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'tanggal' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function dariWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'dari_warehouse_id');
    }

    public function keWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'ke_warehouse_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
