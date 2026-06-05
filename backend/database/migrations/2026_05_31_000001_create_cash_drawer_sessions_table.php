<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_drawer_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('cashier_name')->default('Kasir');
            $table->integer('starting_float')->default(0)->comment('Modal awal kasir');
            $table->integer('total_cash_sales')->default(0)->comment('Total penjualan tunai selama shift');
            $table->integer('total_petty_cash_in')->default(0)->comment('Total kas masuk non-penjualan');
            $table->integer('total_petty_cash_out')->default(0)->comment('Total kas keluar non-penjualan');
            $table->integer('expected_ending_cash')->default(0)->comment('float + cash_sales + petty_in - petty_out');
            $table->integer('actual_ending_cash')->nullable()->comment('Uang fisik saat tutup shift');
            $table->integer('difference')->default(0)->comment('actual - expected');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_drawer_sessions');
    }
};
