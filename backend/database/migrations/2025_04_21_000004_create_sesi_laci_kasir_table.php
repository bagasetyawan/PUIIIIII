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
        Schema::create('sesi_laci_kasir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('nama_kasir');
            $table->integer('modal_awal');
            $table->integer('total_penjualan_tunai')->default(0);
            $table->integer('total_penjualan_qris')->default(0);
            $table->integer('total_penjualan')->default(0);
            $table->integer('total_kas_masuk')->default(0);
            $table->integer('total_kas_keluar')->default(0);
            $table->integer('estimasi_saldo_akhir')->default(0);
            $table->integer('saldo_akhir_aktual')->nullable();
            $table->integer('selisih')->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('waktu_buka')->useCurrent();
            $table->timestamp('waktu_tutup')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesi_laci_kasir');
    }
};
