<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlipGajiDetail extends Model
{
    protected $table = 'slip_gaji_detail';
    protected $primaryKey = 'detail_id';
    public $timestamps = false;

    protected $fillable = [
        'slip_id',
        'komponen_id',
        'nominal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public function slip(): BelongsTo
    {
        return $this->belongsTo(SlipGaji::class, 'slip_id', 'slip_id');
    }

    public function komponen(): BelongsTo
    {
        return $this->belongsTo(KomponenGaji::class, 'komponen_id', 'komponen_id');
    }
}
