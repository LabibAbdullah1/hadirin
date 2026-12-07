<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class PenggunaSistem extends Authenticatable
{
    protected $table = 'pengguna_sistem';
    protected $primaryKey = 'user_id';

    // pengguna_sistem only defines created_at in the locked DDL.
    public const UPDATED_AT = null;

    protected $fillable = [
        'karyawan_id',
        'username',
        'password_hash',
        'peran',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'karyawan_id');
    }

    public function isHrAdmin(): bool
    {
        return $this->peran === 'HR_ADMIN';
    }

    public function isManajerUnit(): bool
    {
        return $this->peran === 'MANAJER_UNIT';
    }

    public function isKaryawan(): bool
    {
        return $this->peran === 'KARYAWAN';
    }
}
