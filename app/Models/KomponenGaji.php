<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomponenGaji extends Model
{
    protected $table = 'komponen_gaji';
    protected $primaryKey = 'komponen_id';
    public $timestamps = false;

    protected $fillable = [
        'kode_komponen',
        'nama_komponen',
        'jenis',
        'sifat',
        'kena_pph21',
    ];

    protected function casts(): array
    {
        return [
            'kena_pph21' => 'boolean',
        ];
    }
}
