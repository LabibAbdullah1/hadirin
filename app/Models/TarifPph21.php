<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifPph21 extends Model
{
    protected $table = 'tarif_pph21';
    protected $primaryKey = 'lapisan_id';
    public $timestamps = false;

    protected $fillable = [
        'batas_bawah',
        'batas_atas',
        'tarif_persen',
    ];

    protected function casts(): array
    {
        return [
            'batas_bawah' => 'decimal:2',
            'batas_atas' => 'decimal:2',
            'tarif_persen' => 'decimal:2',
        ];
    }
}
