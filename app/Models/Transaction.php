<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    // Agar bisa di-insert massal oleh Controller
    protected $guarded = ['id'];

    // Agar tanggal otomatis jadi objek Carbon (mudah diformat)
    // Dan berat jadi angka float
    protected $casts = [
        'date' => 'date',
        'weight' => 'float',
    ];

    // Relasi: Transaksi milik satu User (Admin yang input)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Transaksi milik satu Produk
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}