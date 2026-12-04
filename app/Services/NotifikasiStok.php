<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Notifications\StokMenipisNotification;
use Illuminate\Support\Facades\Notification;

class NotifikasiStok
{
    /**
     * Kirim notifikasi ketika stok menyentuh batas minimum.
     * Notifikasi hanya dikirim saat kondisi menipis baru terjadi.
     */
    public function kirimJikaMenipis(Product $product, ?int $stokSebelum = null): void
    {
        $stokSekarang = (int) $product->stok;
        $minimum = (int) $product->min_stock;

        if ($stokSekarang > $minimum) {
            return;
        }

        if ($stokSebelum !== null && $stokSebelum <= $minimum) {
            return;
        }

        $penerima = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_MANAJER])
            ->get();

        if ($penerima->isEmpty()) {
            return;
        }

        Notification::send($penerima, new StokMenipisNotification($product->fresh() ?? $product, $stokSebelum));
    }
}
