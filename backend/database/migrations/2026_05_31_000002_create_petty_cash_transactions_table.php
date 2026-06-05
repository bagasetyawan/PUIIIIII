<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petty_cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('cash_drawer_sessions')->onDelete('cascade');
            $table->enum('type', ['in', 'out'])->comment('in = kas masuk, out = kas keluar');
            $table->integer('amount');
            $table->string('notes')->nullable()->comment('Keterangan transaksi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petty_cash_transactions');
    }
};
