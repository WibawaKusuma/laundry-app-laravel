<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class CentralUser extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $connection = 'pgsql';
    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isOwner(): bool
    {
        return false;
    }

    public function isAdminCabang(): bool
    {
        return false;
    }

    public function isKasir(): bool
    {
        return false;
    }

    public function isProduksi(): bool
    {
        return false;
    }

    public function isSuperadmin(): bool
    {
        return true;
    }
}