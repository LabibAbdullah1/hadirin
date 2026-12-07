<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolaJadwalKaryawan extends Model
{
    protected $table = 'pola_jadwal_karyawan';
    protected $primaryKey = 'pola_id';

    protected $fillable = [
        'karyawan_id',
        'hari_iso',
        'shift_id',
    ];

    protected function casts(): array
    {
        return [
            'hari_iso' => 'integer',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'karyawan_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(MasterShift::class, 'shift_id', 'shift_id');
    }
}
