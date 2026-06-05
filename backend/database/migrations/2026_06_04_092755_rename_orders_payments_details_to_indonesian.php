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
        // 1. Rename columns in orders
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('customer_name', 'nama_pelanggan');
            $table->renameColumn('table_number', 'nomor_meja');
            $table->renameColumn('order_source', 'sumber_pesanan');
            $table->renameColumn('order_type', 'jenis_pesanan');
            $table->renameColumn('serving_status', 'status_penyajian');
            $table->renameColumn('discount_percent', 'persen_diskon');
            $table->renameColumn('discount_amount', 'nominal_diskon');
            $table->renameColumn('final_amount', 'total_akhir');
            $table->renameColumn('payment_status', 'status_pembayaran');
            $table->renameColumn('void_reason', 'alasan_pembatalan');
            $table->renameColumn('void_by', 'dibatalkan_oleh');
            $table->renameColumn('voided_at', 'waktu_dibatalkan');
        });

        // 2. Rename columns in order_details
        Schema::table('order_details', function (Blueprint $table) {
            $table->renameColumn('order_id', 'pesanan_id');
            $table->renameColumn('notes', 'catatan');
        });

        // 3. Rename columns in payments
        Schema::table('payments', function (Blueprint $table) {
            $table->renameColumn('order_id', 'pesanan_id');
            $table->renameColumn('payment_method', 'metode_pembayaran');
            $table->renameColumn('transaction_id', 'transaksi_id');
            $table->renameColumn('payment_type', 'jenis_pembayaran');
            $table->renameColumn('gross_amount', 'jumlah_kotor');
            $table->renameColumn('payment_status', 'status_pembayaran');
            $table->renameColumn('payment_time', 'waktu_pembayaran');
        });

        // 4. Rename tables
        Schema::rename('orders', 'pesanan');
        Schema::rename('order_details', 'detail_pesanan');
        Schema::rename('payments', 'pembayaran');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Rename tables back
        Schema::rename('pesanan', 'orders');
        Schema::rename('detail_pesanan', 'order_details');
        Schema::rename('pembayaran', 'payments');

        // 2. Rename columns in orders back
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('nama_pelanggan', 'customer_name');
            $table->renameColumn('nomor_meja', 'table_number');
            $table->renameColumn('sumber_pesanan', 'order_source');
            $table->renameColumn('jenis_pesanan', 'order_type');
            $table->renameColumn('status_penyajian', 'serving_status');
            $table->renameColumn('persen_diskon', 'discount_percent');
            $table->renameColumn('nominal_diskon', 'discount_amount');
            $table->renameColumn('total_akhir', 'final_amount');
            $table->renameColumn('status_pembayaran', 'payment_status');
            $table->renameColumn('alasan_pembatalan', 'void_reason');
            $table->renameColumn('dibatalkan_oleh', 'void_by');
            $table->renameColumn('waktu_dibatalkan', 'voided_at');
        });

        // 3. Rename columns in order_details back
        Schema::table('order_details', function (Blueprint $table) {
            $table->renameColumn('pesanan_id', 'order_id');
            $table->renameColumn('catatan', 'notes');
        });

        // 4. Rename columns in payments back
        Schema::table('payments', function (Blueprint $table) {
            $table->renameColumn('pesanan_id', 'order_id');
            $table->renameColumn('metode_pembayaran', 'payment_method');
            $table->renameColumn('transaksi_id', 'transaction_id');
            $table->renameColumn('jenis_pembayaran', 'payment_type');
            $table->renameColumn('jumlah_kotor', 'gross_amount');
            $table->renameColumn('status_pembayaran', 'payment_status');
            $table->renameColumn('waktu_pembayaran', 'payment_time');
        });
    }
};
