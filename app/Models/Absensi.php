<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $table = 'absensi';
    protected $primaryKey = 'absensi_id';

    protected $fillable = [
        'jadwal_id',
        'karyawan_id',
        'waktu_scan_masuk',
        'waktu_scan_pulang',
        'menit_terlambat',
        'menit_pulang_cepat',
        'menit_lembur',
        'metode_scan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_scan_masuk' => 'datetime',
            'waktu_scan_pulang' => 'datetime',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalShift::class, 'jadwal_id', 'jadwal_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'karyawan_id');
    }
}
