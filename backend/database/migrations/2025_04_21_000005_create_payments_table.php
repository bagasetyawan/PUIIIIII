<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->enum('payment_method', ['cash', 'midtrans'])->default('cash');
            $table->string('transaction_id')->nullable();
            $table->string('payment_type')->nullable();
            $table->integer('gross_amount')->nullable();
            $table->enum('payment_status', ['pending', 'success', 'failed', 'settlement'])->default('pending');
            $table->timestamp('payment_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
