<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitasHris extends Model
{
    protected $table = 'log_aktivitas_hris';
    protected $primaryKey = 'log_id';
    public $timestamps = false;

    protected $fillable = [
        'tahun_log',
        'waktu_log',
        'nama_tabel',
        'aksi',
        'record_id',
        'user_db',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_log' => 'datetime',
        ];
    }
}
