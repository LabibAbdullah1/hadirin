<?php

namespace App\Http\Controllers;

use App\Support\LaporanExcelExporter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function rekapUnit(Request $request): View
    {
        $laporan = DB::connection('mysql_laporan');
        $periodes = $laporan->table('vw_rekap_gaji_unit')
            ->select('kode_periode')
            ->distinct()
            ->orderByDesc('kode_periode')
            ->pluck('kode_periode');

        $selectedPeriode = $request->query('periode', $periodes->first() ?? '2026-10');
        $rows = $this->queryRekapUnit($selectedPeriode);

        return view('laporan.rekap-unit', compact('periodes', 'selectedPeriode', 'rows'));
    }

    public function exportRekapUnit(Request $request): StreamedResponse
    {
        $selectedPeriode = (string) $request->query('periode', '2026-10');
        $rows = $this->queryRekapUnit($selectedPeriode);

        $data = array_map(fn ($r) => [
            $r->kode_unit,
            $r->nama_unit,
            $r->tingkat,
            (int) $r->total_karyawan,
            (float) $r->total_bruto_hierarki,
            (float) $r->total_pph21_hierarki,
            (float) $r->total_gaji_bersih_hierarki,
        ], $rows);

        return LaporanExcelExporter::download(
            "rekap-gaji-unit-{$selectedPeriode}.xlsx",
            ['Kode Unit', 'Nama Unit', 'Tingkat', 'Total Karyawan', 'Total Bruto (Rp)', 'Total PPh 21 (Rp)', 'Total Gaji Bersih (Rp)'],
            $data
        );
    }

    public function peringkatDisiplin(Request $request): View
    {
        $laporan = DB::connection('mysql_laporan');
        $bulans = $laporan->table('vw_rekap_absensi_harian')
            ->select('periode_bulan')
            ->distinct()
            ->orderByDesc('periode_bulan')
            ->pluck('periode_bulan');

        $selectedBulan = $request->query('bulan', $bulans->first() ?? '2026-10');
        $rows = $this->queryPeringkatDisiplin($selectedBulan);

        return view('laporan.peringkat-disiplin', compact('bulans', 'selectedBulan', 'rows'));
    }

    public function exportPeringkatDisiplin(Request $request): StreamedResponse
    {
        $selectedBulan = (string) $request->query('bulan', '2026-10');
        $rows = $this->queryPeringkatDisiplin($selectedBulan);

        $data = array_map(fn ($r) => [
            (int) $r->peringkat,
            $r->nama_unit,
            (int) $r->total_jadwal,
            (int) $r->total_hadir,
            (int) $r->total_terlambat,
            (int) $r->total_alpha,
            (int) $r->total_menit_terlambat,
        ], $rows);

        return LaporanExcelExporter::download(
            "peringkat-disiplin-{$selectedBulan}.xlsx",
            ['Peringkat', 'Unit Kerja', 'Total Jadwal', 'Hadir', 'Terlambat', 'Alpha', 'Akumulasi Telat (Menit)'],
            $data
        );
    }

    public function persentaseKehadiran(Request $request): View
    {
        $laporan = DB::connection('mysql_laporan');
        $bulans = $laporan->table('vw_rekap_absensi_harian')
            ->select('periode_bulan')
            ->distinct()
            ->orderByDesc('periode_bulan')
            ->pluck('periode_bulan');

        $selectedBulan = $request->query('bulan', $bulans->first() ?? '2026-10');
        $search = trim((string) $request->query('q', ''));
        $perPage = 15;
        $page = max(1, (int) $request->query('page', 1));
        $offset = ($page - 1) * $perPage;

        $collection = collect($this->queryPersentaseKehadiran($selectedBulan, $search));
        $paginator = new LengthAwarePaginator(
            $collection->slice($offset, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('laporan.persentase-kehadiran', compact('bulans', 'selectedBulan', 'search', 'paginator'));
    }

    public function exportPersentaseKehadiran(Request $request): StreamedResponse
    {
        $selectedBulan = (string) $request->query('bulan', '2026-10');
        $search = trim((string) $request->query('q', ''));
        $rows = $this->queryPersentaseKehadiran($selectedBulan, $search);

        $data = array_map(fn ($r) => [
            $r->nik_karyawan,
            $r->nama_lengkap,
            $r->nama_unit,
            $r->nama_jabatan,
            (int) $r->total_jadwal,
            (int) $r->total_masuk,
            (int) $r->total_terlambat,
            (int) $r->total_cuti,
            (int) $r->total_alpha,
            (int) $r->total_menit_lembur,
            (float) $r->persentase_hadir,
        ], $rows);

        return LaporanExcelExporter::download(
            "persentase-kehadiran-{$selectedBulan}.xlsx",
            ['NIK', 'Nama Lengkap', 'Unit', 'Jabatan', 'Total Jadwal', 'Total Masuk', 'Terlambat', 'Cuti', 'Alpha', 'Lembur (Menit)', 'Persentase Hadir (%)'],
            $data
        );
    }

    public function trenGaji(Request $request): View
    {
        $user = $request->user();
        $mode = ($user->isHrAdmin() && $request->query('mode') === 'karyawan') ? 'karyawan' : 'unit';
        $rows = $this->queryTrenGaji($mode);

        return view('laporan.tren-gaji', compact('user', 'mode', 'rows'));
    }

    public function exportTrenGaji(Request $request): StreamedResponse
    {
        $user = $request->user();
        $mode = ($user->isHrAdmin() && $request->query('mode') === 'karyawan') ? 'karyawan' : 'unit';
        $rows = $this->queryTrenGaji($mode);

        if ($mode === 'karyawan') {
            $headers = ['Periode', 'NIK', 'Nama Lengkap', 'Unit', 'Gaji Periode Sebelumnya (Rp)', 'Gaji Periode Berjalan (Rp)', 'Selisih (Rp)'];
            $data = array_map(fn ($r) => [
                $r->kode_periode,
                $r->nik_karyawan,
                $r->nama_lengkap,
                $r->nama_unit,
                $r->gaji_periode_sebelumnya !== null ? (float) $r->gaji_periode_sebelumnya : null,
                (float) $r->gaji_bersih,
                $r->selisih_gaji !== null ? (float) $r->selisih_gaji : null,
            ], $rows);
        } else {
            $headers = ['Periode', 'Kode Unit', 'Nama Unit', 'Tingkat', 'Total Gaji Sebelumnya (Rp)', 'Total Gaji Berjalan (Rp)', 'Selisih (Rp)'];
            $data = array_map(fn ($r) => [
                $r->kode_periode,
                $r->kode_unit,
                $r->nama_unit,
                $r->tingkat,
                $r->gaji_periode_sebelumnya !== null ? (float) $r->gaji_periode_sebelumnya : null,
                (float) $r->total_gaji_bersih,
                $r->selisih_gaji !== null ? (float) $r->selisih_gaji : null,
            ], $rows);
        }

        return LaporanExcelExporter::download("tren-gaji-{$mode}.xlsx", $headers, $data);
    }

    private function queryRekapUnit(string $selectedPeriode): array
    {
        return DB::connection('mysql_laporan')->select("
            WITH RECURSIVE unit_tree AS (
                SELECT unit_id AS root_id, unit_id, parent_id, kode_unit, nama_unit, tingkat,
                       jumlah_karyawan_digaji, total_bruto, total_pph21, total_gaji_bersih
                FROM vw_rekap_gaji_unit
                WHERE kode_periode = ?
                UNION ALL
                SELECT ut.root_id, v.unit_id, v.parent_id, v.kode_unit, v.nama_unit, v.tingkat,
                       v.jumlah_karyawan_digaji, v.total_bruto, v.total_pph21, v.total_gaji_bersih
                FROM vw_rekap_gaji_unit v
                INNER JOIN unit_tree ut ON v.parent_id = ut.unit_id
                WHERE v.kode_periode = ?
            )
            SELECT * FROM (
                SELECT
                    root_id AS unit_id,
                    MAX(CASE WHEN unit_id = root_id THEN kode_unit END) AS kode_unit,
                    MAX(CASE WHEN unit_id = root_id THEN nama_unit END) AS nama_unit,
                    MAX(CASE WHEN unit_id = root_id THEN tingkat END) AS tingkat,
                    SUM(jumlah_karyawan_digaji) AS total_karyawan,
                    SUM(total_bruto) AS total_bruto_hierarki,
                    SUM(total_pph21) AS total_pph21_hierarki,
                    SUM(total_gaji_bersih) AS total_gaji_bersih_hierarki
                FROM unit_tree
                GROUP BY root_id
            ) AS hierarki_rekap
            ORDER BY FIELD(tingkat, 'DIREKTORAT', 'DIVISI', 'DEPARTEMEN', 'SEKSI'), kode_unit
        ", [$selectedPeriode, $selectedPeriode]);
    }

    private function queryPeringkatDisiplin(string $selectedBulan): array
    {
        return DB::connection('mysql_laporan')->select("
            SELECT
                unit_id,
                nama_unit,
                COUNT(*) AS total_jadwal,
                SUM(CASE WHEN status_kehadiran = 'HADIR' THEN 1 ELSE 0 END) AS total_hadir,
                SUM(CASE WHEN status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS total_terlambat,
                SUM(CASE WHEN status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) AS total_alpha,
                SUM(menit_terlambat) AS total_menit_terlambat,
                RANK() OVER (
                    ORDER BY SUM(menit_terlambat) ASC,
                             SUM(CASE WHEN status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) ASC
                ) AS peringkat
            FROM vw_rekap_absensi_harian
            WHERE periode_bulan = ?
            GROUP BY unit_id, nama_unit
            ORDER BY peringkat ASC
        ", [$selectedBulan]);
    }

    private function queryPersentaseKehadiran(string $selectedBulan, string $search): array
    {
        $whereSearch = $search !== '' ? 'AND (kp.nama_lengkap LIKE ? OR kp.nik_karyawan LIKE ?)' : '';
        $bindings = [$selectedBulan];
        if ($search !== '') {
            $bindings[] = "%{$search}%";
            $bindings[] = "%{$search}%";
        }

        return DB::connection('mysql_laporan')->select("
            WITH rekap_karyawan AS (
                SELECT
                    karyawan_id,
                    COUNT(*) AS total_jadwal,
                    SUM(CASE WHEN status_kehadiran IN ('HADIR', 'TERLAMBAT') THEN 1 ELSE 0 END) AS total_masuk,
                    SUM(CASE WHEN status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS total_terlambat,
                    SUM(CASE WHEN status_kehadiran = 'CUTI' THEN 1 ELSE 0 END) AS total_cuti,
                    SUM(CASE WHEN status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) AS total_alpha,
                    SUM(menit_lembur) AS total_menit_lembur
                FROM vw_rekap_absensi_harian
                WHERE periode_bulan = ?
                GROUP BY karyawan_id
            )
            SELECT
                kp.karyawan_id,
                kp.nik_karyawan,
                kp.nama_lengkap,
                kp.nama_unit,
                kp.nama_jabatan,
                rk.total_jadwal,
                rk.total_masuk,
                rk.total_terlambat,
                rk.total_cuti,
                rk.total_alpha,
                rk.total_menit_lembur,
                ROUND((rk.total_masuk / NULLIF(rk.total_jadwal, 0)) * 100, 1) AS persentase_hadir
            FROM rekap_karyawan rk
            INNER JOIN vw_karyawan_publik kp ON rk.karyawan_id = kp.karyawan_id
            WHERE 1=1 {$whereSearch}
            ORDER BY persentase_hadir DESC, kp.nik_karyawan ASC
        ", $bindings);
    }

    private function queryTrenGaji(string $mode): array
    {
        if ($mode === 'karyawan') {
            return DB::select("
                SELECT
                    k.nik_karyawan,
                    k.nama_lengkap,
                    u.nama_unit,
                    pg.kode_periode,
                    sg.gaji_bersih,
                    LAG(sg.gaji_bersih) OVER (
                        PARTITION BY sg.karyawan_id ORDER BY pg.kode_periode
                    ) AS gaji_periode_sebelumnya,
                    (sg.gaji_bersih - LAG(sg.gaji_bersih) OVER (
                        PARTITION BY sg.karyawan_id ORDER BY pg.kode_periode
                    )) AS selisih_gaji
                FROM slip_gaji sg
                INNER JOIN periode_gaji pg ON sg.periode_id = pg.periode_id
                INNER JOIN karyawan k ON sg.karyawan_id = k.karyawan_id
                INNER JOIN unit_organisasi u ON k.unit_id = u.unit_id
                ORDER BY pg.kode_periode DESC, k.nik_karyawan ASC
                LIMIT 100
            ");
        }

        return DB::connection('mysql_laporan')->select("
            SELECT
                kode_unit,
                nama_unit,
                tingkat,
                kode_periode,
                jumlah_karyawan_digaji,
                total_gaji_bersih,
                LAG(total_gaji_bersih) OVER (
                    PARTITION BY unit_id ORDER BY kode_periode
                ) AS gaji_periode_sebelumnya,
                (total_gaji_bersih - LAG(total_gaji_bersih) OVER (
                    PARTITION BY unit_id ORDER BY kode_periode
                )) AS selisih_gaji
            FROM vw_rekap_gaji_unit
            ORDER BY kode_periode DESC, kode_unit ASC
        ");
    }
}
