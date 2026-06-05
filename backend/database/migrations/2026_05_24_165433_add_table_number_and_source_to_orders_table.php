<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('table_number')->nullable()->after('customer_name')->comment('Nomor meja (null = kasir/takeaway)');
            $table->enum('order_source', ['kasir', 'customer'])->default('kasir')->after('table_number')->comment('Sumber pesanan: kasir atau customer mandiri');
            $table->enum('serving_status', ['pending', 'preparing', 'ready', 'served'])->default('pending')->after('order_source')->comment('Status penyajian makanan');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['table_number', 'order_source', 'serving_status']);
        });
    }
};
