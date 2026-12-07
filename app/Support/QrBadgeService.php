<?php

namespace App\Support;

use App\Models\Karyawan;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrBadgeService
{
    public static function tokenFor(Karyawan $karyawan): string
    {
        $payload = "{$karyawan->karyawan_id}|{$karyawan->nik_karyawan}";
        $sig = substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 16);

        return "HRIS-QR|{$payload}|{$sig}";
    }

    public static function verify(string $rawToken): ?Karyawan
    {
        $parts = explode('|', trim($rawToken));
        if (count($parts) !== 4 || $parts[0] !== 'HRIS-QR') {
            return null;
        }

        [$prefix, $karyawanId, $nik, $sig] = $parts;
        if (! ctype_digit($karyawanId)) {
            return null;
        }

        $expected = substr(hash_hmac('sha256', "{$karyawanId}|{$nik}", (string) config('app.key')), 0, 16);
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        return Karyawan::with(['unit', 'jabatan'])
            ->where('karyawan_id', (int) $karyawanId)
            ->where('nik_karyawan', $nik)
            ->where('status_karyawan', '!=', 'NONAKTIF')
            ->first();
    }

    public static function svgDataUri(Karyawan $karyawan): string
    {
        $options = new QROptions([
            'outputType' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render(self::tokenFor($karyawan));
    }
}
