<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id'], 'notifications_notifiable_index');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 50);
            $table->string('entitas', 50);
            $table->string('entitas_id', 64)->nullable();
            $table->text('deskripsi')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['entitas', 'entitas_id'], 'audit_logs_entitas_index');
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->text('alamat')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dari_warehouse_id')->constrained('warehouses');
            $table->foreignId('ke_warehouse_id')->constrained('warehouses');
            $table->unsignedInteger('jumlah');
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('id');
            $table->string('barcode')->nullable()->unique()->after('sku');
            $table->string('batch_number')->nullable()->after('satuan');
            $table->date('expired_at')->nullable()->after('batch_number');
            $table->index('expired_at');
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->string('batch_number')->nullable()->after('keterangan');
            $table->date('expired_at')->nullable()->after('batch_number');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropColumn(['batch_number', 'expired_at']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropIndex(['expired_at']);
            $table->dropColumn(['warehouse_id', 'barcode', 'batch_number', 'expired_at']);
        });

        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
    }
};
