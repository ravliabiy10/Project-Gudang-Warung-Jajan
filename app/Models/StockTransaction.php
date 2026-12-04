<?php

namespace App\Models;

use Database\Factories\StockTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    /** @use HasFactory<StockTransactionFactory> */
    use HasFactory;

    protected $fillable = [
        'product_id',
        'user_id',
        'jenis',
        'jumlah',
        'keterangan',
        'batch_number',
        'expired_at',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'expired_at' => 'date',
            'jumlah' => 'integer',
            'user_id' => 'integer',
        ];
    }

    // Menghubungkan transaksi dengan produk
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Pengguna yang mencatat transaksi
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
