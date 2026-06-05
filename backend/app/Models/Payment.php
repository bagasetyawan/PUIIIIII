<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'pesanan_id',
        'metode_pembayaran',
        'transaksi_id',
        'jenis_pembayaran',
        'jumlah_kotor',
        'status_pembayaran',
        'waktu_pembayaran',
    ];

    protected $casts = [
        'jumlah_kotor' => 'integer',
        'waktu_pembayaran' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'pesanan_id');
    }

    // Accessors & Mutators for backward compatibility
    protected $appends = [
        'order_id',
        'payment_method',
        'transaction_id',
        'payment_type',
        'gross_amount',
        'payment_status',
        'payment_time',
    ];

    public function getOrderIdAttribute() { return $this->pesanan_id; }
    public function setOrderIdAttribute($v) { $this->attributes['pesanan_id'] = $v; }

    public function getPaymentMethodAttribute() { return $this->metode_pembayaran; }
    public function setPaymentMethodAttribute($v) { $this->attributes['metode_pembayaran'] = $v; }

    public function getTransactionIdAttribute() { return $this->transaksi_id; }
    public function setTransactionIdAttribute($v) { $this->attributes['transaksi_id'] = $v; }

    public function getPaymentTypeAttribute() { return $this->jenis_pembayaran; }
    public function setPaymentTypeAttribute($v) { $this->attributes['jenis_pembayaran'] = $v; }

    public function getGrossAmountAttribute() { return $this->jumlah_kotor; }
    public function setGrossAmountAttribute($v) { $this->attributes['jumlah_kotor'] = $v; }

    public function getPaymentStatusAttribute() { return $this->status_pembayaran; }
    public function setPaymentStatusAttribute($v) { $this->attributes['status_pembayaran'] = $v; }

    public function getPaymentTimeAttribute() { return $this->waktu_pembayaran; }
    public function setPaymentTimeAttribute($v) { $this->attributes['waktu_pembayaran'] = $v; }
}
