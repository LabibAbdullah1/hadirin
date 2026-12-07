<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaldoCuti extends Model
{
    protected $table = 'saldo_cuti';
    protected $primaryKey = 'saldo_cuti_id';

    public const CREATED_AT = null;

    protected $fillable = [
        'karyawan_id',
        'tahun',
        'kuota_awal',
        'kuota_terpakai',
        'sisa_kuota',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'karyawan_id');
    }
}
