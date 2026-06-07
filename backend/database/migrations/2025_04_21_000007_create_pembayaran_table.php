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
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->onDelete('cascade');
            $table->enum('metode_pembayaran', ['cash', 'midtrans'])->default('cash');
            $table->string('transaksi_id')->nullable();
            $table->string('jenis_pembayaran')->nullable();
            $table->integer('jumlah_kotor')->nullable();
            $table->enum('status_pembayaran', [
                'pending', 
                'success', 
                'failed', 
                'settlement', 
                'challenge', 
                'denied', 
                'expired', 
                'cancelled', 
                'refunded'
            ])->default('pending');
            $table->timestamp('waktu_pembayaran')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
