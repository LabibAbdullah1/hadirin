<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SlipGaji extends Model
{
    protected $table = 'slip_gaji';
    protected $primaryKey = 'slip_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'periode_id',
        'karyawan_id',
        'gaji_pokok_snapshot',
        'total_tunjangan',
        'total_lembur',
        'penghasilan_bruto',
        'potongan_absensi',
        'potongan_lain',
        'pph21_bulanan',
        'gaji_bersih',
        'hari_hadir',
        'hari_terlambat',
        'hari_cuti',
        'hari_alpha',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok_snapshot' => 'decimal:2',
            'total_tunjangan' => 'decimal:2',
            'total_lembur' => 'decimal:2',
            'penghasilan_bruto' => 'decimal:2',
            'potongan_absensi' => 'decimal:2',
            'potongan_lain' => 'decimal:2',
            'pph21_bulanan' => 'decimal:2',
            'gaji_bersih' => 'decimal:2',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeGaji::class, 'periode_id', 'periode_id');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'karyawan_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SlipGajiDetail::class, 'slip_id', 'slip_id');
    }
}
