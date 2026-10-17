<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'branch_id',
        'name',
        'username',
        'email',
        'password',
        'role',
        'pin',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isAdminCabang(): bool
    {
        return $this->role === 'admin_cabang';
    }

    public function isKasir(): bool
    {
        return $this->role === 'kasir';
    }

    public function isProduksi(): bool
    {
        return $this->role === 'produksi';
    }

    public function canAccessBranch(int $branchId): bool
    {
        if ($this->isOwner()) {
            return true;
        }
        return (int) $this->branch_id === $branchId;
    }
}