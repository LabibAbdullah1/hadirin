<?php

namespace App\Support;

use App\Models\Karyawan;
use Illuminate\Support\Facades\DB;

class RealtimePayrollEstimator
{
    public static function forHr(?string $bulan = null): array
    {
        $bulan = $bulan ?: now()->format('Y-m');
        $rows = self::computeRows($bulan);

        return [
            'bulan' => $bulan,
            'jumlah_karyawan' => $rows->count(),
            'total_gaji_pokok' => round($rows->sum('gaji_pokok'), 2),
            'total_tunjangan' => round($rows->sum('total_tunjangan'), 2),
            'total_lembur' => round($rows->sum('total_lembur'), 2),
            'total_bruto' => round($rows->sum('penghasilan_bruto'), 2),
            'total_potongan_absensi' => round($rows->sum('potongan_absensi'), 2),
            'total_potongan_bpjs' => round($rows->sum('potongan_bpjs'), 2),
            'total_pph21' => round($rows->sum('pph21_bulanan'), 2),
            'total_gaji_bersih' => round($rows->sum('gaji_bersih'), 2),
            'items' => $rows->sortByDesc('gaji_bersih')->values(),
        ];
    }

    public static function forEmployee(int $karyawanId, ?string $bulan = null): ?array
    {
        $bulan = $bulan ?: now()->format('Y-m');
        $row = self::computeRows($bulan, $karyawanId)->first();
        if (! $row) {
            return null;
        }

        // Target bersih maksimal (100% jika hadir penuh tanpa alpha/telat/pulang cepat & tanpa lembur)
        $targetBruto = $row->gaji_pokok + $row->tunjangan_jabatan;
        $targetPph21 = self::hitungPph21Ter($targetBruto, $row->kode_ptkp, (int) substr($bulan, 5, 2));
        $targetBersih = max($targetBruto - $row->potongan_bpjs - $targetPph21, 1);

        $persen = round(($row->gaji_bersih / $targetBersih) * 100, 1);
        $persenTampil = max(0, min(100, $persen));

        return [
            'bulan' => $bulan,
            'gaji_pokok' => $row->gaji_pokok,
            'tunjangan_jabatan' => $row->tunjangan_jabatan,
            'tunjangan_shift' => $row->total_tunj_shift,
            'total_lembur' => $row->total_lembur,
            'penghasilan_bruto' => $row->penghasilan_bruto,
            'potongan_absensi' => $row->potongan_absensi,
            'potongan_bpjs' => $row->potongan_bpjs,
            'pph21_bulanan' => $row->pph21_bulanan,
            'gaji_bersih' => $row->gaji_bersih,
            'target_bersih_100' => round($targetBersih, 2),
            'persen_aktual' => $persen,
            'persen_tabung' => $persenTampil,
            'hari_hadir' => $row->jml_hadir,
            'hari_terlambat' => $row->jml_terlambat,
            'hari_alpha' => $row->jml_alpha,
            'menit_telat' => $row->total_menit_telat,
            'menit_pulang_cepat' => $row->total_menit_pulang_cepat,
            'menit_lembur' => $row->total_menit_lembur,
        ];
    }

    private static function computeRows(string $bulan, ?int $karyawanId = null)
    {
        $tglAwal = "{$bulan}-01";
        $tglAkhir = date('Y-m-t', strtotime($tglAwal));
        $bulanAngka = (int) substr($bulan, 5, 2);

        $rekap = DB::table('jadwal_shift as js')
            ->join('master_shift as ms', 'js.shift_id', '=', 'ms.shift_id')
            ->leftJoin('absensi as a', 'js.jadwal_id', '=', 'a.jadwal_id')
            ->whereBetween('js.tanggal_kerja', [$tglAwal, $tglAkhir])
            ->when($karyawanId, fn ($q) => $q->where('js.karyawan_id', $karyawanId))
            ->groupBy('js.karyawan_id')
            ->selectRaw("
                js.karyawan_id,
                SUM(CASE WHEN js.status_kehadiran = 'HADIR' THEN 1 ELSE 0 END) AS jml_hadir,
                SUM(CASE WHEN js.status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS jml_terlambat,
                SUM(CASE WHEN js.status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) AS jml_alpha,
                SUM(CASE WHEN js.status_kehadiran IN ('HADIR', 'TERLAMBAT') THEN ms.tunjangan_shift ELSE 0 END) AS total_tunj_shift,
                SUM(COALESCE(a.menit_terlambat, 0)) AS total_menit_telat,
                SUM(COALESCE(a.menit_pulang_cepat, 0)) AS total_menit_pulang_cepat,
                SUM(COALESCE(a.menit_lembur, 0)) AS total_menit_lembur,
                SUM(
                    CASE
                        WHEN COALESCE(a.menit_lembur, 0) <= 0 THEN 0
                        WHEN a.menit_lembur <= 60 THEN (a.menit_lembur / 60) * 1.5
                        ELSE 1.5 + ((a.menit_lembur - 60) / 60) * 2.0
                    END
                ) AS faktor_jam_lembur
            ")
            ->get()
            ->keyBy('karyawan_id');

        $karyawans = Karyawan::with(['jabatan', 'unit'])
            ->where('status_karyawan', 'AKTIF')
            ->where('tanggal_masuk', '<=', $tglAkhir)
            ->when($karyawanId, fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->get();

        return $karyawans->map(function (Karyawan $k) use ($rekap, $bulanAngka) {
            $r = $rekap->get($k->karyawan_id);
            $gapok = (float) $k->gaji_pokok;
            $tunjJab = (float) ($k->jabatan?->tunjangan_jabatan ?? 0);
            $tunjShift = (float) ($r->total_tunj_shift ?? 0);
            $faktorLembur = (float) ($r->faktor_jam_lembur ?? 0);
            $totalLembur = round($faktorLembur * ($gapok / 173), 2);

            $bruto = $gapok + $tunjJab + $tunjShift + $totalLembur;
            $jmlAlpha = (int) ($r->jml_alpha ?? 0);
            $menitTelat = (int) ($r->total_menit_telat ?? 0);
            $menitPulangCepat = (int) ($r->total_menit_pulang_cepat ?? 0);

            $potAbsensi = round(
                ($jmlAlpha * ($gapok / 22)) +
                (($menitTelat + $menitPulangCepat) * ($gapok / 10380)),
                2
            );

            $potBpjs = round($gapok * 0.02, 2)
                + round(min($gapok, 10042300.00) * 0.01, 2)
                + round(min($gapok, 12000000.00) * 0.01, 2);

            $pph21 = self::hitungPph21Ter($bruto, $k->kode_ptkp, $bulanAngka);
            $bersih = max(round($bruto - $potAbsensi - $potBpjs - $pph21, 2), 0.00);

            return (object) [
                'karyawan_id' => $k->karyawan_id,
                'nik_karyawan' => $k->nik_karyawan,
                'nama_lengkap' => $k->nama_lengkap,
                'nama_unit' => $k->unit?->nama_unit ?? '-',
                'kode_ptkp' => $k->kode_ptkp,
                'gaji_pokok' => $gapok,
                'tunjangan_jabatan' => $tunjJab,
                'total_tunj_shift' => $tunjShift,
                'total_tunjangan' => $tunjJab + $tunjShift,
                'total_lembur' => $totalLembur,
                'penghasilan_bruto' => $bruto,
                'potongan_absensi' => $potAbsensi,
                'potongan_bpjs' => $potBpjs,
                'pph21_bulanan' => $pph21,
                'gaji_bersih' => $bersih,
                'jml_hadir' => (int) ($r->jml_hadir ?? 0),
                'jml_terlambat' => (int) ($r->jml_terlambat ?? 0),
                'jml_alpha' => $jmlAlpha,
                'total_menit_telat' => $menitTelat,
                'total_menit_pulang_cepat' => $menitPulangCepat,
                'total_menit_lembur' => (int) ($r->total_menit_lembur ?? 0),
            ];
        });
    }

    private static function hitungPph21Ter(float $bruto, string $kodePtkp, int $bulan): float
    {
        $res = DB::selectOne('SELECT fn_hitung_pph21_ter_bulanan(?, ?, ?) AS pph', [
            round($bruto, 2),
            $kodePtkp,
            $bulan,
        ]);

        return round((float) ($res->pph ?? 0), 2);
    }
}
