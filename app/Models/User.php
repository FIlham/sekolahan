<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class, 'is_active' => 'boolean'];
    }

    /** Guru hanya boleh membuka kelas yang ia walikan. Peran lain dibatasi oleh middleware `role`. */
    public function canAccessClassroom(Classroom $classroom): bool
    {
        return $this->role !== Role::Guru || $classroom->homeroom_teacher_id === $this->id;
    }

    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }
}
