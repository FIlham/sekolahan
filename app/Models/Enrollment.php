<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $guarded = ['id']; // selalu isi dari data yang sudah divalidasi

    public function student() { return $this->belongsTo(Student::class); }
}
