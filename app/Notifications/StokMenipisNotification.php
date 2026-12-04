<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StokMenipisNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Product $product,
        public ?int $stokSebelum = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Peringatan: Stok Menipis — '.$this->product->nama)
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Stok produk **'.$this->product->nama.'** telah mencapai batas minimum.')
            ->line('Stok saat ini: '.$this->product->stok.' '.$this->product->satuan.'. Batas minimum: '.$this->product->min_stock.' '.$this->product->satuan.'.')
            ->when($this->stokSebelum !== null, fn ($mail) => $mail->line('Stok sebelumnya: '.$this->stokSebelum.' '.$this->product->satuan.'.'))
            ->action('Lihat Produk', route('products.index', ['cari' => $this->product->sku]))
            ->line('Silakan lakukan penambahan stok atau penyesuaian jika diperlukan.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'produk_id' => $this->product->id,
            'sku' => $this->product->sku,
            'nama' => $this->product->nama,
            'stok' => $this->product->stok,
            'min_stock' => $this->product->min_stock,
            'satuan' => $this->product->satuan,
            'stok_sebelum' => $this->stokSebelum,
            'pesan' => 'Stok '.$this->product->nama.' menipis: '.$this->product->stok.' / min. '.$this->product->min_stock.' '.$this->product->satuan.'.',
            'url' => route('products.index', ['cari' => $this->product->sku]),
        ];
    }
}
