<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cash_drawer_sessions', function (Blueprint $table) {
            $table->renameColumn('cashier_name', 'nama_kasir');
            $table->renameColumn('starting_float', 'modal_awal');
            $table->renameColumn('total_cash_sales', 'total_penjualan_tunai');
            $table->renameColumn('total_qris_sales', 'total_penjualan_qris');
            $table->renameColumn('total_sales', 'total_penjualan');
            $table->renameColumn('total_petty_cash_in', 'total_kas_masuk');
            $table->renameColumn('total_petty_cash_out', 'total_kas_keluar');
            $table->renameColumn('expected_ending_cash', 'estimasi_saldo_akhir');
            $table->renameColumn('actual_ending_cash', 'saldo_akhir_aktual');
            $table->renameColumn('difference', 'selisih');
            $table->renameColumn('opened_at', 'waktu_buka');
            $table->renameColumn('closed_at', 'waktu_tutup');
        });

        Schema::rename('cash_drawer_sessions', 'sesi_laci_kasir');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('sesi_laci_kasir', 'cash_drawer_sessions');

        Schema::table('cash_drawer_sessions', function (Blueprint $table) {
            $table->renameColumn('nama_kasir', 'cashier_name');
            $table->renameColumn('modal_awal', 'starting_float');
            $table->renameColumn('total_penjualan_tunai', 'total_cash_sales');
            $table->renameColumn('total_penjualan_qris', 'total_qris_sales');
            $table->renameColumn('total_penjualan', 'total_sales');
            $table->renameColumn('total_kas_masuk', 'total_petty_cash_in');
            $table->renameColumn('total_kas_keluar', 'total_petty_cash_out');
            $table->renameColumn('estimasi_saldo_akhir', 'expected_ending_cash');
            $table->renameColumn('saldo_akhir_aktual', 'actual_ending_cash');
            $table->renameColumn('selisih', 'difference');
            $table->renameColumn('waktu_buka', 'opened_at');
            $table->renameColumn('waktu_tutup', 'closed_at');
        });
    }
};
