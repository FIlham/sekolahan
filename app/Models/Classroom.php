<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    protected $guarded = ['id']; // selalu isi dari data yang sudah divalidasi

    public function enrollments() { return $this->hasMany(Enrollment::class); }
}
