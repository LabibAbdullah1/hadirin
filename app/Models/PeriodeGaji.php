<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeGaji extends Model
{
    protected $table = 'periode_gaji';
    protected $primaryKey = 'periode_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'kode_periode',
        'tanggal_awal',
        'tanggal_akhir',
        'status_periode',
        'diproses_oleh',
        'waktu_finalisasi',
        'total_karyawan',
        'total_gaji_bersih',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_awal' => 'date',
            'tanggal_akhir' => 'date',
            'waktu_finalisasi' => 'datetime',
            'total_gaji_bersih' => 'decimal:2',
        ];
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(PenggunaSistem::class, 'diproses_oleh', 'user_id');
    }

    public function slipGaji(): HasMany
    {
        return $this->hasMany(SlipGaji::class, 'periode_id', 'periode_id');
    }
}
