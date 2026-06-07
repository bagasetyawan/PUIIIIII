<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = 'pesanan';

    protected $fillable = [
        'sesi_laci_kasir_id',
        'nama_pelanggan',
        'nomor_meja',
        'sumber_pesanan',
        'jenis_pesanan',
        'status_penyajian',
        'total_harga',
        'status_pembayaran',
        'alasan_pembatalan',
        'dibatalkan_oleh',
        'waktu_dibatalkan',
        'persen_diskon',
        'nominal_diskon',
        'total_akhir',
    ];

    protected $casts = [
        'sesi_laci_kasir_id' => 'integer',
        'total_harga'  => 'integer',
        'nomor_meja' => 'integer',
        'persen_diskon' => 'integer',
        'nominal_diskon' => 'integer',
        'total_akhir' => 'integer',
        'waktu_dibatalkan' => 'datetime',
    ];

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'pesanan_id');
    }

    // Alias for convenience
    public function details()
    {
        return $this->orderDetails();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'pesanan_id');
    }

    public function sesiLaciKasir()
    {
        return $this->belongsTo(CashDrawerSession::class, 'sesi_laci_kasir_id');
    }

    // Accessors & Mutators for backward compatibility
    protected $appends = [
        'customer_name',
        'table_number',
        'order_source',
        'serving_status',
        'order_type',
        'payment_status',
        'void_reason',
        'void_by',
        'voided_at',
        'discount_percent',
        'discount_amount',
        'final_amount',
    ];

    public function getCustomerNameAttribute() { return $this->nama_pelanggan; }
    public function setCustomerNameAttribute($v) { $this->attributes['nama_pelanggan'] = $v; }

    public function getTableNumberAttribute() { return $this->nomor_meja; }
    public function setTableNumberAttribute($v) { $this->attributes['nomor_meja'] = $v; }

    public function getOrderSourceAttribute() { return $this->sumber_pesanan; }
    public function setOrderSourceAttribute($v) { $this->attributes['sumber_pesanan'] = $v; }

    public function getServingStatusAttribute() { return $this->status_penyajian; }
    public function setServingStatusAttribute($v) { $this->attributes['status_penyajian'] = $v; }

    public function getOrderTypeAttribute() { return $this->jenis_pesanan; }
    public function setOrderTypeAttribute($v) { $this->attributes['jenis_pesanan'] = $v; }

    public function getPaymentStatusAttribute()
    {
        $val = $this->attributes['status_pembayaran'] ?? null;
        if ($val === 'lunas') return 'paid';
        if ($val === 'dicancel') return 'void';
        return $val;
    }
    public function setPaymentStatusAttribute($v)
    {
        if ($v === 'paid') $v = 'lunas';
        if ($v === 'void') $v = 'dicancel';
        $this->attributes['status_pembayaran'] = $v;
    }

    public function getVoidReasonAttribute() { return $this->alasan_pembatalan; }
    public function setVoidReasonAttribute($v) { $this->attributes['alasan_pembatalan'] = $v; }

    public function getVoidByAttribute() { return $this->dibatalkan_oleh; }
    public function setVoidByAttribute($v) { $this->attributes['dibatalkan_oleh'] = $v; }

    public function getVoidedAtAttribute() { return $this->waktu_dibatalkan; }
    public function setVoidedAtAttribute($v) { $this->attributes['waktu_dibatalkan'] = $v; }

    public function getDiscountPercentAttribute() { return $this->persen_diskon; }
    public function setDiscountPercentAttribute($v) { $this->attributes['persen_diskon'] = $v; }

    public function getDiscountAmountAttribute() { return $this->nominal_diskon; }
    public function setDiscountAmountAttribute($v) { $this->attributes['nominal_diskon'] = $v; }

    public function getFinalAmountAttribute() { return $this->total_akhir; }
    public function setFinalAmountAttribute($v) { $this->attributes['total_akhir'] = $v; }
}
