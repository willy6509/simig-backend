<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;
    
    protected $guarded = ['id'];

    // TAMBAHAN: Virtual Attribute
    protected $appends = ['total_value'];

    // TAMBAHAN: Casting Data
    // Agar saat dikirim ke JSON, weight jadi angka 10.5 (bukan string "10.50")
    protected $casts = [
        'weight' => 'float',
        'price_per_kg' => 'float',
    ];

    // Accessor: Menghitung Berat * Harga
    public function getTotalValueAttribute()
    {
        return $this->weight * $this->price_per_kg;
    }

    // Relasi: Produk milik satu Kategori
    public function category() 
    { 
        return $this->belongsTo(Category::class); 
    }

    // Relasi: Produk punya banyak riwayat Transaksi
    public function transactions() 
    { 
        return $this->hasMany(Transaction::class); 
    }
}