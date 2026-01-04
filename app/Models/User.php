<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // JANGAN LUPA INI UNTUK API

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    // TAMBAHAN: Tambahkan trait HasApiTokens agar $user->createToken() berfungsi
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar', // <-- TAMBAHAN: Agar kolom avatar bisa diisi
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}