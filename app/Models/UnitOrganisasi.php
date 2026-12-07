<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitOrganisasi extends Model
{
    protected $table = 'unit_organisasi';
    protected $primaryKey = 'unit_id';

    protected $fillable = [
        'parent_id',
        'kode_unit',
        'nama_unit',
        'tingkat',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class, 'parent_id', 'unit_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(UnitOrganisasi::class, 'parent_id', 'unit_id')->orderBy('kode_unit');
    }

    public function karyawan(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'unit_id', 'unit_id');
    }
}
