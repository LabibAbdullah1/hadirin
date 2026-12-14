<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Karyawan extends Model
{
    protected $table = 'karyawan';
    protected $primaryKey = 'karyawan_id';

    protected $fillable = [
        'nik_karyawan',
        'no_ktp',
        'npwp',
        'no_rekening',
        'nama_lengkap',
        'jenis_kelamin',
        'email_kantor',
        'no_hp',
        'unit_id',
        'jabatan_id',
        'kode_ptkp',
        'tanggal_masuk',
        'tanggal_keluar',
        'status_karyawan',
        'gaji_pokok',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
            'gaji_pokok' => 'decimal:2',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class, 'unit_id', 'unit_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'jabatan_id');
    }

    public function ptkp(): BelongsTo
    {
        return $this->belongsTo(MasterPtkp::class, 'kode_ptkp', 'kode_ptkp');
    }

    public function akun(): HasOne
    {
        return $this->hasOne(PenggunaSistem::class, 'karyawan_id', 'karyawan_id');
    }

    public function saldoCuti(): HasMany
    {
        return $this->hasMany(SaldoCuti::class, 'karyawan_id', 'karyawan_id');
    }

    public function jadwalShift(): HasMany
    {
        return $this->hasMany(JadwalShift::class, 'karyawan_id', 'karyawan_id');
    }

    public function slipGaji(): HasMany
    {
        return $this->hasMany(SlipGaji::class, 'karyawan_id', 'karyawan_id');
    }

    public function polaJadwal(): HasMany
    {
        return $this->hasMany(PolaJadwalKaryawan::class, 'karyawan_id', 'karyawan_id');
    }

    public function getMasaKerjaLabelAttribute(): string
    {
        if (! $this->tanggal_masuk) {
            return '-';
        }

        $akhir = $this->tanggal_keluar ?? now();
        $diff = $this->tanggal_masuk->diff($akhir);

        if ($diff->y > 0 && $diff->m > 0) {
            return "{$diff->y} thn {$diff->m} bln";
        }
        if ($diff->y > 0) {
            return "{$diff->y} thn";
        }
        if ($diff->m > 0) {
            return "{$diff->m} bln";
        }

        return "{$diff->d} hari";
    }
}
