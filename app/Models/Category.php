<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    // Agar kita bisa melakukan Category::create(['name' => '...'])
    protected $guarded = ['id'];

    // Relasi: Satu Kategori punya Banyak Produk
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}