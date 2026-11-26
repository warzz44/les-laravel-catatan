<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kontak extends Model
{
    use HasFactory;

    // Menentukan tabel jika nama tabel secara eksplisit adalah 'kontak'
    protected $table = 'kontak';

    // Atur mass assignable columns
    protected $fillable = [
        'nama',
        'email',
        'pesan',
    ];
}