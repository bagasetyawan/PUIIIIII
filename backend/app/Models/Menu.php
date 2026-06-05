<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $kategori_id
 * @property string $nama_menu
 * @property int $harga
 * @property int $stok
 * @property string $status
 * @property string|null $gambar
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Menu extends Model
{
    use HasFactory;

    protected $table = 'menu';
    protected $fillable = [
        'kategori_id',
        'nama_menu',
        'harga',
        'stok',
        'status',
        'gambar',
    ];

    protected $casts = [
        'harga' => 'integer',
        'stok' => 'integer',
    ];

    public function kategori()
    {
        return $this->belongsTo(Category::class, 'kategori_id');
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'menu_id');
    }
}
