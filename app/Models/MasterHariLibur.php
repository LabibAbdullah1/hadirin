<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterHariLibur extends Model
{
    protected $table = 'master_hari_libur';
    protected $primaryKey = 'libur_id';

    protected $fillable = [
        'tanggal',
        'nama_libur',
        'is_cuti_bersama',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_cuti_bersama' => 'boolean',
        ];
    }
}
