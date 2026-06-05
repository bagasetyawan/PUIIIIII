<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * - Hapus tabel petty_cash_transactions (tidak digunakan)
     * - Hapus kolom tidak terpakai di tabel users
     * - Hapus kolom tidak terpakai di tabel restaurant_tables
     */
    public function up(): void
    {
        // 1. Hapus tabel petty_cash_transactions (tidak digunakan sama sekali)
        Schema::dropIfExists('petty_cash_transactions');

        // 2. Hapus kolom tidak terpakai di tabel users
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_verified_at', 'remember_token']);
        });

        // 3. Hapus kolom tidak terpakai di tabel restaurant_tables
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->dropColumn(['table_name', 'capacity']);
        });

        // 4. Ubah enum status di restaurant_tables: hapus nilai 'reserved'
        //    hanya sisakan 'available' dan 'occupied'
        DB::statement("ALTER TABLE restaurant_tables MODIFY COLUMN status ENUM('available', 'occupied') DEFAULT 'available'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan kolom users
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->rememberToken()->after('password');
        });

        // Kembalikan kolom restaurant_tables
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->string('table_name')->nullable()->after('table_number');
            $table->unsignedTinyInteger('capacity')->default(4)->after('table_name');
        });

        // Kembalikan enum status dengan nilai 'reserved'
        DB::statement("ALTER TABLE restaurant_tables MODIFY COLUMN status ENUM('available', 'occupied', 'reserved') DEFAULT 'available'");

        // Kembalikan tabel petty_cash_transactions
        Schema::create('petty_cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('cash_drawer_sessions')->onDelete('cascade');
            $table->enum('type', ['in', 'out']);
            $table->integer('amount');
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }
};
