<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('staff')->after('email');
        });

        // Pengguna yang sudah ada tetap memiliki akses penuh
        DB::table('users')->update(['role' => 'admin']);

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('min_stock')->default(10)->after('stok');
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('product_id');
            $table->index(['tanggal', 'product_id'], 'stock_transactions_tanggal_product_index');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropIndex('stock_transactions_tanggal_product_index');
            $table->dropColumn('user_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('min_stock');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
