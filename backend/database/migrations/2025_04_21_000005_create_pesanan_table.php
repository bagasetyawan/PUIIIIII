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
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_laci_kasir_id')->nullable()->constrained('sesi_laci_kasir')->onDelete('set null');
            $table->string('nama_pelanggan');
            $table->tinyInteger('nomor_meja')->unsigned()->nullable();
            $table->enum('sumber_pesanan', ['kasir', 'customer'])->default('kasir');
            $table->enum('jenis_pesanan', ['makan_tempat', 'bungkus'])->default('makan_tempat');
            $table->enum('status_penyajian', ['pending', 'preparing', 'ready', 'served'])->default('pending');
            $table->integer('total_harga');
            $table->integer('persen_diskon')->default(0);
            $table->integer('nominal_diskon')->default(0);
            $table->integer('total_akhir');
            $table->enum('status_pembayaran', ['pending', 'lunas', 'dicancel', 'refunded'])->default('pending');
            $table->text('alasan_pembatalan')->nullable();
            $table->string('dibatalkan_oleh')->nullable();
            $table->timestamp('waktu_dibatalkan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
