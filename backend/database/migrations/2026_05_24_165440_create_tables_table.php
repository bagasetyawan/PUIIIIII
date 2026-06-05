<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('table_number')->unique()->comment('Nomor meja (1-99)');
            $table->string('table_name')->nullable()->comment('Nama meja opsional, misal: VIP 1');
            $table->unsignedTinyInteger('capacity')->default(4)->comment('Kapasitas kursi');
            $table->enum('status', ['available', 'occupied', 'reserved'])->default('available');
            $table->string('qr_url')->nullable()->comment('URL untuk QR code meja ini');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
