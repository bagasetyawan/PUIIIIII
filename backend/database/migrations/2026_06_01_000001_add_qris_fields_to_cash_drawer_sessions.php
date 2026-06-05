<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_drawer_sessions', function (Blueprint $table) {
            // Total QRIS/Midtrans sales (does NOT go into physical cash drawer)
            $table->integer('total_qris_sales')->default(0)->after('total_cash_sales')
                  ->comment('Total penjualan via QRIS/Midtrans (tidak masuk laci fisik)');
            // Combined total for reporting
            $table->integer('total_sales')->default(0)->after('total_qris_sales')
                  ->comment('Total semua penjualan (cash + qris) untuk laporan');
        });
    }

    public function down(): void
    {
        Schema::table('cash_drawer_sessions', function (Blueprint $table) {
            $table->dropColumn(['total_qris_sales', 'total_sales']);
        });
    }
};
