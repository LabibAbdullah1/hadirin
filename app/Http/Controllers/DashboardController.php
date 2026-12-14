<?php

namespace App\Http\Controllers;

use App\Models\JadwalShift;
use App\Models\Karyawan;
use App\Models\LogAktivitasHris;
use App\Models\PengajuanCuti;
use App\Models\PeriodeGaji;
use App\Models\PolaJadwalKaryawan;
use App\Models\SaldoCuti;
use App\Models\SlipGaji;
use App\Models\UnitOrganisasi;
use App\Support\RealtimePayrollEstimator;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->load('karyawan.unit', 'karyawan.jabatan');

        if ($user->isHrAdmin()) {
            $today = Carbon::today()->toDateString();

            $stats = [
                'karyawan_aktif' => Karyawan::where('status_karyawan', 'AKTIF')->count(),
                'unit_aktif' => UnitOrganisasi::where('status_aktif', 1)->count(),
                'jadwal_hari_ini' => JadwalShift::whereDate('tanggal_kerja', $today)->count(),
                'hadir_hari_ini' => JadwalShift::whereDate('tanggal_kerja', $today)->where('status_kehadiran', 'HADIR')->count(),
                'terlambat_hari_ini' => JadwalShift::whereDate('tanggal_kerja', $today)->where('status_kehadiran', 'TERLAMBAT')->count(),
                'cuti_hari_ini' => JadwalShift::whereDate('tanggal_kerja', $today)->where('status_kehadiran', 'CUTI')->count(),
                'alpha_hari_ini' => JadwalShift::whereDate('tanggal_kerja', $today)->where('status_kehadiran', 'ALPHA')->count(),
                'belum_scan_hari_ini' => JadwalShift::whereDate('tanggal_kerja', $today)->where('status_kehadiran', 'TERJADWAL')->count(),
                'sakit_hari_ini' => PengajuanCuti::where('status_pengajuan', 'DISETUJUI')
                    ->whereDate('tanggal_mulai', '<=', $today)
                    ->whereDate('tanggal_selesai', '>=', $today)
                    ->whereHas('jenisCuti', fn ($q) => $q->where('kode_cuti', 'CT-SKT'))
                    ->count(),
                'cuti_menunggu' => PengajuanCuti::where('status_pengajuan', 'MENUNGGU')->count(),
            ];

            $shiftMatrix = DB::table('master_shift as ms')
                ->leftJoin('jadwal_shift as js', function ($join) use ($today) {
                    $join->on('ms.shift_id', '=', 'js.shift_id')
                        ->whereDate('js.tanggal_kerja', $today);
                })
                ->groupBy('ms.shift_id', 'ms.kode_shift', 'ms.nama_shift')
                ->orderBy('ms.shift_id')
                ->selectRaw("
                    ms.kode_shift,
                    ms.nama_shift,
                    COUNT(js.jadwal_id) AS total_jadwal,
                    SUM(CASE WHEN js.status_kehadiran = 'HADIR' THEN 1 ELSE 0 END) AS hadir,
                    SUM(CASE WHEN js.status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS terlambat,
                    SUM(CASE WHEN js.status_kehadiran = 'TERJADWAL' THEN 1 ELSE 0 END) AS belum_scan,
                    SUM(CASE WHEN js.status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) AS alpha
                ")
                ->get();

            $realtimePayroll = RealtimePayrollEstimator::forHr();

            $latestPeriode = PeriodeGaji::orderByDesc('kode_periode')->first();
            $pendingCuti = PengajuanCuti::with(['karyawan.unit', 'jenisCuti'])
                ->where('status_pengajuan', 'MENUNGGU')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();

            $jadwalTerdekat = JadwalShift::with(['karyawan.unit', 'shift', 'absensi'])
                ->orderByRaw('(tanggal_kerja < ?) ASC, ABS(DATEDIFF(tanggal_kerja, ?)) ASC, waktu_mulai_rencana ASC', [$today, $today])
                ->limit(5)
                ->get();

            $recentLogs = LogAktivitasHris::orderByDesc('waktu_log')->limit(5)->get();

            return view('dashboard', compact('user', 'stats', 'shiftMatrix', 'realtimePayroll', 'latestPeriode', 'pendingCuti', 'jadwalTerdekat', 'recentLogs'));
        }

        if ($user->isManajerUnit()) {
            $laporanDb = DB::connection('mysql_laporan');
            $unitStats = $laporanDb->table('vw_rekap_gaji_unit')
                ->selectRaw('kode_periode, SUM(jumlah_karyawan_digaji) AS total_karyawan, SUM(total_gaji_bersih) AS total_gaji')
                ->groupBy('kode_periode')
                ->orderByDesc('kode_periode')
                ->first();

            $absensiSummary = $laporanDb->table('vw_rekap_absensi_harian')
                ->selectRaw("
                    SUM(CASE WHEN status_kehadiran = 'HADIR' THEN 1 ELSE 0 END) AS hadir,
                    SUM(CASE WHEN status_kehadiran = 'TERLAMBAT' THEN 1 ELSE 0 END) AS terlambat,
                    SUM(CASE WHEN status_kehadiran = 'CUTI' THEN 1 ELSE 0 END) AS cuti,
                    SUM(CASE WHEN status_kehadiran = 'ALPHA' THEN 1 ELSE 0 END) AS alpha
                ")
                ->first();

            $unitRekap = $laporanDb->table('vw_rekap_gaji_unit')
                ->when($unitStats, fn ($q) => $q->where('kode_periode', $unitStats->kode_periode))
                ->orderByDesc('total_gaji_bersih')
                ->limit(5)
                ->get();

            return view('dashboard', compact('user', 'unitStats', 'absensiSummary', 'unitRekap'));
        }

        $karyawanId = $user->karyawan_id;
        $saldoCuti = SaldoCuti::where('karyawan_id', $karyawanId)
            ->orderByDesc('tahun')
            ->first();

        $pekanMulai = Carbon::today()->startOfWeek();
        $pekanSelesai = $pekanMulai->copy()->endOfWeek();

        $jadwalMingguIni = JadwalShift::with(['shift', 'absensi'])
            ->where('karyawan_id', $karyawanId)
            ->whereBetween('tanggal_kerja', [$pekanMulai->toDateString(), $pekanSelesai->toDateString()])
            ->get()
            ->keyBy(fn ($j) => $j->tanggal_kerja->toDateString());

        $polaMingguan = PolaJadwalKaryawan::with('shift')
            ->where('karyawan_id', $karyawanId)
            ->get()
            ->keyBy('hari_iso');

        $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $jadwalPekan = collect(CarbonPeriod::create($pekanMulai, $pekanSelesai))->map(function (Carbon $date) use ($jadwalMingguIni, $polaMingguan, $namaHari) {
            $aktual = $jadwalMingguIni->get($date->toDateString());
            $pola = $polaMingguan->get($date->dayOfWeekIso);

            return (object) [
                'tanggal' => $date->copy(),
                'hari' => $namaHari[$date->dayOfWeekIso],
                'aktual' => $aktual,
                'shift' => $aktual?->shift ?? $pola?->shift,
                'status' => $aktual?->status_kehadiran ?? ($pola?->shift ? 'POLA_TERJADWAL' : 'LIBUR'),
            ];
        });

        $jadwalTerbaru = JadwalShift::with(['shift', 'absensi'])
            ->where('karyawan_id', $karyawanId)
            ->orderByDesc('tanggal_kerja')
            ->limit(6)
            ->get();

        $cutiTerbaru = PengajuanCuti::with('jenisCuti')
            ->where('karyawan_id', $karyawanId)
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $slipTerbaru = SlipGaji::with('periode')
            ->where('karyawan_id', $karyawanId)
            ->orderByDesc('slip_id')
            ->first();

        $gajiProgress = $karyawanId ? RealtimePayrollEstimator::forEmployee($karyawanId) : null;

        return view('dashboard', compact('user', 'saldoCuti', 'jadwalPekan', 'pekanMulai', 'pekanSelesai', 'jadwalTerbaru', 'cutiTerbaru', 'slipTerbaru', 'gajiProgress'));
    }
}
