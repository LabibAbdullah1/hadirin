<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JadwalShift extends Model
{
    protected $table = 'jadwal_shift';
    protected $primaryKey = 'jadwal_id';

    protected $fillable = [
        'karyawan_id',
        'shift_id',
        'tanggal_kerja',
        'waktu_mulai_rencana',
        'waktu_selesai_rencana',
        'status_kehadiran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kerja' => 'date',
            'waktu_mulai_rencana' => 'datetime',
            'waktu_selesai_rencana' => 'datetime',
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

    public function absensi(): HasOne
    {
        return $this->hasOne(Absensi::class, 'jadwal_id', 'jadwal_id');
    }
}
