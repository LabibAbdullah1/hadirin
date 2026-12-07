<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPtkp extends Model
{
    protected $table = 'master_ptkp';
    protected $primaryKey = 'kode_ptkp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kode_ptkp',
        'deskripsi',
        'nilai_tahunan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_tahunan' => 'decimal:2',
        ];
    }
}
