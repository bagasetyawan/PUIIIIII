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
        // 1. Tambahkan semua nilai (lama dan baru) ke enum sementara
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE pesanan MODIFY COLUMN status_pembayaran ENUM('pending', 'paid', 'void', 'lunas', 'dicancel', 'refunded') DEFAULT 'pending'");

        // 2. Update data lama ke baru
        \Illuminate\Support\Facades\DB::table('pesanan')->where('status_pembayaran', 'paid')->update(['status_pembayaran' => 'lunas']);
        \Illuminate\Support\Facades\DB::table('pesanan')->where('status_pembayaran', 'void')->update(['status_pembayaran' => 'dicancel']);

        // 3. Hapus nilai lama dari enum
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE pesanan MODIFY COLUMN status_pembayaran ENUM('pending', 'lunas', 'dicancel', 'refunded') DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Tambahkan kembali semua nilai ke enum sementara
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE pesanan MODIFY COLUMN status_pembayaran ENUM('pending', 'paid', 'void', 'lunas', 'dicancel', 'refunded') DEFAULT 'pending'");

        // 2. Kembalikan data baru ke lama
        \Illuminate\Support\Facades\DB::table('pesanan')->where('status_pembayaran', 'lunas')->update(['status_pembayaran' => 'paid']);
        \Illuminate\Support\Facades\DB::table('pesanan')->where('status_pembayaran', 'dicancel')->update(['status_pembayaran' => 'void']);

        // 3. Batasi kembali ke enum lama
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE pesanan MODIFY COLUMN status_pembayaran ENUM('pending', 'paid', 'void', 'refunded') DEFAULT 'pending'");
    }
};
