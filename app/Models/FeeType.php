<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use HasFactory;

    protected $guarded = ['id']; // selalu isi dari data yang sudah divalidasi

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
