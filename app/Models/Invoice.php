<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $guarded = ['id']; // selalu isi dari data yang sudah divalidasi

    protected $casts = ['amount' => 'integer'];

    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    public function payments() { return $this->hasMany(Payment::class); }

    public function paidAmount(): int
    {
        return (int) $this->payments()->whereNull('voided_at')->sum('amount');
    }
}
