<?php

namespace App\Support;

use App\Models\Karyawan;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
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
        $input = trim($rawToken);
        if ($input === '') {
            return null;
        }

        // Token QR bertanda tangan HMAC wajib lolos verifikasi tanda tangan.
        if (str_starts_with($input, 'HRIS-QR|')) {
            $parts = explode('|', $input);
            if (count($parts) !== 4) {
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

        // Di production, hanya token bertanda tangan HMAC yang diterima pada pemindaian Kiosk (SEC-03).
        if (app()->environment('production')) {
            return null;
        }

        // Input manual sederhana pada Kiosk Pos (lokal/uji): ID karyawan (mis. 11) atau NIK dengan/tanpa tanda hubung (mis. EMP20260011).
        $normalized = strtoupper(str_replace(['-', ' '], '', $input));

        return Karyawan::with(['unit', 'jabatan'])
            ->where('status_karyawan', '!=', 'NONAKTIF')
            ->where(function ($q) use ($input, $normalized) {
                if (ctype_digit($input)) {
                    $q->where('karyawan_id', (int) $input);
                } else {
                    $q->whereRaw("REPLACE(REPLACE(UPPER(nik_karyawan), '-', ''), ' ', '') = ?", [$normalized]);
                }
            })
            ->first();
    }

    public static function svgDataUri(Karyawan $karyawan): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
        ]);

        return (new QRCode($options))->render(self::tokenFor($karyawan));
    }

    public static function pngDataUri(Karyawan $karyawan): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 10,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'imageTransparent' => false,
        ]);

        return (new QRCode($options))->render(self::tokenFor($karyawan));
    }
}
