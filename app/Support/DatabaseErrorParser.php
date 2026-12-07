<?php

namespace App\Support;

use Illuminate\Database\QueryException;

class DatabaseErrorParser
{
    /**
     * Extract user-facing message from MariaDB/MySQL SQLSTATE 45000 or constraint errors.
     */
    public static function message(QueryException $e, string $fallback = 'Operasi ditolak oleh aturan database.'): string
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $rawMessage = $e->errorInfo[2] ?? $e->getMessage();

        if ($sqlState === '45000' && is_string($rawMessage) && $rawMessage !== '') {
            return trim($rawMessage);
        }

        if ($sqlState === '23000') {
            if (str_contains($rawMessage, 'uq_jadwal_karyawan_tanggal')) {
                return 'Karyawan sudah memiliki jadwal shift pada tanggal tersebut.';
            }
            if (str_contains($rawMessage, 'uq_unit_kode')) {
                return 'Kode unit organisasi sudah digunakan.';
            }
            if (str_contains($rawMessage, 'uq_jabatan_kode') || str_contains($rawMessage, 'uq_jabatan_nama')) {
                return 'Kode atau nama jabatan sudah terdaftar.';
            }
            if (str_contains($rawMessage, 'uq_karyawan_nik') || str_contains($rawMessage, 'uq_karyawan_ktp') || str_contains($rawMessage, 'uq_karyawan_email')) {
                return 'NIK, nomor KTP, atau email kantor sudah terdaftar.';
            }
            if (str_contains($rawMessage, 'uq_shift_kode')) {
                return 'Kode shift sudah terdaftar.';
            }
            if (str_contains($rawMessage, 'Cannot delete or update a parent row')) {
                return 'Data tidak dapat dihapus karena masih dirujuk oleh data lain.';
            }

            return 'Data melanggar batasan integritas atau duplikasi unik di database.';
        }

        return $fallback;
    }
}
