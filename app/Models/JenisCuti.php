<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisCuti extends Model
{
    protected $table = 'jenis_cuti';
    protected $primaryKey = 'jenis_cuti_id';
    public $timestamps = false;

    protected $fillable = [
        'kode_cuti',
        'nama_cuti',
        'potong_saldo_tahunan',
        'maks_hari_per_pengajuan',
        'dibayar_penuh',
    ];

    protected function casts(): array
    {
        return [
            'potong_saldo_tahunan' => 'boolean',
            'dibayar_penuh' => 'boolean',
        ];
    }
}
