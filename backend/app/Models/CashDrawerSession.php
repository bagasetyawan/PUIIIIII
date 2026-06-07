<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashDrawerSession extends Model
{
    protected $table = 'sesi_laci_kasir';

    protected $fillable = [
        'user_id',
        'nama_kasir',
        'modal_awal',
        'total_penjualan_tunai',
        'total_penjualan_qris',
        'total_penjualan',
        'total_kas_masuk',
        'total_kas_keluar',
        'estimasi_saldo_akhir',
        'saldo_akhir_aktual',
        'selisih',
        'status',
        'waktu_buka',
        'waktu_tutup',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'waktu_buka' => 'datetime',
        'waktu_tutup' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Recalculate expected ending cash based on current data.
     * Only CASH sales go into the physical drawer — QRIS goes to bank/e-wallet.
     */
    public function recalculate()
    {
        $this->total_penjualan = $this->total_penjualan_tunai + $this->total_penjualan_qris;
        // Expected cash in drawer = starting float + CASH sales only (NOT QRIS!)
        $this->estimasi_saldo_akhir = $this->modal_awal + $this->total_penjualan_tunai + $this->total_kas_masuk - $this->total_kas_keluar;
        $this->save();
    }

    public function pesanan()
    {
        return $this->hasMany(Order::class, 'sesi_laci_kasir_id');
    }
}
