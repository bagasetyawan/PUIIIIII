<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestaurantTable extends Model
{
    use HasFactory;

    protected $table = 'restaurant_tables';

    protected $fillable = [
        'table_number',
        'status',
        'qr_url',
    ];

    protected $casts = [
        'table_number' => 'integer',
    ];

    protected $appends = [
        'nomor_meja',
    ];

    public function getNomorMejaAttribute()
    {
        return $this->table_number;
    }

    public function setNomorMejaAttribute($v)
    {
        $this->attributes['table_number'] = $v;
    }
}
