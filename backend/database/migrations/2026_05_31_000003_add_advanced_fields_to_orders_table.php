<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Expand payment_status enum to include void and refunded
        DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending', 'paid', 'void', 'refunded') DEFAULT 'pending'");

        Schema::table('orders', function (Blueprint $table) {
            $table->text('void_reason')->nullable()->after('payment_status')->comment('Alasan pembatalan');
            $table->string('void_by')->nullable()->after('void_reason')->comment('Nama pengotorisasi void');
            $table->timestamp('voided_at')->nullable()->after('void_by');
            $table->integer('discount_percent')->default(0)->after('total_harga')->comment('Diskon persen');
            $table->integer('discount_amount')->default(0)->after('discount_percent')->comment('Diskon nominal Rp');
            $table->integer('final_amount')->nullable()->after('discount_amount')->comment('Total setelah diskon');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['void_reason', 'void_by', 'voided_at', 'discount_percent', 'discount_amount', 'final_amount']);
        });

        DB::statement("ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending', 'paid') DEFAULT 'pending'");
    }
};
