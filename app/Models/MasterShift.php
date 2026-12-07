<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterShift extends Model
{
    protected $table = 'master_shift';
    protected $primaryKey = 'shift_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'kode_shift',
        'nama_shift',
        'jam_masuk',
        'jam_pulang',
        'lintas_hari',
        'toleransi_masuk_sebelum_menit',
        'batas_scan_masuk_sesudah_menit',
        'toleransi_pulang_sebelum_menit',
        'batas_scan_pulang_sesudah_menit',
        'tunjangan_shift',
    ];

    protected function casts(): array
    {
        return [
            'lintas_hari' => 'boolean',
            'tunjangan_shift' => 'decimal:2',
        ];
    }

    public function jadwalShift(): HasMany
    {
        return $this->hasMany(JadwalShift::class, 'shift_id', 'shift_id');
    }
}
