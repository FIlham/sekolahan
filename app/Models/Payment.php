<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id']; // selalu isi dari data yang sudah divalidasi

    public function invoice() { return $this->belongsTo(Invoice::class); }
}
