<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderDetail extends Model
{
    use HasFactory;

    protected $table = 'detail_pesanan';

    protected $fillable = [
        'pesanan_id',
        'menu_id',
        'jumlah',
        'subtotal',
        'catatan',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'subtotal' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'pesanan_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    // Accessors & Mutators for backward compatibility
    protected $appends = [
        'order_id',
        'notes',
    ];

    public function getOrderIdAttribute() { return $this->pesanan_id; }
    public function setOrderIdAttribute($v) { $this->attributes['pesanan_id'] = $v; }

    public function getNotesAttribute() { return $this->catatan; }
    public function setNotesAttribute($v) { $this->attributes['catatan'] = $v; }
}
