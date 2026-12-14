<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    protected $table = 'jabatan';
    protected $primaryKey = 'jabatan_id';

    protected $fillable = [
        'unit_id',
        'kode_jabatan',
        'nama_jabatan',
        'level_jabatan',
        'gaji_min',
        'gaji_max',
        'tunjangan_jabatan',
    ];

    protected function casts(): array
    {
        return [
            'unit_id' => 'integer',
            'level_jabatan' => 'integer',
            'gaji_min' => 'decimal:2',
            'gaji_max' => 'decimal:2',
            'tunjangan_jabatan' => 'decimal:2',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class, 'unit_id', 'unit_id');
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'jabatan_id', 'jabatan_id');
    }
}
