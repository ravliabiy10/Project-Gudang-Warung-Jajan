<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();

            // Menghubungkan transaksi dengan produk
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();

            // Jenis transaksi: masuk atau keluar
            $table->enum('jenis', ['masuk', 'keluar']);

            // Jumlah barang
            $table->unsignedInteger('jumlah');

            // Keterangan transaksi
            $table->text('keterangan')->nullable();

            // Tanggal transaksi
            $table->date('tanggal');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};